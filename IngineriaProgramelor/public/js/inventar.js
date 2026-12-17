"use strict";

// Inventar de piese (administratorul de departament Mentenanta).
// Datele vin de la server; aici se afiseaza tabelul si se trimit operatiile.
const pagina = document.body.dataset;
const esteMecanic = pagina.esteMecanic === "1";
const token = document.querySelector('meta[name="csrf-token"]').content;

const rute = {
    date: pagina.date,
    adauga: pagina.adauga || "",
    actualizeaza: pagina.actualizeaza || "",
    arhiveaza: pagina.arhiveaza || "",
    stoc: pagina.stoc,
    istoric: pagina.istoric || "",
    istoriculMeu: pagina.istoriculMeu || "",
    raport: pagina.raport || "",
    login: pagina.login,
    deconectare: pagina.deconectare,
};
const poateAdministraPiese = !esteMecanic && Boolean(rute.adauga && rute.actualizeaza && rute.arhiveaza);
const poateIstoric = !esteMecanic && Boolean(rute.istoric);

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

const stare = { articole: [], stari: ["utilizabila", "defecta"], filtru: "", arhivate: false };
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
        } else if (valoare !== null && valoare !== undefined && valoare !== false) {
            element.setAttribute(cheie, valoare === true ? "" : valoare);
        }
    });

    copii.flat().forEach((copil) => {
        if (copil !== null && copil !== undefined) {
            element.append(copil.nodeType ? copil : document.createTextNode(String(copil)));
        }
    });

    return element;
}

function normalizeaza(text) {
    return String(text).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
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
            el("option", { value: valoare, text: etichetaStare(valoare), selected: valoare === "utilizabila" })
        )
    );

    if (ales && stare.stari.includes(ales)) {
        selector.value = ales;
    }

    if (cantitatiInitiale && cantitatiInitiale.children.length !== stare.stari.length) {
        cantitatiInitiale.replaceChildren(
            ...stare.stari.map((valoare) =>
                el(
                    "label",
                    { clasa: "camp" },
                    etichetaPlural(valoare),
                    el("input", { name: "cant_" + valoare, type: "number", min: "0", step: "1", placeholder: "0" })
                )
            )
        );
    }
}

// Sugestii pentru campul "Hala": halele deja folosite in baza de date.
function populeazaHale(hale) {
    document.getElementById("lista-hale").replaceChildren(...hale.map((hala) => el("option", { value: hala })));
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

    return normalizeaza(articol.cod).includes(cautat) || normalizeaza(articol.denumire).includes(cautat);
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
                .map((p) => p.hala + " · " + p.rotomat + " / " + p.raft)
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
            el("button", { type: "button", clasa: "btn btn-mic", text: "Stoc", onclick: () => deschideStoc(articol.id) }),
            poateAdministraPiese
                ? el("button", { type: "button", clasa: "btn btn-mic", text: "Editează", onclick: () => deschideEditare(articol.id) })
                : null
        )
    );
}

function deseneaza() {
    const vizibile = stare.articole.filter(seIncadreaza);
    const scazute = vizibile.filter((a) => !a.arhivat && a.utilizabil <= a.prag_minim).length;

    corpTabel.replaceChildren(...vizibile.map(randArticol));

    if (vizibile.length === 0) {
        mesajGol.textContent = stare.articole.length === 0
            ? (poateAdministraPiese ? "Nu există piese în inventar. Adaugă prima piesă." : "Nu există piese în inventar.")
            : "Nicio piesă nu corespunde căutării.";
        mesajGol.hidden = false;
    } else {
        mesajGol.hidden = true;
    }

    sumar.textContent = vizibile.length + (vizibile.length === 1 ? " piesă" : " piese") + " · " + scazute + " cu stoc scăzut";
}

function populeazaCategorii() {
    const listaCategorii = document.getElementById("lista-categorii");

    if (!listaCategorii) {
        return;
    }

    const categorii = [...new Set(stare.articole.map((a) => a.categorie))].sort();
    listaCategorii.replaceChildren(...categorii.map((c) => el("option", { value: c })));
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
        stare.stari.map((valoare) => [valoare, Number(formArticol.elements["cant_" + valoare].value || 0)])
    );
}

if (poateAdministraPiese && formArticol) {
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
                await cere(rute.actualizeaza, { ...baza, id_articol: articolCurent.id });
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
            anunta(modEditare ? "Piesa a fost actualizată." : "Piesa a fost adăugată.");
        } catch (eroare) {
            mesajForm(mesajArticol, eroare.message, "eroare");
        } finally {
            blocheaza(formArticol, false);
        }
    });
}

if (poateAdministraPiese && btnArhiveaza) {
    btnArhiveaza.addEventListener("click", async () => {
        if (!articolCurent) {
            return;
        }

        const arhivare = !articolCurent.arhivat;

        if (arhivare && !window.confirm("Arhivezi piesa " + articolCurent.cod + "? Istoricul rămâne păstrat.")) {
            return;
        }

        try {
            const raspuns = await cere(rute.arhiveaza, { id_articol: articolCurent.id, arhivat: arhivare });
            dlgArticol.close();
            await incarca();
            anunta(raspuns.mesaj);
        } catch (eroare) {
            mesajForm(mesajArticol, eroare.message, "eroare");
        }
    });
}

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
    document.getElementById("titlu-stoc").textContent = "Stoc · " + articolCurent.cod + " · " + articolCurent.denumire;

    corpPozitii.replaceChildren(
        ...articolCurent.pozitii.map((pozitie) =>
            el(
                "tr",
                {},
                el("td", { text: pozitie.hala }),
                el("td", { text: pozitie.rotomat }),
                el("td", { text: pozitie.raft }),
                el("td", { text: etichetaStare(pozitie.stare) }),
                el("td", { clasa: "nr", text: pozitie.cantitate })
            )
        )
    );

    golPozitii.hidden = articolCurent.pozitii.length > 0;
    actualizeazaOptiuni();
}

function actualizeazaOptiuni() {
    if (esteMecanic) {
        formStoc.elements.operatie.value = "scadere";
    }

    const operatie = formStoc.elements.operatie.value;
    const selector = formStoc.elements.pozitie;
    const anterior = selector.value;

    const optiuni = articolCurent.pozitii.map((pozitie) =>
        el("option", {
            value: pozitie.id_stoc,
            text:
                pozitie.hala + " · Rotomat " + pozitie.rotomat + " · Raft " + pozitie.raft + " · " +
                etichetaStare(pozitie.stare) + " (" + pozitie.cantitate + " buc.)",
        })
    );

    if (!esteMecanic && operatie === "receptie") {
        optiuni.push(el("option", { value: "nou", text: "+ Poziție nouă (completezi hala, rotomatul, raftul și starea)" }));
    }

    selector.replaceChildren(...optiuni);

    if ([...selector.options].some((optiune) => optiune.value === anterior)) {
        selector.value = anterior;
    }

    blocNou.hidden = esteMecanic || selector.value !== "nou";
    indiciuMotiv.textContent = (!esteMecanic && operatie === "receptie") ? "(opțional la recepție)" : "(obligatoriu)";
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
            id_stoc: pozitie === "nou" || pozitie === "" ? null : Number(pozitie),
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

// ----- Istoric si raport -----

const dlgIstoric = document.getElementById("dlg-istoric");
const formIstoric = document.getElementById("form-istoric");
const corpIstoric = document.getElementById("corp-istoric");
const golIstoric = document.getElementById("gol-istoric");
const mesajIstoric = document.getElementById("mesaj-istoric");
const sumarTotal = document.getElementById("sumar-total");
const sumarIntrari = document.getElementById("sumar-intrari");
const sumarIesiri = document.getElementById("sumar-iesiri");
const btnInapoi = document.getElementById("istoric-inapoi");
const btnInainte = document.getElementById("istoric-inainte");
const infoPaginaIstoric = document.getElementById("istoric-pagina-info");
const btnRaport = document.getElementById("btn-raport");
const chipuri = [...document.querySelectorAll("[data-perioada]")];

const ETICHETE_TIP = {
    receptie: "Recepție",
    eliberare: "Eliberare",
    corectie: "Corecție",
    eliminare: "Eliminare",
    reintroducere: "Reintroducere",
};

const istoric = { pagina: 1, total: 0, peIPagina: 50 };

function dataLocala(zileInUrma) {
    const d = new Date();
    d.setDate(d.getDate() - zileInUrma);
    const doua = (n) => String(n).padStart(2, "0");
    return d.getFullYear() + "-" + doua(d.getMonth() + 1) + "-" + doua(d.getDate());
}

function marcheazaChip(valoare) {
    chipuri.forEach((chip) => chip.classList.toggle("activ", chip.dataset.perioada === valoare));
}

function filtreIstoric() {
    const campuri = formIstoric.elements;
    const parametri = new URLSearchParams();

    ["de_la", "pana_la", "tip", "cautare"].forEach((nume) => {
        const valoare = campuri[nume].value.trim();

        if (valoare !== "") {
            parametri.set(nume, valoare);
        }
    });

    return parametri;
}

function celula(eticheta, optiuni = {}, ...copii) {
    return el("td", { "data-label": eticheta, ...optiuni }, ...copii);
}

function randIstoric(r) {
    const legatura = r.interventie !== null
        ? "#" + r.interventie + (r.echipament ? " · " + r.echipament : "")
        : "—";
    const claseRand = ["tip-rand-" + r.tip];
    if (r.arhivat) {
        claseRand.push("arhivat");
    }

    return el(
        "tr",
        { clasa: claseRand.join(" ") },
        celula("Data și ora", { text: String(r.moment).slice(0, 16).replace("T", " ") }),
        celula("Tip", {}, el("span", { clasa: "eticheta tip-" + r.tip, text: ETICHETE_TIP[r.tip] ?? r.tip })),
        celula("Cod", { clasa: "cod", text: r.cod }, r.arhivat ? el("small", { clasa: "mic-arhivat", text: "arhivată" }) : null),
        celula("Denumire", { text: r.denumire }),
        celula("Amplasare", { text: r.hala + " · " + r.rotomat + " / " + r.raft }),
        celula("Stare", { text: etichetaStare(r.stare) }),
        celula("Variație", { clasa: "nr " + (r.variatie > 0 ? "plus" : "minus"), text: (r.variatie > 0 ? "+" : "") + r.variatie }),
        celula("Motiv", { text: r.motiv }),
        celula("Utilizator", { text: r.utilizator }),
        celula("Intervenție / echipament", { text: legatura })
    );
}

async function incarcaIstoric(pagina = 1) {
    ascundeMesaj(mesajIstoric);

    const parametri = filtreIstoric();
    parametri.set("pagina", String(pagina));

    try {
        const raspuns = await cere(rute.istoric + "?" + parametri.toString());

        istoric.pagina = raspuns.pagina;
        istoric.total = raspuns.total;
        istoric.peIPagina = raspuns.pe_pagina;

        corpIstoric.replaceChildren(...raspuns.randuri.map(randIstoric));
        golIstoric.hidden = raspuns.randuri.length > 0;

        const pagini = Math.max(1, Math.ceil(raspuns.total / raspuns.pe_pagina));

        if (sumarTotal) {
            sumarTotal.textContent = String(raspuns.total);
        }
        if (sumarIntrari) {
            sumarIntrari.textContent = "+" + raspuns.intrari + " buc.";
        }
        if (sumarIesiri) {
            sumarIesiri.textContent = "-" + raspuns.iesiri + " buc.";
        }
        if (infoPaginaIstoric) {
            infoPaginaIstoric.textContent = "Pagina " + raspuns.pagina + " din " + pagini;
        }

        btnInapoi.disabled = raspuns.pagina <= 1;
        btnInainte.disabled = raspuns.pagina >= pagini;
    } catch (eroare) {
        mesajIstoric.textContent = eroare.message;
        mesajIstoric.className = "msg eroare";
        mesajIstoric.hidden = false;
    }
}

const btnIstoric = document.getElementById("btn-istoric");

if (poateIstoric && btnIstoric && dlgIstoric && formIstoric) {
    btnIstoric.addEventListener("click", () => {
        dlgIstoric.showModal();
        incarcaIstoric(1);
    });

    formIstoric.addEventListener("submit", (eveniment) => {
        eveniment.preventDefault();
        incarcaIstoric(1);
    });

    // Perioade rapide: un singur apasat, fara sa scrii date.
    chipuri.forEach((chip) => {
        chip.addEventListener("click", () => {
            const valoare = chip.dataset.perioada;
            const campuri = formIstoric.elements;

            if (valoare === "tot") {
                campuri.de_la.value = "";
                campuri.pana_la.value = "";
            } else {
                campuri.de_la.value = dataLocala(Number(valoare));
                campuri.pana_la.value = dataLocala(0);
            }

            marcheazaChip(valoare);
            incarcaIstoric(1);
        });
    });

    ["de_la", "pana_la"].forEach((nume) => {
        formIstoric.elements[nume].addEventListener("change", () => {
            marcheazaChip(null);
            incarcaIstoric(1);
        });
    });

    formIstoric.elements.tip.addEventListener("change", () => incarcaIstoric(1));

    let timerIstoric = null;

    formIstoric.elements.cautare.addEventListener("input", () => {
        clearTimeout(timerIstoric);
        timerIstoric = setTimeout(() => incarcaIstoric(1), 300);
    });

    btnInapoi.addEventListener("click", () => incarcaIstoric(istoric.pagina - 1));
    btnInainte.addEventListener("click", () => incarcaIstoric(istoric.pagina + 1));

    // Raportul se descarca cu EXACT filtrele active in fereastra.
    btnRaport.addEventListener("click", () => {
        const parametri = filtreIstoric().toString();

        window.location.href = rute.raport + (parametri ? "?" + parametri : "");

        btnRaport.textContent = "Se descarcă…";
        setTimeout(() => {
            btnRaport.textContent = "Export CSV";
        }, 2500);
    });
}

// ----- Istoricul meu (mecanic: piesele scazute din stoc de utilizatorul curent) -----

const btnIstoriculMeu = document.getElementById("btn-istoricul-meu");
const dlgIstoriculMeu = document.getElementById("dlg-istoricul-meu");

if (btnIstoriculMeu && dlgIstoriculMeu && rute.istoriculMeu) {
    const corpIstoriculMeu = document.getElementById("corp-istoricul-meu");
    const golIstoriculMeu = document.getElementById("gol-istoricul-meu");
    const mesajIstoriculMeu = document.getElementById("mesaj-istoricul-meu");
    const sumarIstoriculMeu = document.getElementById("sumar-istoricul-meu");
    const cautareIstoriculMeu = document.getElementById("cautare-istoricul-meu");
    const btnMeuInapoi = document.getElementById("istoricul-meu-inapoi");
    const btnMeuInainte = document.getElementById("istoricul-meu-inainte");
    const infoPaginaMeu = document.getElementById("istoricul-meu-pagina-info");
    const stareIstoriculMeu = { pagina: 1 };

    function descriereInterventie(r) {
        if (r.interventie === null) {
            return "Scădere manuală din inventar";
        }

        const echipament = r.echipament_cod && r.echipament
            ? r.echipament_cod + " · " + r.echipament
            : (r.echipament_cod || r.echipament || "");
        const parti = ["Intervenția #" + r.interventie];

        if (r.sesizare !== null) {
            parti.push("Sesizarea #" + r.sesizare);
        }

        if (echipament) {
            parti.push(echipament);
        }

        if (r.problema) {
            parti.push(r.problema);
        }

        return parti.join(" · ");
    }

    function randIstoriculMeu(r) {
        const claseRand = ["tip-rand-" + r.tip];
        if (r.arhivat) {
            claseRand.push("arhivat");
        }

        return el(
            "tr",
            { clasa: claseRand.join(" ") },
            celula("Data și ora", { text: String(r.moment).slice(0, 16).replace("T", " ") }),
            celula("Tip", {}, el("span", { clasa: "eticheta tip-" + r.tip, text: ETICHETE_TIP[r.tip] ?? r.tip })),
            celula("Cod", { clasa: "cod", text: r.cod }, r.arhivat ? el("small", { clasa: "mic-arhivat", text: "arhivată" }) : null),
            celula("Denumire", { text: r.denumire }),
            celula("Amplasare", { text: r.hala + " · " + r.rotomat + " / " + r.raft }),
            celula("Stare", { text: etichetaStare(r.stare) }),
            celula("Scăzut", { clasa: "nr minus", text: "-" + r.cantitate }),
            celula("Intervenție / echipament", { text: descriereInterventie(r) }),
            celula("Motiv", { text: r.motiv || "—" })
        );
    }

    async function incarcaIstoriculMeu(pagina = 1) {
        ascundeMesaj(mesajIstoriculMeu);

        const parametri = new URLSearchParams();
        const text = cautareIstoriculMeu.value.trim();

        if (text !== "") {
            parametri.set("cautare", text);
        }

        parametri.set("pagina", String(pagina));

        try {
            const raspuns = await cere(rute.istoriculMeu + "?" + parametri.toString());

            stareIstoriculMeu.pagina = raspuns.pagina;
            corpIstoriculMeu.replaceChildren(...raspuns.randuri.map(randIstoriculMeu));
            golIstoriculMeu.hidden = raspuns.randuri.length > 0;

            const pagini = Math.max(1, Math.ceil(raspuns.total / raspuns.pe_pagina));

            sumarIstoriculMeu.textContent =
                raspuns.total + " mișcări · " + raspuns.bucati + " buc. scăzute";

            if (infoPaginaMeu) {
                infoPaginaMeu.textContent = "Pagina " + raspuns.pagina + " din " + pagini;
            }

            btnMeuInapoi.disabled = raspuns.pagina <= 1;
            btnMeuInainte.disabled = raspuns.pagina >= pagini;
        } catch (eroare) {
            mesajIstoriculMeu.textContent = eroare.message;
            mesajIstoriculMeu.className = "msg eroare";
            mesajIstoriculMeu.hidden = false;
        }
    }

    btnIstoriculMeu.addEventListener("click", () => {
        dlgIstoriculMeu.showModal();
        incarcaIstoriculMeu(1);
    });

    let timerIstoriculMeu = null;

    cautareIstoriculMeu.addEventListener("input", () => {
        clearTimeout(timerIstoriculMeu);
        timerIstoriculMeu = setTimeout(() => incarcaIstoriculMeu(1), 300);
    });

    btnMeuInapoi.addEventListener("click", () => incarcaIstoriculMeu(stareIstoriculMeu.pagina - 1));
    btnMeuInainte.addEventListener("click", () => incarcaIstoriculMeu(stareIstoriculMeu.pagina + 1));
}

// ----- Evenimente generale -----

const btnAdauga = document.getElementById("btn-adauga");

if (poateAdministraPiese && btnAdauga) {
    btnAdauga.addEventListener("click", deschideAdaugare);
}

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

[dlgArticol, dlgStoc].filter(Boolean).forEach((dialog) => {
    dialog.addEventListener("click", (eveniment) => {
        if (eveniment.target === dialog) {
            dialog.close();
        }
    });
});

document.getElementById("btn-deconectare").addEventListener("click", async () => {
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
