"use strict";

const pagina = document.body.dataset;
const rute = {
    date: pagina.date,
    detalii: pagina.detalii,
    raport: pagina.raport,
    login: pagina.login,
    deconectare: pagina.deconectare,
};
const token = document.querySelector('meta[name="csrf-token"]').content;

const STADII = {
    nepreluata: { eticheta: "Nepreluată", clasa: "rosu" },
    in_lucru: { eticheta: "În lucru", clasa: "galben" },
    in_asteptare: { eticheta: "În așteptare", clasa: "albastru" },
    finalizata: { eticheta: "Finalizată", clasa: "verde" },
};

const TIPURI_EVENIMENT = {
    preluare: "Preluare",
    schimbare_stare: "Schimbare stare",
    predare: "Predare",
};
const TIPURI_MISCARE = {
    receptie: "Recepție",
    eliberare: "Eliberare",
    corectie: "Corecție",
    eliminare: "Eliminare",
    reintroducere: "Reintroducere",
};

const stare = { pagina: 1, total: 0, pePagina: 50 };

const formular = document.getElementById("filtre");
const corp = document.getElementById("corp");
const gol = document.getElementById("gol");
const sumar = document.getElementById("sumar");
const mesaj = document.getElementById("mesaj");
const dlg = document.getElementById("dlg");
const butonInapoi = document.getElementById("inapoi");
const butonInainte = document.getElementById("inainte");
const infoPagina = document.getElementById("pagina-info");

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

async function cere(url) {
    const raspuns = await fetch(url, {
        headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
        credentials: "same-origin",
        cache: "no-store",
    });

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

function parametri() {
    const p = new URLSearchParams();

    new FormData(formular).forEach((valoare, cheie) => {
        if (String(valoare).trim() !== "") {
            p.set(cheie, String(valoare).trim());
        }
    });

    return p;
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

function arataEroare(text) {
    mesaj.textContent = text;
    mesaj.className = "msg eroare";
    mesaj.hidden = false;
}

function badge(stadiu) {
    const s = STADII[stadiu];

    return el("span", { clasa: "stadiu " + s.clasa, text: s.eticheta });
}

function celulaOprire(r) {
    if (!r.oprita_la) {
        return el("td", { "data-label": "Oprire", text: "—" });
    }

    return el(
        "td",
        { "data-label": "Oprire" },
        el("div", { text: dataScurta(r.oprita_la) }),
        el("div", {
            clasa: r.reluata_la ? "mic ok" : "mic avertizare",
            text: r.reluata_la
                ? "Reluat: " + dataScurta(r.reluata_la)
                : "Încă oprit",
        }),
        el("div", { clasa: "mic", text: durata(r.minute_oprire) }),
    );
}

function deseneaza(randuri) {
    corp.replaceChildren(
        ...randuri.map((r) =>
            el(
                "tr",
                { clasa: "stadiu-" + r.stadiu },
                el("td", {
                    "data-label": "Raportată",
                    text: dataScurta(r.raportata_la),
                }),
                el(
                    "td",
                    { "data-label": "Echipament", clasa: "echipament" },
                    el("strong", { text: r.echipament }),
                    el("div", {
                        clasa: "mic",
                        text: r.hala + (r.activ ? "" : " · inactiv"),
                    }),
                ),
                el("td", {
                    "data-label": "Problemă",
                    clasa: "problema",
                    text: r.problema,
                }),
                el("td", {
                    "data-label": "Raportat de",
                    text: r.operator ?? "—",
                }),
                el("td", { "data-label": "Stadiu" }, badge(r.stadiu)),
                el("td", { "data-label": "Mecanic", text: r.mecanic ?? "—" }),
                celulaOprire(r),
                el("td", { "data-label": "Piese", text: r.piese ?? "—" }),
                el(
                    "td",
                    { clasa: "actiuni" },
                    el("button", {
                        type: "button",
                        clasa: "btn btn-secundar",
                        text: "Detalii",
                        onclick: () => deschide(r.id),
                    }),
                ),
            ),
        ),
    );
}

async function incarca() {
    mesaj.hidden = true;

    const p = parametri();

    p.set("pagina", String(stare.pagina));

    try {
        const raspuns = await cere(rute.date + "?" + p.toString());

        stare.total = raspuns.total;
        stare.pePagina = raspuns.pe_pagina;
        deseneaza(raspuns.randuri);

        const pagini = Math.max(
            1,
            Math.ceil(raspuns.total / raspuns.pe_pagina),
        );

        gol.hidden = raspuns.randuri.length > 0;
        sumar.textContent = raspuns.total + " sesizări găsite";
        infoPagina.textContent = "Pagina " + raspuns.pagina + " din " + pagini;
        butonInapoi.disabled = raspuns.pagina <= 1;
        butonInainte.disabled = raspuns.pagina >= pagini;
    } catch (eroare) {
        arataEroare(eroare.message);
    }
}

function rand(eticheta, valoare) {
    return el(
        "div",
        { clasa: "rand-detaliu" },
        el("span", { text: eticheta }),
        el("strong", { text: valoare || "—" }),
    );
}

async function deschide(id) {
    try {
        const d = await cere(rute.detalii + "?id_sesizare=" + id);
        const s = d.sesizare;

        document.getElementById("dlg-titlu").textContent =
            "Sesizarea #" + s.id + " · " + s.echipament;

        const continut = [
            rand(
                "Echipament",
                s.echipament + " · " + s.hala + " · prioritate " + s.prioritate,
            ),
            rand("Problemă raportată", s.problema),
            rand("Raportat de", s.operator),
            rand("Raportată la", dataScurta(s.raportata_la)),
            rand("Stadiu", STADII[s.stadiu].eticheta),
            rand("Mecanic", s.mecanic),
        ];

        if (s.preluata_la) {
            continut.push(rand("Preluată la", dataScurta(s.preluata_la)));
        }

        if (s.finalizata_la) {
            continut.push(rand("Finalizată la", dataScurta(s.finalizata_la)));
        }

        if (s.oprita_la) {
            continut.push(rand("Oprit la", dataScurta(s.oprita_la)));
            continut.push(
                rand(
                    "Producție",
                    s.reluata_la
                        ? "Reluată la " + dataScurta(s.reluata_la)
                        : "Încă oprită",
                ),
            );
            continut.push(rand("Durată oprire", durata(s.minute_oprire)));
        }

        if (s.constatari) {
            continut.push(rand("Constatări", s.constatari));
        }

        if (s.lucrari) {
            continut.push(rand("Lucrări", s.lucrari));
        }

        continut.push(el("h3", { text: "Evenimente intervenție" }));

        if (d.evenimente.length === 0) {
            continut.push(
                el("p", {
                    clasa: "mic-text",
                    text: "Nu există evenimente (sesizarea nu a fost preluată).",
                }),
            );
        } else {
            continut.push(
                el(
                    "ul",
                    { clasa: "cronologie" },
                    ...d.evenimente.map((ev) => {
                        const schimbare = ev.stare_noua
                            ? (ev.stare_veche
                                  ? (STADII[ev.stare_veche]?.eticheta ??
                                        ev.stare_veche) + " → "
                                  : "") +
                              (STADII[ev.stare_noua]?.eticheta ?? ev.stare_noua)
                            : "";
                        const predare =
                            ev.tip_eveniment === "predare"
                                ? (ev.mecanic_vechi ?? "—") +
                                  " → " +
                                  (ev.mecanic_nou ?? "—")
                                : "";

                        return el(
                            "li",
                            {},
                            el("strong", {
                                text:
                                    dataScurta(ev.inregistrat_la) +
                                    " · " +
                                    (TIPURI_EVENIMENT[ev.tip_eveniment] ??
                                        ev.tip_eveniment),
                            }),
                            el("div", {
                                text: [ev.autor, schimbare, predare]
                                    .filter(Boolean)
                                    .join(" · "),
                            }),
                            ev.observatii
                                ? el("div", {
                                      clasa: "mic-text",
                                      text: ev.observatii,
                                  })
                                : null,
                        );
                    }),
                ),
            );
        }

        continut.push(el("h3", { text: "Piese și mișcări de stoc" }));

        if (d.miscari.length === 0) {
            continut.push(
                el("p", {
                    clasa: "mic-text",
                    text: "Nicio piesă asociată intervenției.",
                }),
            );
        } else {
            continut.push(
                el(
                    "ul",
                    { clasa: "cronologie" },
                    ...d.miscari.map((m) =>
                        el(
                            "li",
                            {},
                            el("strong", {
                                text:
                                    dataScurta(m.inregistrata_la) +
                                    " · " +
                                    (TIPURI_MISCARE[m.tip] ?? m.tip) +
                                    " · " +
                                    m.cod_articol +
                                    " (" +
                                    m.variatie_cantitate +
                                    ")",
                            }),
                            el("div", {
                                text:
                                    m.articol +
                                    (m.utilizator ? " · " + m.utilizator : ""),
                            }),
                            m.motiv
                                ? el("div", {
                                      clasa: "mic-text",
                                      text: m.motiv,
                                  })
                                : null,
                        ),
                    ),
                ),
            );
        }

        document.getElementById("dlg-corp").replaceChildren(...continut);
        dlg.showModal();
    } catch (eroare) {
        arataEroare(eroare.message);
    }
}

function formatData(data) {
    const an = data.getFullYear();
    const luna = String(data.getMonth() + 1).padStart(2, "0");
    const zi = String(data.getDate()).padStart(2, "0");

    return an + "-" + luna + "-" + zi;
}

document.querySelectorAll(".perioade .chip").forEach((buton) => {
    buton.addEventListener("click", () => {
        document
            .querySelectorAll(".perioade .chip")
            .forEach((c) => c.classList.toggle("activ", c === buton));

        const perioada = buton.dataset.perioada;

        if (perioada === "tot") {
            formular.elements.de_la.value = "";
            formular.elements.pana_la.value = "";
        } else {
            const acum = new Date();
            const inceput = new Date();

            inceput.setDate(acum.getDate() - Number(perioada));
            formular.elements.de_la.value = formatData(inceput);
            formular.elements.pana_la.value = formatData(acum);
        }

        stare.pagina = 1;
        incarca();
    });
});

let intarziere = null;

formular.addEventListener("input", (eveniment) => {
    if (
        eveniment.target.name === "de_la" ||
        eveniment.target.name === "pana_la"
    ) {
        document
            .querySelectorAll(".perioade .chip")
            .forEach((c) => c.classList.remove("activ"));
    }

    clearTimeout(intarziere);
    intarziere = setTimeout(() => {
        stare.pagina = 1;
        incarca();
    }, 350);
});

formular.addEventListener("submit", (eveniment) => eveniment.preventDefault());

butonInapoi.addEventListener("click", () => {
    stare.pagina = Math.max(1, stare.pagina - 1);
    incarca();
});

butonInainte.addEventListener("click", () => {
    stare.pagina += 1;
    incarca();
});

document.getElementById("btn-raport").addEventListener("click", () => {
    window.location.href = rute.raport + "?" + parametri().toString();
});

document.querySelectorAll("[data-inchide]").forEach((buton) => {
    buton.addEventListener("click", () => buton.closest("dialog")?.close());
});

document
    .getElementById("btn-deconectare")
    .addEventListener("click", async () => {
        try {
            await fetch(rute.deconectare, {
                method: "POST",
                headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
                credentials: "same-origin",
            });
        } catch (eroare) {
            // Trimitem utilizatorul la autentificare chiar daca cererea esueaza.
        }

        window.location.href = rute.login;
    });

// Daca pagina e deschisa din butonul "Istoric" al unui echipament, filtram direct pe el.
const echipamentCerut = new URLSearchParams(window.location.search).get(
    "id_echipament",
);

if (echipamentCerut && formular.elements.id_echipament) {
    formular.elements.id_echipament.value = echipamentCerut;
}

incarca();
