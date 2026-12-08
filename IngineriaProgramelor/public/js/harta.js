"use strict";

// Harta halei: doar afisare. Starea utilajelor se reimprospateaza automat.
const hala = document.getElementById("hala");
const indicator = document.getElementById("stare-conexiune");
const INTERVAL_MS = 5000;
const ESECURI_PANA_LA_NECUNOSCUT = 3;
const STARI = ["necunoscut", "verde", "galben", "rosu"];

let ruleaza = false;
let esecuri = 0;

function seteazaStare(element, stare, inAsteptare) {
    STARI.forEach((s) => element.classList.toggle("stare-" + s, s === stare));
    element.classList.toggle("in-asteptare", inAsteptare);
}

function aplica(date) {
    const primite = new Map(date.utilaje.map((u) => [u.cod, u]));

    hala.querySelectorAll(".utilaj").forEach((element) => {
        const utilaj = primite.get(element.dataset.cod);

        seteazaStare(
            element,
            utilaj ? utilaj.stare : "necunoscut",
            utilaj ? utilaj.in_asteptare === true : false,
        );
    });

    esecuri = 0;
    indicator.classList.remove("eroare");
    indicator.textContent = "Actualizat la " + date.actualizat;
}

function marcheazaEroare() {
    esecuri += 1;
    indicator.classList.add("eroare");
    indicator.textContent = "Conexiune pierdută, se reîncearcă…";

    if (esecuri >= ESECURI_PANA_LA_NECUNOSCUT) {
        hala.querySelectorAll(".utilaj").forEach((element) =>
            seteazaStare(element, "necunoscut", false),
        );
    }
}

async function actualizeaza() {
    if (ruleaza) {
        return;
    }

    ruleaza = true;

    try {
        const raspuns = await fetch(hala.dataset.url, {
            headers: { Accept: "application/json" },
            cache: "no-store",
            credentials: "same-origin",
        });

        if (
            raspuns.redirected ||
            raspuns.status === 401 ||
            raspuns.status === 403
        ) {
            window.location.href = "/login";
            return;
        }

        if (!raspuns.ok) {
            throw new Error("Raspuns neasteptat");
        }

        aplica(await raspuns.json());
    } catch (eroare) {
        marcheazaEroare();
    } finally {
        ruleaza = false;
    }
}

actualizeaza();
setInterval(actualizeaza, INTERVAL_MS);
