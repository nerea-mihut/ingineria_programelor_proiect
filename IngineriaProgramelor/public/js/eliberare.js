"use strict";

const pagina = document.body.dataset;
const rute = {
    date: pagina.date,
    trimite: pagina.trimite,
    login: pagina.login,
    deconectare: pagina.deconectare,
};
const token = document.querySelector('meta[name="csrf-token"]').content;

const stare = { interventii: [], piese: [], aleasa: null };

const selInterventie = document.getElementById("interventie");
const detaliiInterventie = document.getElementById("detalii-interventie");
const faraInterventii = document.getElementById("fara-interventii");
const cautare = document.getElementById("cautare");
const corpPiese = document.getElementById("corp-piese");
const golPiese = document.getElementById("gol-piese");
const formEliberare = document.getElementById("form-eliberare");
const piesaAleasa = document.getElementById("piesa-aleasa");
const mesaj = document.getElementById("mesaj");
const btnTrimite = document.getElementById("btn-trimite");
const corpRecente = document.getElementById("corp-recente");
const golRecente = document.getElementById("gol-recente");

function el(eticheta, optiuni = {}, ...copii) {
    const element = document.createElement(eticheta);

    Object.entries(optiuni).forEach(([cheie, valoare]) => {
        if (cheie === "clasa") {
            element.className = valoare;
        } else if (cheie === "text") {
            element.textContent = valoare;
        } else if (cheie.startsWith("on")) {
            element.addEventListener(cheie.slice(2), valoare);
        } else if (valoare !== null && valoare !== undefined && valoare !== false) {
            element.setAttribute(cheie, valoare === true ? "" : valoare);
        }
    });

    copii.flat().forEach((copil) => {
        if (copil !== null && copil !== undefined) {
            element.append(copil);
        }
    });

    return element;
}

async function cere(url, corp) {
    const optiuni = {
        method: corp ? "POST" : "GET",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
        credentials: "same-origin",
        cache: "no-store",
    };

    if (corp) {
        optiuni.headers["Content-Type"] = "application/json";
        optiuni.body = JSON.stringify(corp);
    }

    const raspuns = await fetch(url, optiuni);

    if (raspuns.redirected || raspuns.status === 401 || raspuns.status === 419) {
        window.location.href = rute.login;
        throw new Error("Sesiunea a expirat.");
    }

    let date = {};

    try {
        date = await raspuns.json();
    } catch (eroare) {
        date = {};
    }

    if (!raspuns.ok || date.succes === false) {
        throw new Error(date.mesaj || "Operația nu a reușit.");
    }

    return date;
}

function arataMesaj(text, tip) {
    mesaj.textContent = text;
    mesaj.className = "msg " + tip;
    mesaj.hidden = false;
}

function ascundeMesaj() {
    mesaj.hidden = true;
}

function etichetaStare(valoare) {
    return valoare === "in_asteptare" ? "în așteptare" : "în lucru";
}

function deseneazaInterventii() {
    const anterioara = selInterventie.value;

    selInterventie.replaceChildren(
        ...stare.interventii.map((i) =>
            el("option", { value: i.id, text: i.echipament + " · " + i.hala + " (intervenția #" + i.id + ")" })
        )
    );

    const are = stare.interventii.length > 0;

    selInterventie.hidden = !are;
    faraInterventii.hidden = are;
    btnTrimite.disabled = !are;

    if (are && stare.interventii.some((i) => String(i.id) === anterioara)) {
        selInterventie.value = anterioara;
    }

    arataDetalii();
}

function arataDetalii() {
    const interventie = stare.interventii.find((i) => String(i.id) === selInterventie.value);

    if (!interventie) {
        detaliiInterventie.hidden = true;
        return;
    }

    detaliiInterventie.replaceChildren(
        el("strong", { text: "Problemă raportată: " }),
        document.createTextNode(interventie.problema + " "),
        el("span", { clasa: "mic", text: "(" + etichetaStare(interventie.stare) + ")" })
    );
    detaliiInterventie.hidden = false;
}

function deseneazaPiese() {
    const text = cautare.value.trim().toLowerCase();

    const potrivite = stare.piese.filter(
        (p) => text === "" || p.cod.toLowerCase().includes(text) || p.denumire.toLowerCase().includes(text)
    );

    corpPiese.replaceChildren(
        ...potrivite.map((p) =>
            el(
                "tr",
                { clasa: stare.aleasa && stare.aleasa.id_stoc === p.id_stoc ? "aleasa" : "" },
                el("td", { clasa: "cod", text: p.cod }),
                el("td", { text: p.denumire }),
                el("td", { text: p.hala + " · " + p.rotomat + " / " + p.raft }),
                el("td", { clasa: "nr", text: p.cantitate }),
                el("td", { clasa: "actiuni" },
                    el("button", { type: "button", clasa: "btn btn-primar", text: "Alege", onclick: () => alegePiesa(p) })
                )
            )
        )
    );

    golPiese.hidden = potrivite.length > 0;
}

function alegePiesa(piesa) {
    stare.aleasa = piesa;

    piesaAleasa.replaceChildren(
        el("strong", { text: piesa.cod + " · " + piesa.denumire }),
        document.createTextNode(
            " — " + piesa.hala + " · " + piesa.rotomat + " / " + piesa.raft + " · disponibil " + piesa.cantitate + " buc."
        )
    );

    formEliberare.elements.cantitate.max = piesa.cantitate;
    formEliberare.elements.cantitate.focus();
    ascundeMesaj();
    deseneazaPiese();
}

function deseneazaRecente(recente) {
    corpRecente.replaceChildren(
        ...recente.map((r) =>
            el(
                "tr",
                {},
                el("td", { text: String(r.moment).slice(0, 16).replace("T", " ") }),
                el("td", { text: r.cod + " · " + r.denumire }),
                el("td", { clasa: "nr", text: r.cantitate }),
                el("td", { text: r.echipament ? r.echipament + " (#" + r.interventie + ")" : "—" }),
                el("td", { text: r.motiv })
            )
        )
    );

    golRecente.hidden = recente.length > 0;
}

async function incarca() {
    const raspuns = await cere(rute.date);

    stare.interventii = raspuns.interventii;
    stare.piese = raspuns.piese;

    if (stare.aleasa) {
        stare.aleasa = stare.piese.find((p) => p.id_stoc === stare.aleasa.id_stoc) ?? null;

        if (!stare.aleasa) {
            piesaAleasa.textContent = "Nu ai ales încă o piesă.";
        }
    }

    deseneazaInterventii();
    deseneazaPiese();
    deseneazaRecente(raspuns.recente);
}

selInterventie.addEventListener("change", arataDetalii);
cautare.addEventListener("input", deseneazaPiese);

formEliberare.addEventListener("submit", async (eveniment) => {
    eveniment.preventDefault();
    ascundeMesaj();

    const campuri = formEliberare.elements;
    const cantitate = Number(campuri.cantitate.value);
    const observatii = campuri.observatii.value.trim();

    if (!selInterventie.value) {
        arataMesaj("Alege echipamentul la care lucrezi.", "eroare");
        return;
    }

    if (!stare.aleasa) {
        arataMesaj("Alege piesa din listă.", "eroare");
        return;
    }

    if (!Number.isInteger(cantitate) || cantitate < 1) {
        arataMesaj("Introdu numărul de piese (minim 1).", "eroare");
        return;
    }

    if (cantitate > stare.aleasa.cantitate) {
        arataMesaj("Poți elibera cel mult " + stare.aleasa.cantitate + " buc. din această poziție.", "eroare");
        return;
    }

    if (observatii === "") {
        arataMesaj("Scrie pe scurt ce problemă a fost sau ce ai făcut.", "eroare");
        return;
    }

    btnTrimite.disabled = true;

    try {
        const raspuns = await cere(rute.trimite, {
            id_interventie: Number(selInterventie.value),
            id_stoc: stare.aleasa.id_stoc,
            cantitate,
            observatii,
        });

        campuri.cantitate.value = "";
        campuri.observatii.value = "";
        await incarca();
        arataMesaj(raspuns.mesaj, "ok");
    } catch (eroare) {
        arataMesaj(eroare.message, "eroare");
    } finally {
        btnTrimite.disabled = stare.interventii.length === 0;
    }
});

document.getElementById("btn-deconectare").addEventListener("click", async () => {
    try {
        await cere(rute.deconectare, {});
    } catch (eroare) {
        // Trimitem utilizatorul la autentificare chiar daca cererea esueaza.
    }

    window.location.href = rute.login;
});

incarca().catch((eroare) => {
    arataMesaj(eroare.message, "eroare");
});
