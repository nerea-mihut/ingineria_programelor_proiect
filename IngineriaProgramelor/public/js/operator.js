document.addEventListener('DOMContentLoaded', () => {
    const inputDataOra = document.getElementById('data-ora');
    const selectHala = document.getElementById('select-hala');
    const selectEchipament = document.getElementById('select-echipament');
    const form = document.getElementById('form-raportare');
    const btnTrimite = document.getElementById('btn-trimite');
    const anunt = document.getElementById('anunt');

    // Salvăm toate opțiunile inițiale (fără prima opțiune „Selectează echipamentul…”)
    const toateEchipamentele = Array.from(selectEchipament.options).slice(1);

    function seteazaDataOraCurenta() {
        const acum = new Date();
        acum.setMinutes(acum.getMinutes() - acum.getTimezoneOffset());
        inputDataOra.value = acum.toISOString().slice(0, 16);
    }

    function filtreazaEchipamenteDupaHala() {
        const halaSelectata = selectHala.value;
        const valoareCurenta = selectEchipament.value;

        selectEchipament.innerHTML = '<option value="">Selectează echipamentul…</option>';

        toateEchipamentele.forEach((optiune) => {
            const halaOptiune = optiune.dataset.hala || '';
            if (!halaSelectata || halaOptiune === halaSelectata) {
                selectEchipament.appendChild(optiune.cloneNode(true));
            }
        });

        selectEchipament.value = valoareCurenta;
        if (selectEchipament.value !== valoareCurenta) {
            selectEchipament.value = '';
        }
    }

    // Inițializare la încărcarea paginii
    seteazaDataOraCurenta();
    filtreazaEchipamenteDupaHala();

    // Filtrare echipamente la schimbarea halei
    selectHala.addEventListener('change', filtreazaEchipamenteDupaHala);

    // Previne trimiterea dublă a formularului
    form.addEventListener('submit', () => {
        btnTrimite.disabled = true;
        btnTrimite.textContent = 'Se trimite…';
    });

    // Reinițializează ora și lista de echipamente la apăsarea butonului Resetează
    form.addEventListener('reset', () => {
        setTimeout(() => {
            seteazaDataOraCurenta();
            filtreazaEchipamenteDupaHala();
        }, 0);
    });

    // Ascunde mesajul verde de confirmare după 4 secunde
    if (anunt && anunt.classList.contains('vizibil')) {
        setTimeout(() => anunt.classList.remove('vizibil'), 4000);
    }
});