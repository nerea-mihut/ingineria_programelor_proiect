"use strict";

// Consultare inventar piese si eliberare stoc utilizabil
const pagina = document.body.dataset;
const token = document.querySelector('meta[name="csrf-token"]').content;

const rute = {
    date: pagina.date,
    elibereaza: pagina.elibereaza,
    login: pagina.login,
    deconectare: pagina.deconectare,
};

const stare = {
    articole: [],
    filtru: "",
    categorie: "",
    doarDisponibile: false,
};

let articolCurent = null;
let timerAnunt = null;

const corpTabel = document.getElementById("corp-tabel");
const mesajGol = document.getElementById("mesaj-gol");
const sumar = document.getElementById("sumar");
const cautare = document.getElementById("cautare");
const filtruCategorie = document.getElementById("filtru-categorie");
const bifaDisponibile = document.getElementById("doar-disponibile");
const anunt = document.getElementById("anunt");

const dlgEliberare = document.getElementById("dlg-eliberare");
const formEliberare = document.getElementById("form-eliberare");
const mesajEliberare = document.getElementById("mesaj-eliberare");
const corpPozitii = document.getElementById("corp-pozitii");
const golPozitii = document.getElementById("gol-pozitii");
const btnSalveazaEliberare = document.getElementById("btn-salveaza-eliberare");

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

function blocheaza(formular, blocat) {
    formular.querySelectorAll('button[type="submit"]').forEach((buton) => {
        buton.disabled = blocat;
    });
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

// ----- Tabel -----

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

    const selectieAnterioara = filtruCategorie.value;

    filtruCategorie.replaceChildren(
        el("option", { value: "", text: "Toate categoriile" }),
        ...categorii.map((cat) => el("option", { value: cat, text: cat })),
    );

    if (categorii.includes(selectieAnterioara)) {
        filtruCategorie.value = selectieAnterioara;
    }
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
    const areStoc = articol.utilizabil > 0 && articol.pozitii.length > 0;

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
        el(
            "td",
            { clasa: "actiuni" },
            el("button", {
                type: "button",
                clasa: "btn btn-mic",
                text: "Scade stoc",
                disabled: !areStoc,
                onclick: () => deschideEliberare(articol.id),
            }),
        ),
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

// ----- Dialog scadere / eliberare stoc -----

function articolDupaId(id) {
    return stare.articole.find((a) => a.id === id) ?? null;
}

function deschideEliberare(id) {
    const articol = articolDupaId(id);

    if (!articol) {
        return;
    }

    articolCurent = articol;
    formEliberare.reset();
    ascundeMesaj(mesajEliberare);
    deseneazaPozitii();
    dlgEliberare.showModal();
    formEliberare.elements.cantitate.focus();
}

function deseneazaPozitii() {
    document.getElementById("titlu-eliberare").textContent =
        "Scade stoc · " + articolCurent.cod + " · " + articolCurent.denumire;

    const pozitiiDisponibile = articolCurent.pozitii.filter((p) => p.cantitate > 0);

    corpPozitii.replaceChildren(
        ...pozitiiDisponibile.map((pozitie) =>
            el(
                "tr",
                {},
                el("td", { text: pozitie.hala }),
                el("td", { text: pozitie.rotomat }),
                el("td", { text: pozitie.raft }),
                el("td", { clasa: "nr", text: pozitie.cantitate + " buc." }),
            ),
        ),
    );

    const arePozitii = pozitiiDisponibile.length > 0;
    golPozitii.hidden = arePozitii;
    btnSalveazaEliberare.disabled = !arePozitii;

    const selector = formEliberare.elements.pozitie;
    const anterior = selector.value;

    selector.replaceChildren(
        ...pozitiiDisponibile.map((pozitie) =>
            el("option", {
                value: pozitie.id_stoc,
                text:
                    pozitie.hala +
                    " · Rotomat " +
                    pozitie.rotomat +
                    " · Raft " +
                    pozitie.raft +
                    " (" +
                    pozitie.cantitate +
                    " buc.)",
            }),
        ),
    );

    if ([...selector.options].some((opt) => opt.value === anterior)) {
        selector.value = anterior;
    }

    actualizeazaMaximCantitate();
}

function actualizeazaMaximCantitate() {
    const idStoc = Number(formEliberare.elements.pozitie.value);
    const pozitie = articolCurent.pozitii.find((p) => p.id_stoc === idStoc);

    if (pozitie) {
        formEliberare.elements.cantitate.max = String(pozitie.cantitate);
    } else {
        formEliberare.elements.cantitate.removeAttribute("max");
    }
}

formEliberare.elements.pozitie.addEventListener("change", actualizeazaMaximCantitate);

formEliberare.addEventListener("submit", async (eveniment) => {
    eveniment.preventDefault();

    const campuri = formEliberare.elements;

    ascundeMesaj(mesajEliberare);
    blocheaza(formEliberare, true);

    try {
        const raspuns = await cere(rute.elibereaza, {
            id_articol: articolCurent.id,
            id_stoc: Number(campuri.pozitie.value),
            cantitate: Number(campuri.cantitate.value),
            motiv: campuri.motiv.value,
        });

        await incarca();
        articolCurent = articolDupaId(articolCurent.id);

        campuri.cantitate.value = "";
        campuri.motiv.value = "";

        if (articolCurent && articolCurent.utilizabil > 0) {
            deseneazaPozitii();
            mesajForm(mesajEliberare, raspuns.mesaj, "ok");
        } else {
            dlgEliberare.close();
            anunta(raspuns.mesaj);
        }
    } catch (eroare) {
        // Pastreaza datele introduse in formular pentru corectare rapida (RNF-008).
        mesajForm(mesajEliberare, eroare.message, "eroare");
    } finally {
        blocheaza(formEliberare, false);
    }
});

// ----- Evenimente generale -----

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

document.querySelectorAll("[data-inchide]").forEach((buton) => {
    buton.addEventListener("click", () => buton.closest("dialog").close());
});

dlgEliberare.addEventListener("click", (eveniment) => {
    if (eveniment.target === dlgEliberare) {
        dlgEliberare.close();
    }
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