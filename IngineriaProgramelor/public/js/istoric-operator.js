"use strict";

const pagina = document.body.dataset;
const rute = {
    date: pagina.date,
    login: pagina.login,
};
const metaCsrf = document.querySelector('meta[name="csrf-token"]');
const token = metaCsrf ? metaCsrf.content : "";

const STADII = new Set([
    "nepreluata",
    "in_lucru",
    "in_asteptare",
    "finalizata",
]);

const stare = { pagina: 1, total: 0, pePagina: 50 };

const formular = document.getElementById("filtre");
const corp = document.getElementById("corp");
const gol = document.getElementById("gol");
const sumar = document.getElementById("sumar");
const mesaj = document.getElementById("mesaj");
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
        throw new Error(
            date.mesaj ||
                "Operația nu a reușit (răspuns de la server: " +
                    raspuns.status +
                    ").",
        );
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

function textSauLiniuta(valoare) {
    return valoare === null || valoare === undefined || String(valoare).trim() === ""
        ? "—"
        : String(valoare);
}

function clasaStadiu(stadiu) {
    return STADII.has(stadiu) ? stadiu : "nepreluata";
}

function arataEroare(text) {
    mesaj.textContent = text;
    mesaj.className = "msg eroare";
    mesaj.hidden = false;
}

function deseneaza(randuri) {
    corp.replaceChildren(
        ...(Array.isArray(randuri) ? randuri : []).map((r) => {
            const echipament = textSauLiniuta(
                r.echipament ?? r.denumire ?? r.cod,
            );
            const subtext = [r.cod, r.hala]
                .filter(
                    (valoare) =>
                        valoare !== null &&
                        valoare !== undefined &&
                        String(valoare).trim() !== "" &&
                        String(valoare) !== echipament,
                )
                .join(" · ");

            return el(
                "tr",
                { clasa: "stadiu-" + clasaStadiu(r.stadiu) },
                el(
                    "td",
                    { "data-label": "Echipament", clasa: "echipament" },
                    el("strong", { text: echipament }),
                    subtext
                        ? el("div", { clasa: "mic", text: subtext })
                        : null,
                ),
                el("td", {
                    "data-label": "Data/ora sesizare",
                    text: dataScurta(r.raportata_la),
                }),
                el("td", {
                    "data-label": "Operator",
                    text: textSauLiniuta(r.operator),
                }),
                el("td", {
                    "data-label": "Data/ora reluare",
                    text: dataScurta(r.reluata_la),
                }),
                el("td", {
                    "data-label": "Mecanic",
                    text: textSauLiniuta(r.mecanic),
                }),
                el("td", {
                    "data-label": "Defecțiune",
                    clasa: "problema",
                    text: textSauLiniuta(r.descriere_problema),
                }),
            );
        }),
    );
}

async function incarca() {
    mesaj.hidden = true;

    const p = parametri();

    p.set("pagina", String(stare.pagina));

    try {
        const raspuns = await cere(rute.date + "?" + p.toString());
        const randuri = Array.isArray(raspuns.randuri) ? raspuns.randuri : [];

        stare.total = Number(raspuns.total) || 0;
        stare.pePagina = Number(raspuns.pe_pagina) || 50;
        stare.pagina = Number(raspuns.pagina) || stare.pagina;

        deseneaza(randuri);

        const pagini = Math.max(
            1,
            Math.ceil(stare.total / stare.pePagina),
        );

        gol.hidden = randuri.length > 0;
        sumar.textContent =
            stare.total === 1
                ? "1 sesizare găsită"
                : stare.total + " sesizări găsite";
        infoPagina.textContent = "Pagina " + stare.pagina + " din " + pagini;
        butonInapoi.disabled = stare.pagina <= 1;
        butonInainte.disabled = stare.pagina >= pagini;
    } catch (eroare) {
        arataEroare(eroare.message || "Istoricul nu a putut fi încărcat.");
    }
}

function formatData(data) {
    const an = data.getFullYear();
    const luna = String(data.getMonth() + 1).padStart(2, "0");
    const zi = String(data.getDate()).padStart(2, "0");

    return an + "-" + luna + "-" + zi;
}

function curataPerioade() {
    document
        .querySelectorAll(".perioade .chip")
        .forEach((c) => c.classList.remove("activ"));
}

let intarziere = null;

function programeazaIncarcare(ms) {
    clearTimeout(intarziere);
    intarziere = setTimeout(() => {
        stare.pagina = 1;
        incarca();
    }, ms);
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

formular.addEventListener("input", (eveniment) => {
    if (
        eveniment.target.name === "de_la" ||
        eveniment.target.name === "pana_la"
    ) {
        curataPerioade();
    }

    programeazaIncarcare(350);
});

formular.addEventListener("change", (eveniment) => {
    if (
        eveniment.target.name === "de_la" ||
        eveniment.target.name === "pana_la"
    ) {
        curataPerioade();
    }

    programeazaIncarcare(eveniment.target.name === "id_echipament" ? 0 : 350);
});

formular.addEventListener("submit", (eveniment) => eveniment.preventDefault());

butonInapoi.addEventListener("click", () => {
    if (stare.pagina <= 1) {
        return;
    }

    stare.pagina = Math.max(1, stare.pagina - 1);
    incarca();
});

butonInainte.addEventListener("click", () => {
    if (butonInainte.disabled) {
        return;
    }

    stare.pagina += 1;
    incarca();
});

incarca();
