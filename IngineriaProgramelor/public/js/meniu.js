"use strict";

// Meniul din stanga sus (trei linii): pagina principala, modulele rolului,
// profil, schimbarea parolei si deconectarea.
// Se adauga automat in antetul oricarei pagini care il include.
(function () {
  const antet = document.querySelector(".topbar .brand, .bara .marca");

  if (!antet) {
    return;
  }

  const token = document.querySelector('meta[name="csrf-token"]')?.content ?? "";
  const CALE = {
    sesiune: "/sesiune",
    panou: "/panou",
    parola: "/schimbare-parola",
    deconectare: "/deconectare",
    login: "/login",
  };

  function el(eticheta, optiuni = {}, ...copii) {
    const element = document.createElement(eticheta);

    Object.entries(optiuni).forEach(([cheie, valoare]) => {
      if (cheie === "clasa") {
        element.className = valoare;
      } else if (cheie === "text") {
        element.textContent = valoare;
      } else if (cheie.startsWith("on")) {
        element.addEventListener(cheie.slice(2), valoare);
      } else if (valoare !== null && valoare !== undefined && valoare !== false) {
        element.setAttribute(cheie, valoare === true ? "" : valoare);
      }
    });

    copii.flat().forEach((copil) => {
      if (copil !== null && copil !== undefined) {
        element.append(copil.nodeType ? copil : document.createTextNode(String(copil)));
      }
    });

    return element;
  }

  const pictograma = () => {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("width", "20");
    svg.setAttribute("height", "20");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "2");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("aria-hidden", "true");

    const cale = document.createElementNS("http://www.w3.org/2000/svg", "path");
    cale.setAttribute("d", "M4 6h16M4 12h16M4 18h16");
    svg.append(cale);

    return svg;
  };

  // ----- Elemente -----

  const buton = el("button", {
    type: "button",
    clasa: "meniu-btn",
    "aria-label": "Deschide meniul",
    "aria-expanded": "false",
    "aria-controls": "meniu-lateral",
  }, pictograma());

  const fundal = el("div", { clasa: "meniu-fundal" });
  const zonaUtilizator = el("div", { clasa: "meniu-utilizator" }, el("span", { clasa: "meniu-estompat", text: "Se încarcă…" }));
  const zonaLegaturi = el("nav", { clasa: "meniu-legaturi", "aria-label": "Meniu principal" });
  const mesajMeniu = el("p", { clasa: "meniu-mesaj", hidden: true });

  const btnInchide = el("button", {
    type: "button",
    clasa: "meniu-inchide",
    "aria-label": "Închide meniul",
    text: "×",
  });

  const btnProfil = el("button", { type: "button", clasa: "meniu-actiune", text: "Profil" });
  const btnParola = el("a", { clasa: "meniu-actiune", href: CALE.parola, text: "Schimbă parola" });
  const btnDeconectare = el("button", { type: "button", clasa: "meniu-actiune pericol", text: "Deconectare" });

  const panou = el(
    "aside",
    { id: "meniu-lateral", clasa: "meniu-lateral", "aria-label": "Meniu", inert: true },
    el("div", { clasa: "meniu-cap" }, el("strong", { text: "Meniu" }), btnInchide),
    zonaUtilizator,
    zonaLegaturi,
    mesajMeniu,
    el("div", { clasa: "meniu-subsol" }, btnProfil, btnParola, btnDeconectare)
  );

  // ----- Fereastra "Profil" -----

  const campuriProfil = {
    nume: el("dd", { text: "—" }),
    email: el("dd", { text: "—" }),
    rol: el("dd", { text: "—" }),
    departament: el("dd", { text: "—" }),
  };

  const dialogProfil = el(
    "dialog",
    { clasa: "profil-dialog", "aria-labelledby": "profil-titlu" },
    el("h2", { id: "profil-titlu", text: "Profilul tău" }),
    el(
      "dl",
      { clasa: "profil-date" },
      el("div", {}, el("dt", { text: "Nume" }), campuriProfil.nume),
      el("div", {}, el("dt", { text: "Adresă de e-mail" }), campuriProfil.email),
      el("div", {}, el("dt", { text: "Rol" }), campuriProfil.rol),
      el("div", {}, el("dt", { text: "Departament" }), campuriProfil.departament)
    ),
    el(
      "div",
      { clasa: "profil-actiuni" },
      el("a", { clasa: "meniu-actiune", href: CALE.parola, text: "Schimbă parola" }),
      el("button", { type: "button", clasa: "meniu-actiune", text: "Închide", onclick: () => dialogProfil.close() })
    )
  );

  dialogProfil.addEventListener("click", (eveniment) => {
    if (eveniment.target === dialogProfil) {
      dialogProfil.close();
    }
  });

  // ----- Deschidere si inchidere -----

  function deschide() {
    panou.inert = false;
    panou.classList.add("deschis");
    fundal.classList.add("deschis");
    buton.setAttribute("aria-expanded", "true");
    btnInchide.focus();
  }

  function inchide() {
    panou.classList.remove("deschis");
    fundal.classList.remove("deschis");
    panou.inert = true;
    buton.setAttribute("aria-expanded", "false");
    buton.focus();
  }

  buton.addEventListener("click", () => (panou.classList.contains("deschis") ? inchide() : deschide()));
  btnInchide.addEventListener("click", inchide);
  fundal.addEventListener("click", inchide);

  document.addEventListener("keydown", (eveniment) => {
    if (eveniment.key === "Escape" && panou.classList.contains("deschis")) {
      inchide();
    }
  });

  btnProfil.addEventListener("click", () => {
    inchide();
    dialogProfil.showModal();
  });

  // ----- Deconectare -----
  // Daca pagina are deja butonul ei de deconectare (ascuns), folosim logica lui.

  btnDeconectare.addEventListener("click", async () => {
    const existent = document.getElementById("logout") || document.getElementById("btn-deconectare");

    if (existent) {
      existent.click();
      return;
    }

    try {
      await fetch(CALE.deconectare, {
        method: "POST",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
        credentials: "same-origin",
      });
    } catch (eroare) {
      // Chiar daca cererea esueaza, trimitem utilizatorul la autentificare.
    }

    window.location.href = CALE.login;
  });

  // ----- Date -----

  function legaturaPagina(titlu, ruta) {
    if (ruta) {
      return el("a", { clasa: "meniu-link", href: "/" + encodeURIComponent(ruta), text: titlu });
    }

    return el("span", { clasa: "meniu-link inactiv" }, titlu, el("small", { text: "În lucru" }));
  }

  function afiseaza(sesiune) {
    const { utilizator, module } = sesiune;

    zonaUtilizator.replaceChildren(
      el("strong", { text: utilizator.nume }),
      el("span", { clasa: "meniu-estompat", text: utilizator.rol_eticheta || utilizator.rol })
    );

    campuriProfil.nume.textContent = utilizator.nume || "—";
    campuriProfil.email.textContent = utilizator.email || "—";
    campuriProfil.rol.textContent = utilizator.rol_eticheta || utilizator.rol || "—";
    campuriProfil.departament.textContent = utilizator.departament || "—";

    const legaturi = [legaturaPagina("Pagina principală", CALE.panou.slice(1))];

    if (module.length > 0) {
      legaturi.push(el("p", { clasa: "meniu-titlu", text: "Modulele tale" }));
      module.forEach((modul) => legaturi.push(legaturaPagina(modul.titlu, modul.ruta)));
    }

    zonaLegaturi.replaceChildren(...legaturi);
    mesajMeniu.hidden = true;
  }

  async function incarca() {
    try {
      const raspuns = await fetch(CALE.sesiune, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
        cache: "no-store",
      });

      if (!raspuns.ok) {
        throw new Error("Sesiune indisponibila");
      }

      afiseaza(await raspuns.json());
    } catch (eroare) {
      zonaUtilizator.replaceChildren(el("span", { clasa: "meniu-estompat", text: "Cont" }));
      mesajMeniu.textContent = "Datele contului nu au putut fi încărcate.";
      mesajMeniu.hidden = false;
    }
  }

  // ----- Montare -----

  const invelis = el("div", { clasa: "antet-stanga" });
  antet.before(invelis);
  invelis.append(buton, antet);

  document.body.append(fundal, panou, dialogProfil);
  incarca();
})();
