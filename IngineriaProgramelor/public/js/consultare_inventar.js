"use strict";

// Consultare inventar piese.
// Afiseaza doar piesele active, amplasarea si cantitatea utilizabila disponibila.
const pagina = document.body.dataset;
const token = document.querySelector('meta[name="csrf-token"]').content;

const rute = {
    date: pagina.date,
    login: pagina.login,
    deconectare: pagina.deconectare,
};

const stare = {
    articole: [],
    filtru: "",
    categorie: "",
    doarDisponibile: false,
};

const corpTabel = document.getElementById("corp-tabel");
const mesajGol = document.getElementById("mesaj-gol");
const sumar = document.getElementById("sumar");
const cautare = document.getElementById("cautare");
const filtruCategorie = document.getElementById("filtru-categorie");
const bifaDisponibile = document.getElementById("doar-disponibile");

// ----- Ajutatoare -----

function el(eticheta, optiuni = {}, ...copii) {
    const element = document.createElement(eticheta);

    Object.entries(optiuni).forEach(([cheie, valoare]) => {
        if (cheie === "clasa") {
            element.className = valoare;
        } else if (cheie === "text") {
            element.textContent = valoare;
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


async function incarca() {
    const raspuns = await cere(rute.date);
    stare.articole = Array.isArray(raspuns.articole) ? raspuns.articole : [];
    populeazaCategorii();
    deseneaza();
}

function populeazaCategorii() {
    const categorii = [
        ...new Set(stare.articole.map((a) => a.categorie).filter(Boolean)),
    ].sort((a, b) => a.localeCompare(b, "ro"));

    filtruCategorie.replaceChildren(
        el("option", { value: "", text: "Toate categoriile" }),
        ...categorii.map((cat) => el("option", { value: cat, text: cat })),
    );
}

function seIncadreaza(articol) {
    if (stare.doarDisponibile && articol.utilizabil <= 0) {
        return false;
    }

    if (stare.categorie !== "" && articol.categorie !== stare.categorie) {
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

// Locurile in care exista piese utilizabile.
function amplasare(articol) {
    const locuri = articol.pozitii
        .filter((p) => p.cantitate > 0)
        .map(
            (p) =>
                p.hala +
                " · Rotomat " +
                p.rotomat +
                " / Raft " +
                p.raft +
                " (" +
                p.cantitate +
                " buc.)",
        );

    return locuri.length > 0 ? locuri.join(", ") : "—";
}

function etichetaStoc(articol) {
    if (articol.utilizabil <= 0) {
        return el("span", { clasa: "eticheta arhivat", text: "Indisponibil" });
    }

    if (articol.utilizabil <= articol.prag_minim) {
        return el("span", { clasa: "eticheta scazut", text: "Stoc scăzut" });
    }

    return el("span", { clasa: "eticheta ok", text: "Disponibil" });
}

function randArticol(articol) {
    return el(
        "tr",
        {},
        el("td", { clasa: "cod", text: articol.cod }),
        el("td", { text: articol.denumire }),
        el("td", { text: articol.producator || "—" }),
        el("td", { text: articol.categorie || "—" }),
        el("td", { text: amplasare(articol) }),
        el("td", { clasa: "nr", text: articol.utilizabil + " buc." }),
        el("td", {}, etichetaStoc(articol)),
    );
}

function deseneaza() {
    const vizibile = stare.articole.filter(seIncadreaza);
    const disponibile = vizibile.filter((a) => a.utilizabil > 0).length;

    corpTabel.replaceChildren(...vizibile.map(randArticol));

    if (vizibile.length === 0) {
        mesajGol.textContent =
            stare.articole.length === 0
                ? "Nu există piese înregistrate în inventar."
                : "Nicio piesă nu corespunde criteriilor de căutare.";
        mesajGol.hidden = false;
    } else {
        mesajGol.hidden = true;
    }

    sumar.textContent =
        vizibile.length +
        (vizibile.length === 1 ? " piesă" : " piese") +
        " · " +
        disponibile +
        " în stoc";
}


cautare.addEventListener("input", () => {
    stare.filtru = cautare.value.trim();
    deseneaza();
});

filtruCategorie.addEventListener("change", () => {
    stare.categorie = filtruCategorie.value;
    deseneaza();
});

bifaDisponibile.addEventListener("change", () => {
    stare.doarDisponibile = bifaDisponibile.checked;
    deseneaza();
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

incarca().catch((eroare) => {
    mesajGol.textContent = eroare.message;
    mesajGol.hidden = false;
});