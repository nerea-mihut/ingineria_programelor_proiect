"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const butoaneToggle = document.querySelectorAll(".btn-toggle-reluare");
    const butoaneAnulare = document.querySelectorAll(".btn-cancel-reluare");
    const randuri = Array.from(document.querySelectorAll("tr.rand-sesizare"));
    const cautare = document.getElementById("search-sesizari");
    const filtruStare = document.getElementById("filter-stare");

    function normalizeaza(text) {
        return String(text)
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .toLowerCase()
            .trim();
    }

    function butonPentruRand(rand) {
        return document.querySelector('.btn-toggle-reluare[data-target="' + rand.id + '"]');
    }

    function inchideDropdown(rand) {
        if (!rand) {
            return;
        }

        rand.classList.add("is-hidden");

        const input = rand.querySelector('input[name="reluata_la"]');

        if (input) {
            input.value = "";
        }

        const buton = butonPentruRand(rand);

        if (buton) {
            buton.setAttribute("aria-expanded", "false");
        }
    }

    butoaneToggle.forEach((buton) => {
        buton.addEventListener("click", () => {
            const rand = document.getElementById(buton.dataset.target);

            if (!rand) {
                return;
            }

            if (!rand.classList.contains("is-hidden")) {
                inchideDropdown(rand);
                return;
            }

            document.querySelectorAll(".reluare-dropdown-row:not(.is-hidden)").forEach((altRand) => {
                if (altRand !== rand) {
                    inchideDropdown(altRand);
                }
            });

            rand.classList.remove("is-hidden");
            buton.setAttribute("aria-expanded", "true");

            const input = rand.querySelector('input[type="datetime-local"]');

            if (input) {
                input.focus();
            }
        });
    });

    butoaneAnulare.forEach((buton) => {
        buton.addEventListener("click", () => {
            inchideDropdown(document.getElementById(buton.dataset.target));
        });
    });

    function aplicaFiltre() {
        const termen = normalizeaza(cautare ? cautare.value : "");
        const stareAleasa = filtruStare ? filtruStare.value : "all";

        randuri.forEach((rand) => {
            const potrivesteText =
                termen === "" ||
                normalizeaza(rand.dataset.echipament).includes(termen) ||
                normalizeaza(rand.dataset.descriere).includes(termen);
            const potrivesteStare = stareAleasa === "all" || rand.dataset.stare === stareAleasa;

            if (potrivesteText && potrivesteStare) {
                rand.classList.remove("is-hidden");
                return;
            }

            rand.classList.add("is-hidden");
            inchideDropdown(document.getElementById("dropdown-" + rand.dataset.sesizare));
        });
    }

    if (cautare) {
        cautare.addEventListener("input", aplicaFiltre);
    }

    if (filtruStare) {
        filtruStare.addEventListener("change", aplicaFiltre);
    }

    document.querySelectorAll(".reluare-inline-form").forEach((formular) => {
        formular.addEventListener("submit", () => {
            const buton = formular.querySelector(".btn-confirm-reluare");

            if (buton) {
                buton.disabled = true;
                buton.textContent = "Se confirmă…";
            }
        });
    });
});
