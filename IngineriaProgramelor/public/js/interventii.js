"use strict";

const pagina = document.body.dataset;
const token = document.querySelector('meta[name="csrf-token"]').content;

const rute = {
    date: pagina.date,
    preia: pagina.preia,
    actualizeaza: pagina.actualizeaza,
    login: pagina.login,
    deconectare: pagina.deconectare,
};

const stare = {
    sesizari: [],
    filtru: "",
    stare: "",
    doarActive: true,
};

let sesizareCurenta = null;
let timerAnunt = null;

const corpTabel = document.getElementById("corp-tabel");
const mesajGol = document.getElementById("mesaj-gol");
const sumar = document.getElementById("sumar");
const cautare = document.getElementById("cautare");
const filtruStare = document.getElementById("filtru-stare");
const bifaActive = document.getElementById("doar-active");
const anunt = document.getElementById("anunt");

const dlgInterventie = document.getElementById("dlg-interventie");
const formInterventie = document.getElementById("form-interventie");
const mesajInterventie = document.getElementById("mesaj-interventie");
const blocMotiv = document.getElementById("bloc-motiv");
const corpIstoric = document.getElementById("corp-istoric");
const golIstoric = document.getElementById("gol-istoric");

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
    stare.sesizari = Array.isArray(raspuns.sesizari) ? raspuns.sesizari : [];
    deseneaza();
}

function seIncadreaza(item) {
    if (stare.doarActive && item.stare_interventie === "finalizata") {
        return false;
    }

    if (stare.stare !== "" && item.stare_interventie !== stare.stare) {
        return false;
    }

    if (stare.filtru === "") {
        return true;
    }

    const cautat = normalizeaza(stare.filtru);

    return (
        normalizeaza(item.echipament_denumire || "").includes(cautat) ||
        normalizeaza(item.echipament_cod || "").includes(cautat) ||
        normalizeaza(item.echipament_hala || "").includes(cautat) ||
        normalizeaza(item.descriere_problema || "").includes(cautat) ||
        normalizeaza(item.mecanic_nume || "").includes(cautat)
    );
}

function etichetaPrioritate(prioritate) {
    if (prioritate === 1) {
        return el("span", { clasa: "eticheta scazut", text: "P1 · Critic" });
    }

    if (prioritate === 2) {
        return el("span", { clasa: "eticheta arhivat", text: "P2 · Medie" });
    }

    return el("span", { clasa: "eticheta", text: "P3 · Normală" });
}

function etichetaStadiu(stadiu) {
    if (stadiu === "in_lucru") {
        return el("span", { clasa: "eticheta", text: "În lucru" });
    }

    if (stadiu === "in_asteptare") {
        return el("span", { clasa: "eticheta scazut", text: "În așteptare" });
    }

    if (stadiu === "finalizata") {
        return el("span", { clasa: "eticheta ok", text: "Done" });
    }

    return el("span", { clasa: "eticheta arhivat", text: "Nepreluată" });
}

function descriereEchipament(item) {
    const cod = item.echipament_cod ? item.echipament_cod + " · " : "";
    const hala = item.echipament_hala ? " (" + item.echipament_hala + ")" : "";
    return cod + item.echipament_denumire + hala;
}

function randSesizare(item) {
    const esteNepreluata = item.id_interventie === null;

    const butoane = esteNepreluata
        ? [
              el("button", {
                  type: "button",
                  clasa: "btn btn-mic btn-primar",
                  text: "Preia",
                  onclick: (eveniment) => preiaSesizare(item, eveniment.currentTarget),
              }),
          ]
        : [
              el("button", {
                  type: "button",
                  clasa: "btn btn-mic",
                  text: item.stare_interventie === "finalizata" ? "Detalii" : "Precizează",
                  onclick: () => deschideInterventie(item.id_sesizare),
              }),
          ];

    const detaliiProblema = [item.descriere_problema];
    if (item.stare_interventie === "in_asteptare" && item.motiv_asteptare) {
        detaliiProblema.push(" [Motiv așteptare: " + item.motiv_asteptare + "]");
    }

    return el(
        "tr",
        {},
        el("td", {}, etichetaPrioritate(item.prioritate)),
        el("td", { clasa: "cod", text: descriereEchipament(item) }),
        el("td", { text: detaliiProblema.join("") }),
        el("td", { text: item.raportata_la || "—" }),
        el("td", { text: item.mecanic_nume || "—" }),
        el("td", {}, etichetaStadiu(item.stare_interventie)),
        el("td", { clasa: "actiuni" }, ...butoane),
    );
}

function deseneaza() {
    const vizibile = stare.sesizari.filter(seIncadreaza);
    const nepreluate = vizibile.filter((s) => s.stare_interventie === "nepreluata").length;
    const active = vizibile.filter(
        (s) => s.stare_interventie === "in_lucru" || s.stare_interventie === "in_asteptare",
    ).length;

    corpTabel.replaceChildren(...vizibile.map(randSesizare));

    if (vizibile.length === 0) {
        mesajGol.textContent =
            stare.sesizari.length === 0
                ? "Nu există sesizări înregistrate momentan."
                : "Nicio sesizare nu corespunde filtrelor selectate.";
        mesajGol.hidden = false;
    } else {
        mesajGol.hidden = true;
    }

    sumar.textContent =
        vizibile.length +
        (vizibile.length === 1 ? " sesizare" : " sesizări") +
        " · " +
        nepreluate +
        " nepreluate · " +
        active +
        " active";
}

// ----- Preluare sesizare -----

async function preiaSesizare(item, buton) {
    buton.disabled = true;

    try {
        const raspuns = await cere(rute.preia, {
            id_sesizare: item.id_sesizare,
        });

        await incarca();
        anunta(raspuns.mesaj);

        const actualizata = stare.sesizari.find((s) => s.id_sesizare === item.id_sesizare);
        if (actualizata && actualizata.id_interventie !== null) {
            deschideInterventie(actualizata.id_sesizare);
        }
    } catch (eroare) {
        anunta(eroare.message, true);
        buton.disabled = false;
    }
}

// ----- Dialog precizare constatari si stadiu -----

function deschideInterventie(idSesizare) {
    const item = stare.sesizari.find((s) => s.id_sesizare === idSesizare) ?? null;

    if (!item || item.id_interventie === null) {
        return;
    }

    sesizareCurenta = item;
    formInterventie.reset();
    ascundeMesaj(mesajInterventie);

    document.getElementById("titlu-interventie").textContent =
        "Intervenție #" + item.id_interventie + " · " + descriereEchipament(item);

    document.getElementById("meta-sesizare").textContent =
        "Raportată de " + (item.operator_nume || "Operator") + " la " + (item.raportata_la || "—");

    document.getElementById("text-sesizare").textContent = item.descriere_problema;

    const campuri = formInterventie.elements;
    campuri.stare.value = item.stare_interventie;
    campuri.motiv_asteptare.value = item.motiv_asteptare || "";
    campuri.constatari.value = item.constatari || "";
    campuri.lucrari_efectuate.value = item.lucrari_efectuate || "";

    actualizeazaCampMotiv();
    deseneazaIstoric(item.istoric || []);

    dlgInterventie.showModal();
    campuri.constatari.focus();
}

function actualizeazaCampMotiv() {
    const esteInAsteptare = formInterventie.elements.stare.value === "in_asteptare";
    blocMotiv.hidden = !esteInAsteptare;
    formInterventie.elements.motiv_asteptare.required = esteInAsteptare;
}

function etichetaActiuneIstoric(actiune) {
    const mapare = {
        preluata: "Preluată",
        actualizata: "Actualizată",
        in_asteptare: "În așteptare",
        reluata: "Reluată în lucru",
        finalizata: "Finalizată (Done)",
    };
    return mapare[actiune] ?? actiune;
}

function deseneazaIstoric(istoric) {
    corpIstoric.replaceChildren(
        ...istoric.map((rand) =>
            el(
                "tr",
                {},
                el("td", { text: rand.inregistrat_la || "—" }),
                el("td", { text: rand.autor || "—" }),
                el("td", { text: etichetaActiuneIstoric(rand.actiune) }),
                el("td", { text: rand.detalii || "—" }),
            ),
        ),
    );

    golIstoric.hidden = istoric.length > 0;
}

formInterventie.elements.stare.addEventListener("change", actualizeazaCampMotiv);

formInterventie.addEventListener("submit", async (eveniment) => {
    eveniment.preventDefault();

    const campuri = formInterventie.elements;

    ascundeMesaj(mesajInterventie);
    blocheaza(formInterventie, true);

    try {
        const raspuns = await cere(rute.actualizeaza, {
            id_interventie: sesizareCurenta.id_interventie,
            stare: campuri.stare.value,
            motiv_asteptare: campuri.motiv_asteptare.value,
            constatari: campuri.constatari.value,
            lucrari_efectuate: campuri.lucrari_efectuate.value,
        });

        await incarca();
        dlgInterventie.close();
        anunta(raspuns.mesaj);
    } catch (eroare) {
        mesajForm(mesajInterventie, eroare.message, "eroare");
    } finally {
        blocheaza(formInterventie, false);
    }
});

// ----- Evenimente generale -----

cautare.addEventListener("input", () => {
    stare.filtru = cautare.value.trim();
    deseneaza();
});

filtruStare.addEventListener("change", () => {
    stare.stare = filtruStare.value;
    deseneaza();
});

bifaActive.addEventListener("change", () => {
    stare.doarActive = bifaActive.checked;
    deseneaza();
});

document.querySelectorAll("[data-inchide]").forEach((buton) => {
    buton.addEventListener("click", () => buton.closest("dialog").close());
});

dlgInterventie.addEventListener("click", (eveniment) => {
    if (eveniment.target === dlgInterventie) {
        dlgInterventie.close();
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