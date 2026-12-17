"use strict";

// Centru de Comandă, Raportare & Audit (administrator_general).
// Etapa 1: Management 6 tab-uri + Tab 1 (KPI live, coadă P1 RF-019, alertă C-27, grafice SVG).
// Etapa 2: Tab 2 (Rapoarte Avansate Inventar C-32 & C-11) + Tab 3 (Alerte Stoc & Editor Praguri Minime C-08).
// Etapa 3: Tab 4 (Mentenanță, Downtime & Rapoarte Operator) + Tab 5 (Audit, Securitate & Integritate DB).
// Etapa 4: Tab 6 (Export Configurabil CSV / JSON / Print-PDF).
(function () {
  const dataset = document.body.dataset;
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || "";

  const RUTE = {
    tablou: dataset.tablouUrl,
    inventar: dataset.inventarUrl,
    inventarExport: dataset.inventarExportUrl,
    praguri: dataset.praguriUrl,
    praguriSalveaza: dataset.praguriSalveazaUrl,
    praguriExport: dataset.praguriExportUrl,
    mentenanta: dataset.mentenantaUrl,
    mentenantaExport: dataset.mentenantaExportUrl,
    audit: dataset.auditUrl,
    auditExport: dataset.auditExportUrl,
    exportConfig: dataset.exportConfigUrl,
    exportPreview: dataset.exportPreviewUrl,
    exportDescarca: dataset.exportDescarcaUrl,
    login: dataset.loginUrl || "/login",
  };

  const TABURI_VALIDE = ["tablou", "inventar", "praguri", "mentenanta", "audit", "export"];

  const INTERVAL_POLLING_MS = 5000;

  const stare = {
    tabActiv: "tablou",
    zileGrafic: 14,
    filtruCoada: "toate",
    cautareCoada: "",
    timer: null,
    pollingInCurs: false,
    tablouInCurs: false,
    dateTablou: null,

    // Etapa 2 — Tab 2
    inventarIncarcat: false,
    inventarPagina: 1,
    inventarSubView: "stoc",
    dateInventar: null,

    // Etapa 2 — Tab 3
    praguriIncarcate: false,
    datePraguri: null,
    modificariPraguri: new Map(), // id_articol -> pragNou (int)
    timerToast: null,

    // Etapa 3 — Tab 4 & Tab 5
    mentenantaIncarcata: false,
    dateMentenanta: null,
    auditIncarcat: false,
    dateAudit: null,

    // Etapa 4 — Tab 6
    exportIncarcat: false,
    exportConfig: null,
    exportSetCurent: null,
  };

  // Elemente DOM comune
  const tablouEroare = document.getElementById("tablou-eroare");
  const tooltip = document.getElementById("ca-tooltip");
  const toast = document.getElementById("ca-toast");

  // ----- Utilitare DOM, Formatare & Fetch -----

  function el(tag, optiuni = {}, ...copii) {
    const nod = document.createElement(tag);
    Object.entries(optiuni).forEach(([cheie, val]) => {
      if (cheie === "clasa") {
        nod.className = val;
      } else if (cheie === "text") {
        nod.textContent = val;
      } else if (cheie.startsWith("on")) {
        nod.addEventListener(cheie.slice(2), val);
      } else if (val !== null && val !== undefined && val !== false) {
        nod.setAttribute(cheie, val === true ? "" : String(val));
      }
    });
    copii.flat().forEach((c) => {
      if (c !== null && c !== undefined) {
        nod.append(c.nodeType ? c : document.createTextNode(String(c)));
      }
    });
    return nod;
  }

  function svgEl(tag, atribute = {}) {
    const nod = document.createElementNS("http://www.w3.org/2000/svg", tag);
    Object.entries(atribute).forEach(([k, v]) => {
      if (v !== null && v !== undefined) {
        nod.setAttribute(k, String(v));
      }
    });
    return nod;
  }

  function normalizeaza(text) {
    return String(text || "")
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase();
  }

  function formateazaDurata(secunde) {
    if (secunde === null || secunde === undefined) {
      return "—";
    }
    const s = Math.max(0, Math.floor(Number(secunde)));
    const zile = Math.floor(s / 86400);
    const ore = Math.floor((s % 86400) / 3600);
    const min = Math.floor((s % 3600) / 60);
    const sec = s % 60;

    if (zile > 0) {
      return `${zile} z ${ore} h ${min} m`;
    }
    if (ore > 0) {
      return `${ore} h ${min} m`;
    }
    if (min > 0) {
      return `${min} m ${sec} s`;
    }
    return `${sec} s`;
  }

  function formateazaData(val) {
    if (!val) {
      return "—";
    }
    const str = String(val).replace("T", " ");
    const m = str.match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2})(?::(\d{2}))?/);
    if (!m) {
      return str;
    }
    return `${m[3]}.${m[2]}.${m[1]} ${m[4]}${m[5] ? ":" + m[5] : ""}`;
  }

  function dataIsoOffset(zileInapoi) {
    const d = new Date();
    d.setDate(d.getDate() - zileInapoi);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
  }

  function arataToast(mesaj, esteEroare = false) {
    toast.textContent = mesaj;
    toast.className = "ca-toast" + (esteEroare ? " eroare" : "");
    toast.hidden = false;
    clearTimeout(stare.timerToast);
    stare.timerToast = setTimeout(() => {
      toast.hidden = true;
    }, 4500);
  }

  async function cereJson(url, corpPost = null) {
    const optiuni = {
      method: corpPost !== null ? "POST" : "GET",
      headers: { Accept: "application/json" },
      credentials: "same-origin",
      cache: "no-store",
    };

    if (corpPost !== null) {
      optiuni.headers["Content-Type"] = "application/json";
      optiuni.headers["X-CSRF-TOKEN"] = CSRF_TOKEN;
      optiuni.body = JSON.stringify(corpPost);
    }

    const raspuns = await fetch(url, optiuni);

    if (raspuns.redirected || raspuns.status === 401 || raspuns.status === 419) {
      window.location.href = RUTE.login;
      throw new Error("Sesiunea a expirat.");
    }

    const date = await raspuns.json().catch(() => ({}));

    if (!raspuns.ok || date.succes === false) {
      throw new Error(date.mesaj || "Operația nu a putut fi finalizată.");
    }

    return date;
  }

  function arataTooltip(eveniment, titlu, linii) {
    tooltip.replaceChildren(
      el("strong", { text: titlu }),
      ...linii.map((l) => el("div", { text: l }))
    );
    tooltip.hidden = false;
    pozitioneazaTooltip(eveniment);
  }

  function pozitioneazaTooltip(eveniment) {
    const pad = 14;
    const rect = tooltip.getBoundingClientRect();
    let x = eveniment.clientX + pad;
    let y = eveniment.clientY + pad;

    if (x + rect.width > window.innerWidth - 10) {
      x = Math.max(10, eveniment.clientX - rect.width - pad);
    }
    if (y + rect.height > window.innerHeight - 10) {
      y = Math.max(10, eveniment.clientY - rect.height - pad);
    }

    tooltip.style.left = `${x}px`;
    tooltip.style.top = `${y}px`;
  }

  function ascundeTooltip() {
    tooltip.hidden = true;
  }

  function populeazaSelect(selectEl, valori, textImplicit, functieLabel = null, functieValoare = null) {
    const valCurenta = selectEl.value;
    const optiuni = [el("option", { value: "", text: textImplicit })];

    valori.forEach((item) => {
      const val = functieValoare ? String(functieValoare(item)) : String(item);
      const txt = functieLabel ? String(functieLabel(item)) : String(item);
      optiuni.push(el("option", { value: val, text: txt }));
    });

    selectEl.replaceChildren(...optiuni);

    if (valCurenta !== "" && Array.from(selectEl.options).some((o) => o.value === valCurenta)) {
      selectEl.value = valCurenta;
    }
  }

  // ----- Navigare Tab-uri -----

  function activeazaTab(numeTab, actualizeazaHash = true) {
    const tinta = TABURI_VALIDE.includes(numeTab) ? numeTab : "tablou";
    stare.tabActiv = tinta;

    document.querySelectorAll(".ca-tab").forEach((btn) => {
      const activ = btn.dataset.tab === tinta;
      btn.classList.toggle("activ", activ);
      btn.setAttribute("aria-selected", activ ? "true" : "false");
    });

    TABURI_VALIDE.forEach((t) => {
      const panel = document.getElementById("panel-" + t);
      if (panel) {
        panel.hidden = t !== tinta;
      }
    });

    if (actualizeazaHash && window.location.hash !== "#" + tinta) {
      history.replaceState(null, "", "#" + tinta);
    }

    // Încărcare la cerere (lazy) pentru Tab 2, 3, 4, 5, 6
    if (tinta === "inventar" && !stare.inventarIncarcat) {
      incarcaInventar(1);
    } else if (tinta === "praguri" && !stare.praguriIncarcate) {
      incarcaPraguri();
    } else if (tinta === "mentenanta" && !stare.mentenantaIncarcata) {
      incarcaMentenanta();
    } else if (tinta === "audit" && !stare.auditIncarcat) {
      incarcaAudit();
    } else if (tinta === "export" && !stare.exportIncarcat) {
      incarcaConfigExport();
    }
  }

  document.querySelectorAll(".ca-tab").forEach((btn) => {
    btn.addEventListener("click", () => activeazaTab(btn.dataset.tab));
  });

  // =========================================================================
  // TAB 1: TABLOU DE BORD EXECUTIV & SUPRAVEGHERE LIVE
  // =========================================================================

  async function incarcaTablou() {
    if (stare.tablouInCurs) {
      return;
    }

    stare.tablouInCurs = true;
    tablouEroare.hidden = true;

    try {
      const url = `${RUTE.tablou}?zile=${encodeURIComponent(stare.zileGrafic)}`;
      const date = await cereJson(url);

      stare.dateTablou = date;
      randeazaTablou(date);
    } catch (err) {
      tablouEroare.textContent = err.message || "Eroare neașteptată la încărcarea datelor.";
      tablouEroare.hidden = false;
    } finally {
      stare.tablouInCurs = false;
    }
  }

  function randeazaTablou(date) {
    randeazaKpi(date.kpi);
    randeazaAlerteC27(date.alerte_c27 || []);
    randeazaGraficHale(date.distributie_hale || []);
    randeazaGraficEvolutie(date.evolutie_zilnica || []);
    randeazaCoada();

    const badgeTab = document.getElementById("badge-tab-tablou");
    const nrUrgente = (date.kpi?.sesizari?.p1_nepreluate || 0) + (date.alerte_c27?.length || 0);
    badgeTab.textContent = String(nrUrgente);
    badgeTab.hidden = nrUrgente === 0;
  }

  function randeazaKpi(kpi) {
    const eq = kpi.echipamente;
    const ses = kpi.sesizari;
    const st = kpi.stoc;
    const sec = kpi.securitate;
    const perf = kpi.performanta_30z;

    const dispVal = document.getElementById("kpi-disp-val");
    const dispBadge = document.getElementById("kpi-disp-badge");
    const dispSub = document.getElementById("kpi-disp-sub");
    const dispPills = document.getElementById("kpi-disp-pills");

    dispVal.textContent = `${eq.disponibilitate_procent}%`;
    dispBadge.textContent = `${eq.functioneaza}/${eq.active} OK`;
    dispBadge.className =
      "ca-chip " +
      (eq.disponibilitate_procent >= 90
        ? "ca-chip-verde"
        : eq.disponibilitate_procent >= 70
          ? "ca-chip-portocaliu"
          : "ca-chip-rosu");
    dispSub.textContent = `Total utilaje: ${eq.total} (${eq.active} active, ${eq.inactive} inactive)`;
    dispPills.replaceChildren(
      el("span", { clasa: "ca-mini-pill rosu", text: `${eq.nepreluate} nepreluate` }),
      el("span", { clasa: "ca-mini-pill galben", text: `${eq.in_lucru} în lucru` }),
      el("span", { clasa: "ca-mini-pill albastru", text: `${eq.in_asteptare} în așteptare` })
    );

    const sesVal = document.getElementById("kpi-sesizari-val");
    const p1Badge = document.getElementById("kpi-p1-badge");
    const sesSub = document.getElementById("kpi-sesizari-sub");
    const sesPills = document.getElementById("kpi-sesizari-pills");

    sesVal.textContent = String(ses.deschise_total);
    p1Badge.textContent = `P1 nepreluate: ${ses.p1_nepreluate}`;
    p1Badge.className = "ca-chip " + (ses.p1_nepreluate > 0 ? "ca-chip-rosu" : "ca-chip-verde");
    sesSub.textContent =
      ses.vechime_max_p1_secunde !== null
        ? `Cea mai veche P1 nepreluată: ${formateazaDurata(ses.vechime_max_p1_secunde)}`
        : "Nicio sesizare P1 nepreluată în coadă";
    sesPills.replaceChildren(
      el("span", { clasa: "ca-mini-pill rosu", text: `${ses.nepreluate} nepreluate` }),
      el("span", { clasa: "ca-mini-pill galben", text: `${ses.in_lucru} în lucru` }),
      el("span", { clasa: "ca-mini-pill albastru", text: `${ses.in_asteptare} în așteptare` })
    );

    const stVal = document.getElementById("kpi-stoc-val");
    const stBadge = document.getElementById("kpi-stoc-badge");
    const stSub = document.getElementById("kpi-stoc-sub");
    const stPills = document.getElementById("kpi-stoc-pills");

    stVal.textContent = String(st.sub_prag);
    stBadge.textContent = st.stoc_zero > 0 ? `${st.stoc_zero} la stoc 0` : "Fără stoc 0";
    stBadge.className =
      "ca-chip " + (st.stoc_zero > 0 ? "ca-chip-rosu" : st.sub_prag > 0 ? "ca-chip-portocaliu" : "ca-chip-verde");
    stSub.textContent = `Din ${st.articole_active} articole active în catalog`;
    stPills.replaceChildren(
      el("span", { clasa: "ca-mini-pill verde", text: `${st.unitati_utilizabile} buc. utilizabile` }),
      el("span", { clasa: "ca-mini-pill portocaliu", text: `${st.unitati_neutilizabile} neutilizabile` })
    );

    const secVal = document.getElementById("kpi-sec-val");
    const secBadge = document.getElementById("kpi-sec-badge");
    const secSub = document.getElementById("kpi-sec-sub");
    const secPills = document.getElementById("kpi-sec-pills");
    const totalCereri = sec.cereri_cont_asteptare + sec.cereri_resetare_asteptare;

    secVal.textContent = String(totalCereri);
    secBadge.textContent = `${sec.esecuri_24h} eșecuri 24h`;
    secBadge.className = "ca-chip " + (sec.esecuri_24h >= 5 ? "ca-chip-rosu" : sec.esecuri_24h > 0 ? "ca-chip-portocaliu" : "ca-chip-verde");
    secSub.textContent = `Cereri în așteptare · ${sec.utilizatori_activi}/${sec.utilizatori_total} conturi active`;
    secPills.replaceChildren(
      el("span", { clasa: "ca-mini-pill" + (sec.cereri_cont_asteptare > 0 ? " portocaliu" : ""), text: `${sec.cereri_cont_asteptare} cereri cont` }),
      el("span", { clasa: "ca-mini-pill" + (sec.cereri_resetare_asteptare > 0 ? " portocaliu" : ""), text: `${sec.cereri_resetare_asteptare} resetări` })
    );

    const downVal = document.getElementById("kpi-down-val");
    const downBadge = document.getElementById("kpi-down-badge");
    const downSub = document.getElementById("kpi-down-sub");

    downVal.textContent = perf.downtime_total_secunde > 0 ? formateazaDurata(perf.downtime_total_secunde) : "0 m";
    downBadge.textContent = `${perf.opriri_active} opriri active`;
    downBadge.className = "ca-chip " + (perf.opriri_active > 0 ? "ca-chip-rosu" : "ca-chip-verde");
    downSub.textContent = "Cumulat din opriri active și închise în ultimele 30 de zile";

    const mttrVal = document.getElementById("kpi-mttr-val");
    const mttrBadge = document.getElementById("kpi-mttr-badge");
    const mttrSub = document.getElementById("kpi-mttr-sub");

    mttrVal.textContent = perf.mttr_secunde !== null ? formateazaDurata(perf.mttr_secunde) : "—";
    mttrBadge.textContent = `${perf.interventii_finalizate_30z}/${perf.interventii_preluate_30z} finalizate`;
    mttrSub.textContent =
      `MTTA (timp mediu preluare): ` +
      (perf.mtta_secunde !== null ? formateazaDurata(perf.mtta_secunde) : "fără date în ultimele 30 zile");
  }

  function randeazaAlerteC27(alerte) {
    const card = document.getElementById("bloc-alerte-c27");
    const count = document.getElementById("c27-count");
    const ok = document.getElementById("c27-ok");
    const wrap = document.getElementById("c27-wrap");
    const body = document.getElementById("c27-body");

    count.textContent = String(alerte.length);
    count.className = "ca-count-badge" + (alerte.length > 0 ? " alert" : "");
    card.classList.toggle("are-alerte", alerte.length > 0);

    if (alerte.length === 0) {
      ok.hidden = false;
      wrap.hidden = true;
      body.replaceChildren();
      return;
    }

    ok.hidden = true;
    wrap.hidden = false;

    const randuri = alerte.map((a) =>
      el(
        "tr",
        {},
        el("td", {}, el("span", { clasa: `ca-prio ca-prio-${a.prioritate}`, text: `P${a.prioritate}` })),
        el(
          "td",
          {},
          el("span", { clasa: "ca-cell-main", text: a.echipament_denumire }),
          el("span", { clasa: "ca-cell-sub", text: `${a.echipament_cod} · ${a.hala}` })
        ),
        el("td", { text: a.problema }),
        el("td", { text: a.mecanic }),
        el("td", { text: formateazaData(a.oprita_la) }),
        el("td", { text: formateazaData(a.finalizata_la) }),
        el("td", {}, el("span", { clasa: "ca-chip ca-chip-portocaliu", text: formateazaDurata(a.secunde_de_la_finalizare) })),
        el("td", { text: formateazaDurata(a.secunde_oprire_total) })
      )
    );

    body.replaceChildren(...randuri);
  }

  function randeazaGraficHale(hale) {
    const container = document.getElementById("chart-hale");

    if (!hale || hale.length === 0) {
      container.replaceChildren(
        el("div", { clasa: "ca-chart-empty", text: "Nu există echipamente înregistrate în baza de date." })
      );
      return;
    }

    const width = 560;
    const rowH = 44;
    const padTop = 10;
    const padLeft = 148;
    const padRight = 64;
    const barW = width - padLeft - padRight;
    const barH = 22;
    const height = padTop + hale.length * rowH + 8;

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Distribuția stării utilajelor pe hale",
    });

    const segmente = [
      { cheie: "functioneaza", nume: "Funcționează", culoare: "#22c55e" },
      { cheie: "nepreluate", nume: "Nepreluate", culoare: "#ef4444" },
      { cheie: "in_lucru", nume: "În lucru", culoare: "#eab308" },
      { cheie: "in_asteptare", nume: "În așteptare", culoare: "#3b82f6" },
      { cheie: "inactive", nume: "Inactive", culoare: "#71717a" },
    ];

    hale.forEach((h, idx) => {
      const y = padTop + idx * rowH;
      const barY = y + 8;

      const label = svgEl("text", {
        x: padLeft - 10,
        y: barY + 11,
        fill: "#f6f6f8",
        "font-size": 12.5,
        "font-weight": 600,
        "text-anchor": "end",
      });
      label.textContent = h.hala.length > 18 ? h.hala.slice(0, 17) + "…" : h.hala;
      svg.append(label);

      const sub = svgEl("text", {
        x: padLeft - 10,
        y: barY + 24,
        fill: "#9ca3af",
        "font-size": 10.5,
        "text-anchor": "end",
      });
      sub.textContent = `${h.total} utilaje`;
      svg.append(sub);

      svg.append(
        svgEl("rect", {
          x: padLeft,
          y: barY,
          width: barW,
          height: barH,
          rx: 6,
          fill: "#25262a",
        })
      );

      let offsetX = padLeft;
      const total = Math.max(1, h.total);

      segmente.forEach((seg) => {
        const val = Number(h[seg.cheie] || 0);
        if (val <= 0) {
          return;
        }
        const segW = (val / total) * barW;
        const rect = svgEl("rect", {
          x: offsetX,
          y: barY,
          width: Math.max(2, segW),
          height: barH,
          rx: segW === barW ? 6 : 2,
          fill: seg.culoare,
          style: "cursor: pointer;",
        });

        const liniiTooltip = [
          `${seg.nume}: ${val} din ${h.total}`,
          `Disponibilitate activă: ${h.disponibilitate_procent}%`,
        ];

        rect.addEventListener("mouseenter", (ev) => arataTooltip(ev, h.hala, liniiTooltip));
        rect.addEventListener("mousemove", pozitioneazaTooltip);
        rect.addEventListener("mouseleave", ascundeTooltip);

        svg.append(rect);
        offsetX += segW;
      });

      const pct = svgEl("text", {
        x: padLeft + barW + 10,
        y: barY + 15,
        fill: h.disponibilitate_procent >= 90 ? "#86efac" : h.disponibilitate_procent >= 70 ? "#fdba74" : "#fca5a5",
        "font-size": 12.5,
        "font-weight": 700,
      });
      pct.textContent = `${h.disponibilitate_procent}%`;
      svg.append(pct);
    });

    container.replaceChildren(svg);
  }

  function randeazaGraficEvolutie(zile) {
    const container = document.getElementById("chart-evolutie");

    if (!zile || zile.length === 0) {
      container.replaceChildren(
        el("div", { clasa: "ca-chart-empty", text: "Nu există date pentru intervalul selectat." })
      );
      return;
    }

    const width = 580;
    const height = 240;
    const padTop = 18;
    const padRight = 16;
    const padBottom = 34;
    const padLeft = 36;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;

    const maxVal = Math.max(
      4,
      ...zile.map((z) => Math.max(Number(z.miscari_stoc || 0), Number(z.sesizari || 0)))
    );
    const yMax = Math.ceil(maxVal / 2) * 2;

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Evoluție zilnică sesizări și mișcări de stoc",
    });

    const trepte = 4;
    for (let i = 0; i <= trepte; i++) {
      const val = Math.round((yMax / trepte) * i);
      const y = padTop + plotH - (val / yMax) * plotH;

      svg.append(
        svgEl("line", {
          x1: padLeft,
          y1: y,
          x2: width - padRight,
          y2: y,
          stroke: i === 0 ? "#494b53" : "#2c2e34",
          "stroke-dasharray": i === 0 ? null : "3 3",
        })
      );

      const t = svgEl("text", {
        x: padLeft - 8,
        y: y + 4,
        fill: "#9ca3af",
        "font-size": 10.5,
        "text-anchor": "end",
      });
      t.textContent = String(val);
      svg.append(t);
    }

    const stepX = plotW / zile.length;
    const barW = Math.max(4, Math.min(14, stepX * 0.36));
    const pasEticheta = zile.length > 16 ? 5 : 2;
    const puncteSesizari = [];

    zile.forEach((z, idx) => {
      const cx = padLeft + idx * stepX + stepX / 2;
      const valMiscari = Number(z.miscari_stoc || 0);
      const valEliberari = Number(z.eliberari || 0);
      const valSesizari = Number(z.sesizari || 0);

      if (valMiscari > 0) {
        const hM = (valMiscari / yMax) * plotH;
        svg.append(
          svgEl("rect", {
            x: cx - barW - 1,
            y: padTop + plotH - hM,
            width: barW,
            height: hM,
            rx: 2,
            fill: "#ff951f",
            opacity: 0.85,
          })
        );
      }

      if (valEliberari > 0) {
        const hE = (valEliberari / yMax) * plotH;
        svg.append(
          svgEl("rect", {
            x: cx + 1,
            y: padTop + plotH - hE,
            width: barW,
            height: hE,
            rx: 2,
            fill: "#3b82f6",
            opacity: 0.85,
          })
        );
      }

      const yS = padTop + plotH - (valSesizari / yMax) * plotH;
      puncteSesizari.push({ x: cx, y: yS, val: valSesizari });

      if (idx % pasEticheta === 0 || idx === zile.length - 1) {
        const lbl = svgEl("text", {
          x: cx,
          y: height - 10,
          fill: "#9ca3af",
          "font-size": 10,
          "text-anchor": "middle",
        });
        lbl.textContent = z.eticheta;
        svg.append(lbl);
      }
    });

    if (puncteSesizari.length > 1) {
      const d = puncteSesizari
        .map((p, i) => `${i === 0 ? "M" : "L"}${p.x.toFixed(1)},${p.y.toFixed(1)}`)
        .join(" ");
      svg.append(
        svgEl("path", {
          d,
          fill: "none",
          stroke: "#ef4444",
          "stroke-width": 2.2,
          "stroke-linejoin": "round",
          "stroke-linecap": "round",
        })
      );
    }

    puncteSesizari.forEach((p) => {
      if (p.val > 0) {
        svg.append(
          svgEl("circle", {
            cx: p.x,
            cy: p.y,
            r: 3.5,
            fill: "#ef4444",
            stroke: "#1d1e21",
            "stroke-width": 1.5,
          })
        );
      }
    });

    zile.forEach((z, idx) => {
      const x = padLeft + idx * stepX;
      const hit = svgEl("rect", {
        x,
        y: padTop,
        width: stepX,
        height: plotH,
        fill: "transparent",
        style: "cursor: crosshair;",
      });

      const linii = [
        `Sesizări raportate: ${z.sesizari}`,
        `Mișcări stoc (total): ${z.miscari_stoc}`,
        `Eliberări piese: ${z.eliberari}`,
      ];

      hit.addEventListener("mouseenter", (ev) => {
        hit.setAttribute("fill", "#ffffff0c");
        arataTooltip(ev, `Data ${z.eticheta} (${z.data})`, linii);
      });
      hit.addEventListener("mousemove", pozitioneazaTooltip);
      hit.addEventListener("mouseleave", () => {
        hit.setAttribute("fill", "transparent");
        ascundeTooltip();
      });

      svg.append(hit);
    });

    container.replaceChildren(svg);
  }

  function badgeStadiu(r) {
    if (r.stadiu === "nepreluata") {
      return el("span", {
        clasa: "ca-chip " + (r.critic_rosu ? "ca-chip-rosu" : "ca-chip-portocaliu"),
        text: r.critic_rosu ? "CRITIC · Nepreluată" : "Nepreluată",
      });
    }
    if (r.stadiu === "in_lucru") {
      return el("span", { clasa: "ca-chip ca-chip-galben", text: "În lucru" });
    }
    if (r.stadiu === "in_asteptare") {
      return el("span", { clasa: "ca-chip ca-chip-albastru", text: "În așteptare" });
    }
    return el("span", { clasa: "ca-chip ca-chip-neutru", text: r.stadiu });
  }

  function randeazaCoada() {
    const lista = stare.dateTablou?.coada_operativa || [];
    const filtru = stare.filtruCoada;
    const cautat = normalizeaza(stare.cautareCoada.trim());

    const filtrate = lista.filter((r) => {
      if (filtru === "p1" && r.prioritate !== 1) {
        return false;
      }
      if (filtru !== "toate" && filtru !== "p1" && r.stadiu !== filtru) {
        return false;
      }
      if (cautat !== "") {
        const text = normalizeaza(
          `${r.id_sesizare} ${r.echipament_cod} ${r.echipament_denumire} ${r.hala} ${r.problema} ${r.operator} ${r.mecanic || ""}`
        );
        return text.includes(cautat);
      }
      return true;
    });

    const count = document.getElementById("coada-count");
    const body = document.getElementById("coada-body");
    const gol = document.getElementById("coada-gol");

    count.textContent = String(filtrate.length);
    count.className = "ca-count-badge" + (filtrate.some((r) => r.stadiu === "nepreluata") ? " alert" : "");

    if (filtrate.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    const randuri = filtrate.map((r) =>
      el(
        "tr",
        { clasa: r.critic_rosu || (r.prioritate === 1 && r.stadiu === "nepreluata") ? "ca-row-critic" : "" },
        el("td", { clasa: "ca-cell-main", text: `#${r.id_sesizare}` }),
        el("td", {}, el("span", { clasa: `ca-prio ca-prio-${r.prioritate}`, text: `P${r.prioritate}` })),
        el(
          "td",
          {},
          el("span", { clasa: "ca-cell-main", text: r.echipament_denumire }),
          el("span", { clasa: "ca-cell-sub", text: `${r.echipament_cod} · ${r.hala}` })
        ),
        el("td", { text: r.problema }),
        el("td", { text: r.operator }),
        el("td", {}, badgeStadiu(r)),
        el("td", { text: r.mecanic || "Nealocat" }),
        el(
          "td",
          {},
          el("span", { clasa: "ca-cell-main", text: formateazaDurata(r.vechime_secunde) }),
          el("span", { clasa: "ca-cell-sub", text: formateazaData(r.raportata_la) })
        ),
        el(
          "td",
          {},
          r.secunde_oprire !== null
            ? el("span", { clasa: "ca-chip ca-chip-rosu", text: formateazaDurata(r.secunde_oprire) })
            : el("span", { clasa: "ca-cell-sub", text: "Fără oprire" })
        )
      )
    );

    body.replaceChildren(...randuri);
  }

  // =========================================================================
  // TAB 2: RAPOARTE AVANSATE DE INVENTAR (C-32, C-11, C-09)
  // =========================================================================

  const formInv = document.getElementById("form-inv-filtre");
  const invEroare = document.getElementById("inv-eroare");

  function parametriInventar(pagina = 1) {
    const params = new URLSearchParams();
    const fd = new FormData(formInv);

    for (const [k, v] of fd.entries()) {
      const val = String(v).trim();
      if (val !== "") {
        params.set(k, val);
      }
    }

    params.set("sub_prag", formInv.elements.sub_prag.checked ? "1" : "0");
    params.set("include_arhivate", formInv.elements.include_arhivate.checked ? "1" : "0");
    params.set("pagina", String(pagina));

    return params;
  }

  async function incarcaInventar(pagina = 1, silent = false) {
    const btnAplica = document.getElementById("btn-inv-aplica");
    if (!silent) {
      btnAplica.disabled = true;
    }
    invEroare.hidden = true;
    stare.inventarPagina = pagina;

    try {
      const params = parametriInventar(pagina);
      const date = await cereJson(`${RUTE.inventar}?${params.toString()}`);

      stare.inventarIncarcat = true;
      stare.dateInventar = date;
      randeazaInventar(date);
    } catch (err) {
      invEroare.textContent = err.message || "Raportul de inventar nu a putut fi încărcat.";
      invEroare.hidden = false;
    } finally {
      if (!silent) {
        btnAplica.disabled = false;
      }
    }
  }

  function randeazaInventar(date) {
    const opt = date.optiuni || {};
    populeazaSelect(document.getElementById("inv-sel-categorie"), opt.categorii || [], "Toate categoriile");
    populeazaSelect(document.getElementById("inv-sel-hala"), opt.hale || [], "Toate halele");
    populeazaSelect(document.getElementById("inv-sel-rotomat"), opt.rotomate || [], "Toate rotomatele", (v) => `Rotomat ${v}`);
    populeazaSelect(document.getElementById("inv-sel-raft"), opt.rafturi || [], "Toate rafturile", (v) => `Raft ${v}`);
    populeazaSelect(
      document.getElementById("inv-sel-utilizator"),
      opt.utilizatori || [],
      "Toți utilizatorii",
      (u) => u.nume + (u.activ ? "" : " (inactiv)"),
      (u) => u.id
    );

    const s = date.sumar;

    // KPI-uri Tab 2
    document.getElementById("inv-kpi-articole").textContent = String(s.articole_potrivite);
    const subPragBadge = document.getElementById("inv-kpi-subprag-badge");
    subPragBadge.textContent = `${s.articole_sub_prag} sub prag`;
    subPragBadge.className = "ca-chip " + (s.articole_sub_prag > 0 ? "ca-chip-portocaliu" : "ca-chip-verde");
    document.getElementById("inv-kpi-articole-sub").textContent = "Articole care respectă filtrele curente";

    document.getElementById("inv-kpi-total").textContent = `${s.unitati_utilizabile} / ${s.unitati_totale}`;
    document.getElementById("inv-kpi-util-badge").textContent = "Utilizabil / Total";
    document.getElementById("inv-kpi-total-sub").textContent = "Unități disponibile pentru intervenții";

    const neutilTotal = s.unitati_defecte + s.unitati_de_verificat;
    document.getElementById("inv-kpi-neutil").textContent = String(neutilTotal);
    document.getElementById("inv-kpi-neutil-badge").textContent = `${s.pondere_neutilizabil_procent}% din stoc`;
    document.getElementById("inv-kpi-neutil-sub").textContent =
      `${s.unitati_defecte} defecte · ${s.unitati_de_verificat} de verificat`;

    document.getElementById("inv-kpi-miscari").textContent = String(s.miscari_total);
    document.getElementById("inv-kpi-consum-badge").textContent = `${s.consum_eliberat_buc} buc. eliberate`;
    document.getElementById("inv-kpi-miscari-sub").textContent =
      `+${s.miscari_intrari} intrări · -${s.miscari_iesiri} ieșiri`;

    // Vedere 2.1: Grafic categorii + Tabel hale + Tabel stoc curent
    randeazaGraficCategorii(date.agregare_categorii || []);
    randeazaTabelHaleInventar(date.agregare_hale || []);
    randeazaTabelStocCurent(date.stoc_curent || []);

    // Vedere 2.2: Mișcări filtrate + paginare
    randeazaMiscariInventar(date.miscari);

    // Vedere 2.3: Consum pe echipamente + top articole + registru C-11
    randeazaConsumSiNeutilizabil(
      date.consum_echipamente || [],
      date.top_articole_consum || [],
      date.stoc_neutilizabil || []
    );
  }

  function randeazaGraficCategorii(categorii) {
    const container = document.getElementById("chart-inv-categorii");

    if (!categorii || categorii.length === 0) {
      container.replaceChildren(
        el("div", { clasa: "ca-chart-empty", text: "Nu există categorii de afișat pentru filtrele curente." })
      );
      return;
    }

    const lista = categorii.slice(0, 10);
    const width = 560;
    const rowH = 38;
    const padTop = 8;
    const padLeft = 140;
    const padRight = 56;
    const barW = width - padLeft - padRight;
    const barH = 18;
    const height = padTop + lista.length * rowH + 8;
    const maxTotal = Math.max(1, ...lista.map((c) => Number(c.total || 0)));

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Distribuție stoc pe categorii",
    });

    const segmente = [
      { cheie: "utilizabil", nume: "Utilizabil", culoare: "#22c55e" },
      { cheie: "defect", nume: "Defect", culoare: "#ef4444" },
      { cheie: "de_verificat", nume: "De verificat", culoare: "#eab308" },
    ];

    lista.forEach((cat, idx) => {
      const y = padTop + idx * rowH;
      const barY = y + 8;

      const lbl = svgEl("text", {
        x: padLeft - 10,
        y: barY + 13,
        fill: "#f6f6f8",
        "font-size": 12,
        "font-weight": 600,
        "text-anchor": "end",
      });
      lbl.textContent = cat.categorie.length > 17 ? cat.categorie.slice(0, 16) + "…" : cat.categorie;
      svg.append(lbl);

      svg.append(
        svgEl("rect", {
          x: padLeft,
          y: barY,
          width: barW,
          height: barH,
          rx: 5,
          fill: "#25262a",
        })
      );

      let offsetX = padLeft;
      segmente.forEach((seg) => {
        const val = Number(cat[seg.cheie] || 0);
        if (val <= 0) {
          return;
        }
        const segW = (val / maxTotal) * barW;
        const rect = svgEl("rect", {
          x: offsetX,
          y: barY,
          width: Math.max(2, segW),
          height: barH,
          rx: 2,
          fill: seg.culoare,
          style: "cursor: pointer;",
        });

        const linii = [
          `Articole: ${cat.articole} (${cat.sub_prag} sub prag)`,
          `Utilizabil: ${cat.utilizabil} · Defect: ${cat.defect} · De verificat: ${cat.de_verificat}`,
        ];
        rect.addEventListener("mouseenter", (ev) => arataTooltip(ev, cat.categorie, linii));
        rect.addEventListener("mousemove", pozitioneazaTooltip);
        rect.addEventListener("mouseleave", ascundeTooltip);

        svg.append(rect);
        offsetX += segW;
      });

      const tot = svgEl("text", {
        x: padLeft + barW + 8,
        y: barY + 13,
        fill: "#d4d4d8",
        "font-size": 12,
        "font-weight": 700,
      });
      tot.textContent = String(cat.total);
      svg.append(tot);
    });

    container.replaceChildren(svg);
  }

  function randeazaTabelHaleInventar(hale) {
    const body = document.getElementById("inv-hale-body");
    const gol = document.getElementById("inv-hale-gol");

    if (hale.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    body.replaceChildren(
      ...hale.map((h) =>
        el(
          "tr",
          {},
          el("td", { clasa: "ca-cell-main", text: h.hala }),
          el("td", { clasa: "ca-num", text: String(h.utilizabil) }),
          el("td", { clasa: "ca-num", text: String(h.defect) }),
          el("td", { clasa: "ca-num", text: String(h.de_verificat) }),
          el("td", { clasa: "ca-num ca-cell-main", text: String(h.total) })
        )
      )
    );
  }

  function randeazaTabelStocCurent(articole) {
    const count = document.getElementById("inv-stoc-count");
    const body = document.getElementById("inv-stoc-body");
    const gol = document.getElementById("inv-stoc-gol");

    count.textContent = String(articole.length);

    if (articole.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    body.replaceChildren(
      ...articole.map((a) => {
        let chip;
        if (a.arhivat) {
          chip = el("span", { clasa: "ca-chip ca-chip-neutru", text: "Arhivat" });
        } else if (a.utilizabil === 0) {
          chip = el("span", { clasa: "ca-chip ca-chip-rosu", text: "Stoc 0" });
        } else if (a.sub_prag) {
          chip = el("span", { clasa: "ca-chip ca-chip-portocaliu", text: "Sub prag" });
        } else {
          chip = el("span", { clasa: "ca-chip ca-chip-verde", text: "OK" });
        }

        return el(
          "tr",
          { clasa: !a.arhivat && a.utilizabil === 0 ? "ca-row-critic" : "" },
          el("td", { clasa: "ca-cell-main", text: a.cod }),
          el(
            "td",
            {},
            el("span", { clasa: "ca-cell-main", text: a.denumire }),
            el("span", { clasa: "ca-cell-sub", text: a.producator })
          ),
          el("td", { text: a.categorie }),
          el("td", { text: a.amplasare }),
          el("td", { clasa: "ca-num ca-cell-main", text: String(a.utilizabil) }),
          el("td", { clasa: "ca-num", text: String(a.defect) }),
          el("td", { clasa: "ca-num", text: String(a.de_verificat) }),
          el("td", { clasa: "ca-num", text: String(a.total) }),
          el("td", { clasa: "ca-num", text: String(a.prag_minim) }),
          el("td", {}, chip)
        );
      })
    );
  }

  function badgeTipMiscare(tip, eticheta) {
    const map = {
      receptie: "ca-chip-verde",
      eliberare: "ca-chip-albastru",
      corectie: "ca-chip-portocaliu",
      eliminare: "ca-chip-rosu",
      reintroducere: "ca-chip-galben",
    };
    return el("span", { clasa: "ca-chip " + (map[tip] || "ca-chip-neutru"), text: eticheta });
  }

  function randeazaMiscariInventar(m) {
    const count = document.getElementById("inv-miscari-count");
    const sumar = document.getElementById("inv-miscari-sumar");
    const pagInfo = document.getElementById("inv-pag-info");
    const btnPrev = document.getElementById("inv-pag-prev");
    const btnNext = document.getElementById("inv-pag-next");
    const body = document.getElementById("inv-miscari-body");
    const gol = document.getElementById("inv-miscari-gol");

    count.textContent = String(m.total);
    sumar.textContent = `Total ${m.total} mișcări filtrate · Intrări: +${m.intrari} buc. · Ieșiri: -${m.iesiri} buc.`;
    pagInfo.textContent = `Pagina ${m.pagina} / ${m.total_pagini}`;
    btnPrev.disabled = m.pagina <= 1;
    btnNext.disabled = m.pagina >= m.total_pagini;

    if (!m.randuri || m.randuri.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    body.replaceChildren(
      ...m.randuri.map((r) => {
        const varText = r.variatie > 0 ? `+${r.variatie}` : String(r.variatie);
        const legatura = r.id_interventie
          ? `#${r.id_interventie}${r.echipament ? " · " + r.echipament : ""}`
          : "—";

        return el(
          "tr",
          {},
          el("td", { text: formateazaData(r.moment) }),
          el("td", {}, badgeTipMiscare(r.tip, r.tip_eticheta)),
          el("td", { clasa: "ca-num " + (r.variatie > 0 ? "ca-var-plus" : "ca-var-minus"), text: varText }),
          el(
            "td",
            {},
            el("span", { clasa: "ca-cell-main", text: r.cod }),
            el("span", { clasa: "ca-cell-sub", text: `${r.denumire} (${r.categorie})` })
          ),
          el("td", { text: r.amplasare }),
          el("td", { text: r.stare_eticheta }),
          el("td", { text: r.motiv }),
          el("td", { text: r.utilizator }),
          el("td", { text: legatura })
        );
      })
    );
  }

  function randeazaConsumSiNeutilizabil(peEchipamente, topArticole, neutilizabil) {
    const eqBody = document.getElementById("inv-consum-eq-body");
    const eqGol = document.getElementById("inv-consum-eq-gol");

    if (peEchipamente.length === 0) {
      eqBody.replaceChildren();
      eqGol.hidden = false;
    } else {
      eqGol.hidden = true;
      eqBody.replaceChildren(
        ...peEchipamente.map((e) =>
          el(
            "tr",
            {},
            el(
              "td",
              {},
              el("span", { clasa: "ca-cell-main", text: e.echipament_denumire }),
              el("span", { clasa: "ca-cell-sub", text: `${e.echipament_cod} · ${e.hala}` })
            ),
            el("td", { clasa: "ca-num", text: String(e.interventii) }),
            el("td", { clasa: "ca-num", text: String(e.eliberari) }),
            el("td", { clasa: "ca-num ca-cell-main", text: String(e.bucati) }),
            el("td", { text: e.piese_principale || "—" })
          )
        )
      );
    }

    const artBody = document.getElementById("inv-consum-art-body");
    const artGol = document.getElementById("inv-consum-art-gol");

    if (topArticole.length === 0) {
      artBody.replaceChildren();
      artGol.hidden = false;
    } else {
      artGol.hidden = true;
      artBody.replaceChildren(
        ...topArticole.map((a) =>
          el(
            "tr",
            {},
            el(
              "td",
              {},
              el("span", { clasa: "ca-cell-main", text: a.cod }),
              el("span", { clasa: "ca-cell-sub", text: a.denumire })
            ),
            el("td", { text: a.categorie }),
            el("td", { clasa: "ca-num", text: String(a.eliberari) }),
            el("td", { clasa: "ca-num ca-cell-main", text: String(a.bucati) }),
            el("td", { clasa: "ca-num", text: String(a.echipamente_distincte) })
          )
        )
      );
    }

    const nCount = document.getElementById("inv-neutil-count");
    const nBody = document.getElementById("inv-neutil-body");
    const nGol = document.getElementById("inv-neutil-gol");

    nCount.textContent = String(neutilizabil.length);

    if (neutilizabil.length === 0) {
      nBody.replaceChildren();
      nGol.hidden = false;
    } else {
      nGol.hidden = true;
      nBody.replaceChildren(
        ...neutilizabil.map((n) =>
          el(
            "tr",
            {},
            el("td", { clasa: "ca-cell-main", text: n.cod }),
            el(
              "td",
              {},
              el("span", { clasa: "ca-cell-main", text: n.denumire }),
              el("span", { clasa: "ca-cell-sub", text: n.producator })
            ),
            el("td", { text: n.categorie }),
            el("td", { text: n.amplasare }),
            el(
              "td",
              {},
              el("span", {
                clasa: "ca-chip " + (n.stare === "defecta" ? "ca-chip-rosu" : "ca-chip-galben"),
                text: n.stare_eticheta,
              })
            ),
            el("td", { clasa: "ca-num ca-cell-main", text: String(n.cantitate) })
          )
        )
      );
    }
  }

  // Evenimente Tab 2
  formInv.addEventListener("submit", (ev) => {
    ev.preventDefault();
    incarcaInventar(1);
  });

  document.getElementById("btn-inv-reset").addEventListener("click", () => {
    formInv.reset();
    document.querySelectorAll("#inv-perioade-rapide .ca-filter-chip").forEach((b) => {
      b.classList.toggle("activ", b.dataset.zile === "");
    });
    incarcaInventar(1);
  });

  document.querySelectorAll("#inv-perioade-rapide .ca-filter-chip").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.querySelectorAll("#inv-perioade-rapide .ca-filter-chip").forEach((b) => {
        b.classList.toggle("activ", b === btn);
      });
      const z = btn.dataset.zile;
      if (z === "") {
        formInv.elements.de_la.value = "";
        formInv.elements.pana_la.value = "";
      } else {
        formInv.elements.de_la.value = dataIsoOffset(Number(z));
        formInv.elements.pana_la.value = dataIsoOffset(0);
      }
      incarcaInventar(1);
    });
  });

  document.querySelectorAll("[data-inv-view]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const tinta = btn.dataset.invView;
      stare.inventarSubView = tinta;
      document.querySelectorAll("[data-inv-view]").forEach((b) => {
        const activ = b === btn;
        b.classList.toggle("activ", activ);
        b.setAttribute("aria-selected", activ ? "true" : "false");
      });
      ["stoc", "miscari", "consum"].forEach((v) => {
        const p = document.getElementById("inv-view-" + v);
        if (p) {
          p.hidden = v !== tinta;
        }
      });
    });
  });

  document.getElementById("inv-pag-prev").addEventListener("click", () => {
    if (stare.inventarPagina > 1) {
      incarcaInventar(stare.inventarPagina - 1);
    }
  });

  document.getElementById("inv-pag-next").addEventListener("click", () => {
    const totalPag = stare.dateInventar?.miscari?.total_pagini || 1;
    if (stare.inventarPagina < totalPag) {
      incarcaInventar(stare.inventarPagina + 1);
    }
  });

  document.getElementById("btn-inv-export").addEventListener("click", () => {
    const params = parametriInventar(1);
    params.delete("pagina");
    params.set("sectiune", document.getElementById("inv-export-sectiune").value);
    params.set("delimitator", document.getElementById("inv-export-sep").value);
    window.location.href = `${RUTE.inventarExport}?${params.toString()}`;
  });

  // =========================================================================
  // TAB 3: ALERTE STOC & EDITOR PRAGURI MINIME (C-08)
  // =========================================================================

  const pragEroare = document.getElementById("prag-eroare");
  const pragDoarAlerte = document.getElementById("prag-doar-alerte");
  const pragSelCategorie = document.getElementById("prag-sel-categorie");
  const pragCautare = document.getElementById("prag-cautare");
  const btnPragSalveazaTot = document.getElementById("btn-prag-salveaza-tot");
  const btnPragAnuleaza = document.getElementById("btn-prag-anuleaza");

  function actualizeazaButoaneBulkPraguri() {
    const nr = stare.modificariPraguri.size;
    btnPragSalveazaTot.textContent = `Salvează modificările (${nr})`;
    btnPragSalveazaTot.disabled = nr === 0;
    btnPragAnuleaza.disabled = nr === 0;
  }

  async function incarcaPraguri() {
    pragEroare.hidden = true;
    const params = new URLSearchParams();
    params.set("doar_alerte", pragDoarAlerte.checked ? "1" : "0");
    if (pragSelCategorie.value !== "") {
      params.set("categorie", pragSelCategorie.value);
    }
    if (pragCautare.value.trim() !== "") {
      params.set("cautare", pragCautare.value.trim());
    }

    try {
      const date = await cereJson(`${RUTE.praguri}?${params.toString()}`);
      stare.praguriIncarcate = true;
      stare.datePraguri = date;
      randeazaPraguri(date);
    } catch (err) {
      pragEroare.textContent = err.message || "Alertele și pragurile minime nu au putut fi încărcate.";
      pragEroare.hidden = false;
    }
  }

  function badgeCriticitate(cod) {
    if (cod === "critic_zero") {
      return el("span", { clasa: "ca-chip ca-chip-rosu", text: "CRITIC · Stoc 0" });
    }
    if (cod === "sub_prag") {
      return el("span", { clasa: "ca-chip ca-chip-portocaliu", text: "Sub prag" });
    }
    if (cod === "la_prag") {
      return el("span", { clasa: "ca-chip ca-chip-galben", text: "La prag" });
    }
    return el("span", { clasa: "ca-chip ca-chip-verde", text: "OK" });
  }

  function textEstimareEpuizare(zile) {
    if (zile === 0 || zile === 0.0) {
      return el("span", { clasa: "ca-chip ca-chip-rosu", text: "Epuizat (0 zile)" });
    }
    if (zile === null || zile === undefined) {
      return el("span", { clasa: "ca-cell-sub", text: "Fără consum 30z" });
    }
    const cls = zile <= 7 ? "ca-chip-rosu" : zile <= 20 ? "ca-chip-portocaliu" : "ca-chip-neutru";
    return el("span", { clasa: `ca-chip ${cls}`, text: `~${zile} zile` });
  }

  function randeazaPraguri(date) {
    const s = date.sumar;
    populeazaSelect(pragSelCategorie, date.categorii || [], "Toate categoriile");

    document.getElementById("prag-kpi-zero").textContent = String(s.critic_zero);
    document.getElementById("prag-kpi-sub").textContent = String(s.sub_prag);
    document.getElementById("prag-kpi-la").textContent = String(s.la_prag);
    document.getElementById("prag-kpi-deficit").textContent = `${s.deficit_total} buc.`;
    document.getElementById("prag-kpi-active-badge").textContent = `${s.total_active} active`;

    const lista = date.articole || [];
    const count = document.getElementById("prag-count");
    const body = document.getElementById("prag-body");
    const gol = document.getElementById("prag-gol");

    count.textContent = String(lista.length);
    count.className = "ca-count-badge" + (s.critic_zero + s.sub_prag > 0 ? " alert" : "");

    if (lista.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      actualizeazaButoaneBulkPraguri();
      return;
    }

    gol.hidden = true;

    const randuri = lista.map((a) => {
      const areModif = stare.modificariPraguri.has(a.id_articol);
      const valCurenta = areModif ? stare.modificariPraguri.get(a.id_articol) : a.prag_minim;

      const btnSalveazaRand = el("button", {
        type: "button",
        clasa: "ca-btn ca-btn-primar ca-btn-sm",
        text: "Salvează",
        disabled: !areModif,
        onclick: () => salveazaListaPraguri([{ id_articol: a.id_articol, prag_minim: Number(inputPrag.value) }]),
      });

      const inputPrag = el("input", {
        type: "number",
        min: "0",
        max: "1000000",
        step: "1",
        value: String(valCurenta),
        clasa: "ca-prag-input" + (areModif ? " modificat" : ""),
        "aria-label": `Prag minim pentru ${a.cod}`,
      });

      const tr = el(
        "tr",
        {
          clasa:
            (a.criticitate === "critic_zero" ? "ca-row-critic " : "") +
            (areModif ? "ca-row-modificat" : ""),
        },
        el("td", {}, badgeCriticitate(a.criticitate)),
        el(
          "td",
          {},
          el("span", { clasa: "ca-cell-main", text: a.cod }),
          el("span", { clasa: "ca-cell-sub", text: a.denumire })
        ),
        el(
          "td",
          {},
          el("span", { clasa: "ca-cell-main", text: a.categorie }),
          el("span", { clasa: "ca-cell-sub", text: a.producator })
        ),
        el("td", { text: a.amplasare }),
        el(
          "td",
          { clasa: "ca-num" },
          el("span", { clasa: "ca-cell-main", text: String(a.utilizabil) }),
          a.neutilizabil > 0
            ? el("span", { clasa: "ca-cell-sub", text: `+${a.neutilizabil} neutil.` })
            : null
        ),
        el("td", { clasa: "ca-num" }, inputPrag),
        el(
          "td",
          { clasa: "ca-num " + (a.deficit > 0 ? "ca-var-minus" : "") },
          a.deficit > 0 ? `-${a.deficit}` : "0"
        ),
        el("td", { clasa: "ca-num", text: `${a.consum_30z} buc.` }),
        el("td", {}, textEstimareEpuizare(a.zile_epuizare)),
        el(
          "td",
          { clasa: "ca-num ca-cell-main" },
          a.recomandat_comanda > 0 ? `${a.recomandat_comanda} buc.` : "—"
        ),
        el("td", {}, btnSalveazaRand)
      );

      inputPrag.addEventListener("input", () => {
        const raw = inputPrag.value.trim();
        const valid = /^\d+$/.test(raw) && Number(raw) >= 0 && Number(raw) <= 1000000;
        const nou = valid ? Number(raw) : NaN;
        const schimbat = valid && nou !== a.prag_minim;

        if (schimbat) {
          stare.modificariPraguri.set(a.id_articol, nou);
        } else {
          stare.modificariPraguri.delete(a.id_articol);
        }

        inputPrag.classList.toggle("modificat", schimbat);
        tr.classList.toggle("ca-row-modificat", schimbat);
        btnSalveazaRand.disabled = !schimbat;
        actualizeazaButoaneBulkPraguri();
      });

      inputPrag.addEventListener("keydown", (ev) => {
        if (ev.key === "Enter" && !btnSalveazaRand.disabled) {
          ev.preventDefault();
          btnSalveazaRand.click();
        }
      });

      return tr;
    });

    body.replaceChildren(...randuri);
    actualizeazaButoaneBulkPraguri();
  }

  async function salveazaListaPraguri(lista) {
    if (!lista || lista.length === 0) {
      return;
    }

    pragEroare.hidden = true;
    btnPragSalveazaTot.disabled = true;

    try {
      const raspuns = await cereJson(RUTE.praguriSalveaza, { praguri: lista });

      lista.forEach((item) => stare.modificariPraguri.delete(item.id_articol));
      arataToast(raspuns.mesaj || "Pragurile minime au fost salvate.");

      // Reîmprospătăm Tab 3, Tab 1 și (dacă fusese încărcat) Tab 2
      await incarcaPraguri();
      incarcaTablou();
      if (stare.inventarIncarcat) {
        incarcaInventar(stare.inventarPagina);
      }
    } catch (err) {
      pragEroare.textContent = err.message || "Pragurile minime nu au putut fi salvate.";
      pragEroare.hidden = false;
      arataToast(err.message || "Eroare la salvare.", true);
      actualizeazaButoaneBulkPraguri();
    }
  }

  btnPragSalveazaTot.addEventListener("click", () => {
    const payload = Array.from(stare.modificariPraguri.entries()).map(([id_articol, prag_minim]) => ({
      id_articol,
      prag_minim,
    }));
    salveazaListaPraguri(payload);
  });

  btnPragAnuleaza.addEventListener("click", () => {
    stare.modificariPraguri.clear();
    if (stare.datePraguri) {
      randeazaPraguri(stare.datePraguri);
    }
  });

  pragDoarAlerte.addEventListener("change", () => incarcaPraguri());
  pragSelCategorie.addEventListener("change", () => incarcaPraguri());

  let timerCautarePrag = null;
  pragCautare.addEventListener("input", () => {
    clearTimeout(timerCautarePrag);
    timerCautarePrag = setTimeout(() => incarcaPraguri(), 250);
  });

  document.getElementById("btn-prag-export").addEventListener("click", () => {
    const params = new URLSearchParams();
    if (pragSelCategorie.value !== "") {
      params.set("categorie", pragSelCategorie.value);
    }
    if (pragCautare.value.trim() !== "") {
      params.set("cautare", pragCautare.value.trim());
    }
    params.set("delimitator", ";");
    window.location.href = `${RUTE.praguriExport}?${params.toString()}`;
  });

  // =========================================================================
  // =========================================================================
  // TAB 4: ANALIZĂ MENTENANȚĂ, DOWNTIME & RAPOARTE OPERATOR (C-24, C-26, C-27)
  // =========================================================================

  const formMent = document.getElementById("form-ment-filtre");
  const mentEroare = document.getElementById("ment-eroare");

  function parametriMentenanta() {
    const params = new URLSearchParams();
    const fd = new FormData(formMent);
    for (const [k, v] of fd.entries()) {
      const val = String(v).trim();
      if (val !== "") {
        params.set(k, val);
      }
    }
    return params;
  }

  async function incarcaMentenanta(silent = false) {
    const btn = document.getElementById("btn-ment-aplica");
    if (!silent) {
      btn.disabled = true;
    }
    mentEroare.hidden = true;

    try {
      const params = parametriMentenanta();
      const date = await cereJson(`${RUTE.mentenanta}?${params.toString()}`);
      stare.mentenantaIncarcata = true;
      stare.dateMentenanta = date;
      randeazaMentenanta(date);
    } catch (err) {
      mentEroare.textContent = err.message || "Analiza de mentenanță nu a putut fi încărcată.";
      mentEroare.hidden = false;
    } finally {
      if (!silent) {
        btn.disabled = false;
      }
    }
  }

  function randeazaMentenanta(date) {
    const opt = date.optiuni || {};
    populeazaSelect(document.getElementById("ment-sel-hala"), opt.hale || [], "Toate halele");
    populeazaSelect(
      document.getElementById("ment-sel-echipament"),
      opt.echipamente || [],
      "Toate echipamentele",
      (e) => `${e.denumire} (${e.cod}) · ${e.hala}`,
      (e) => e.id
    );
    populeazaSelect(
      document.getElementById("ment-sel-mecanic"),
      opt.mecanici || [],
      "Toți mecanicii",
      (m) => m.nume + (m.activ ? "" : " (inactiv)"),
      (m) => m.id
    );
    populeazaSelect(
      document.getElementById("ment-sel-operator"),
      opt.operatori || [],
      "Toți operatorii",
      (o) => o.nume + (o.activ ? "" : " (inactiv)"),
      (o) => o.id
    );

    const s = date.sumar;

    document.getElementById("ment-kpi-sesizari").textContent = String(s.total_sesizari);
    document.getElementById("ment-kpi-fin-badge").textContent = `${s.finalizate} finalizate · ${s.deschise} deschise`;
    document.getElementById("ment-kpi-sesizari-sub").textContent = `${s.total_opriri} opriri asociate în filtrul curent`;

    document.getElementById("ment-kpi-downtime").textContent =
      s.downtime_total_sec > 0 ? formateazaDurata(s.downtime_total_sec) : "0 m";
    const actBadge = document.getElementById("ment-kpi-active-badge");
    actBadge.textContent = `${s.opriri_active} opriri active`;
    actBadge.className = "ca-chip " + (s.opriri_active > 0 ? "ca-chip-rosu" : "ca-chip-verde");
    document.getElementById("ment-kpi-downtime-sub").textContent =
      `Din care timp „în așteptare”: ${formateazaDurata(s.timp_asteptare_total_sec)}`;

    document.getElementById("ment-kpi-mttr").textContent =
      s.mttr_net_mediu_sec !== null ? formateazaDurata(s.mttr_net_mediu_sec) : "—";
    document.getElementById("ment-kpi-mtta-badge").textContent =
      `MTTA: ${s.mtta_mediu_sec !== null ? formateazaDurata(s.mtta_mediu_sec) : "—"}`;
    document.getElementById("ment-kpi-mttr-sub").textContent =
      `MTTR brut (cu așteptare): ${s.mttr_brut_mediu_sec !== null ? formateazaDurata(s.mttr_brut_mediu_sec) : "—"}`;

    document.getElementById("ment-kpi-reluare").textContent =
      s.intarziere_reluare_mediu_sec !== null ? formateazaDurata(s.intarziere_reluare_mediu_sec) : "—";
    document.getElementById("ment-kpi-piese-badge").textContent = `${s.piese_consumate_total} piese consumate`;
    document.getElementById("ment-kpi-reluare-sub").textContent = "Timp mediu între finalizarea reparației și reluarea producției";

    randeazaGraficFazeMentenanta(date.faze_medii || {});
    randeazaGraficUtilajeDowntime(date.fiabilitate_utilaje || []);
    randeazaTabelRapoarteOperator(date.rapoarte_opriri || []);
    randeazaTabelFiabilitate(date.fiabilitate_utilaje || []);
    randeazaTabelMecanici(date.activitate_mecanici || []);
  }

  function randeazaGraficFazeMentenanta(faze) {
    const container = document.getElementById("chart-ment-faze");
    const randuri = [
      { nume: "1. Oprire → Raportare", sec: faze.faza_1_raportare_sec, culoare: "#a855f7" },
      { nume: "2. Raportare → Preluare (MTTA)", sec: faze.faza_2_mtta_sec, culoare: "#ef4444" },
      { nume: "3a. Reparație efectivă (MTTR net)", sec: faze.faza_3a_mttr_net_sec, culoare: "#eab308" },
      { nume: "3b. Timp „în așteptare”", sec: faze.faza_3b_asteptare_sec, culoare: "#3b82f6" },
      { nume: "4. Finalizare → Reluare", sec: faze.faza_4_reluare_sec, culoare: "#ff951f" },
    ];

    const maxSec = Math.max(0, ...randuri.map((r) => Number(r.sec || 0)));

    if (maxSec === 0) {
      container.replaceChildren(
        el("div", {
          clasa: "ca-chart-empty",
          text: "Nu există suficiente timestamp-uri de oprire / intervenție în filtrul selectat pentru descompunerea pe faze.",
        })
      );
      return;
    }

    const width = 580;
    const rowH = 42;
    const padTop = 8;
    const padLeft = 205;
    const padRight = 88;
    const barW = width - padLeft - padRight;
    const barH = 20;
    const height = padTop + randuri.length * rowH + 8;

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Descompunerea medie a opririi pe 4 faze",
    });

    randuri.forEach((r, idx) => {
      const y = padTop + idx * rowH;
      const barY = y + 8;
      const val = Number(r.sec || 0);

      const lbl = svgEl("text", {
        x: padLeft - 10,
        y: barY + 14,
        fill: "#f6f6f8",
        "font-size": 11.5,
        "font-weight": 600,
        "text-anchor": "end",
      });
      lbl.textContent = r.nume;
      svg.append(lbl);

      svg.append(
        svgEl("rect", {
          x: padLeft,
          y: barY,
          width: barW,
          height: barH,
          rx: 5,
          fill: "#25262a",
        })
      );

      if (val > 0) {
        const w = Math.max(4, (val / maxSec) * barW);
        const rect = svgEl("rect", {
          x: padLeft,
          y: barY,
          width: w,
          height: barH,
          rx: 5,
          fill: r.culoare,
          style: "cursor: pointer;",
        });
        rect.addEventListener("mouseenter", (ev) =>
          arataTooltip(ev, r.nume, [`Durată medie: ${formateazaDurata(val)}`])
        );
        rect.addEventListener("mousemove", pozitioneazaTooltip);
        rect.addEventListener("mouseleave", ascundeTooltip);
        svg.append(rect);
      }

      const txt = svgEl("text", {
        x: padLeft + barW + 8,
        y: barY + 14,
        fill: val > 0 ? "#f6f6f8" : "#71717a",
        "font-size": 11.5,
        "font-weight": 700,
      });
      txt.textContent = r.sec !== null ? formateazaDurata(r.sec) : "—";
      svg.append(txt);
    });

    container.replaceChildren(svg);
  }

  function randeazaGraficUtilajeDowntime(utilaje) {
    const container = document.getElementById("chart-ment-utilaje");
    const cuProbleme = (utilaje || []).filter((u) => u.downtime_total_sec > 0 || u.nr_defecte > 0).slice(0, 8);

    if (cuProbleme.length === 0) {
      container.replaceChildren(
        el("div", { clasa: "ca-chart-empty", text: "Niciun echipament nu are defecte sau downtime în filtrul curent." })
      );
      return;
    }

    const width = 560;
    const rowH = 36;
    const padTop = 8;
    const padLeft = 155;
    const padRight = 84;
    const barW = width - padLeft - padRight;
    const barH = 18;
    const height = padTop + cuProbleme.length * rowH + 8;

    const folosesteDowntime = cuProbleme.some((u) => u.downtime_total_sec > 0);
    const maxVal = Math.max(
      1,
      ...cuProbleme.map((u) => (folosesteDowntime ? u.downtime_total_sec : u.nr_defecte))
    );

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Top utilaje după downtime și defecte",
    });

    cuProbleme.forEach((u, idx) => {
      const y = padTop + idx * rowH;
      const barY = y + 7;
      const metric = folosesteDowntime ? u.downtime_total_sec : u.nr_defecte;

      const lbl = svgEl("text", {
        x: padLeft - 10,
        y: barY + 13,
        fill: "#f6f6f8",
        "font-size": 11.5,
        "font-weight": 600,
        "text-anchor": "end",
      });
      lbl.textContent = u.denumire.length > 19 ? u.denumire.slice(0, 18) + "…" : u.denumire;
      svg.append(lbl);

      svg.append(svgEl("rect", { x: padLeft, y: barY, width: barW, height: barH, rx: 5, fill: "#25262a" }));

      if (metric > 0) {
        const w = Math.max(4, (metric / maxVal) * barW);
        const rect = svgEl("rect", {
          x: padLeft,
          y: barY,
          width: w,
          height: barH,
          rx: 5,
          fill: u.prioritate === 1 ? "#ef4444" : "#ff951f",
          style: "cursor: pointer;",
        });

        const linii = [
          `Defecte: ${u.nr_defecte} · Opriri: ${u.nr_opriri}`,
          `Downtime total: ${formateazaDurata(u.downtime_total_sec)}`,
          `Disponibilitate: ${u.disponibilitate_procent}% · Piese: ${u.piese_consumate} buc.`,
        ];
        rect.addEventListener("mouseenter", (ev) => arataTooltip(ev, `${u.denumire} (${u.cod})`, linii));
        rect.addEventListener("mousemove", pozitioneazaTooltip);
        rect.addEventListener("mouseleave", ascundeTooltip);
        svg.append(rect);
      }

      const txt = svgEl("text", {
        x: padLeft + barW + 8,
        y: barY + 13,
        fill: "#d4d4d8",
        "font-size": 11.5,
        "font-weight": 700,
      });
      txt.textContent = folosesteDowntime ? formateazaDurata(u.downtime_total_sec) : `${u.nr_defecte} def.`;
      svg.append(txt);
    });

    container.replaceChildren(svg);
  }

  function badgeStadiuComplet(stadiu, eticheta) {
    const map = {
      nepreluata: "ca-chip-rosu",
      in_lucru: "ca-chip-galben",
      in_asteptare: "ca-chip-albastru",
      finalizata: "ca-chip-verde",
    };
    return el("span", { clasa: "ca-chip " + (map[stadiu] || "ca-chip-neutru"), text: eticheta });
  }

  function randeazaTabelRapoarteOperator(randuri) {
    const count = document.getElementById("ment-rap-count");
    const body = document.getElementById("ment-rap-body");
    const gol = document.getElementById("ment-rap-gol");

    count.textContent = String(randuri.length);

    if (randuri.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    body.replaceChildren(
      ...randuri.map((r) => {
        const comChip =
          r.executa_comanda_inainte === null
            ? el("span", { clasa: "ca-cell-sub", text: "Fără oprire" })
            : el("span", {
                clasa: "ca-mini-pill " + (r.executa_comanda_inainte ? "rosu" : ""),
                text: r.executa_comanda_inainte ? "Comandă: Da" : "Comandă: Nu",
              });

        const repChip =
          r.necesita_reparatie === null
            ? null
            : el("span", {
                clasa: "ca-mini-pill " + (r.necesita_reparatie ? "portocaliu" : "verde"),
                text: r.necesita_reparatie ? "Reparație: Da" : "Reparație: Nu",
              });

        const momente = el(
          "div",
          { clasa: "ca-momente-list" },
          el("span", {}, "1. Oprit: ", el("strong", { text: formateazaData(r.oprita_la) })),
          el("span", {}, "2. Raport: ", el("strong", { text: formateazaData(r.raportata_la) })),
          el("span", {}, "3. Preluat: ", el("strong", { text: formateazaData(r.preluata_la) })),
          el("span", {}, "4. Finaliz: ", el("strong", { text: formateazaData(r.finalizata_la) })),
          el(
            "span",
            {},
            "5. Reluat: ",
            el("strong", {
              text: r.oprita_la ? (r.reluata_la ? formateazaData(r.reluata_la) : "Încă oprit") : "—",
            })
          )
        );

        const blocDetalii = el("div", { clasa: "ca-detalii-mic" });
        if (r.constatari) {
          blocDetalii.append(el("div", {}, el("strong", { text: "Constatări: " }), r.constatari));
        }
        if (r.lucrari) {
          blocDetalii.append(el("div", {}, el("strong", { text: "Lucrări: " }), r.lucrari));
        }
        if (r.piese_lista) {
          blocDetalii.append(el("div", {}, el("strong", { text: "Piese: " }), r.piese_lista));
        }
        if (!r.constatari && !r.lucrari && !r.piese_lista) {
          blocDetalii.textContent = "—";
        }

        return el(
          "tr",
          { clasa: r.asteapta_reluare_c27 ? "ca-row-modificat" : "" },
          el(
            "td",
            {},
            el("span", { clasa: "ca-cell-main", text: `#${r.id_sesizare}` }),
            el("span", { clasa: "ca-cell-sub" }, el("span", { clasa: `ca-prio ca-prio-${r.prioritate}`, text: `P${r.prioritate}` }))
          ),
          el(
            "td",
            {},
            el("span", { clasa: "ca-cell-main", text: r.echipament_denumire }),
            el("span", { clasa: "ca-cell-sub", text: `${r.echipament_cod} · ${r.hala}` })
          ),
          el(
            "td",
            {},
            el("span", { clasa: "ca-cell-main", text: r.operator }),
            el("span", { clasa: "ca-cell-sub", text: r.descriere_problema })
          ),
          el("td", {}, el("div", { clasa: "ca-kpi-pills" }, comChip, repChip)),
          el(
            "td",
            {},
            badgeStadiuComplet(r.stadiu, r.stadiu_eticheta),
            el("span", { clasa: "ca-cell-sub", text: `Resp: ${r.mecanic}` }),
            r.mecanici_implicati.length > 1
              ? el("span", { clasa: "ca-cell-sub", text: `Implicați: ${r.mecanici_implicati.join(", ")}` })
              : null,
            r.nr_predari > 0
              ? el("span", { clasa: "ca-cell-sub", text: `Predări: ${r.nr_predari}` })
              : null
          ),
          el("td", {}, momente),
          el(
            "td",
            { clasa: "ca-num" },
            r.timp_asteptare_sec > 0
              ? el("span", { clasa: "ca-chip ca-chip-albastru", text: formateazaDurata(r.timp_asteptare_sec) })
              : "0 m"
          ),
          el(
            "td",
            { clasa: "ca-num" },
            r.downtime_total_sec !== null
              ? el("span", {
                  clasa: "ca-chip " + (r.reluata_la ? "ca-chip-neutru" : "ca-chip-rosu"),
                  text: formateazaDurata(r.downtime_total_sec),
                })
              : "—"
          ),
          el("td", {}, blocDetalii)
        );
      })
    );
  }

  function randeazaTabelFiabilitate(lista) {
    const count = document.getElementById("ment-fiab-count");
    const body = document.getElementById("ment-fiab-body");
    const gol = document.getElementById("ment-fiab-gol");

    count.textContent = String(lista.length);

    if (lista.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    body.replaceChildren(
      ...lista.map((u) => {
        const clsDisp =
          u.disponibilitate_procent >= 95
            ? "ca-chip-verde"
            : u.disponibilitate_procent >= 85
              ? "ca-chip-portocaliu"
              : "ca-chip-rosu";

        return el(
          "tr",
          {},
          el(
            "td",
            {},
            el("span", { clasa: "ca-cell-main", text: u.denumire }),
            el("span", { clasa: "ca-cell-sub", text: `${u.cod} · ${u.hala}${u.activ ? "" : " · Inactiv"}` })
          ),
          el("td", {}, el("span", { clasa: `ca-prio ca-prio-${u.prioritate}`, text: `P${u.prioritate}` })),
          el("td", { clasa: "ca-num ca-cell-main", text: String(u.nr_defecte) }),
          el("td", { clasa: "ca-num", text: String(u.nr_opriri) }),
          el("td", { clasa: "ca-num", text: u.downtime_total_sec > 0 ? formateazaDurata(u.downtime_total_sec) : "0 m" }),
          el("td", { clasa: "ca-num", text: u.timp_asteptare_sec > 0 ? formateazaDurata(u.timp_asteptare_sec) : "0 m" }),
          el("td", { clasa: "ca-num", text: u.mttr_mediu_sec !== null ? formateazaDurata(u.mttr_mediu_sec) : "—" }),
          el("td", { clasa: "ca-num", text: `${u.piese_consumate} buc.` }),
          el("td", { clasa: "ca-num" }, el("span", { clasa: `ca-chip ${clsDisp}`, text: `${u.disponibilitate_procent}%` }))
        );
      })
    );
  }

  function randeazaTabelMecanici(lista) {
    const count = document.getElementById("ment-mec-count");
    const body = document.getElementById("ment-mec-body");
    const gol = document.getElementById("ment-mec-gol");

    count.textContent = String(lista.length);

    if (lista.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    body.replaceChildren(
      ...lista.map((m) =>
        el(
          "tr",
          {},
          el("td", { clasa: "ca-cell-main", text: m.nume }),
          el("td", { clasa: "ca-num ca-cell-main", text: String(m.preluate) }),
          el("td", { clasa: "ca-num", text: String(m.finalizate) }),
          el("td", { clasa: "ca-num", text: String(m.in_lucru) }),
          el("td", { clasa: "ca-num", text: String(m.in_asteptare) }),
          el("td", { clasa: "ca-num", text: `${m.predari_facute} / ${m.predari_primite}` }),
          el("td", { clasa: "ca-num", text: m.mttr_mediu_sec !== null ? formateazaDurata(m.mttr_mediu_sec) : "—" }),
          el("td", { clasa: "ca-num", text: `${m.piese_consumate} buc.` })
        )
      )
    );
  }

  // Evenimente Tab 4
  formMent.addEventListener("submit", (ev) => {
    ev.preventDefault();
    incarcaMentenanta();
  });

  document.getElementById("btn-ment-reset").addEventListener("click", () => {
    formMent.reset();
    document.querySelectorAll("#ment-perioade-rapide .ca-filter-chip").forEach((b) => {
      b.classList.toggle("activ", b.dataset.zile === "");
    });
    incarcaMentenanta();
  });

  document.querySelectorAll("#ment-perioade-rapide .ca-filter-chip").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.querySelectorAll("#ment-perioade-rapide .ca-filter-chip").forEach((b) => {
        b.classList.toggle("activ", b === btn);
      });
      const z = btn.dataset.zile;
      if (z === "") {
        formMent.elements.de_la.value = "";
        formMent.elements.pana_la.value = "";
      } else {
        formMent.elements.de_la.value = dataIsoOffset(Number(z));
        formMent.elements.pana_la.value = dataIsoOffset(0);
      }
      incarcaMentenanta();
    });
  });

  document.querySelectorAll("[data-ment-view]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const tinta = btn.dataset.mentView;
      document.querySelectorAll("[data-ment-view]").forEach((b) => {
        const activ = b === btn;
        b.classList.toggle("activ", activ);
        b.setAttribute("aria-selected", activ ? "true" : "false");
      });
      ["rapoarte", "fiabilitate", "mecanici"].forEach((v) => {
        const p = document.getElementById("ment-view-" + v);
        if (p) {
          p.hidden = v !== tinta;
        }
      });
    });
  });

  document.getElementById("btn-ment-export").addEventListener("click", () => {
    const params = parametriMentenanta();
    params.set("delimitator", document.getElementById("ment-export-sep").value);
    window.location.href = `${RUTE.mentenantaExport}?${params.toString()}`;
  });

  // =========================================================================
  // TAB 5: AUDIT, SECURITATE & INTEGRITATE DATE (C-01, C-02, RNF-002..007)
  // =========================================================================

  const formAudit = document.getElementById("form-audit-filtre");
  const auditEroare = document.getElementById("audit-eroare");

  function parametriAudit() {
    const params = new URLSearchParams();
    const fd = new FormData(formAudit);
    for (const [k, v] of fd.entries()) {
      const val = String(v).trim();
      if (val !== "") {
        params.set(k, val);
      }
    }
    return params;
  }

  async function incarcaAudit(silent = false) {
    const btn = document.getElementById("btn-audit-aplica");
    if (!silent) {
      btn.disabled = true;
    }
    auditEroare.hidden = true;

    try {
      const params = parametriAudit();
      const date = await cereJson(`${RUTE.audit}?${params.toString()}`);
      stare.auditIncarcat = true;
      stare.dateAudit = date;
      randeazaAudit(date);
    } catch (err) {
      auditEroare.textContent = err.message || "Datele de audit și securitate nu au putut fi încărcate.";
      auditEroare.hidden = false;
    } finally {
      if (!silent) {
        btn.disabled = false;
      }
    }
  }

  function randeazaAudit(date) {
    const pol = date.politica_securitate || {};
    document.getElementById("audit-politica").replaceChildren(
      el("span", { clasa: "ca-mini-pill", text: `Max ${pol.incercari_pe_email} eșecuri/email` }),
      el("span", { clasa: "ca-mini-pill", text: `Max ${pol.incercari_pe_ip} eșecuri/IP` }),
      el("span", { clasa: "ca-mini-pill portocaliu", text: `Blocare ${pol.minute_blocare} min` }),
      el("span", { clasa: "ca-mini-pill", text: `Sesiune ${pol.minute_inactivitate} min` }),
      el("span", { clasa: "ca-mini-pill", text: `Link resetare ${pol.minute_valabilitate_link} min` })
    );

    const s = date.sumar;

    document.getElementById("audit-kpi-blocari").textContent = String(s.blocari_active);
    const blocBadge = document.getElementById("audit-kpi-bloc-badge");
    blocBadge.textContent = s.blocari_active > 0 ? "Blocări active" : "Nicio blocare";
    blocBadge.className = "ca-chip " + (s.blocari_active > 0 ? "ca-chip-rosu" : "ca-chip-verde");

    document.getElementById("audit-kpi-esecuri").textContent = String(s.esecuri_total_filtru);
    document.getElementById("audit-kpi-reusite-badge").textContent = `${s.reusite_total_filtru} reușite`;

    document.getElementById("audit-kpi-cereri").textContent = `${s.cereri_cont_total} / ${s.resetari_total}`;
    document.getElementById("audit-kpi-link-badge").textContent = `${s.linkuri_active} linkuri active`;
    document.getElementById("audit-kpi-cereri-sub").textContent = "Total istoric cereri cont / resetări parolă";

    document.getElementById("audit-kpi-anomalii").textContent = String(s.anomalii_integritate);
    const intBadge = document.getElementById("audit-kpi-int-badge");
    intBadge.textContent = s.anomalii_integritate === 0 ? "OK · Consistență 100%" : `${s.anomalii_integritate} anomalii`;
    intBadge.className = "ca-chip " + (s.anomalii_integritate === 0 ? "ca-chip-verde" : "ca-chip-rosu");
    document.getElementById("audit-kpi-anomalii-sub").textContent =
      `${date.integritate.pozitii_stoc_verificate} poziții de stoc reconciliate automat`;

    // Vedere 5.1: Securitate
    randeazaAuditSecuritate(date.securitate);

    // Vedere 5.2: Conturi & Parole
    randeazaAuditConturi(date.conturi_audit);

    // Vedere 5.3: Integritate DB & Jurnal unificat
    randeazaAuditIntegritate(date.integritate);
    randeazaJurnalUnificat(date.jurnal_unificat || []);
  }

  function randeazaAuditSecuritate(sec) {
    const blocari = sec.blocari_active || [];
    const blocCount = document.getElementById("audit-bloc-count");
    const blocOk = document.getElementById("audit-bloc-ok");
    const blocWrap = document.getElementById("audit-bloc-wrap");
    const blocBody = document.getElementById("audit-bloc-body");

    blocCount.textContent = String(blocari.length);
    blocCount.className = "ca-count-badge" + (blocari.length > 0 ? " alert" : "");

    if (blocari.length === 0) {
      blocOk.hidden = false;
      blocWrap.hidden = true;
      blocBody.replaceChildren();
    } else {
      blocOk.hidden = true;
      blocWrap.hidden = false;
      blocBody.replaceChildren(
        ...blocari.map((b) =>
          el(
            "tr",
            { clasa: "ca-row-critic" },
            el("td", {}, el("span", { clasa: "ca-chip ca-chip-rosu", text: b.tinta_tip })),
            el("td", { clasa: "ca-cell-main", text: b.tinta }),
            el("td", { text: b.tip_eticheta }),
            el("td", { clasa: "ca-num ca-var-minus", text: `${b.incercari} / ${b.limita}` }),
            el("td", {}, el("span", { clasa: "ca-chip ca-chip-portocaliu", text: formateazaDurata(b.secunde_ramase) })),
            el("td", { text: formateazaData(b.ultima_incercare) })
          )
        )
      );
    }

    randeazaGraficAuditTipuri(sec.pe_tip || []);

    // Top IP & Email suspecte
    const topBody = document.getElementById("audit-top-body");
    const topGol = document.getElementById("audit-top-gol");
    const combinate = [
      ...(sec.top_ip || []).slice(0, 5).map((x) => ({ tip: "IP", val: x.ip, nr: x.esecuri, moment: x.ultim_moment })),
      ...(sec.top_email || []).slice(0, 5).map((x) => ({ tip: "E-mail", val: x.email, nr: x.esecuri, moment: x.ultim_moment })),
    ];

    if (combinate.length === 0) {
      topBody.replaceChildren();
      topGol.hidden = false;
    } else {
      topGol.hidden = true;
      topBody.replaceChildren(
        ...combinate.map((x) =>
          el(
            "tr",
            {},
            el("td", {}, el("span", { clasa: "ca-chip ca-chip-neutru", text: x.tip })),
            el("td", { clasa: "ca-cell-main", text: x.val }),
            el("td", { clasa: "ca-num ca-var-minus", text: String(x.nr) }),
            el("td", { text: formateazaData(x.moment) })
          )
        )
      );
    }

    // Evenimente recente incercare_acces
    const rec = sec.evenimente_recente || [];
    document.getElementById("audit-sec-count").textContent = String(rec.length);
    const secBody = document.getElementById("audit-sec-body");
    const secGol = document.getElementById("audit-sec-gol");

    if (rec.length === 0) {
      secBody.replaceChildren();
      secGol.hidden = false;
    } else {
      secGol.hidden = true;
      secBody.replaceChildren(
        ...rec.map((r) =>
          el(
            "tr",
            { clasa: r.reusita ? "" : "ca-row-critic" },
            el("td", { text: formateazaData(r.moment) }),
            el("td", { text: r.tip_eticheta }),
            el("td", { clasa: "ca-cell-main", text: r.email }),
            el("td", { text: r.adresa_ip }),
            el(
              "td",
              {},
              el("span", {
                clasa: "ca-chip " + (r.reusita ? "ca-chip-verde" : "ca-chip-rosu"),
                text: r.reusita ? "Reușită" : "Eșuată",
              })
            )
          )
        )
      );
    }
  }

  function randeazaGraficAuditTipuri(tipuri) {
    const container = document.getElementById("chart-audit-tipuri");
    const maxVal = Math.max(0, ...tipuri.map((t) => Number(t.total || 0)));

    if (maxVal === 0) {
      container.replaceChildren(
        el("div", { clasa: "ca-chart-empty", text: "Nu există evenimente în incercare_acces pentru filtrul selectat." })
      );
      return;
    }

    const width = 540;
    const rowH = 38;
    const padTop = 8;
    const padLeft = 140;
    const padRight = 56;
    const barW = width - padLeft - padRight;
    const barH = 18;
    const height = padTop + tipuri.length * rowH + 8;

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Distribuție evenimente securitate pe tip",
    });

    tipuri.forEach((t, idx) => {
      const y = padTop + idx * rowH;
      const barY = y + 8;

      const lbl = svgEl("text", {
        x: padLeft - 10,
        y: barY + 13,
        fill: "#f6f6f8",
        "font-size": 12,
        "font-weight": 600,
        "text-anchor": "end",
      });
      lbl.textContent = t.eticheta;
      svg.append(lbl);

      svg.append(svgEl("rect", { x: padLeft, y: barY, width: barW, height: barH, rx: 5, fill: "#25262a" }));

      let offset = padLeft;
      [
        { val: t.reusite, col: "#22c55e" },
        { val: t.esecuri, col: "#ef4444" },
      ].forEach((seg) => {
        if (seg.val <= 0) {
          return;
        }
        const w = Math.max(3, (seg.val / maxVal) * barW);
        const rect = svgEl("rect", {
          x: offset,
          y: barY,
          width: w,
          height: barH,
          rx: 3,
          fill: seg.col,
          style: "cursor: pointer;",
        });
        rect.addEventListener("mouseenter", (ev) =>
          arataTooltip(ev, t.eticheta, [`Reușite: ${t.reusite}`, `Eșuate: ${t.esecuri}`, `Total: ${t.total}`])
        );
        rect.addEventListener("mousemove", pozitioneazaTooltip);
        rect.addEventListener("mouseleave", ascundeTooltip);
        svg.append(rect);
        offset += w;
      });

      const tot = svgEl("text", {
        x: padLeft + barW + 8,
        y: barY + 13,
        fill: "#d4d4d8",
        "font-size": 12,
        "font-weight": 700,
      });
      tot.textContent = String(t.total);
      svg.append(tot);
    });

    container.replaceChildren(svg);
  }

  function randeazaAuditConturi(c) {
    const roluri = c.distributie_roluri || [];
    randeazaGraficRoluri(roluri);

    document.getElementById("audit-roluri-body").replaceChildren(
      ...roluri.map((r) =>
        el(
          "tr",
          {},
          el("td", { clasa: "ca-cell-main", text: r.rol_eticheta }),
          el("td", { text: r.departament }),
          el("td", { clasa: "ca-num ca-var-plus", text: String(r.active) }),
          el("td", { clasa: "ca-num", text: String(r.dezactivate) }),
          el("td", { clasa: "ca-num ca-cell-main", text: String(r.total) })
        )
      )
    );

    const cereri = c.cereri_cont || [];
    document.getElementById("audit-cereri-count").textContent = String(cereri.length);
    const cerBody = document.getElementById("audit-cereri-body");
    const cerGol = document.getElementById("audit-cereri-gol");

    if (cereri.length === 0) {
      cerBody.replaceChildren();
      cerGol.hidden = false;
    } else {
      cerGol.hidden = true;
      const mapCer = {
        in_asteptare: ["ca-chip-portocaliu", "În așteptare"],
        aprobata: ["ca-chip-verde", "Aprobată"],
        respinsa: ["ca-chip-rosu", "Respinsă"],
      };
      cerBody.replaceChildren(
        ...cereri.map((x) => {
          const [cls, txt] = mapCer[x.stare] || ["ca-chip-neutru", x.stare];
          return el(
            "tr",
            {},
            el("td", { text: `#${x.id}` }),
            el("td", { clasa: "ca-cell-main", text: x.nume }),
            el("td", { text: x.email }),
            el("td", {}, el("span", { clasa: `ca-chip ${cls}`, text: txt })),
            el("td", { text: formateazaData(x.creata_la) }),
            el("td", { text: formateazaData(x.procesata_la) }),
            el("td", { text: x.procesata_de })
          );
        })
      );
    }

    const resetari = c.resetari_parola || [];
    document.getElementById("audit-reset-count").textContent = String(resetari.length);
    const resBody = document.getElementById("audit-reset-body");
    const resGol = document.getElementById("audit-reset-gol");

    if (resetari.length === 0) {
      resBody.replaceChildren();
      resGol.hidden = false;
    } else {
      resGol.hidden = true;
      const mapRes = {
        solicitata: ["ca-chip-portocaliu", "Solicitată"],
        link_activ: ["ca-chip-albastru", "Link activ"],
        link_expirat: ["ca-chip-neutru", "Link expirat"],
        folosita: ["ca-chip-verde", "Folosită"],
        anulata: ["ca-chip-rosu", "Anulată"],
      };
      resBody.replaceChildren(
        ...resetari.map((x) => {
          const [cls, txt] = mapRes[x.stare_efectiva] || ["ca-chip-neutru", x.stare_efectiva];
          return el(
            "tr",
            {},
            el("td", { text: `#${x.id}` }),
            el(
              "td",
              {},
              el("span", { clasa: "ca-cell-main", text: x.utilizator }),
              el("span", { clasa: "ca-cell-sub", text: x.email })
            ),
            el("td", {}, el("span", { clasa: `ca-chip ${cls}`, text: txt })),
            el("td", { text: formateazaData(x.solicitata_la) }),
            el(
              "td",
              {},
              el("span", { clasa: "ca-cell-main", text: x.procesata_de }),
              el("span", { clasa: "ca-cell-sub", text: formateazaData(x.procesata_la) })
            ),
            el("td", { text: formateazaData(x.expira_la) }),
            el("td", { text: formateazaData(x.folosita_la) })
          );
        })
      );
    }
  }

  function randeazaGraficRoluri(roluri) {
    const container = document.getElementById("chart-audit-roluri");
    if (!roluri || roluri.length === 0) {
      container.replaceChildren(el("div", { clasa: "ca-chart-empty", text: "Nu există conturi." }));
      return;
    }

    const width = 540;
    const rowH = 38;
    const padTop = 8;
    const padLeft = 180;
    const padRight = 48;
    const barW = width - padLeft - padRight;
    const barH = 18;
    const height = padTop + roluri.length * rowH + 8;
    const maxTot = Math.max(1, ...roluri.map((r) => r.total));

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Distribuție conturi pe roluri",
    });

    roluri.forEach((r, idx) => {
      const y = padTop + idx * rowH;
      const barY = y + 8;
      const nume = `${r.rol_eticheta} (${r.departament === "Fără departament" ? "General" : r.departament})`;

      const lbl = svgEl("text", {
        x: padLeft - 10,
        y: barY + 13,
        fill: "#f6f6f8",
        "font-size": 11.5,
        "font-weight": 600,
        "text-anchor": "end",
      });
      lbl.textContent = nume.length > 24 ? nume.slice(0, 23) + "…" : nume;
      svg.append(lbl);

      svg.append(svgEl("rect", { x: padLeft, y: barY, width: barW, height: barH, rx: 5, fill: "#25262a" }));

      let offset = padLeft;
      [
        { val: r.active, col: "#22c55e" },
        { val: r.dezactivate, col: "#71717a" },
      ].forEach((seg) => {
        if (seg.val <= 0) {
          return;
        }
        const w = Math.max(3, (seg.val / maxTot) * barW);
        const rect = svgEl("rect", { x: offset, y: barY, width: w, height: barH, rx: 3, fill: seg.col });
        rect.addEventListener("mouseenter", (ev) =>
          arataTooltip(ev, nume, [`Active: ${r.active}`, `Dezactivate: ${r.dezactivate}`])
        );
        rect.addEventListener("mousemove", pozitioneazaTooltip);
        rect.addEventListener("mouseleave", ascundeTooltip);
        svg.append(rect);
        offset += w;
      });

      const tot = svgEl("text", {
        x: padLeft + barW + 8,
        y: barY + 13,
        fill: "#d4d4d8",
        "font-size": 12,
        "font-weight": 700,
      });
      tot.textContent = String(r.total);
      svg.append(tot);
    });

    container.replaceChildren(svg);
  }

  function randeazaAuditIntegritate(intg) {
    // 1. Reconciliere stoc
    const disc = intg.reconciliere_stoc || [];
    document.getElementById("int-stoc-note").textContent =
      `Verificate ${intg.pozitii_stoc_verificate} poziții: stoc_piesa.cantitate vs SUM(miscare_stoc.variatie_cantitate).`;
    const bStoc = document.getElementById("int-stoc-badge");
    bStoc.textContent = disc.length === 0 ? "OK" : `${disc.length} discrepanțe`;
    bStoc.className = "ca-chip " + (disc.length === 0 ? "ca-chip-verde" : "ca-chip-rosu");
    document.getElementById("int-card-stoc").classList.toggle("ca-anomalie", disc.length > 0);
    document.getElementById("int-stoc-ok").hidden = disc.length > 0;
    document.getElementById("int-stoc-wrap").hidden = disc.length === 0;
    document.getElementById("int-stoc-body").replaceChildren(
      ...disc.map((d) =>
        el(
          "tr",
          { clasa: "ca-row-critic" },
          el("td", {}, el("span", { clasa: "ca-cell-main", text: `${d.cod} · ${d.denumire}` }), el("span", { clasa: "ca-cell-sub", text: d.amplasare })),
          el("td", { text: d.stare }),
          el("td", { clasa: "ca-num", text: String(d.stoc_curent) }),
          el("td", { clasa: "ca-num", text: String(d.suma_miscari) }),
          el("td", { clasa: "ca-num ca-var-minus", text: (d.diferenta > 0 ? "+" : "") + d.diferenta })
        )
      )
    );

    // 2. Opriri inconsistente
    const opr = intg.opriri_inconsistente || [];
    const bOpr = document.getElementById("int-opriri-badge");
    bOpr.textContent = opr.length === 0 ? "OK" : `${opr.length} anomalii`;
    bOpr.className = "ca-chip " + (opr.length === 0 ? "ca-chip-verde" : "ca-chip-rosu");
    document.getElementById("int-card-opriri").classList.toggle("ca-anomalie", opr.length > 0);
    document.getElementById("int-opriri-ok").hidden = opr.length > 0;
    document.getElementById("int-opriri-wrap").hidden = opr.length === 0;
    document.getElementById("int-opriri-body").replaceChildren(
      ...opr.map((o) =>
        el(
          "tr",
          { clasa: "ca-row-critic" },
          el("td", {}, el("span", { clasa: "ca-cell-main", text: o.echipament }), el("span", { clasa: "ca-cell-sub", text: o.hala })),
          el("td", {}, el("span", { clasa: "ca-cell-sub", text: `Oprit: ${formateazaData(o.oprita_la)}` }), el("span", { clasa: "ca-cell-sub", text: `Finaliz: ${formateazaData(o.finalizata_la)}` })),
          el("td", { text: o.motiv })
        )
      )
    );

    // 3. Echipamente fără coordonate pe hartă
    const harta = intg.echipamente_fara_harta || [];
    const bHarta = document.getElementById("int-harta-badge");
    bHarta.textContent = harta.length === 0 ? "OK" : `${harta.length} incomplete`;
    bHarta.className = "ca-chip " + (harta.length === 0 ? "ca-chip-verde" : "ca-chip-portocaliu");
    document.getElementById("int-card-harta").classList.toggle("ca-anomalie", harta.length > 0);
    document.getElementById("int-harta-ok").hidden = harta.length > 0;
    document.getElementById("int-harta-wrap").hidden = harta.length === 0;
    document.getElementById("int-harta-body").replaceChildren(
      ...harta.map((e) =>
        el(
          "tr",
          {},
          el("td", { clasa: "ca-cell-main", text: `${e.denumire} (${e.cod})` }),
          el("td", { text: e.hala }),
          el("td", {}, el("span", { clasa: "ca-chip ca-chip-portocaliu", text: e.lipsuri }))
        )
      )
    );
  }

  function randeazaJurnalUnificat(jurnal) {
    document.getElementById("audit-jurnal-count").textContent = String(jurnal.length);
    const body = document.getElementById("audit-jurnal-body");
    const gol = document.getElementById("audit-jurnal-gol");

    if (jurnal.length === 0) {
      body.replaceChildren();
      gol.hidden = false;
      return;
    }

    gol.hidden = true;
    const mapSursa = {
      securitate: "ca-chip-rosu",
      conturi: "ca-chip-verde",
      resetari: "ca-chip-portocaliu",
      stoc: "ca-chip-albastru",
      interventii: "ca-chip-galben",
    };

    body.replaceChildren(
      ...jurnal.map((ev) =>
        el(
          "tr",
          { clasa: ev.severitate === "alerta" ? "ca-row-critic" : "" },
          el("td", { text: formateazaData(ev.moment) }),
          el("td", {}, el("span", { clasa: "ca-chip " + (mapSursa[ev.sursa] || "ca-chip-neutru"), text: ev.sursa_eticheta })),
          el("td", { clasa: "ca-cell-main", text: ev.eveniment }),
          el("td", { text: ev.actor }),
          el("td", { text: ev.detalii })
        )
      )
    );
  }

  // Evenimente Tab 5
  formAudit.addEventListener("submit", (ev) => {
    ev.preventDefault();
    incarcaAudit();
  });

  document.getElementById("btn-audit-reset").addEventListener("click", () => {
    formAudit.reset();
    incarcaAudit();
  });

  document.querySelectorAll("[data-audit-view]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const tinta = btn.dataset.auditView;
      document.querySelectorAll("[data-audit-view]").forEach((b) => {
        const activ = b === btn;
        b.classList.toggle("activ", activ);
        b.setAttribute("aria-selected", activ ? "true" : "false");
      });
      ["securitate", "conturi", "integritate"].forEach((v) => {
        const p = document.getElementById("audit-view-" + v);
        if (p) {
          p.hidden = v !== tinta;
        }
      });
    });
  });

  document.getElementById("btn-audit-export").addEventListener("click", () => {
    const params = parametriAudit();
    params.set("sectiune", document.getElementById("audit-export-sectiune").value);
    params.set("delimitator", document.getElementById("audit-export-sep").value);
    window.location.href = `${RUTE.auditExport}?${params.toString()}`;
  });

  // =========================================================================
  // TAB 6: EXPORT CONFIGURABIL (CSV / JSON / PRINT-PDF) — ETAPA 4
  // =========================================================================

  const expEroare = document.getElementById("exp-eroare");
  const expSelSet = document.getElementById("exp-sel-set");
  const expSetDescriere = document.getElementById("exp-set-descriere");
  const expSelSort = document.getElementById("exp-sel-sort");
  const expSelDir = document.getElementById("exp-sel-dir");
  const formExpFiltre = document.getElementById("form-exp-filtre");
  const expColGrid = document.getElementById("exp-col-grid");
  const expColCount = document.getElementById("exp-col-count");

  async function incarcaConfigExport() {
    expEroare.hidden = true;
    try {
      const date = await cereJson(RUTE.exportConfig);
      stare.exportIncarcat = true;
      stare.exportConfig = date;

      const chei = Object.keys(date.seturi || {});
      expSelSet.replaceChildren(
        ...chei.map((k) => el("option", { value: k, text: date.seturi[k].titlu }))
      );

      if (chei.length > 0) {
        selecteazaSetExport(chei[0]);
      }
    } catch (err) {
      expEroare.textContent = err.message || "Configurația de export nu a putut fi încărcată.";
      expEroare.hidden = false;
    }
  }

  function campFiltruExport(cheie, opt) {
    const campSelect = (label, nume, optiuni) =>
      el(
        "label",
        { clasa: "ca-field" },
        el("span", { text: label }),
        el(
          "select",
          { name: nume, clasa: "ca-control" },
          ...optiuni.map((o) => el("option", { value: o[0], text: o[1] }))
        )
      );

    switch (cheie) {
      case "de_la":
        return el("label", { clasa: "ca-field" }, el("span", { text: "De la" }), el("input", { type: "date", name: "de_la", clasa: "ca-control" }));
      case "pana_la":
        return el("label", { clasa: "ca-field" }, el("span", { text: "Până la" }), el("input", { type: "date", name: "pana_la", clasa: "ca-control" }));
      case "hala":
        return campSelect("Hală", "hala", [["", "Toate halele"], ...(opt.hale || []).map((h) => [h, h])]);
      case "id_echipament":
        return campSelect("Echipament", "id_echipament", [["", "Toate echipamentele"], ...(opt.echipamente || []).map((e) => [String(e.id), e.eticheta])]);
      case "prioritate":
        return campSelect("Prioritate", "prioritate", [["", "Toate"], ["1", "P1 — Maximă"], ["2", "P2 — Medie"], ["3", "P3 — Scăzută"]]);
      case "stadiu":
        return campSelect("Stadiu", "stadiu", [["", "Toate stadiile"], ["nepreluata", "Nepreluată"], ["in_lucru", "În lucru"], ["in_asteptare", "În așteptare"], ["finalizata", "Finalizată"]]);
      case "stadiu_interventie":
        return campSelect("Stare intervenție", "stadiu_interventie", [["", "Toate stările"], ["in_lucru", "În lucru"], ["in_asteptare", "În așteptare"], ["finalizata", "Finalizată"]]);
      case "stare_oprire":
        return campSelect("Stare oprire", "stare_oprire", [["", "Toate"], ["activa", "Activă (oprit)"], ["inchisa", "Reluată"]]);
      case "id_operator":
        return campSelect("Operator", "id_operator", [["", "Toți operatorii"], ...(opt.utilizatori || []).map((u) => [String(u.id), u.nume])]);
      case "id_mecanic":
        return campSelect("Mecanic", "id_mecanic", [["", "Toți mecanicii"], ...(opt.utilizatori || []).map((u) => [String(u.id), u.nume])]);
      case "id_utilizator":
        return campSelect("Utilizator", "id_utilizator", [["", "Toți utilizatorii"], ...(opt.utilizatori || []).map((u) => [String(u.id), u.nume])]);
      case "categorie":
        return campSelect("Categorie", "categorie", [["", "Toate categoriile"], ...(opt.categorii || []).map((c) => [c, c])]);
      case "rotomat":
        return campSelect("Rotomat", "rotomat", [["", "Toate rotomatele"], ...(opt.rotomate || []).map((r) => [r, `Rotomat ${r}`])]);
      case "stare":
        return campSelect("Stare stoc", "stare", [["", "Toate stările"], ["utilizabila", "Utilizabilă"], ["defecta", "Defectă"], ["de_verificat", "De verificat"]]);
      case "tip":
        return campSelect("Tip mișcare", "tip", [["", "Toate tipurile"], ["receptie", "Recepție"], ["eliberare", "Eliberare"], ["corectie", "Corecție"], ["eliminare", "Eliminare"], ["reintroducere", "Reintroducere"]]);
      case "rol":
        return campSelect("Rol", "rol", [["", "Toate rolurile"], ...(opt.roluri || []).map((r) => [r.cod, r.eticheta])]);
      case "departament":
        return campSelect("Departament", "departament", [["", "Toate departamentele"], ...(opt.departamente || []).map((d) => [d, d])]);
      case "activ":
        return campSelect("Stare cont", "activ", [["", "Toate"], ["1", "Doar active"], ["0", "Doar dezactivate"]]);
      case "tip_securitate":
        return campSelect("Tip eveniment", "tip_securitate", [["", "Toate tipurile"], ["autentificare", "Autentificare"], ["cerere_cont", "Cerere cont"], ["cerere_resetare", "Cerere resetare"], ["link_resetare", "Link resetare"], ["schimbare_parola", "Schimbare parolă"]]);
      case "reusita":
        return campSelect("Rezultat", "reusita", [["", "Toate"], ["1", "Reușită"], ["0", "Eșuată"]]);
      case "sub_prag":
        return el("label", { clasa: "ca-toggle" }, el("input", { type: "checkbox", name: "sub_prag", value: "1" }), el("span", { text: "Doar sub prag minim" }));
      case "include_arhivate":
        return el("label", { clasa: "ca-toggle" }, el("input", { type: "checkbox", name: "include_arhivate", value: "1" }), el("span", { text: "Include arhivate" }));
      case "cautare":
        return el("label", { clasa: "ca-field ca-field-wide" }, el("span", { text: "Căutare text" }), el("input", { type: "search", name: "cautare", clasa: "ca-control", placeholder: "Filtrează după cuvinte cheie…" }));
      default:
        return null;
    }
  }

  function actualizeazaContorColoaneExport() {
    const toate = expColGrid.querySelectorAll('input[type="checkbox"]');
    const bifate = expColGrid.querySelectorAll('input[type="checkbox"]:checked');
    expColCount.textContent = `${bifate.length} / ${toate.length}`;
    expColCount.className = "ca-count-badge" + (bifate.length === 0 ? " alert" : "");
  }

  function selecteazaSetExport(cheieSet) {
    const cfg = stare.exportConfig;
    if (!cfg || !cfg.seturi || !cfg.seturi[cheieSet]) {
      return;
    }

    stare.exportSetCurent = cheieSet;
    const def = cfg.seturi[cheieSet];
    expSelSet.value = cheieSet;
    expSetDescriere.textContent = def.descriere;

    // Sortare permisă
    const sortabile = (def.coloane || []).filter((c) => c.sortabila);
    expSelSort.replaceChildren(
      ...sortabile.map((c) => el("option", { value: c.cheie, text: c.eticheta }))
    );
    if (def.sort_implicit?.coloana) {
      expSelSort.value = def.sort_implicit.coloana;
    }
    expSelDir.value = def.sort_implicit?.directie || "desc";

    // Filtre dinamice specifice setului
    const noduriFiltre = (def.filtre || [])
      .map((f) => campFiltruExport(f, cfg.optiuni || {}))
      .filter((n) => n !== null);
    formExpFiltre.replaceChildren(...noduriFiltre);

    // Checkbox-uri coloane (toate bifate implicit)
    const noduriCol = (def.coloane || []).map((c) => {
      const cb = el("input", { type: "checkbox", value: c.cheie, checked: true });
      const item = el("label", { clasa: "ca-col-item selectat" }, cb, el("span", { text: c.eticheta }));
      cb.addEventListener("change", () => {
        item.classList.toggle("selectat", cb.checked);
        actualizeazaContorColoaneExport();
      });
      return item;
    });
    expColGrid.replaceChildren(...noduriCol);
    actualizeazaContorColoaneExport();

    previzualizeazaExport();
  }

  function coloaneSelectateExport() {
    return Array.from(expColGrid.querySelectorAll('input[type="checkbox"]:checked')).map((cb) => cb.value);
  }

  function construiesteParametriExport() {
    const coloane = coloaneSelectateExport();
    if (coloane.length === 0) {
      expEroare.textContent = "Selectează cel puțin o coloană înainte de previzualizare sau export.";
      expEroare.hidden = false;
      return null;
    }

    expEroare.hidden = true;
    const params = new URLSearchParams();
    params.set("set", stare.exportSetCurent);
    params.set("coloane", coloane.join(","));
    if (expSelSort.value) {
      params.set("sort_by", expSelSort.value);
    }
    params.set("sort_dir", expSelDir.value);

    const fd = new FormData(formExpFiltre);
    for (const [k, v] of fd.entries()) {
      const val = String(v).trim();
      if (val !== "") {
        params.set(k, val);
      }
    }

    return params;
  }

  async function previzualizeazaExport() {
    const params = construiesteParametriExport();
    if (!params) {
      return;
    }

    const btn = document.getElementById("btn-exp-preview");
    btn.disabled = true;

    try {
      const date = await cereJson(`${RUTE.exportPreview}?${params.toString()}`);

      document.getElementById("exp-total-badge").textContent = String(date.total);
      document.getElementById("exp-preview-meta").textContent =
        `${date.titlu} · Total: ${date.total} înregistrări (afișate primele ${date.afisate}) · Filtre: ${date.rezumat_filtre}`;

      const thead = document.getElementById("exp-preview-head");
      const tbody = document.getElementById("exp-preview-body");
      const gol = document.getElementById("exp-preview-gol");

      thead.replaceChildren(
        el("tr", {}, ...(date.coloane || []).map((c) => el("th", { text: c.eticheta })))
      );

      if (!date.randuri || date.randuri.length === 0) {
        tbody.replaceChildren();
        gol.hidden = false;
      } else {
        gol.hidden = true;
        tbody.replaceChildren(
          ...date.randuri.map((r) =>
            el(
              "tr",
              {},
              ...(date.coloane || []).map((c) => el("td", { text: r[c.cheie] === null || r[c.cheie] === undefined ? "" : String(r[c.cheie]) }))
            )
          )
        );
      }
    } catch (err) {
      expEroare.textContent = err.message || "Previzualizarea nu a putut fi încărcată.";
      expEroare.hidden = false;
    } finally {
      btn.disabled = false;
    }
  }

  function executaDescarcareExport(format) {
    const params = construiesteParametriExport();
    if (!params) {
      return;
    }

    params.set("format", format);
    if (format === "csv") {
      params.set("delimitator", document.getElementById("exp-csv-sep").value);
    }

    const url = `${RUTE.exportDescarca}?${params.toString()}`;
    if (format === "print") {
      window.open(url, "_blank", "noopener");
    } else {
      window.location.href = url;
    }
  }

  // Evenimente Tab 6
  expSelSet.addEventListener("change", () => selecteazaSetExport(expSelSet.value));

  document.getElementById("btn-exp-reset-filtre").addEventListener("click", () => {
    formExpFiltre.reset();
    previzualizeazaExport();
  });

  document.getElementById("btn-exp-sel-tot").addEventListener("click", () => {
    expColGrid.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
      cb.checked = true;
      cb.closest(".ca-col-item")?.classList.add("selectat");
    });
    actualizeazaContorColoaneExport();
  });

  document.getElementById("btn-exp-desel-tot").addEventListener("click", () => {
    expColGrid.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
      cb.checked = false;
      cb.closest(".ca-col-item")?.classList.remove("selectat");
    });
    actualizeazaContorColoaneExport();
  });

  formExpFiltre.addEventListener("submit", (ev) => {
    ev.preventDefault();
    previzualizeazaExport();
  });

  document.getElementById("btn-exp-preview").addEventListener("click", () => previzualizeazaExport());
  document.getElementById("btn-exp-csv").addEventListener("click", () => executaDescarcareExport("csv"));
  document.getElementById("btn-exp-json").addEventListener("click", () => executaDescarcareExport("json"));
  document.getElementById("btn-exp-print").addEventListener("click", () => executaDescarcareExport("print"));

  // =========================================================================
  // EVENIMENTE GLOBALE & POLLING
  // =========================================================================

  document.querySelectorAll(".ca-seg-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const zile = Number(btn.dataset.zile);
      if (zile === stare.zileGrafic) {
        return;
      }
      stare.zileGrafic = zile;
      document.querySelectorAll(".ca-seg-btn").forEach((b) => b.classList.toggle("activ", b === btn));
      incarcaTablou();
    });
  });

  document.querySelectorAll("#coada-filtre-stadiu .ca-filter-chip").forEach((btn) => {
    btn.addEventListener("click", () => {
      stare.filtruCoada = btn.dataset.filtru;
      document
        .querySelectorAll("#coada-filtre-stadiu .ca-filter-chip")
        .forEach((b) => b.classList.toggle("activ", b === btn));
      randeazaCoada();
    });
  });

  document.getElementById("coada-cautare").addEventListener("input", (ev) => {
    stare.cautareCoada = ev.target.value;
    randeazaCoada();
  });

  function editeazaInPanel(idPanel) {
    const panel = document.getElementById(idPanel);
    const activ = document.activeElement;
    if (!panel || !activ || !panel.contains(activ)) {
      return false;
    }
    const tag = activ.tagName;
    return tag === "INPUT" || tag === "SELECT" || tag === "TEXTAREA";
  }

  async function actualizeazaInFundal() {
    if (stare.pollingInCurs || document.hidden) {
      return;
    }

    stare.pollingInCurs = true;

    try {
      if (stare.tabActiv === "tablou") {
        await incarcaTablou();
      } else if (stare.tabActiv === "inventar" && stare.inventarIncarcat && !editeazaInPanel("panel-inventar")) {
        await incarcaInventar(stare.inventarPagina, true);
      } else if (
        stare.tabActiv === "praguri" &&
        stare.praguriIncarcate &&
        stare.modificariPraguri.size === 0 &&
        !editeazaInPanel("panel-praguri")
      ) {
        await incarcaPraguri();
      } else if (stare.tabActiv === "mentenanta" && stare.mentenantaIncarcata && !editeazaInPanel("panel-mentenanta")) {
        await incarcaMentenanta(true);
      } else if (stare.tabActiv === "audit" && stare.auditIncarcat && !editeazaInPanel("panel-audit")) {
        await incarcaAudit(true);
      }
    } finally {
      stare.pollingInCurs = false;
    }
  }

  function programeazaPolling() {
    clearTimeout(stare.timer);
    stare.timer = setTimeout(async () => {
      await actualizeazaInFundal();
      programeazaPolling();
    }, INTERVAL_POLLING_MS);
  }

  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) {
      actualizeazaInFundal();
    }
  });

  // Inițializare la încărcarea paginii
  const hashInitial = window.location.hash.replace(/^#/, "");
  if (TABURI_VALIDE.includes(hashInitial)) {
    activeazaTab(hashInitial, false);
  }

  incarcaTablou().finally(programeazaPolling);
})();
