"use strict";

const pagina = document.body.dataset;
const esteMecanic = pagina.esteMecanic === "1";
const rute = {
    date: pagina.date,
    actualizeaza: pagina.actualizeaza || "",
    preia: pagina.preia,
    stare: pagina.stare,
    finalizeaza: pagina.finalizeaza,
    piese: pagina.piese,
    preda: pagina.preda || "",
    login: pagina.login,
    deconectare: pagina.deconectare,
};
const poateModifica = !esteMecanic && Boolean(rute.actualizeaza);
const poatePreda = !esteMecanic && Boolean(rute.preda);
const token = document.querySelector('meta[name="csrf-token"]').content;

const STADII = {
    nepreluata: { eticheta: "Nepreluată", rang: 0 },
    in_lucru: { eticheta: "În lucru", rang: 1 },
    in_asteptare: { eticheta: "În așteptare", rang: 2 },
    repaus: { eticheta: "În repaus", rang: 3 },
    functioneaza: { eticheta: "Funcționează", rang: 4 },
    inactiv: { eticheta: "Inactiv", rang: 5 },
};

const PRIORITATI = { 1: "1 · Ridicată", 2: "2 · Medie", 3: "3 · Scăzută" };

// "punct" = culoarea afisata in bara de sus (aceeasi cu a patratelor).
const FILTRE = [
    { id: "toate", eticheta: "Toate", punct: null, potrivit: () => true },
    {
        id: "defecte",
        eticheta: "Cu defecțiuni",
        punct: null,
        potrivit: (e) => STADII[e.stadiu].rang <= 2,
    },
    {
        id: "nepreluata",
        eticheta: "Nepreluate",
        punct: "nepreluata",
        potrivit: (e) => e.stadiu === "nepreluata",
    },
    {
        id: "in_lucru",
        eticheta: "În lucru",
        punct: "in_lucru",
        potrivit: (e) => e.stadiu === "in_lucru",
    },
    {
        id: "in_asteptare",
        eticheta: "În așteptare",
        punct: "in_asteptare",
        potrivit: (e) => e.stadiu === "in_asteptare",
    },
    {
        id: "repaus",
        eticheta: "În repaus",
        punct: "repaus",
        potrivit: (e) => e.stadiu === "repaus",
    },
    {
        id: "functioneaza",
        eticheta: "Funcționează",
        punct: "functioneaza",
        potrivit: (e) => e.stadiu === "functioneaza",
    },
    {
        id: "inactiv",
        eticheta: "Inactive",
        punct: "inactiv",
        potrivit: (e) => e.stadiu === "inactiv",
    },
];

const stare = {
    echipamente: [],
    mecanici: [],
    piese: [],
    filtru: "toate",
    text: "",
    deschis: null,
};

const matrice = document.getElementById("matrice");
const dlg = document.getElementById("dlg");
const dlgMesaj = document.getElementById("dlg-mesaj");
const gol = document.getElementById("gol");
const zonaFiltre = document.getElementById("filtre");
const cautare = document.getElementById("cautare");
const sumar = document.getElementById("sumar");
const actualizare = document.getElementById("actualizare");
const mesaj = document.getElementById("mesaj");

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
            element.append(copil);
        }
    });

    return element;
}

async function cere(url, corpCerere) {
    const optiuni = {
        method: corpCerere ? "POST" : "GET",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
        credentials: "same-origin",
        cache: "no-store",
    };

    if (corpCerere) {
        optiuni.headers["Content-Type"] = "application/json";
        optiuni.body = JSON.stringify(corpCerere);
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
        throw new Error(
            date.mesaj ||
                "Operația nu a reușit (răspuns de la server: " +
                    raspuns.status +
                    ").",
        );
    }

    return date;
}

function arata(zona, text, tip) {
    zona.textContent = text;
    zona.className = "msg " + tip;
    zona.hidden = false;
}

function dataScurta(valoare) {
    return valoare ? String(valoare).slice(0, 16).replace("T", " ") : "—";
}

function durata(minute) {
    if (minute === null || minute === undefined) {
        return "";
    }

    const zile = Math.floor(minute / 1440);
    const ore = Math.floor((minute % 1440) / 60);
    const min = minute % 60;

    if (zile > 0) {
        return zile + " z " + ore + " h";
    }

    return ore > 0 ? ore + " h " + min + " min" : min + " min";
}

function potrivite() {
    const filtru = FILTRE.find((f) => f.id === stare.filtru) ?? FILTRE[0];
    const text = stare.text.toLowerCase();

    return stare.echipamente.filter(
        (e) =>
            filtru.potrivit(e) &&
            (text === "" ||
                e.cod.toLowerCase().includes(text) ||
                e.denumire.toLowerCase().includes(text) ||
                e.hala.toLowerCase().includes(text) ||
                e.sesizari.some((s) =>
                    s.problema.toLowerCase().includes(text),
                )),
    );
}

function deseneaza() {
    const lista = [...potrivite()].sort(
        (x, y) =>
            (x.stadiu === "inactiv") - (y.stadiu === "inactiv") ||
            x.prioritate - y.prioritate ||
            STADII[x.stadiu].rang - STADII[y.stadiu].rang ||
            x.cod.localeCompare(y.cod, "ro", { numeric: true }),
    );

    matrice.replaceChildren(
        ...lista.map((e) => {
            const alMeu = e.sesizari.some((s) => s.al_meu);
            const extra =
                e.sesizari.length > 1 ? " (" + e.sesizari.length + ")" : "";

            return el(
                "button",
                {
                    type: "button",
                    clasa:
                        "patrat stadiu-" + e.stadiu + (alMeu ? " al-meu" : ""),
                    "aria-label":
                        e.cod +
                        ", " +
                        STADII[e.stadiu].eticheta +
                        ", prioritate " +
                        e.prioritate,
                    onclick: () => deschide(e),
                },
                el("span", { clasa: "patrat-prio", text: "P" + e.prioritate }),
                el("strong", { clasa: "patrat-cod", text: e.cod }),
                el("span", { clasa: "patrat-hala", text: e.hala }),
                el("span", {
                    clasa: "patrat-stadiu",
                    text:
                        STADII[e.stadiu].eticheta +
                        extra +
                        (alMeu ? " · tu" : ""),
                }),
            );
        }),
    );

    gol.hidden = lista.length > 0;
    sumar.textContent =
        lista.length +
        " echipamente · " +
        stare.echipamente.filter((e) => STADII[e.stadiu].rang <= 2).length +
        " cu defecțiuni";

    zonaFiltre.replaceChildren(
        ...FILTRE.map((f) =>
            el(
                "button",
                {
                    type: "button",
                    clasa: "chip" + (f.id === stare.filtru ? " activ" : ""),
                    onclick: () => {
                        stare.filtru = f.id;
                        deseneaza();
                    },
                },
                f.punct ? el("span", { clasa: "punct p-" + f.punct }) : null,
                f.eticheta +
                    " (" +
                    stare.echipamente.filter(f.potrivit).length +
                    ")",
            ),
        ),
    );

    if (stare.deschis !== null && dlg.open) {
        const e = stare.echipamente.find((x) => x.id === stare.deschis);

        if (e) {
            continutFereastra(e);
        }
    }
}

// ===== Fereastra echipamentului =====
function rand(eticheta, valoare) {
    return el(
        "div",
        { clasa: "rand-detaliu" },
        el("span", { text: eticheta }),
        el("strong", { text: valoare || "—" }),
    );
}

function campMotiv(placeholder) {
    return el("input", {
        type: "text",
        maxlength: "255",
        autocomplete: "off",
        placeholder,
        "aria-label": placeholder,
    });
}

// O linie "piesa + cantitate" din formularul de reparat.
function liniePiesa() {
    const select = el(
        "select",
        { "aria-label": "Piesă folosită" },
        el("option", { value: "", text: "Alege piesa…" }),
        ...stare.piese.map((p) =>
            el("option", {
                value: String(p.id_stoc),
                text:
                    p.cod +
                    " · " +
                    p.denumire +
                    " — " +
                    p.locatie +
                    " (" +
                    p.cantitate +
                    " buc)",
            }),
        ),
    );
    const cantitate = el("input", {
        type: "number",
        min: "1",
        step: "1",
        value: "1",
        inputmode: "numeric",
        "aria-label": "Cantitate",
    });
    const linie = el(
        "div",
        { clasa: "rand-piesa" },
        select,
        cantitate,
        el("button", {
            type: "button",
            clasa: "btn btn-secundar btn-sterge",
            text: "×",
            "aria-label": "Șterge piesa",
            onclick: () => linie.remove(),
        }),
    );

    return linie;
}

function cardSesizare(s) {
    const randuri = [
        rand("Problemă raportată", s.problema),
        rand("Raportată la", dataScurta(s.raportata_la)),
        rand("Stadiu", STADII[s.stadiu].eticheta),
        rand(
            "Responsabil",
            s.responsabil ? s.responsabil + (s.al_meu ? " (tu)" : "") : "—",
        ),
    ];

    if (s.stadiu === "in_asteptare") {
        randuri.push(
            rand("În așteptare din", dataScurta(s.ultim_eveniment_la)),
        );

        if (s.ultim_observatii) {
            randuri.push(rand("Motiv", s.ultim_observatii));
        }
    }

    if (s.oprita_la) {
        randuri.push(rand("Oprit de la", dataScurta(s.oprita_la)));
        randuri.push(
            rand(
                "Producție",
                s.reluata_la
                    ? "Reluată la " + dataScurta(s.reluata_la)
                    : "Oprită · " + durata(s.minute_oprire) + " (în curs)",
            ),
        );
    }

    const actiuni = [];

    if (s.stadiu === "nepreluata") {
        actiuni.push(
            el("button", {
                type: "button",
                clasa: "btn btn-primar btn-mare",
                text: "Preia sesizarea",
                onclick: () => executa(rute.preia, { id_sesizare: s.id }),
            }),
        );
    }

    if (s.stadiu === "in_lucru" && s.al_meu) {
        const constatari = el("textarea", {
            rows: "2",
            maxlength: "2000",
            placeholder: "Constatări: ce defecțiune ai găsit? (opțional)",
            "aria-label": "Constatări",
        });
        const lucrari = el("textarea", {
            rows: "3",
            maxlength: "2000",
            placeholder: "Ce lucrări ai făcut? (obligatoriu)",
            "aria-label": "Lucrări efectuate",
        });
        const listaPiese = el("div", { clasa: "lista-piese" });
        const adaugaPiesa = el("button", {
            type: "button",
            clasa: "btn btn-secundar",
            text:
                stare.piese.length > 0
                    ? "+ Adaugă piesă folosită"
                    : "Nu există piese utilizabile în inventar",
            disabled: stare.piese.length === 0,
            onclick: () => listaPiese.append(liniePiesa()),
        });

        actiuni.push(
            el(
                "div",
                { clasa: "bloc-reparat" },
                el("strong", { text: "Ai terminat reparația?" }),
                el(
                    "label",
                    { clasa: "camp-motiv" },
                    el("span", { text: "Constatări" }),
                    constatari,
                ),
                el(
                    "label",
                    { clasa: "camp-motiv" },
                    el("span", { text: "Lucrări efectuate" }),
                    lucrari,
                ),
                el(
                    "div",
                    { clasa: "camp-motiv" },
                    el("span", {
                        text: "Piese folosite (se scad automat din inventar)",
                    }),
                    listaPiese,
                    adaugaPiesa,
                ),
                el("button", {
                    type: "button",
                    clasa: "btn btn-reparat btn-mare",
                    text: "Marchează reparat",
                    onclick: () => {
                        if (lucrari.value.trim().length < 3) {
                            arata(
                                dlgMesaj,
                                "Scrie pe scurt ce lucrări ai făcut.",
                                "eroare",
                            );
                            return;
                        }

                        const piese = [];

                        for (const linie of listaPiese.querySelectorAll(
                            ".rand-piesa",
                        )) {
                            const select = linie.querySelector("select");
                            const camp = linie.querySelector("input");

                            if (!select.value) {
                                continue;
                            }

                            const cantitate = Number(camp.value);
                            const pozitie = stare.piese.find(
                                (p) => String(p.id_stoc) === select.value,
                            );

                            if (!Number.isInteger(cantitate) || cantitate < 1) {
                                arata(
                                    dlgMesaj,
                                    "Cantitatea pieselor trebuie să fie un număr întreg, cel puțin 1.",
                                    "eroare",
                                );
                                return;
                            }

                            if (pozitie && cantitate > pozitie.cantitate) {
                                arata(
                                    dlgMesaj,
                                    "Din " +
                                        pozitie.cod +
                                        " sunt disponibile doar " +
                                        pozitie.cantitate +
                                        " buc.",
                                    "eroare",
                                );
                                return;
                            }

                            piese.push({
                                id_stoc: Number(select.value),
                                cantitate,
                            });
                        }

                        executa(rute.finalizeaza, {
                            id_sesizare: s.id,
                            constatari: constatari.value.trim(),
                            lucrari: lucrari.value.trim(),
                            piese,
                        });
                    },
                }),
            ),
        );

        const motiv = campMotiv(
            "De ce o pui în așteptare? (de exemplu: nu am piesa)",
        );

        actiuni.push(
            el(
                "label",
                { clasa: "camp-motiv" },
                el("span", { text: "Nu poți continua acum?" }),
                motiv,
            ),
            el("button", {
                type: "button",
                clasa: "btn btn-asteptare btn-mare",
                text: "Pune în așteptare",
                onclick: () =>
                    executa(rute.stare, {
                        id_sesizare: s.id,
                        stare_noua: "in_asteptare",
                        motiv: motiv.value.trim(),
                    }),
            }),
        );
    }

    if (s.stadiu === "in_asteptare" && s.al_meu) {
        actiuni.push(
            el("button", {
                type: "button",
                clasa: "btn btn-primar btn-mare",
                text: "Reia lucrul",
                onclick: () =>
                    executa(rute.stare, {
                        id_sesizare: s.id,
                        stare_noua: "in_lucru",
                    }),
            }),
        );
    }

    // Schimbarea responsabilului (doar pentru sesizari deja preluate; ascunsa pentru mecanic).
    if (poatePreda && s.stadiu !== "nepreluata") {
        const select = el(
            "select",
            { "aria-label": "Mecanic nou" },
            el("option", { value: "", text: "Alege mecanicul…" }),
            ...stare.mecanici
                .filter((m) => m.id !== s.id_responsabil)
                .map((m) =>
                    el("option", { value: String(m.id), text: m.nume }),
                ),
        );
        const motiv = campMotiv("Motiv (opțional)");

        actiuni.push(
            el(
                "div",
                { clasa: "bloc-predare" },
                el("strong", { text: "Schimbă responsabilul" }),
                select,
                motiv,
                el("button", {
                    type: "button",
                    clasa: "btn btn-secundar btn-mare",
                    text: "Predă intervenția",
                    onclick: () => {
                        if (!select.value) {
                            arata(
                                dlgMesaj,
                                "Alege mecanicul căruia îi predai intervenția.",
                                "eroare",
                            );
                            return;
                        }

                        executa(rute.preda, {
                            id_sesizare: s.id,
                            id_mecanic_nou: Number(select.value),
                            motiv: motiv.value.trim(),
                        });
                    },
                }),
            ),
        );
    }

    return el(
        "div",
        { clasa: "card-sesizare stadiu-" + s.stadiu },
        el("h3", { text: "Sesizarea #" + s.id }),
        ...randuri,
        actiuni.length
            ? el("div", { clasa: "actiuni-card" }, ...actiuni)
            : null,
    );
}

function sectiuneModificare(e) {
    const prioritate = el(
        "select",
        { "aria-label": "Prioritate" },
        ...[1, 2, 3].map((p) =>
            el("option", {
                value: String(p),
                text: PRIORITATI[p],
                selected: p === e.prioritate,
            }),
        ),
    );
    const bifa = el("input", {
        type: "checkbox",
        checked: e.activ,
        "aria-label": "Echipament activ",
    });

    return el(
        "div",
        { clasa: "sectiune-modificare" },
        el("h3", { text: "Modificare echipament" }),
        el(
            "label",
            { clasa: "camp-motiv" },
            el("span", { text: "Prioritate" }),
            prioritate,
        ),
        el(
            "label",
            { clasa: "comutator" },
            bifa,
            el("span", {
                text: "Activ (apare în această listă și pe hartă)",
            }),
        ),
        el("button", {
            type: "button",
            clasa: "btn btn-secundar btn-mare",
            text: "Salvează modificările",
            onclick: () => {
                if (!bifa.checked && e.activ && e.sesizari.length > 0) {
                    const ok = window.confirm(
                        e.cod +
                            " are " +
                            e.sesizari.length +
                            " sesizări deschise. Dacă îl faci inactiv, dispare de pe lista mecanicilor. Continui?",
                    );

                    if (!ok) {
                        return;
                    }
                }

                executa(rute.actualizeaza, {
                    id_echipament: e.id,
                    prioritate: Number(prioritate.value),
                    activ: bifa.checked,
                });
            },
        }),
    );
}

function continutFereastra(e) {
    document.getElementById("dlg-titlu").textContent = e.cod + " · " + e.hala;

    const continut = [
        rand("Denumire", e.denumire),
        rand("Prioritate", PRIORITATI[e.prioritate] ?? String(e.prioritate)),
        rand("Stadiu", STADII[e.stadiu].eticheta),
    ];

    if (!e.activ) {
        continut.push(
            el("p", {
                clasa: "mic-text",
                text: "Echipamentul este inactiv: nu apare mecanicilor și nu mai apare pe hartă ca activ.",
            }),
        );
    }

    if (e.stadiu === "repaus" && e.repaus) {
        continut.push(
            el("p", {
                clasa: "info-text",
                text:
                    "Reparat la " +
                    dataScurta(e.repaus.reparata_la) +
                    " (sesizarea #" +
                    e.repaus.id_sesizare +
                    "). Așteaptă confirmarea operatorului că producția a fost reluată.",
            }),
        );
    }

    if (e.sesizari.length === 0) {
        if (e.stadiu !== "repaus") {
            continut.push(
                el("p", { clasa: "ok-text", text: "Nicio sesizare deschisă." }),
            );
        }
    } else {
        e.sesizari.forEach((s) => continut.push(cardSesizare(s)));
    }

    if (poateModifica) {
        continut.push(sectiuneModificare(e));
    }

    document.getElementById("dlg-corp").replaceChildren(...continut);
}

function deschide(e) {
    stare.deschis = e.id;
    dlgMesaj.hidden = true;
    continutFereastra(e);

    if (!dlg.open) {
        dlg.showModal();
    }
}

async function executa(url, cerere) {
    dlgMesaj.hidden = true;

    try {
        const raspuns = await cere(url, cerere);

        await incarca();
        arata(dlgMesaj, raspuns.mesaj, "ok");
        arata(mesaj, raspuns.mesaj, "ok");
    } catch (eroare) {
        arata(dlgMesaj, eroare.message, "eroare");
        incarca().catch(() => {});
    }
}

async function incarca() {
    const [raspuns, piese] = await Promise.all([
        cere(rute.date),
        rute.piese
            ? cere(rute.piese).catch(() => ({ piese: [] }))
            : Promise.resolve({ piese: [] }),
    ]);

    stare.echipamente = raspuns.echipamente;
    stare.mecanici = raspuns.mecanici;
    stare.piese = piese.piese;
    deseneaza();

    const acum = new Date();
    actualizare.textContent =
        "Actualizat la " +
        String(acum.getHours()).padStart(2, "0") +
        ":" +
        String(acum.getMinutes()).padStart(2, "0");
}

cautare.addEventListener("input", () => {
    stare.text = cautare.value.trim();
    deseneaza();
});

dlg.addEventListener("close", () => {
    stare.deschis = null;
});

document.querySelectorAll("[data-inchide]").forEach((buton) => {
    buton.addEventListener("click", () => buton.closest("dialog")?.close());
});

document
    .getElementById("btn-deconectare")
    .addEventListener("click", async () => {
        try {
            await cere(rute.deconectare, {});
        } catch (eroare) {
            // Trimitem utilizatorul la autentificare chiar daca cererea esueaza.
        }

        window.location.href = rute.login;
    });

setInterval(() => {
    if (!document.hidden && !dlg.open) {
        incarca().catch(() => {});
    }
}, 30000);

incarca().catch((eroare) => arata(mesaj, eroare.message, "eroare"));
