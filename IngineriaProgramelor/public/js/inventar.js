"use strict";

// Inventar de piese (administratorul de departament Mentenanta).
// Datele vin de la server; aici se afiseaza tabelul si se trimit operatiile.
const pagina = document.body.dataset;
const token = document.querySelector('meta[name="csrf-token"]').content;

const rute = {
    date: pagina.date,
    adauga: pagina.adauga,
    actualizeaza: pagina.actualizeaza,
    arhiveaza: pagina.arhiveaza,
    stoc: pagina.stoc,
    login: pagina.login,
    deconectare: pagina.deconectare,
};

const ETICHETE_STARE = {
    utilizabila: "Utilizabilă",
    defecta: "Defectă",
    de_verificat: "De verificat",
};

const ETICHETE_PLURAL = {
    utilizabila: "Utilizabile",
    defecta: "Defecte",
    de_verificat: "De verificat",
};

const stare = {
    articole: [],
    stari: ["utilizabila", "defecta"],
    filtru: "",
    arhivate: false,
};
let articolCurent = null;
let modEditare = false;
let timerAnunt = null;

const corpTabel = document.getElementById("corp-tabel");
const mesajGol = document.getElementById("mesaj-gol");
const sumar = document.getElementById("sumar");
const cautare = document.getElementById("cautare");
const bifaArhivate = document.getElementById("arata-arhivate");
const anunt = document.getElementById("anunt");

const dlgArticol = document.getElementById("dlg-articol");
const formArticol = document.getElementById("form-articol");
const mesajArticol = document.getElementById("mesaj-articol");
const btnArhiveaza = document.getElementById("btn-arhiveaza");
const blocInitial = document.getElementById("bloc-initial");
const cantitatiInitiale = document.getElementById("cantitati-initiale");

const dlgStoc = document.getElementById("dlg-stoc");
const formStoc = document.getElementById("form-stoc");
const mesajStoc = document.getElementById("mesaj-stoc");
const corpPozitii = document.getElementById("corp-pozitii");
const golPozitii = document.getElementById("gol-pozitii");
const blocNou = document.getElementById("bloc-nou");
const indiciuMotiv = document.getElementById("indiciu-motiv");

// ----- Ajutatoare -----

function el(eticheta, optiuni = {}, ...copii) {
    const element = document.createElement(eticheta);

    Object.entries(optiuni).forEach(([cheie, valoare]) => {
        if (cheie === "clasa") {
            element.className = valoare;
        } else if (cheie === "text") {
            element.textContent = valoare;
        } else if (cheie.startsWith("on")) {
            element.addEventListener(cheie.slice(2), valoare);
        } else if (
            valoare !== null &&
            valoare !== undefined &&
            valoare !== false
        ) {
            element.setAttribute(cheie, valoare === true ? "" : valoare);
        }
    });

    copii.flat().forEach((copil) => {
        if (copil !== null && copil !== undefined) {
            element.append(
                copil.nodeType ? copil : document.createTextNode(String(copil)),
            );
        }
    });

    return element;
}

function normalizeaza(text) {
    return String(text)
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase();
}

function etichetaStare(valoare) {
    return ETICHETE_STARE[valoare] ?? String(valoare).replace(/_/g, " ");
}

function etichetaPlural(valoare) {
    return ETICHETE_PLURAL[valoare] ?? etichetaStare(valoare);
}

function anunta(mesaj, eroare = false) {
    anunt.textContent = mesaj;
    anunt.className = "anunt vizibil" + (eroare ? " eroare" : "");
    clearTimeout(timerAnunt);
    timerAnunt = setTimeout(() => anunt.classList.remove("vizibil"), 4000);
}

function mesajForm(zona, text, tip) {
    zona.textContent = text;
    zona.className = "mesaj-form " + tip;
    zona.hidden = false;
}

function ascundeMesaj(zona) {
    zona.hidden = true;
    zona.textContent = "";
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

    if (
        raspuns.redirected ||
        raspuns.status === 401 ||
        raspuns.status === 419
    ) {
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

function blocheaza(formular, blocat) {
    formular.querySelectorAll('button[type="submit"]').forEach((buton) => {
        buton.disabled = blocat;
    });
}

// Completeaza lista "Stare" din fereastra de stoc si campurile de cantitati
// din fereastra de adaugare, pe baza starilor permise de baza de date.
function populeazaStari() {
    const selector = formStoc.elements.stare;
    const ales = selector.value;

    selector.replaceChildren(
        ...stare.stari.map((valoare) =>
            el("option", {
                value: valoare,
                text: etichetaStare(valoare),
                selected: valoare === "utilizabila",
            }),
        ),
    );

    if (ales && stare.stari.includes(ales)) {
        selector.value = ales;
    }

    if (cantitatiInitiale.children.length !== stare.stari.length) {
        cantitatiInitiale.replaceChildren(
            ...stare.stari.map((valoare) =>
                el(
                    "label",
                    { clasa: "camp" },
                    etichetaPlural(valoare),
                    el("input", {
                        name: "cant_" + valoare,
                        type: "number",
                        min: "0",
                        step: "1",
                        placeholder: "0",
                    }),
                ),
            ),
        );
    }
}

// Sugestii pentru campul "Hala": halele deja folosite in baza de date.
function populeazaHale(hale) {
    document
        .getElementById("lista-hale")
        .replaceChildren(...hale.map((hala) => el("option", { value: hala })));
}

// ----- Tabel -----

async function incarca() {
    const raspuns = await cere(rute.date);
    stare.articole = raspuns.articole;

    if (Array.isArray(raspuns.stari) && raspuns.stari.length > 0) {
        stare.stari = raspuns.stari;
    }

    populeazaStari();
    populeazaHale(Array.isArray(raspuns.hale) ? raspuns.hale : []);
    deseneaza();
    populeazaCategorii();
}

function seIncadreaza(articol) {
    if (articol.arhivat && !stare.arhivate) {
        return false;
    }

    if (stare.filtru === "") {
        return true;
    }

    const cautat = normalizeaza(stare.filtru);

    return (
        normalizeaza(articol.cod).includes(cautat) ||
        normalizeaza(articol.denumire).includes(cautat)
    );
}

function etichetaPiesa(articol) {
    if (articol.arhivat) {
        return el("span", { clasa: "eticheta arhivat", text: "Arhivată" });
    }

    if (articol.utilizabil <= articol.prag_minim) {
        return el("span", { clasa: "eticheta scazut", text: "Stoc scăzut" });
    }

    return el("span", { clasa: "eticheta ok", text: "În regulă" });
}

// Locurile in care exista piese, de exemplu "Hala 2 · 2 / 7".
function amplasare(articol) {
    const locuri = [
        ...new Set(
            articol.pozitii
                .filter((p) => p.cantitate > 0)
                .map((p) => p.hala + " · " + p.rotomat + " / " + p.raft),
        ),
    ];

    return locuri.length > 0 ? locuri.join(", ") : "—";
}

function randArticol(articol) {
    return el(
        "tr",
        { clasa: articol.arhivat ? "arhivat" : "" },
        el("td", { clasa: "cod", text: articol.cod }),
        el("td", { text: articol.denumire }),
        el("td", { text: articol.producator }),
        el("td", { text: articol.categorie }),
        el("td", { text: amplasare(articol) }),
        el("td", { clasa: "nr", text: articol.utilizabil }),
        el("td", { clasa: "nr", text: articol.defect }),
        el("td", { clasa: "nr", text: articol.de_verificat }),
        el("td", { clasa: "nr", text: articol.total }),
        el("td", { clasa: "nr", text: articol.prag_minim }),
        el("td", {}, etichetaPiesa(articol)),
        el(
            "td",
            { clasa: "actiuni" },
            el("button", {
                type: "button",
                clasa: "btn btn-mic",
                text: "Stoc",
                onclick: () => deschideStoc(articol.id),
            }),
            el("button", {
                type: "button",
                clasa: "btn btn-mic",
                text: "Editează",
                onclick: () => deschideEditare(articol.id),
            }),
        ),
    );
}

function deseneaza() {
    const vizibile = stare.articole.filter(seIncadreaza);
    const scazute = vizibile.filter(
        (a) => !a.arhivat && a.utilizabil <= a.prag_minim,
    ).length;

    corpTabel.replaceChildren(...vizibile.map(randArticol));

    if (vizibile.length === 0) {
        mesajGol.textContent =
            stare.articole.length === 0
                ? "Nu există piese în inventar. Adaugă prima piesă."
                : "Nicio piesă nu corespunde căutării.";
        mesajGol.hidden = false;
    } else {
        mesajGol.hidden = true;
    }

    sumar.textContent =
        vizibile.length +
        (vizibile.length === 1 ? " piesă" : " piese") +
        " · " +
        scazute +
        " cu stoc scăzut";
}

function populeazaCategorii() {
    const categorii = [
        ...new Set(stare.articole.map((a) => a.categorie)),
    ].sort();
    document
        .getElementById("lista-categorii")
        .replaceChildren(...categorii.map((c) => el("option", { value: c })));
}

// ----- Adaugare / editare -----

function articolDupaId(id) {
    return stare.articole.find((a) => a.id === id) ?? null;
}

function deschideAdaugare() {
    modEditare = false;
    articolCurent = null;
    formArticol.reset();
    formArticol.elements.cod.readOnly = false;
    document.getElementById("titlu-articol").textContent = "Adaugă piesă";
    blocInitial.hidden = false;
    btnArhiveaza.hidden = true;
    ascundeMesaj(mesajArticol);
    dlgArticol.showModal();
    formArticol.elements.cod.focus();
}

function deschideEditare(id) {
    const articol = articolDupaId(id);

    if (!articol) {
        return;
    }

    modEditare = true;
    articolCurent = articol;
    formArticol.reset();

    const campuri = formArticol.elements;
    campuri.cod.value = articol.cod;
    campuri.cod.readOnly = true;
    campuri.denumire.value = articol.denumire;
    campuri.producator.value = articol.producator;
    campuri.categorie.value = articol.categorie;
    campuri.prag_minim.value = articol.prag_minim;

    document.getElementById("titlu-articol").textContent = "Editează piesa";
    blocInitial.hidden = true;
    btnArhiveaza.hidden = false;
    btnArhiveaza.textContent = articol.arhivat ? "Restaurează" : "Arhivează";
    ascundeMesaj(mesajArticol);
    dlgArticol.showModal();
    campuri.denumire.focus();
}

// Cantitatile din stocul initial, pe stari: { utilizabila: 8, defecta: 2, ... }
function stocInitial() {
    return Object.fromEntries(
        stare.stari.map((valoare) => [
            valoare,
            Number(formArticol.elements["cant_" + valoare].value || 0),
        ]),
    );
}

formArticol.addEventListener("submit", async (eveniment) => {
    eveniment.preventDefault();

    const campuri = formArticol.elements;
    const baza = {
        denumire: campuri.denumire.value,
        producator: campuri.producator.value,
        categorie: campuri.categorie.value,
        prag_minim: Number(campuri.prag_minim.value),
    };

    ascundeMesaj(mesajArticol);
    blocheaza(formArticol, true);

    try {
        if (modEditare) {
            await cere(rute.actualizeaza, {
                ...baza,
                id_articol: articolCurent.id,
            });
        } else {
            await cere(rute.adauga, {
                ...baza,
                cod: campuri.cod.value,
                hala: campuri.hala.value,
                rotomat: campuri.rotomat.value,
                raft: campuri.raft.value,
                stoc_initial: stocInitial(),
            });
        }

        dlgArticol.close();
        await incarca();
        anunta(
            modEditare ? "Piesa a fost actualizată." : "Piesa a fost adăugată.",
        );
    } catch (eroare) {
        mesajForm(mesajArticol, eroare.message, "eroare");
    } finally {
        blocheaza(formArticol, false);
    }
});

btnArhiveaza.addEventListener("click", async () => {
    if (!articolCurent) {
        return;
    }

    const arhivare = !articolCurent.arhivat;

    if (
        arhivare &&
        !window.confirm(
            "Arhivezi piesa " +
                articolCurent.cod +
                "? Istoricul rămâne păstrat.",
        )
    ) {
        return;
    }

    try {
        const raspuns = await cere(rute.arhiveaza, {
            id_articol: articolCurent.id,
            arhivat: arhivare,
        });
        dlgArticol.close();
        await incarca();
        anunta(raspuns.mesaj);
    } catch (eroare) {
        mesajForm(mesajArticol, eroare.message, "eroare");
    }
});

// ----- Stoc -----

function deschideStoc(id) {
    const articol = articolDupaId(id);

    if (!articol) {
        return;
    }

    articolCurent = articol;
    formStoc.reset();
    ascundeMesaj(mesajStoc);
    deseneazaStoc();
    dlgStoc.showModal();
    formStoc.elements.cantitate.focus();
}

function deseneazaStoc() {
    document.getElementById("titlu-stoc").textContent =
        "Stoc · " + articolCurent.cod + " · " + articolCurent.denumire;

    corpPozitii.replaceChildren(
        ...articolCurent.pozitii.map((pozitie) =>
            el(
                "tr",
                {},
                el("td", { text: pozitie.hala }),
                el("td", { text: pozitie.rotomat }),
                el("td", { text: pozitie.raft }),
                el("td", { text: etichetaStare(pozitie.stare) }),
                el("td", { clasa: "nr", text: pozitie.cantitate }),
            ),
        ),
    );

    golPozitii.hidden = articolCurent.pozitii.length > 0;
    actualizeazaOptiuni();
}

function actualizeazaOptiuni() {
    const operatie = formStoc.elements.operatie.value;
    const selector = formStoc.elements.pozitie;
    const anterior = selector.value;

    const optiuni = articolCurent.pozitii.map((pozitie) =>
        el("option", {
            value: pozitie.id_stoc,
            text:
                pozitie.hala +
                " · Rotomat " +
                pozitie.rotomat +
                " · Raft " +
                pozitie.raft +
                " · " +
                etichetaStare(pozitie.stare) +
                " (" +
                pozitie.cantitate +
                " buc.)",
        }),
    );

    if (operatie === "receptie") {
        optiuni.push(
            el("option", {
                value: "nou",
                text: "+ Poziție nouă (completezi hala, rotomatul, raftul și starea)",
            }),
        );
    }

    selector.replaceChildren(...optiuni);

    if ([...selector.options].some((optiune) => optiune.value === anterior)) {
        selector.value = anterior;
    }

    blocNou.hidden = selector.value !== "nou";
    indiciuMotiv.textContent =
        operatie === "receptie" ? "(opțional la recepție)" : "(obligatoriu)";
}

formStoc.elements.operatie.addEventListener("change", actualizeazaOptiuni);
formStoc.elements.pozitie.addEventListener("change", () => {
    blocNou.hidden = formStoc.elements.pozitie.value !== "nou";
});

formStoc.addEventListener("submit", async (eveniment) => {
    eveniment.preventDefault();

    const campuri = formStoc.elements;
    const pozitie = campuri.pozitie.value;

    ascundeMesaj(mesajStoc);
    blocheaza(formStoc, true);

    try {
        const raspuns = await cere(rute.stoc, {
            id_articol: articolCurent.id,
            id_stoc:
                pozitie === "nou" || pozitie === "" ? null : Number(pozitie),
            hala: campuri.hala.value,
            rotomat: campuri.rotomat.value,
            raft: campuri.raft.value,
            stare: campuri.stare.value,
            operatie: campuri.operatie.value,
            cantitate: Number(campuri.cantitate.value),
            motiv: campuri.motiv.value,
        });

        await incarca();
        articolCurent = articolDupaId(articolCurent.id);

        campuri.cantitate.value = "";
        campuri.motiv.value = "";
        campuri.rotomat.value = "";
        campuri.raft.value = "";

        deseneazaStoc();
        mesajForm(mesajStoc, raspuns.mesaj, "ok");
    } catch (eroare) {
        mesajForm(mesajStoc, eroare.message, "eroare");
    } finally {
        blocheaza(formStoc, false);
    }
});

// ----- Evenimente generale -----

document
    .getElementById("btn-adauga")
    .addEventListener("click", deschideAdaugare);

cautare.addEventListener("input", () => {
    stare.filtru = cautare.value.trim();
    deseneaza();
});

bifaArhivate.addEventListener("change", () => {
    stare.arhivate = bifaArhivate.checked;
    deseneaza();
});

document.querySelectorAll("[data-inchide]").forEach((buton) => {
    buton.addEventListener("click", () => buton.closest("dialog").close());
});

[dlgArticol, dlgStoc].forEach((dialog) => {
    dialog.addEventListener("click", (eveniment) => {
        if (eveniment.target === dialog) {
            dialog.close();
        }
    });
});

document
    .getElementById("btn-deconectare")
    .addEventListener("click", async () => {
        try {
            await cere(rute.deconectare, {});
        } catch (eroare) {
            // Chiar daca cererea esueaza, trimitem utilizatorul la autentificare.
        }

        window.location.href = rute.login;
    });

populeazaStari();

incarca().catch((eroare) => {
    mesajGol.textContent = eroare.message;
    mesajGol.hidden = false;
});
