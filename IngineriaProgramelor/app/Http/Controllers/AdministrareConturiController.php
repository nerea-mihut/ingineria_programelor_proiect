<?php

namespace App\Http\Controllers;

use App\Mail\LinkResetareParola;
use App\Models\CerereCont;
use App\Models\Drepturi;
use App\Models\ResetareParola;
use App\Models\Rol;
use App\Models\User;
use App\Services\EmailInstitutional;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

// CONTROLLER: administrarea conturilor.
// Doar administratorul general gestioneaza conturile si drepturile (RF-002 din SRS).
// Accesul este verificat in routes/web.php cu middleware-ul 'rol:administrator_general'.
class AdministrareConturiController extends Controller
{
    public function afiseaza(): View
    {
        return view('administrare.conturi', [
            'domeniuEmail' => EmailInstitutional::domeniu(),
        ]);
    }

    // Tot ce are nevoie pagina: cererile in asteptare, conturile si rolurile posibile.
    public function date(Request $request): JsonResponse
    {
        $idAdministrator = (int) $request->user()->id_utilizator;
        $conturi = [];

        foreach (User::with('rol')->orderBy('nume_complet')->orderBy('id_utilizator')->get() as $cont) {
            $conturi[] = [
                'id' => (int) $cont->id_utilizator,
                'nume' => $cont->nume_complet,
                'email' => $cont->email,
                'rol' => $cont->denumireRol(),
                'rol_eticheta' => Drepturi::eticheta($cont->denumireRol()),
                'departament' => $cont->departament,
                'activ' => $cont->esteActiv(),
                'propriu' => (int) $cont->id_utilizator === $idAdministrator,
            ];
        }

        return response()->json([
            'succes' => true,
            'cereri_cont' => CerereCont::inAsteptare(),
            'conturi' => $conturi,
            'roluri' => Drepturi::roluriPentruInterfata(),
        ]);
    }

    // ----- Cereri de cont -----

    // Aprobarea creeaza contul, cu rolul si departamentul alese de administrator.
    public function aprobaCerereCont(Request $request): JsonResponse
    {
        $rolAles = $this->rolSiDepartamentAlese($request);

        if ($rolAles instanceof JsonResponse) {
            return $rolAles;
        }

        $idAdministrator = (int) $request->user()->id_utilizator;
        $idCerere = $this->campNumar($request, 'id_cerere');

        // Totul sau nimic: contul se creeaza si cererea se inchide impreuna.
        return DB::transaction(function () use ($idCerere, $idAdministrator, $rolAles) {
            $cerere = CerereCont::gasesteInAsteptarePentruProcesare($idCerere);

            if ($cerere === null) {
                return $this->raspundeEroare(404, 'Cererea nu mai este în așteptare.');
            }

            if (User::existaEmail($cerere->email)) {
                return $this->raspundeEroare(409, 'Există deja un cont cu această adresă de e-mail. Respinge cererea.');
            }

            User::creeazaCont(
                $cerere->nume_complet,
                $cerere->email,
                $cerere->parola_hash,
                $rolAles['id_rol'],
                $rolAles['departament']
            );
            CerereCont::marcheazaAprobata((int) $cerere->id_cerere, $idAdministrator);

            return response()->json([
                'succes' => true,
                'mesaj' => 'Contul pentru ' . $cerere->nume_complet . ' a fost creat.',
            ]);
        });
    }

    public function respingeCerereCont(Request $request): JsonResponse
    {
        $respinsa = CerereCont::respinge(
            $this->campNumar($request, 'id_cerere'),
            (int) $request->user()->id_utilizator
        );

        if (!$respinsa) {
            return $this->raspundeEroare(404, 'Cererea nu mai este în așteptare.');
        }

        return response()->json(['succes' => true, 'mesaj' => 'Cererea a fost respinsă.']);
    }

    // Creeaza un cont activ direct si genereaza imediat un link de setare a parolei.
    public function creeazaContDirect(Request $request): JsonResponse
    {
        $nume = (string) preg_replace('/\s+/u', ' ', $this->camp($request, 'name'));

        if (preg_match('/^\p{L}[\p{L}\p{M} .\'’-]{1,119}$/u', $nume) !== 1) {
            return $this->raspundeEroare(422, 'Scrie numele complet, folosind doar litere, spații și cratime.');
        }

        // Serverul decide adresa: o generam din numele complet cu regula institutionala.
        $email = EmailInstitutional::genereazaDinNume($nume);

        if ($email === null || !$this->emailValid($email)) {
            return $this->raspundeEroare(422, 'Nu s-a putut genera adresa de e-mail instituțională. Verifică numele complet.');
        }

        $rolAles = $this->rolSiDepartamentAlese($request);

        if ($rolAles instanceof JsonResponse) {
            return $rolAles;
        }

        if (User::existaEmail($email)) {
            return $this->raspundeEroare(409, 'Există deja un cont cu această adresă de e-mail.');
        }

        $rolCod = $this->camp($request, 'rol');
        $idAdministrator = (int) $request->user()->id_utilizator;
        $minute = (int) $this->setari()['minute_valabilitate_link'];
        $parolaHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
        $cod = bin2hex(random_bytes(32));
        $codHash = ResetareParola::amprentaCodului($cod);

        $cont = DB::transaction(function () use ($nume, $email, $parolaHash, $rolAles, $codHash, $idAdministrator, $minute) {
            if (User::existaEmail($email)) {
                return null;
            }

            $contNou = User::creeazaCont(
                $nume,
                $email,
                $parolaHash,
                $rolAles['id_rol'],
                $rolAles['departament']
            );

            ResetareParola::creeazaCuLink((int) $contNou->id_utilizator, $codHash, $idAdministrator, $minute);

            return $contNou;
        });

        if ($cont === null) {
            return $this->raspundeEroare(409, 'Există deja un cont cu această adresă de e-mail.');
        }

        return response()->json([
            'succes' => true,
            'mesaj' => 'Contul pentru ' . $cont->nume_complet . ' a fost creat.',
            'nume' => $cont->nume_complet,
            'email' => $cont->email,
            'rol_eticheta' => Drepturi::eticheta($rolCod),
            'departament' => $cont->departament,
            'link_setare_parola' => route('parola-noua', ['cod' => $cod]),
            'link_login' => route('login'),
            'minute' => $minute,
        ]);
    }

    // ----- Conturi existente -----

    public function actualizeazaCont(Request $request): JsonResponse
    {
        $cont = User::find($this->campNumar($request, 'id_utilizator'));

        if ($cont === null) {
            return $this->raspundeEroare(404, 'Contul nu există.');
        }

        // Altfel aplicatia ar putea ramane fara niciun administrator general.
        if ((int) $cont->id_utilizator === (int) $request->user()->id_utilizator) {
            return $this->raspundeEroare(422, 'Nu îți poți schimba propriul rol.');
        }

        $rolAles = $this->rolSiDepartamentAlese($request);

        if ($rolAles instanceof JsonResponse) {
            return $rolAles;
        }

        $cont->id_rol = $rolAles['id_rol'];
        $cont->departament = $rolAles['departament'];
        $cont->save();

        return response()->json([
            'succes' => true,
            'mesaj' => 'Contul pentru ' . $cont->nume_complet . ' a fost actualizat.',
        ]);
    }

    // Un cont dezactivat nu se mai poate autentifica, iar sesiunile lui deschise
    // sunt refuzate la urmatoarea cerere. Istoricul lui ramane in baza de date.
    public function schimbaStareCont(Request $request): JsonResponse
    {
        $cont = User::find($this->campNumar($request, 'id_utilizator'));

        if ($cont === null) {
            return $this->raspundeEroare(404, 'Contul nu există.');
        }

        if ((int) $cont->id_utilizator === (int) $request->user()->id_utilizator) {
            return $this->raspundeEroare(422, 'Nu îți poți dezactiva propriul cont.');
        }

        $activ = $this->camp($request, 'activ') === '1';

        $cont->activ = $activ ? 1 : 0;
        $cont->save();

        if (!$activ) {
            ResetareParola::anuleazaDeschise((int) $cont->id_utilizator);
        }

        return response()->json([
            'succes' => true,
            'mesaj' => 'Contul pentru ' . $cont->nume_complet
                . ($activ ? ' a fost activat.' : ' a fost dezactivat.'),
        ]);
    }

    // ----- Resetarea parolei -----

    // Genereaza un link nou de resetare pentru un cont activ si il trimite pe e-mail.
    // Administratorul nu vede codul sau linkul pe ecran.
    public function genereazaLinkResetare(Request $request): JsonResponse
    {
        $idAdministrator = (int) $request->user()->id_utilizator;
        $minute = (int) $this->setari()['minute_valabilitate_link'];
        $idUtilizator = $this->campNumar($request, 'id_utilizator');
        $cont = User::find($idUtilizator);

        if ($cont === null || !$cont->esteActiv()) {
            return $this->raspundeEroare(404, 'Contul nu există sau nu este activ.');
        }

        $cod = bin2hex(random_bytes(32));
        $codHash = ResetareParola::amprentaCodului($cod);
        $link = route('parola-noua', ['cod' => $cod]);

        try {
            DB::transaction(function () use ($cont, $idUtilizator, $codHash, $idAdministrator, $minute, $link) {
                ResetareParola::anuleazaDeschise($idUtilizator);
                ResetareParola::creeazaCuLink($idUtilizator, $codHash, $idAdministrator, $minute);

                Mail::to($cont->email)->send(
                    new LinkResetareParola($cont->nume_complet, $link, $minute)
                );
            });
        } catch (Throwable $e) {
            report($e);

            return $this->raspundeEroare(500, 'Linkul de resetare nu a putut fi trimis pe e-mail.');
        }

        return response()->json([
            'succes' => true,
            'mesaj' => 'Linkul a fost trimis pe adresa ' . $cont->email . '.',
        ]);
    }

    // ----- Functii ajutatoare -----

    // Verifica rolul si departamentul alese de administrator.
    // Intoarce ['id_rol' => ..., 'departament' => ...] sau raspunsul de eroare.
    private function rolSiDepartamentAlese(Request $request): array|JsonResponse
    {
        $rol = $this->camp($request, 'rol');

        if (!Drepturi::rolCunoscut($rol)) {
            return $this->raspundeEroare(422, 'Alege un rol.');
        }

        // Rolurile fara departament (administratorul general) primesc null.
        $departament = Drepturi::departamentePermise($rol) === [] ? null : $this->camp($request, 'departament');

        if (!Drepturi::departamentValid($rol, $departament)) {
            return $this->raspundeEroare(422, 'Alege un departament potrivit pentru acest rol.');
        }

        $idRol = Rol::idDupaDenumire($rol);

        if ($idRol === null) {
            return $this->raspundeEroare(409, 'Rolul lipsește din baza de date.');
        }

        return ['id_rol' => $idRol, 'departament' => $departament];
    }
}
