"use strict";
// Interacțiunile View-ului pentru pagina „Administrare conturi”.
// Serverul verifică la fiecare operație că cel autentificat este administrator general.
// Folosește funcțiile din comun.js.

let roluri = [];
let toateConturile = [];
let ultimulMesajCreat = "";
let cronometruMesaj = 0;

const mesaj = document.getElementById("toast");
const formCreare = document.getElementById("create-account-form");
const createName = document.getElementById("create-name");
const createEmail = document.getElementById("create-email");
const createRol = document.getElementById("create-rol");
const createDepartament = document.getElementById("create-departament");
const createSubmit = document.getElementById("create-submit");
const createdBox = document.getElementById("created-account-box");
const filterSearch = document.getElementById("filter-search");
const filterDepartment = document.getElementById("filter-department");
const filterRole = document.getElementById("filter-role");
const filterStatus = document.getElementById("filter-status");
const noAccountsFiltered = document.getElementById("no-accounts-filtered");

function normalizeazaText(text) {
  return String(text || "")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase();
}

function genereazaEmailInstitutional(nume, domeniu) {
  const dom = (domeniu || "").trim().toLowerCase().replace(/^@+/, "");
  const text = (nume || "").trim();

  if (!dom || !text) {
    return "";
  }

  const local = text
    .replace(/[łŁ]/g, "l")
    .replace(/[đĐ]/g, "d")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase()
    .replace(/[\s\-–—.]+/g, ".")
    .replace(/[^a-z0-9.]/g, "")
    .replace(/\.+/g, ".")
    .replace(/^\.+|\.+$/g, "");

  return local ? `${local}@${dom}` : "";
}

// ----- Elemente ajutătoare -----

function element(tag, clasa, text) {
  const nou = document.createElement(tag);

  if (clasa) {
    nou.className = clasa;
  }

  if (text !== undefined) {
    nou.textContent = text;
  }

  return nou;
}

function arataMesaj(text, eroare = false) {
  mesaj.textContent = text;
  mesaj.classList.toggle("error", eroare);
  mesaj.hidden = false;

  window.clearTimeout(cronometruMesaj);
  cronometruMesaj = window.setTimeout(() => {
    mesaj.hidden = true;
  }, 7000);
}

function buton(text, laApasare, principal = false) {
  const nou = element("button", principal ? "button primary" : "button", text);
  nou.type = "button";
  nou.addEventListener("click", () => laApasare(nou));

  return nou;
}

// Numele, e-mailul și un detaliu (data cererii) pentru un rând din listă.
function persoana(nume, email, detaliu) {
  const bloc = element("div", "person");
  bloc.append(element("strong", "", nume), element("span", "", email));

  if (detaliu) {
    bloc.append(element("span", "", detaliu));
  }

  return bloc;
}

// Cele două liste derulante: rolul și departamentele permise pentru rolul ales.
function alegereRolSiDepartament(numePersoana, rolCurent, departamentCurent) {
  const rol = element("select");
  rol.setAttribute("aria-label", "Rol pentru " + numePersoana);

  const departament = element("select");
  departament.setAttribute("aria-label", "Departament pentru " + numePersoana);

  // Fără rol ales încă, sau cu un rol pe care aplicația nu îl cunoaște.
  if (!roluri.some((unRol) => unRol.cod === rolCurent)) {
    const gol = new Option(rolCurent ? rolCurent + " (necunoscut)" : "Alege rolul", "");
    gol.disabled = true;
    gol.selected = true;
    rol.append(gol);
  }

  roluri.forEach((unRol) =>
    rol.append(new Option(unRol.eticheta, unRol.cod, false, unRol.cod === rolCurent)),
  );

  function actualizeazaDepartamentele(deSelectat) {
    const rolAles = roluri.find((unRol) => unRol.cod === rol.value);
    const permise = rolAles ? rolAles.departamente : [];

    departament.replaceChildren();

    if (permise.length === 0) {
      departament.append(new Option(rolAles ? "Fără departament" : "—", ""));
    }

    permise.forEach((nume) =>
      departament.append(new Option(nume, nume, false, nume === deSelectat)),
    );

    departament.disabled = permise.length < 2;
  }

  rol.addEventListener("change", () => actualizeazaDepartamentele(null));
  actualizeazaDepartamentele(departamentCurent);

  const eticheteaza = (text, lista) => {
    const eticheta = element("label", "choice", text);
    eticheta.append(lista);

    return eticheta;
  };

  return {
    rol,
    departament,
    campuri: [eticheteaza("Rol", rol), eticheteaza("Departament", departament)],
  };
}

// Trimite o operație, afișează rezultatul și reîncarcă listele.
async function executa(ruta, campuri, butonApasat) {
  butonApasat.disabled = true;

  const { reusit, date } = await cereServerului(ruta, campuri);

  butonApasat.disabled = false;

  if (!reusit) {
    arataMesaj(date.mesaj || "Operația nu a reușit.", true);
    return null;
  }

  await incarcaListele();

  if (date.mesaj) {
    arataMesaj(date.mesaj);
  }

  return date;
}

// ----- Cereri de cont -----

function randCerereCont(cerere) {
  const rand = element("li", "row");
  const alegere = alegereRolSiDepartament(cerere.nume_complet, "", null);

  const aproba = buton(
    "Aprobă",
    (apasat) =>
      executa(
        "aprobare-cerere-cont",
        {
          id_cerere: cerere.id_cerere,
          rol: alegere.rol.value,
          departament: alegere.departament.value,
        },
        apasat,
      ),
    true,
  );

  const respinge = buton("Respinge", (apasat) => {
    if (window.confirm("Respingi cererea de cont pentru " + cerere.nume_complet + "?")) {
      executa("respingere-cerere-cont", { id_cerere: cerere.id_cerere }, apasat);
    }
  });

  const actiuni = element("div", "row-actions");
  actiuni.append(aproba, respinge);

  rand.append(
    persoana(cerere.nume_complet, cerere.email, "Cerere din " + cerere.creata_la),
    ...alegere.campuri,
    actiuni,
  );

  return rand;
}

// ----- Creare cont direct -----

function actualizeazaDepartamenteCreare() {
  const rolAles = roluri.find((unRol) => unRol.cod === createRol.value);
  const permise = rolAles ? rolAles.departamente : [];

  createDepartament.replaceChildren();

  if (permise.length === 0) {
    createDepartament.append(new Option(rolAles ? "Fără departament" : "—", ""));
  }

  permise.forEach((nume) => createDepartament.append(new Option(nume, nume)));
  createDepartament.disabled = permise.length < 2;
}

function populeazaSelectCreare() {
  const valCurenta = createRol.value;
  createRol.replaceChildren();

  const gol = new Option("Alege rolul", "");
  gol.disabled = true;
  gol.selected = true;
  createRol.append(gol);

  roluri.forEach((unRol) =>
    createRol.append(new Option(unRol.eticheta, unRol.cod, false, unRol.cod === valCurenta)),
  );

  actualizeazaDepartamenteCreare();
}

function construiesteMesajContCreat(date) {
  const linkSetare = new URL(date.link_setare_parola, window.location.href).href;
  const linkLogin = new URL(date.link_login, window.location.href).href;
  const linii = [
    "Bună, " + date.nume + ",",
    "",
    "Contul tău M.E.S.H. a fost creat.",
    "E-mail: " + date.email,
    "Rol: " + date.rol_eticheta + (date.departament ? " (" + date.departament + ")" : ""),
    "",
    "Setează parola folosind linkul de mai jos (valabil " + date.minute + " de minute, o singură folosire):",
    linkSetare,
    "",
    "După setarea parolei, te poți autentifica aici:",
    linkLogin,
  ];

  return {
    linkSetare,
    linkLogin,
    text: linii.join("\n"),
  };
}

function arataContCreat(date) {
  const pachet = construiesteMesajContCreat(date);
  ultimulMesajCreat = pachet.text;

  document.getElementById("created-title").textContent =
    "Cont creat pentru " + date.nume;

  const meta = document.getElementById("created-meta");
  const perechi = [
    ["Nume complet", date.nume],
    ["E-mail", date.email],
    ["Rol", date.rol_eticheta],
    ["Departament", date.departament || "Fără departament"],
  ];

  meta.replaceChildren(
    ...perechi.map(([eticheta, valoare]) => {
      const grup = element("div");
      grup.append(element("dt", "", eticheta), element("dd", "", valoare));
      return grup;
    }),
  );

  document.getElementById("created-reset-link").value = pachet.linkSetare;
  document.getElementById("created-login-link").value = pachet.linkLogin;
  document.getElementById("created-note").textContent =
    "Linkul de setare parolă este valabil " +
    date.minute +
    " de minute și poate fi folosit o singură dată.";

  createdBox.hidden = false;
  createdBox.scrollIntoView({ block: "nearest", behavior: "smooth" });
}

const domeniuEmailCreare = formCreare.dataset.emailDomain || "";

function actualizeazaEmailCreare() {
  createEmail.value = genereazaEmailInstitutional(createName.value, domeniuEmailCreare);
}

createName.addEventListener("input", actualizeazaEmailCreare);
actualizeazaEmailCreare();

createRol.addEventListener("change", actualizeazaDepartamenteCreare);

formCreare.addEventListener("submit", async (event) => {
  event.preventDefault();

  const date = await executa(
    "creare-cont-direct",
    {
      name: createName.value,
      rol: createRol.value,
      departament: createDepartament.value,
    },
    createSubmit,
  );

  if (date) {
    formCreare.reset();
    actualizeazaEmailCreare();
    populeazaSelectCreare();
    arataContCreat(date);
  }
});

async function copiazaInClipboard(text) {
  if (navigator.clipboard && window.isSecureContext) {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch (eroare) {
      // Continuam cu metoda clasica de copiere.
    }
  }

  const zona = document.createElement("textarea");
  zona.value = text;
  zona.setAttribute("readonly", "");
  zona.style.position = "fixed";
  zona.style.top = "-9999px";
  zona.style.left = "-9999px";
  document.body.append(zona);
  zona.focus();
  zona.select();
  zona.setSelectionRange(0, zona.value.length);

  let copiat = false;
  try {
    copiat = document.execCommand("copy");
  } catch (eroare) {
    copiat = false;
  }

  zona.remove();
  return copiat;
}

const btnCopyCreated = document.getElementById("copy-created-message");
let timerCopyCreated = 0;

btnCopyCreated.addEventListener("click", async () => {
  if (!ultimulMesajCreat) {
    return;
  }

  const copiat = await copiazaInClipboard(ultimulMesajCreat);

  if (copiat) {
    arataMesaj("Mesajul complet a fost copiat.");
    btnCopyCreated.textContent = "Copiat ✓";
    window.clearTimeout(timerCopyCreated);
    timerCopyCreated = window.setTimeout(() => {
      btnCopyCreated.textContent = "Copiază mesajul complet";
    }, 2000);
  } else {
    const camp = document.getElementById("created-reset-link");
    camp.select();
    arataMesaj("Nu s-a putut copia automat. Linkul a fost selectat pentru Ctrl+C.", true);
  }
});

document.getElementById("created-close").addEventListener("click", () => {
  createdBox.hidden = true;
  ultimulMesajCreat = "";
});

// ----- Conturi -----

function randCont(cont) {
  const rand = element("li", cont.activ ? "row" : "row inactive");
  const bloc = persoana(cont.nume, cont.email);

  if (cont.propriu) {
    bloc.firstChild.append(element("span", "badge accent", "Contul tău"));
  }

  if (!cont.activ) {
    bloc.firstChild.append(element("span", "badge", "Dezactivat"));
  }

  const alegere = alegereRolSiDepartament(cont.nume, cont.rol, cont.departament);
  const actiuni = element("div", "row-actions");

  rand.append(bloc, ...alegere.campuri, actiuni);

  // Propriul rol și propriul cont nu pot fi schimbate de aici.
  if (cont.propriu) {
    alegere.rol.disabled = true;
    alegere.departament.disabled = true;

    return rand;
  }

  const salveaza = buton(
    "Salvează",
    (apasat) =>
      executa(
        "actualizare-cont",
        {
          id_utilizator: cont.id,
          rol: alegere.rol.value,
          departament: alegere.departament.value,
        },
        apasat,
      ),
    true,
  );

  // „Salvează” devine activ doar după o schimbare.
  salveaza.disabled = true;

  const laSchimbare = () => {
    salveaza.disabled =
      alegere.rol.value === "" ||
      (alegere.rol.value === cont.rol &&
        alegere.departament.value === (cont.departament || ""));
  };

  alegere.rol.addEventListener("change", laSchimbare);
  alegere.departament.addEventListener("change", laSchimbare);

  actiuni.append(salveaza);

  if (cont.activ) {
    actiuni.append(
      buton("Trimite link de resetare", (apasat) =>
        executa("generare-link-resetare", { id_utilizator: cont.id }, apasat),
      ),
      buton("Dezactivează", (apasat) => {
        if (window.confirm("Dezactivezi contul pentru " + cont.nume + "?")) {
          executa("stare-cont", { id_utilizator: cont.id, activ: 0 }, apasat);
        }
      }),
    );
  } else {
    actiuni.append(
      buton("Activează", (apasat) =>
        executa("stare-cont", { id_utilizator: cont.id, activ: 1 }, apasat),
      ),
    );
  }

  return rand;
}

// ----- Filtrare și încărcare liste -----

function populeazaFiltreConturi() {
  const deptAles = filterDepartment.value;
  const departamente = [
    ...new Set(
      toateConturile
        .map((c) => (c.departament ? String(c.departament).trim() : ""))
        .filter((d) => d !== ""),
    ),
  ].sort((a, b) => a.localeCompare(b, "ro"));

  filterDepartment.replaceChildren(
    new Option("Toate departamentele", ""),
    new Option("Fără departament", "__fara__"),
    ...departamente.map((d) => new Option(d, d)),
  );

  if ([...filterDepartment.options].some((o) => o.value === deptAles)) {
    filterDepartment.value = deptAles;
  }

  const rolAles = filterRole.value;
  filterRole.replaceChildren(
    new Option("Toate rolurile", ""),
    ...roluri.map((r) => new Option(r.eticheta, r.cod)),
  );

  if ([...filterRole.options].some((o) => o.value === rolAles)) {
    filterRole.value = rolAles;
  }
}

function aplicaFiltreConturi() {
  const cautat = normalizeazaText(filterSearch.value.trim());
  const dept = filterDepartment.value;
  const rol = filterRole.value;
  const stare = filterStatus.value;

  const filtrate = toateConturile.filter((cont) => {
    if (cautat !== "") {
      const hay = normalizeazaText(cont.nume + " " + cont.email);
      if (!hay.includes(cautat)) {
        return false;
      }
    }

    if (dept === "__fara__") {
      if (cont.departament) {
        return false;
      }
    } else if (dept !== "" && cont.departament !== dept) {
      return false;
    }

    if (rol !== "" && cont.rol !== rol) {
      return false;
    }

    if (stare === "activ" && !cont.activ) {
      return false;
    }

    if (stare === "dezactivat" && cont.activ) {
      return false;
    }

    return true;
  });

  document.getElementById("accounts").replaceChildren(...filtrate.map(randCont));

  const numar = document.getElementById("accounts-count");
  const areFiltre = cautat !== "" || dept !== "" || rol !== "" || stare !== "";
  numar.textContent = areFiltre
    ? filtrate.length + " / " + toateConturile.length
    : String(toateConturile.length);
  numar.hidden = toateConturile.length === 0;

  noAccountsFiltered.hidden = filtrate.length > 0 || toateConturile.length === 0;
}

filterSearch.addEventListener("input", aplicaFiltreConturi);
filterDepartment.addEventListener("change", aplicaFiltreConturi);
filterRole.addEventListener("change", aplicaFiltreConturi);
filterStatus.addEventListener("change", aplicaFiltreConturi);

function afiseazaLista(idLista, idNumar, idGol, randuri) {
  document.getElementById(idLista).replaceChildren(...randuri);

  const numar = document.getElementById(idNumar);
  numar.textContent = randuri.length;
  numar.hidden = randuri.length === 0;

  if (idGol) {
    document.getElementById(idGol).hidden = randuri.length > 0;
  }
}

async function incarcaListele() {
  const { reusit, cod, date } = await cereServerului("administrare-conturi-date");

  // Rolul a fost schimbat între timp: pagina nu mai este pentru acest cont.
  if (cod === 403) {
    window.location.replace("panou");
    return;
  }

  if (!reusit) {
    arataMesaj(date.mesaj || "Datele nu au putut fi încărcate.", true);
    return;
  }

  roluri = date.roluri;
  toateConturile = date.conturi;

  populeazaSelectCreare();
  populeazaFiltreConturi();

  afiseazaLista("requests", "requests-count", "no-requests", date.cereri_cont.map(randCerereCont));
  aplicaFiltreConturi();
}

incarcaSesiunea();
incarcaListele();
