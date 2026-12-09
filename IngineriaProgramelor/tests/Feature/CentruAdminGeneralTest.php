<?php

namespace Tests\Feature;

use App\Http\Middleware\VerificaAutentificarea;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// TESTE FEATURE: Centru de Comandă, Raportare & Audit (administrator_general).
// Folosește strict DatabaseTransactions (NICIO ștergere/migrare pe MySQL gestiune_cnc).
// Pe SQLite :memory: (implicit în phpunit.xml), construiește tabelele necesare în memorie
// doar pe durata tranzacției de test.
class CentruAdminGeneralTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite' && !Schema::hasTable('rol')) {
            $this->creeazaSchemaInMemorie();
        }
    }

    // =========================================================================
    // 1. Protecție autentificare & RBAC (401 / 302 / 403 / 200)
    // =========================================================================

    public function test_utilizator_neautentificat_este_blocat_pe_rutele_centrului_admin(): void
    {
        $this->get('/centru-admin')->assertRedirect('/login');
        $this->getJson('/centru-admin/tablou-date')->assertStatus(401);
        $this->getJson('/centru-admin/export-config')->assertStatus(401);
    }

    public function test_roluri_non_admin_primesc_403_pe_rutele_centrului_admin(): void
    {
        $roluriInterzise = [
            ['mecanic', 'Mentenanță'],
            ['operator_cnc', 'Producție'],
            ['administrator_departament', 'Mentenanță'],
            ['monitor', null],
        ];

        foreach ($roluriInterzise as [$rol, $dept]) {
            $user = $this->creeazaUtilizator($rol, $dept);

            $this->autentificatCa($user)->get('/centru-admin')->assertStatus(403);
            $this->autentificatCa($user)->getJson('/centru-admin/tablou-date')->assertStatus(403);
            $this->autentificatCa($user)->getJson('/centru-admin/inventar-date')->assertStatus(403);
            $this->autentificatCa($user)->postJson('/centru-admin/praguri-salveaza', [
                'praguri' => [['id_articol' => 1, 'prag_minim' => 5]],
            ])->assertStatus(403);
            $this->autentificatCa($user)->getJson('/centru-admin/mentenanta-date')->assertStatus(403);
            $this->autentificatCa($user)->getJson('/centru-admin/audit-date')->assertStatus(403);
            $this->autentificatCa($user)->getJson('/centru-admin/export-previzualizare?set=utilizatori')->assertStatus(403);
        }
    }

    public function test_administrator_general_are_acces_200_pe_toate_rutele_principale(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);

        $this->autentificatCa($admin)->get('/centru-admin')
            ->assertStatus(200)
            ->assertSee('Centru de Comandă, Raportare &amp; Audit', false);

        $this->autentificatCa($admin)->getJson('/centru-admin/tablou-date')
            ->assertStatus(200)
            ->assertJsonPath('succes', true);

        $this->autentificatCa($admin)->getJson('/centru-admin/inventar-date')
            ->assertStatus(200)
            ->assertJsonPath('succes', true);

        $this->autentificatCa($admin)->getJson('/centru-admin/praguri-date')
            ->assertStatus(200)
            ->assertJsonPath('succes', true);

        $this->autentificatCa($admin)->getJson('/centru-admin/mentenanta-date')
            ->assertStatus(200)
            ->assertJsonPath('succes', true);

        $this->autentificatCa($admin)->getJson('/centru-admin/audit-date')
            ->assertStatus(200)
            ->assertJsonPath('succes', true);

        $this->autentificatCa($admin)->getJson('/centru-admin/export-config')
            ->assertStatus(200)
            ->assertJsonPath('succes', true);
    }

    // =========================================================================
    // 2. Tab 1: Alerta C-27 & Ordonarea P1 cronologică (RF-019)
    // =========================================================================

    public function test_tablou_live_detecteaza_alerta_c27_si_ordoneaza_p1_cronologic(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);
        $operator = $this->creeazaUtilizator('operator_cnc', 'Producție');
        $mecanic = $this->creeazaUtilizator('mecanic', 'Mentenanță');

        $idEq1 = DB::table('echipament')->insertGetId([
            'cod' => 'PHPUNIT_EQ1',
            'denumire' => 'CNC Test P1',
            'hala' => 'Hala Test',
            'prioritate' => 1,
            'pozitie_x' => 10.00,
            'pozitie_y' => 20.00,
        ]);

        // Două sesizări P1 nepreluate: cea mai veche trebuie să apară prima (RF-019).
        $idSesNoua = DB::table('sesizare')->insertGetId([
            'id_echipament' => $idEq1,
            'id_operator' => $operator->id_utilizator,
            'descriere_problema' => 'PHPUNIT P1 mai nouă',
            'raportata_la' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
        ]);
        $idSesVeche = DB::table('sesizare')->insertGetId([
            'id_echipament' => $idEq1,
            'id_operator' => $operator->id_utilizator,
            'descriere_problema' => 'PHPUNIT P1 mai veche',
            'raportata_la' => now()->subMinutes(60)->format('Y-m-d H:i:s'),
        ]);

        // Alertă C-27: reparație finalizată dar oprirea nu are reluata_la.
        $idSesC27 = DB::table('sesizare')->insertGetId([
            'id_echipament' => $idEq1,
            'id_operator' => $operator->id_utilizator,
            'descriere_problema' => 'PHPUNIT C-27 finalizată fără reluare',
            'raportata_la' => now()->subHours(3)->format('Y-m-d H:i:s'),
        ]);
        DB::table('interventie')->insert([
            'id_sesizare' => $idSesC27,
            'id_mecanic' => $mecanic->id_utilizator,
            'stare' => 'finalizata',
            'preluata_la' => now()->subHours(2)->format('Y-m-d H:i:s'),
            'finalizata_la' => now()->subHour()->format('Y-m-d H:i:s'),
        ]);
        DB::table('oprire')->insert([
            'id_sesizare' => $idSesC27,
            'oprita_la' => now()->subHours(3)->format('Y-m-d H:i:s'),
            'reluata_la' => null,
            'executa_comanda_inainte' => 1,
            'necesita_reparatie' => 1,
        ]);

        $resp = $this->autentificatCa($admin)->getJson('/centru-admin/tablou-date');
        $resp->assertStatus(200)->assertJsonPath('succes', true);

        $alerteC27 = $resp->json('alerte_c27');
        $this->assertTrue(
            collect($alerteC27)->contains(fn ($a) => (int) $a['id_sesizare'] === (int) $idSesC27),
            'Alerta C-27 ar trebui să conțină sesizarea finalizată fără reluare.'
        );

        $coadaP1 = collect($resp->json('coada_operativa'))
            ->filter(fn ($r) => in_array((int) $r['id_sesizare'], [(int) $idSesVeche, (int) $idSesNoua], true))
            ->values();

        $this->assertCount(2, $coadaP1);
        $this->assertSame((int) $idSesVeche, (int) $coadaP1[0]['id_sesizare']);
        $this->assertSame((int) $idSesNoua, (int) $coadaP1[1]['id_sesizare']);
    }

    // =========================================================================
    // 3. Tab 2: Filtrare server-side C-32 & Protecție Excel Formula Injection
    // =========================================================================

    public function test_filtrare_inventar_c32_si_protectie_formula_injection_csv(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);

        $idAmp = DB::table('amplasare')->insertGetId([
            'hala' => 'Hala PHPUnit',
            'rotomat' => '99',
            'raft' => '18',
        ]);

        $idArt = DB::table('articol')->insertGetId([
            'cod_articol' => 'PHPUNIT-SNZ-99',
            'denumire' => '=SUM(1,2) Senzor Test',
            'producator' => 'Prod Test',
            'categorie' => 'CatPHPUnit',
            'prag_minim' => 10,
            'arhivat' => 0,
        ]);

        $idStocUtil = DB::table('stoc_piesa')->insertGetId([
            'id_articol' => $idArt,
            'id_amplasare' => $idAmp,
            'stare' => 'utilizabila',
            'cantitate' => 3,
        ]);

        DB::table('stoc_piesa')->insert([
            'id_articol' => $idArt,
            'id_amplasare' => $idAmp,
            'stare' => 'defecta',
            'cantitate' => 2,
        ]);

        DB::table('miscare_stoc')->insert([
            'id_stoc' => $idStocUtil,
            'id_utilizator' => $admin->id_utilizator,
            'id_interventie' => null,
            'tip' => 'receptie',
            'variatie_cantitate' => 3,
            'motiv' => '+CMD|Test',
            'inregistrata_la' => now()->format('Y-m-d H:i:s'),
        ]);

        $resp = $this->autentificatCa($admin)->getJson(
            '/centru-admin/inventar-date?categorie=CatPHPUnit&hala=Hala+PHPUnit&rotomat=99&sub_prag=1'
        );

        $resp->assertStatus(200)
            ->assertJsonPath('succes', true)
            ->assertJsonPath('sumar.articole_potrivite', 1)
            ->assertJsonPath('sumar.unitati_utilizabile', 3)
            ->assertJsonPath('sumar.unitati_defecte', 2)
            ->assertJsonCount(1, 'stoc_neutilizabil');

        // Export CSV cu BOM UTF-8 și neutralizare formule Excel (=, +)
        $csvResp = $this->autentificatCa($admin)->get(
            '/centru-admin/inventar-export?categorie=CatPHPUnit&hala=Hala+PHPUnit&sectiune=complet&delimitator=;'
        );
        $csvResp->assertStatus(200);
        $continut = $csvResp->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $continut);
        $this->assertStringContainsString("'=SUM(1,2) Senzor Test", $continut);
        $this->assertStringContainsString("'+CMD|Test", $continut);
    }

    // =========================================================================
    // 4. Tab 3: Validare & Salvare atomică prag minim (C-08)
    // =========================================================================

    public function test_praguri_minime_c08_validare_si_salvare_atomica(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);

        $idArt = DB::table('articol')->insertGetId([
            'cod_articol' => 'PHPUNIT-PRAG-01',
            'denumire' => 'Releu Prag Test',
            'producator' => 'Prod Test',
            'categorie' => 'ReleeTest',
            'prag_minim' => 5,
            'arhivat' => 0,
        ]);

        // Prag negativ -> 422
        $this->autentificatCa($admin)->postJson('/centru-admin/praguri-salveaza', [
            'praguri' => [['id_articol' => $idArt, 'prag_minim' => -3]],
        ])->assertStatus(422);

        // Articol inexistent -> 422
        $this->autentificatCa($admin)->postJson('/centru-admin/praguri-salveaza', [
            'praguri' => [['id_articol' => 9999999, 'prag_minim' => 10]],
        ])->assertStatus(422);

        // Salvare validă -> 200 și actualizare efectivă în DB
        $this->autentificatCa($admin)->postJson('/centru-admin/praguri-salveaza', [
            'praguri' => [['id_articol' => $idArt, 'prag_minim' => 17]],
        ])->assertStatus(200)->assertJsonPath('succes', true);

        $this->assertDatabaseHas('articol', [
            'id_articol' => $idArt,
            'prag_minim' => 17,
        ]);
    }

    // =========================================================================
    // 5. Tab 4: Calcul timp „în așteptare” (C-24) & filtrare operator
    // =========================================================================

    public function test_mentenanta_calculeaza_timp_asteptare_c24_si_filtreaza_dupa_operator(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);
        $operator = $this->creeazaUtilizator('operator_cnc', 'Producție');
        $mecanic = $this->creeazaUtilizator('mecanic', 'Mentenanță');

        $idEq = DB::table('echipament')->insertGetId([
            'cod' => 'PHPUNIT_MENT',
            'denumire' => 'Flexomat Test Ment',
            'hala' => 'Hala Ment',
            'prioritate' => 2,
            'pozitie_x' => 30.00,
            'pozitie_y' => 40.00,
        ]);

        $t0 = now()->subMinutes(120);
        $idSes = DB::table('sesizare')->insertGetId([
            'id_echipament' => $idEq,
            'id_operator' => $operator->id_utilizator,
            'descriere_problema' => 'PHPUNIT eroare senzor',
            'raportata_la' => $t0->format('Y-m-d H:i:s'),
        ]);

        $idInt = DB::table('interventie')->insertGetId([
            'id_sesizare' => $idSes,
            'id_mecanic' => $mecanic->id_utilizator,
            'stare' => 'finalizata',
            'preluata_la' => $t0->copy()->addMinutes(10)->format('Y-m-d H:i:s'),
            'finalizata_la' => $t0->copy()->addMinutes(100)->format('Y-m-d H:i:s'), // MTTR brut = 90 min (5400s)
            'constatari' => 'Senzor defect',
            'lucrari' => 'Înlocuit senzor',
        ]);

        // Interval exact de 30 minute (1800s) petrecut în starea „in_asteptare”
        DB::table('istoric_interventie')->insert([
            [
                'id_interventie' => $idInt,
                'id_autor' => $mecanic->id_utilizator,
                'tip_eveniment' => 'schimbare_stare',
                'inregistrat_la' => $t0->copy()->addMinutes(20)->format('Y-m-d H:i:s'),
                'stare_veche' => 'in_lucru',
                'stare_noua' => 'in_asteptare',
                'observatii' => 'Aștept piesa',
            ],
            [
                'id_interventie' => $idInt,
                'id_autor' => $mecanic->id_utilizator,
                'tip_eveniment' => 'schimbare_stare',
                'inregistrat_la' => $t0->copy()->addMinutes(50)->format('Y-m-d H:i:s'),
                'stare_veche' => 'in_asteptare',
                'stare_noua' => 'in_lucru',
                'observatii' => 'Reluat lucru',
            ],
        ]);

        $resp = $this->autentificatCa($admin)->getJson(
            '/centru-admin/mentenanta-date?id_operator=' . $operator->id_utilizator
        );

        $resp->assertStatus(200)->assertJsonPath('succes', true);

        $gasit = collect($resp->json('rapoarte_opriri'))
            ->first(fn ($r) => (int) $r['id_sesizare'] === (int) $idSes);

        $this->assertNotNull($gasit);
        $this->assertSame(1800, (int) $gasit['timp_asteptare_sec']);
        $this->assertSame(5400, (int) $gasit['mttr_brut_sec']);
        $this->assertSame(3600, (int) $gasit['mttr_net_sec']);
    }

    // =========================================================================
    // 6. Tab 5: Verificator automat de integritate DB (RNF-005)
    // =========================================================================

    public function test_verificator_integritate_detecteaza_discrepanta_stoc_rnf005(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);

        $idAmp = DB::table('amplasare')->insertGetId([
            'hala' => 'Hala Audit',
            'rotomat' => '5',
            'raft' => '2',
        ]);
        $idArt = DB::table('articol')->insertGetId([
            'cod_articol' => 'PHPUNIT-DISC-01',
            'denumire' => 'Piesă Discrepanță',
            'producator' => 'Prod',
            'categorie' => 'AuditTest',
            'prag_minim' => 2,
            'arhivat' => 0,
        ]);
        $idStoc = DB::table('stoc_piesa')->insertGetId([
            'id_articol' => $idArt,
            'id_amplasare' => $idAmp,
            'stare' => 'utilizabila',
            'cantitate' => 10, // Stoc DB = 10
        ]);
        DB::table('miscare_stoc')->insert([
            'id_stoc' => $idStoc,
            'id_utilizator' => $admin->id_utilizator,
            'id_interventie' => null,
            'tip' => 'receptie',
            'variatie_cantitate' => 7, // Suma mișcărilor = 7 -> diferență +3
            'motiv' => 'Test reconciliere',
            'inregistrata_la' => now()->format('Y-m-d H:i:s'),
        ]);

        $resp = $this->autentificatCa($admin)->getJson('/centru-admin/audit-date');
        $resp->assertStatus(200)->assertJsonPath('succes', true);

        $discrepante = collect($resp->json('integritate.reconciliere_stoc'));
        $gasita = $discrepante->first(fn ($d) => (int) $d['id_stoc'] === (int) $idStoc);

        $this->assertNotNull($gasita, 'Verificatorul de integritate trebuie să detecteze discrepanța de stoc.');
        $this->assertSame(10, (int) $gasita['stoc_curent']);
        $this->assertSame(7, (int) $gasita['suma_miscari']);
        $this->assertSame(3, (int) $gasita['diferenta']);
    }

    // =========================================================================
    // 7. Tab 6: Export Configurabil — Whitelist coloane & Formate CSV/JSON/Print
    // =========================================================================

    public function test_export_configurabil_valideaza_strict_whitelist_si_exporta_toate_formatele(): void
    {
        $admin = $this->creeazaUtilizator('administrator_general', null);

        // 1. Coloană sensibilă (parola_hash) -> respinsă cu 422
        $this->autentificatCa($admin)
            ->getJson('/centru-admin/export-previzualizare?set=utilizatori&coloane=nume_complet,parola_hash')
            ->assertStatus(422);

        // 2. Tentativă SQL injection în coloane -> respinsă cu 422
        $this->autentificatCa($admin)
            ->getJson('/centru-admin/export-previzualizare?set=utilizatori&coloane=id_utilizator,1;DROP+TABLE+utilizator')
            ->assertStatus(422);

        // 3. Coloană de sortare în afara whitelist-ului -> respinsă cu 422
        $this->autentificatCa($admin)
            ->getJson('/centru-admin/export-previzualizare?set=utilizatori&coloane=nume_complet,email&sort_by=parola_hash')
            ->assertStatus(422);

        // 4. Previzualizare validă -> returnează strict doar coloanele cerute
        $preview = $this->autentificatCa($admin)
            ->getJson('/centru-admin/export-previzualizare?set=utilizatori&coloane=nume_complet,email,rol&sort_by=nume_complet&sort_dir=asc');

        $preview->assertStatus(200)
            ->assertJsonPath('succes', true)
            ->assertJsonCount(3, 'coloane');

        $primRand = $preview->json('randuri.0');
        $this->assertSame(['nume_complet', 'email', 'rol'], array_keys($primRand));
        $this->assertArrayNotHasKey('parola_hash', $primRand);

        // 5. Export CSV (delimitator ',')
        $csv = $this->autentificatCa($admin)
            ->get('/centru-admin/export-descarca?set=utilizatori&coloane=nume_complet,email&format=csv&delimitator=,');
        $csv->assertStatus(200);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv->streamedContent());

        // 6. Export JSON formatat
        $json = $this->autentificatCa($admin)
            ->get('/centru-admin/export-descarca?set=utilizatori&coloane=nume_complet,email&format=json');
        $json->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');
        $decodat = json_decode($json->getContent(), true);
        $this->assertSame('utilizatori', $decodat['set_date']);

        // 7. Export Print / PDF (raport-print.blade.php)
        $print = $this->autentificatCa($admin)
            ->get('/centru-admin/export-descarca?set=utilizatori&coloane=nume_complet,email&format=print');
        $print->assertStatus(200)
            ->assertSee('Tipărește / Salvează PDF')
            ->assertSee('Utilizatori și roluri');
    }

    // =========================================================================
    // Helperi pentru teste
    // =========================================================================

    private function autentificatCa(User $user): self
    {
        return $this->actingAs($user)->withSession([
            'ultima_activitate' => time(),
            'amprenta_parola' => VerificaAutentificarea::amprentaParolei((string) $user->parola_hash),
        ]);
    }

    private function creeazaUtilizator(string $denumireRol, ?string $departament): User
    {
        $idRol = DB::table('rol')->where('denumire', $denumireRol)->value('id_rol');
        if ($idRol === null) {
            $idRol = DB::table('rol')->insertGetId(['denumire' => $denumireRol]);
        }

        $unic = bin2hex(random_bytes(4));

        return User::create([
            'id_rol' => $idRol,
            'nume_complet' => 'Test ' . $denumireRol . ' ' . $unic,
            'email' => "phpunit.{$denumireRol}.{$unic}@mesh.test",
            'parola_hash' => password_hash('TestParola123', PASSWORD_DEFAULT),
            'departament' => $departament,
            'activ' => 1,
        ]);
    }

    /**
     * Schema minimală fidelă gestiune_cnc.sql, creată EXCLUSIV pe SQLite :memory:.
     */
    private function creeazaSchemaInMemorie(): void
    {
        Schema::create('rol', function (Blueprint $t) {
            $t->increments('id_rol');
            $t->string('denumire', 60)->unique();
        });

        Schema::create('utilizator', function (Blueprint $t) {
            $t->increments('id_utilizator');
            $t->unsignedInteger('id_rol');
            $t->string('nume_complet', 120);
            $t->string('email', 254)->unique();
            $t->string('parola_hash', 255);
            $t->string('departament', 100)->nullable();
            $t->boolean('activ')->default(true);
        });

        Schema::create('cerere_cont', function (Blueprint $t) {
            $t->increments('id_cerere');
            $t->string('nume_complet', 120);
            $t->string('email', 254);
            $t->string('parola_hash', 255);
            $t->string('stare', 30)->default('in_asteptare');
            $t->dateTime('creata_la')->useCurrent();
            $t->dateTime('procesata_la')->nullable();
            $t->unsignedInteger('procesata_de')->nullable();
        });

        Schema::create('resetare_parola', function (Blueprint $t) {
            $t->increments('id_resetare');
            $t->unsignedInteger('id_utilizator');
            $t->string('stare', 30)->default('solicitata');
            $t->string('cod_hash', 64)->nullable();
            $t->dateTime('solicitata_la')->useCurrent();
            $t->dateTime('expira_la')->nullable();
            $t->dateTime('procesata_la')->nullable();
            $t->unsignedInteger('procesata_de')->nullable();
            $t->dateTime('folosita_la')->nullable();
        });

        Schema::create('incercare_acces', function (Blueprint $t) {
            $t->bigIncrements('id_incercare');
            $t->string('tip', 30);
            $t->string('email', 254)->nullable();
            $t->string('adresa_ip', 45);
            $t->boolean('reusita')->default(false);
            $t->dateTime('moment')->useCurrent();
        });

        Schema::create('amplasare', function (Blueprint $t) {
            $t->increments('id_amplasare');
            $t->string('hala', 100);
            $t->string('rotomat', 30);
            $t->string('raft', 30);
        });

        Schema::create('articol', function (Blueprint $t) {
            $t->increments('id_articol');
            $t->string('cod_articol', 60)->unique();
            $t->string('denumire', 150);
            $t->string('producator', 120);
            $t->string('categorie', 100);
            $t->unsignedInteger('prag_minim')->default(0);
            $t->boolean('arhivat')->default(false);
        });

        Schema::create('stoc_piesa', function (Blueprint $t) {
            $t->increments('id_stoc');
            $t->unsignedInteger('id_articol');
            $t->unsignedInteger('id_amplasare');
            $t->string('stare', 30);
            $t->unsignedInteger('cantitate')->default(0);
        });

        Schema::create('echipament', function (Blueprint $t) {
            $t->increments('id_echipament');
            $t->string('cod', 30)->nullable()->unique();
            $t->string('denumire', 120);
            $t->string('hala', 100);
            $t->unsignedTinyInteger('prioritate');
            $t->decimal('pozitie_x', 5, 2)->nullable();
            $t->decimal('pozitie_y', 5, 2)->nullable();
            $t->boolean('scos_din_functiune')->default(false);
            $t->dateTime('scos_la')->nullable();
            $t->string('motiv_scoatere', 255)->nullable();
        });

        Schema::create('sesizare', function (Blueprint $t) {
            $t->increments('id_sesizare');
            $t->unsignedInteger('id_echipament');
            $t->unsignedInteger('id_operator');
            $t->text('descriere_problema');
            $t->dateTime('raportata_la')->useCurrent();
        });

        Schema::create('interventie', function (Blueprint $t) {
            $t->increments('id_interventie');
            $t->unsignedInteger('id_sesizare')->unique();
            $t->unsignedInteger('id_mecanic');
            $t->string('stare', 30)->default('in_lucru');
            $t->dateTime('preluata_la')->useCurrent();
            $t->dateTime('finalizata_la')->nullable();
            $t->text('constatari')->nullable();
            $t->text('lucrari')->nullable();
        });

        Schema::create('istoric_interventie', function (Blueprint $t) {
            $t->increments('id_eveniment');
            $t->unsignedInteger('id_interventie');
            $t->unsignedInteger('id_autor');
            $t->string('tip_eveniment', 30);
            $t->dateTime('inregistrat_la')->useCurrent();
            $t->string('stare_veche', 30)->nullable();
            $t->string('stare_noua', 30)->nullable();
            $t->unsignedInteger('id_mecanic_vechi')->nullable();
            $t->unsignedInteger('id_mecanic_nou')->nullable();
            $t->text('observatii')->nullable();
        });

        Schema::create('miscare_stoc', function (Blueprint $t) {
            $t->increments('id_miscare');
            $t->unsignedInteger('id_stoc');
            $t->unsignedInteger('id_utilizator');
            $t->unsignedInteger('id_interventie')->nullable();
            $t->string('tip', 30);
            $t->integer('variatie_cantitate');
            $t->string('motiv', 255);
            $t->dateTime('inregistrata_la')->useCurrent();
        });

        Schema::create('oprire', function (Blueprint $t) {
            $t->increments('id_oprire');
            $t->unsignedInteger('id_sesizare');
            $t->dateTime('oprita_la');
            $t->dateTime('reluata_la')->nullable();
            $t->boolean('executa_comanda_inainte')->default(false);
            $t->boolean('necesita_reparatie')->nullable();
        });
    }
}
