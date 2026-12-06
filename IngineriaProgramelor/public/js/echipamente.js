"use strict";

const pagina = document.body.dataset;
const rute = {
    date: pagina.date,
    actualizeaza: pagina.actualizeaza,
    preia: pagina.preia,
    stare: pagina.stare,
    preda: pagina.preda,
    login: pagina.login,
    deconectare: pagina.deconectare,
};
const token = document.querySelector('meta[name="csrf-token"]').content;

const STADII = {
    nepreluata: { eticheta: "Nepreluată", rang: 0 },
    in_lucru: { eticheta: "În lucru", rang: 1 },
    in_asteptare: { eticheta: "În așteptare", rang: 2 },
    functioneaza: { eticheta: "Funcționează", rang: 3 },
    inactiv: { eticheta: "Inactiv", rang: 4 },
};

const PRIORITATI = { 1: "1 · Ridicată", 2: "2 · Medie", 3: "3 · Scăzută" };

const FILTRE = [
    { id: "toate", eticheta: "Toate", potrivit: () => true },
    {
        id: "defecte",
        eticheta: "Cu defecțiuni",
        potrivit: (e) => STADII[e.stadiu].rang <= 2,
    },
    {
        id: "nepreluata",
        eticheta: "Nepreluate",
        potrivit: (e) => e.stadiu === "nepreluata",
    },
    {
        id: "functioneaza",
        eticheta: "Funcționează",
        potrivit: (e) => e.stadiu === "functioneaza",
    },
    {
        id: "inactiv",
        eticheta: "Inactive",
        potrivit: (e) => e.stadiu === "inactiv",
    },
];

const stare = {
    echipamente: [],
    mecanici: [],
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
            el("button", {
                type: "button",
                clasa: "chip" + (f.id === stare.filtru ? " activ" : ""),
                text:
                    f.eticheta +
                    " (" +
                    stare.echipamente.filter(f.potrivit).length +
                    ")",
                onclick: () => {
                    stare.filtru = f.id;
                    deseneaza();
                },
            }),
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

    // Schimbarea responsabilului (doar pentru sesizari deja preluate).
    if (s.stadiu !== "nepreluata") {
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
                text: "Activ (apare pe Status echipamente și pe hartă)",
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

    if (e.sesizari.length === 0) {
        continut.push(
            el("p", { clasa: "ok-text", text: "Nicio sesizare deschisă." }),
        );
    } else {
        e.sesizari.forEach((s) => continut.push(cardSesizare(s)));
    }

    continut.push(sectiuneModificare(e));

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
    const raspuns = await cere(rute.date);

    stare.echipamente = raspuns.echipamente;
    stare.mecanici = raspuns.mecanici;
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
