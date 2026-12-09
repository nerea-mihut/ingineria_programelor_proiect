"use strict";

const pagina = document.body.dataset;
const rute = {
    date: pagina.date,
    preia: pagina.preia,
    stare: pagina.stare,
    finalizeaza: pagina.finalizeaza,
    login: pagina.login,
    deconectare: pagina.deconectare,
};
const esteMecanic = pagina.mecanic === "1";
const token = document.querySelector('meta[name="csrf-token"]').content;

const STADII = {
    nepreluata: { eticheta: "Nepreluată", clasa: "rosu", rang: 0 },
    in_lucru: { eticheta: "În lucru", clasa: "galben", rang: 1 },
    in_asteptare: { eticheta: "În așteptare", clasa: "albastru", rang: 2 },
    functioneaza: { eticheta: "Funcționează", clasa: "verde", rang: 3 },
};

const PRIORITATI = { 1: "1 · Ridicată", 2: "2 · Medie", 3: "3 · Scăzută" };

const cuDefectiuni = (e) => STADII[e.stadiu].rang <= 2;

const FILTRE = [
    { id: "toate", eticheta: "Toate", potrivit: () => true },
    { id: "defecte", eticheta: "Cu defecțiuni", potrivit: cuDefectiuni },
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
];

const stare = { echipamente: [], filtru: "toate", text: "", deschis: null };

const corp = document.getElementById("corp-sesizari");
const matrice = document.getElementById("matrice");
const dlg = document.getElementById("dlg-sesizare");
const dlgMesaj = document.getElementById("dlg-mesaj");
const gol = document.getElementById("gol");
const zonaFiltre = document.getElementById("filtre-stadiu");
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
        throw new Error(date.mesaj || "Operația nu a reușit.");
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
                e.hala.toLowerCase().includes(text) ||
                e.sesizari.some((s) =>
                    s.problema.toLowerCase().includes(text),
                )),
    );
}

function sorteaza(lista) {
    return [...lista].sort(
        (x, y) =>
            x.prioritate - y.prioritate ||
            STADII[x.stadiu].rang - STADII[y.stadiu].rang ||
            x.cod.localeCompare(y.cod, "ro", { numeric: true }),
    );
}

function deseneaza() {
    const lista = sorteaza(potrivite());

    if (esteMecanic) {
        deseneazaMatrice(lista);
    } else {
        deseneazaTabel(lista);
    }

    gol.hidden = lista.length > 0;
    sumar.textContent =
        lista.length +
        " echipamente · " +
        stare.echipamente.filter(cuDefectiuni).length +
        " cu defecțiuni (din " +
        stare.echipamente.length +
        ")";
    deseneazaFiltre();

    // Daca fereastra e deschisa, o reimprospatam cu datele noi.
    if (stare.deschis !== null && dlg.open) {
        const e = stare.echipamente.find((x) => x.id === stare.deschis);

        if (e) {
            continutFereastra(e);
        } else {
            dlg.close();
        }
    }
}

// ===== MECANIC: patrate cate 3 pe rand, dupa prioritate =====
function deseneazaMatrice(lista) {
    matrice.replaceChildren(
        ...lista.map((e) => {
            const stadiu = STADII[e.stadiu];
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
                        stadiu.eticheta +
                        ", prioritate " +
                        e.prioritate,
                    onclick: () => deschide(e),
                },
                el("span", { clasa: "patrat-prio", text: "P" + e.prioritate }),
                el("strong", { clasa: "patrat-cod", text: e.cod }),
                el("span", { clasa: "patrat-hala", text: e.hala }),
                el("span", {
                    clasa: "patrat-stadiu",
                    text: stadiu.eticheta + extra + (alMeu ? " · tu" : ""),
                }),
            );
        }),
    );
}

// ===== ADMINISTRATOR: tabel =====
function celulaOprire(e) {
    const s = e.sesizari.find((x) => x.oprita_la);

    if (!s) {
        return el("td", { "data-label": "Oprire", text: "—" });
    }

    const reluata = s.reluata_la !== null;

    return el(
        "td",
        { "data-label": "Oprire" },
        el("div", { text: "Oprit: " + dataScurta(s.oprita_la) }),
        el("div", {
            clasa: reluata ? "mic ok" : "mic avertizare",
            text: reluata
                ? "Reluat: " + dataScurta(s.reluata_la)
                : "Producție oprită",
        }),
        el("div", {
            clasa: "mic",
            text:
                "Durată: " +
                durata(s.minute_oprire) +
                (reluata ? "" : " (în curs)"),
        }),
    );
}

function deseneazaTabel(lista) {
    corp.replaceChildren(
        ...lista.map((e) => {
            const stadiu = STADII[e.stadiu];
            const responsabili = [
                ...new Set(
                    e.sesizari.map((s) => s.responsabil).filter(Boolean),
                ),
            ];
            const dePreluat = e.sesizari.some((s) => s.stadiu === "nepreluata");
            const deReparat = e.sesizari.some(
                (s) => s.stadiu === "in_lucru" && s.al_meu,
            );

            return el(
                "tr",
                { clasa: "stadiu-" + e.stadiu },
                el(
                    "td",
                    { "data-label": "Prioritate" },
                    el("span", {
                        clasa: "prio prio-" + e.prioritate,
                        text: PRIORITATI[e.prioritate] ?? e.prioritate,
                    }),
                ),
                el(
                    "td",
                    { "data-label": "Echipament", clasa: "echipament" },
                    el("strong", { text: e.cod }),
                    el("div", { clasa: "mic", text: e.hala }),
                ),
                el(
                    "td",
                    { "data-label": "Stadiu" },
                    el("span", {
                        clasa: "stadiu " + stadiu.clasa,
                        text: stadiu.eticheta,
                    }),
                ),
                el(
                    "td",
                    { "data-label": "Probleme", clasa: "problema" },
                    e.sesizari.length === 0
                        ? "—"
                        : e.sesizari.map((s) =>
                              el("div", {
                                  text:
                                      "#" +
                                      s.id +
                                      " · " +
                                      s.problema +
                                      " (" +
                                      dataScurta(s.raportata_la) +
                                      ")",
                              }),
                          ),
                ),
                el("td", {
                    "data-label": "Responsabil",
                    text: responsabili.length ? responsabili.join(", ") : "—",
                }),
                celulaOprire(e),
                el(
                    "td",
                    { "data-label": "Acțiune", clasa: "actiuni" },
                    el("button", {
                        type: "button",
                        clasa:
                            "btn " +
                            (dePreluat || deReparat
                                ? "btn-primar"
                                : "btn-secundar"),
                        text: dePreluat
                            ? "Preia / detalii"
                            : deReparat
                              ? "Reparat / detalii"
                              : "Detalii",
                        onclick: () => deschide(e),
                    }),
                ),
            );
        }),
    );
}

// ===== Fereastra cu detalii si actiuni (comuna) =====
function rand(eticheta, valoare) {
    return el(
        "div",
        { clasa: "rand-detaliu" },
        el("span", { text: eticheta }),
        el("strong", { text: valoare }),
    );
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

                        executa(rute.finalizeaza, {
                            id_sesizare: s.id,
                            constatari: constatari.value.trim(),
                            lucrari: lucrari.value.trim(),
                        });
                    },
                }),
            ),
        );

        const motiv = el("input", {
            type: "text",
            maxlength: "255",
            autocomplete: "off",
            placeholder:
                "De ce o pui în așteptare? (de exemplu: nu am piesa, aștept livrarea)",
            "aria-label": "Motivul așteptării",
        });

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

function continutFereastra(e) {
    document.getElementById("dlg-titlu").textContent = e.cod + " · " + e.hala;

    const continut = [
        rand("Prioritate", PRIORITATI[e.prioritate] ?? String(e.prioritate)),
        rand("Stadiu", STADII[e.stadiu].eticheta),
    ];

    if (e.sesizari.length === 0) {
        continut.push(
            el("p", {
                clasa: "ok-text",
                text: "Nicio sesizare deschisă. Echipamentul funcționează.",
            }),
        );
    } else {
        e.sesizari.forEach((s) => continut.push(cardSesizare(s)));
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

function deseneazaFiltre() {
    zonaFiltre.replaceChildren(
        ...FILTRE.map((f) => {
            const numar = stare.echipamente.filter(f.potrivit).length;

            return el("button", {
                type: "button",
                clasa: "chip" + (f.id === stare.filtru ? " activ" : ""),
                text: f.eticheta + " (" + numar + ")",
                onclick: () => {
                    stare.filtru = f.id;
                    deseneaza();
                },
            });
        }),
    );
}

async function incarca() {
    const raspuns = await cere(rute.date);

    stare.echipamente = raspuns.echipamente;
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

// Statusul se actualizeaza singur, fara reincarcarea paginii (nu cat timp scrii intr-o fereastra).
setInterval(() => {
    if (!document.hidden && !dlg.open) {
        incarca().catch(() => {});
    }
}, 30000);

incarca().catch((eroare) => {
    arata(mesaj, eroare.message, "eroare");
});
