document.addEventListener('DOMContentLoaded', () => {
    const selectHala = document.getElementById('select-hala');
    const selectEchipament = document.getElementById('select-echipament');
    const selectSesizare = document.getElementById('select-sesizare');
    const inputDescriere = document.getElementById('motiv-oprire');
    const formOprire = document.getElementById('form-oprire');
    const btnSubmit = document.getElementById('btn-inregistreaza-oprire');
    const anunt = document.getElementById('anunt');

    const optiuniEchipamente = selectEchipament
        ? Array.from(selectEchipament.querySelectorAll('option[value]:not([value=""])'))
        : [];

    const optiuniSesizari = selectSesizare
        ? Array.from(selectSesizare.querySelectorAll('option[value]:not([value=""])'))
        : [];

    // 1. Filtrează echipamentele în funcție de hala selectată
    function filtreazaEchipamente() {
        if (!selectHala || !selectEchipament) return;

        const halaAleasa = selectHala.value;
        const valoareCurenta = selectEchipament.value;
        let valoareRamasaValida = false;

        optiuniEchipamente.forEach((opt) => {
            const potriveste = !halaAleasa || opt.dataset.hala === halaAleasa;
            opt.hidden = !potriveste;
            opt.disabled = !potriveste;

            if (potriveste && opt.value === valoareCurenta) {
                valoareRamasaValida = true;
            }
        });

        if (!valoareRamasaValida) {
            selectEchipament.value = '';
        }

        filtreazaSesizari();
    }

    // 2. Filtrează sesizările existente pentru echipamentul selectat
    function filtreazaSesizari() {
        if (!selectEchipament || !selectSesizare) return;

        const echipamentAles = selectEchipament.value;
        const valoareCurenta = selectSesizare.value;
        let valoareRamasaValida = false;

        optiuniSesizari.forEach((opt) => {
            const potriveste = !echipamentAles || opt.dataset.echipament === echipamentAles;
            opt.hidden = !potriveste;
            opt.disabled = !potriveste;

            if (potriveste && opt.value === valoareCurenta) {
                valoareRamasaValida = true;
            }
        });

        if (!valoareRamasaValida) {
            selectSesizare.value = '';
        }

        actualizeazaObligativitateDescriere();
    }

    // 3. Descrierea e obligatorie doar dacă nu s-a selectat o sesizare existentă
    function actualizeazaObligativitateDescriere() {
        if (!selectSesizare || !inputDescriere) return;
        inputDescriere.required = selectSesizare.value === '';
    }

    if (selectHala) {
        selectHala.addEventListener('change', filtreazaEchipamente);
        filtreazaEchipamente();
    }

    if (selectEchipament) {
        selectEchipament.addEventListener('change', () => {
            const optSelectata = selectEchipament.selectedOptions[0];
            if (optSelectata && optSelectata.dataset.hala && selectHala && !selectHala.value) {
                selectHala.value = optSelectata.dataset.hala;
                filtreazaEchipamente();
                selectEchipament.value = optSelectata.value;
            }
            filtreazaSesizari();
        });
    }

    if (selectSesizare) {
        selectSesizare.addEventListener('change', actualizeazaObligativitateDescriere);
    }

    // 4. Previne dublu-submit-ul la înregistrarea opririi
    if (formOprire && btnSubmit) {
        formOprire.addEventListener('submit', () => {
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Se înregistrează…';
        });

        formOprire.addEventListener('reset', () => {
            requestAnimationFrame(() => {
                filtreazaEchipamente();
                btnSubmit.disabled = false;
                btnSubmit.textContent = 'Înregistrează oprirea';
            });
        });
    }

    // 5. Ascunde automat mesajul toast după 4.5 secunde
    if (anunt && anunt.classList.contains('vizibil')) {
        setTimeout(() => {
            anunt.classList.remove('vizibil');
        }, 4500);
    }
});