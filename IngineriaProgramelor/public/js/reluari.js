"use strict";

const pagina = document.body.dataset;
const rute = {
    date: pagina.date || "",
    login: pagina.login || "",
};

const STARI = {
    finalizata: { eticheta: "Finalizată (Gata de reluare)", rang: 0 },
    nepreluata: { eticheta: "Nepreluată", rang: 1 },
    in_lucru: { eticheta: "În lucru", rang: 2 },
    in_asteptare: { eticheta: "În așteptare", rang: 3 },
};

const metaCsrf = document.querySelector('meta[name="csrf-token"]');
const token = metaCsrf ? metaCsrf.content : "";

const matrice = document.getElementById("matrice-reluari");
const dlg = document.getElementById("dlg-reluare");
const dlgTitlu = document.getElementById("dlg-titlu");
const dlgForm = document.getElementById("dlg-form-reluare");
const dlgReluataLa = document.getElementById("dlg-reluata-la");
const dlgEroare = document.getElementById("dlg-eroare");
const dlgInfo = document.getElementById("dlg-info-asteptare");
const btnConfirma = dlgForm.querySelector(".btn-confirm-reluare");
const cautare = document.getElementById("search-sesizari");
const filtruStare = document.getElementById("filter-stare");
const sumar = document.getElementById("sumar");
const actualizare = document.getElementById("actualizare");
const gol = document.getElementById("gol");
const golFiltru = document.getElementById("gol-filtru");
const mesaj = document.getElementById("mesaj");

const stare = {
    sesizari: [],
    filtru: filtruStare ? filtruStare.value : "finalizata",
    text: "",
    deschis: null,
};

let reiaVerificata = false;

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

function infoStare(cheie) {
    return (
        STARI[cheie] ?? {
            eticheta: cheie || "Stare necunoscută",
            rang: 99,
        }
    );
}

function normalizeaza(text) {
    return String(text ?? "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase()
        .trim();
}

async function cere(url) {
    const raspuns = await fetch(url, {
        method: "GET",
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

function arataMesaj(text) {
    mesaj.textContent = text;
    mesaj.hidden = false;
}

function seteazaText(id, valoare) {
    const camp = document.getElementById(id);

    if (camp) {
        camp.textContent =
            valoare === null || valoare === undefined || valoare === ""
                ? "—"
                : String(valoare);
    }
}

function deseneaza() {
    const termen = normalizeaza(stare.text);
    const lista = stare.sesizari
        .filter((s) => {
            const potrivesteText =
                termen === "" ||
                normalizeaza(s.echipament).includes(termen) ||
                normalizeaza(s.descriere_problema).includes(termen);
            const potrivesteStare =
                stare.filtru === "all" ||
                s.stare_interventie === stare.filtru;

            return potrivesteText && potrivesteStare;
        })
        .sort(
            (x, y) =>
                infoStare(x.stare_interventie).rang -
                infoStare(y.stare_interventie).rang,
        );

    matrice.replaceChildren(
        ...lista.map((s) => {
            const info = infoStare(s.stare_interventie);
            const echipament = s.echipament || "—";

            return el(
                "button",
                {
                    type: "button",
                    clasa: "patrat stadiu-" + s.stare_interventie,
                    "aria-label":
                        "#" +
                        s.id_sesizare +
                        " " +
                        echipament +
                        ", " +
                        info.eticheta,
                    onclick: () => deschideDialog(s),
                },
                el("span", {
                    clasa: "patrat-prio",
                    text: "#" + s.id_sesizare,
                }),
                el("strong", { clasa: "patrat-cod", text: echipament }),
                el("span", {
                    clasa: "patrat-hala",
                    text: s.descriere_problema || "—",
                }),
                el("span", { clasa: "patrat-stadiu", text: info.eticheta }),
            );
        }),
    );

    const total = stare.sesizari.length;
    const gata = stare.sesizari.filter(
        (s) => s.stare_interventie === "finalizata",
    ).length;

    sumar.textContent =
        lista.length + " sesizări · " + gata + " gata de reluare";
    gol.hidden = total > 0;
    golFiltru.hidden = !(total > 0 && lista.length === 0);
}

function deschideDialog(s) {
    stare.deschis = s.id_sesizare;

    const info = infoStare(s.stare_interventie);
    const echipament = s.echipament || "—";

    dlgTitlu.textContent = "Sesizarea #" + s.id_sesizare + " · " + echipament;

    seteazaText("dlg-echipament", echipament);
    seteazaText("dlg-problema", s.descriere_problema);
    seteazaText("dlg-raportata", s.raportata_la);
    seteazaText("dlg-stare", info.eticheta);

    const randFinalizata = document.getElementById("dlg-rand-finalizata");
    const randConstatari = document.getElementById("dlg-rand-constatari");
    const randLucrari = document.getElementById("dlg-rand-lucrari");

    randFinalizata.hidden = !s.finalizata_la;
    randConstatari.hidden = !s.constatari;
    randLucrari.hidden = !s.lucrari;

    seteazaText("dlg-finalizata", s.finalizata_la);
    seteazaText("dlg-constatari", s.constatari);
    seteazaText("dlg-lucrari", s.lucrari);

    dlgEroare.textContent = "";
    dlgEroare.hidden = true;
    btnConfirma.disabled = false;
    btnConfirma.textContent = "Confirmă reluarea";

    if (s.poate_fi_reluata) {
        dlgForm.action = s.action_url || "";
        dlgForm.hidden = false;
        dlgInfo.hidden = true;
        dlgReluataLa.disabled = false;
        dlgReluataLa.value = "";
    } else {
        dlgForm.hidden = true;
        dlgForm.removeAttribute("action");
        dlgInfo.hidden = false;
        dlgReluataLa.value = "";
        dlgReluataLa.disabled = true;
    }

    if (!dlg.open) {
        dlg.showModal();
    }
}

async function incarca() {
    const raspuns = await cere(rute.date);

    stare.sesizari = Array.isArray(raspuns.sesizari) ? raspuns.sesizari : [];
    mesaj.hidden = true;
    deseneaza();

    const acum = new Date();
    actualizare.textContent =
        "Actualizat la " +
        String(acum.getHours()).padStart(2, "0") +
        ":" +
        String(acum.getMinutes()).padStart(2, "0");

    if (!reiaVerificata) {
        reiaVerificata = true;

        const idDeschis = dlg.dataset.openSesizare;

        if (idDeschis) {
            const s = stare.sesizari.find(
                (x) => String(x.id_sesizare) === String(idDeschis),
            );

            if (s) {
                deschideDialog(s);

                if (!dlgReluataLa.disabled) {
                    dlgReluataLa.value = dlg.dataset.oldReluata || "";
                }

                if (dlg.dataset.reluataError) {
                    dlgEroare.textContent = dlg.dataset.reluataError;
                    dlgEroare.hidden = false;
                }
            }
        }
    }
}

cautare.addEventListener("input", () => {
    stare.text = cautare.value;
    deseneaza();
});

filtruStare.addEventListener("change", () => {
    stare.filtru = filtruStare.value;
    deseneaza();
});

document.querySelectorAll("[data-inchide]").forEach((buton) => {
    buton.addEventListener("click", () => buton.closest("dialog")?.close());
});

dlg.addEventListener("close", () => {
    stare.deschis = null;
    dlgEroare.textContent = "";
    dlgEroare.hidden = true;
    btnConfirma.disabled = false;
    btnConfirma.textContent = "Confirmă reluarea";
});

dlgForm.addEventListener("submit", () => {
    btnConfirma.disabled = true;
    btnConfirma.textContent = "Se confirmă…";
});

window.addEventListener("pageshow", (eveniment) => {
    if (eveniment.persisted) {
        btnConfirma.disabled = false;
        btnConfirma.textContent = "Confirmă reluarea";
    }
});

setInterval(() => {
    if (!document.hidden && !dlg.open) {
        incarca().catch(() => {});
    }
}, 30000);

incarca().catch((eroare) => arataMesaj(eroare.message));
