"use strict";

// Centru de Comandă, Raportare & Audit (administrator_general).
// Etapa 1: Management 6 tab-uri + Tab 1 complet funcțional (KPI live, coadă P1 RF-019,
// alertă C-27, grafice SVG native 100% locale, polling automat 30s).
(function () {
  const dataset = document.body.dataset;
  const URL_TABLOU = dataset.tablouUrl;
  const URL_LOGIN = dataset.loginUrl || "/login";

  const TABURI_VALIDE = ["tablou", "inventar", "praguri", "mentenanta", "audit", "export"];

  const stare = {
    tabActiv: "tablou",
    zileGrafic: 14,
    filtruCoada: "toate",
    cautareCoada: "",
    autoRefresh: true,
    timer: null,
    dateTablou: null,
  };

  // Elemente DOM
  const liveDot = document.getElementById("live-dot");
  const liveText = document.getElementById("live-text");
  const toggleAuto = document.getElementById("toggle-auto");
  const btnReincarca = document.getElementById("btn-reincarca");
  const tablouEroare = document.getElementById("tablou-eroare");
  const tooltip = document.getElementById("ca-tooltip");

  // ----- Utilitare DOM & Formatare -----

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
  }

  document.querySelectorAll(".ca-tab").forEach((btn) => {
    btn.addEventListener("click", () => activeazaTab(btn.dataset.tab));
  });

  // ----- Încărcare Date Tab 1 -----

  async function incarcaTablou() {
    btnReincarca.disabled = true;
    tablouEroare.hidden = true;

    try {
      const url = `${URL_TABLOU}?zile=${encodeURIComponent(stare.zileGrafic)}`;
      const raspuns = await fetch(url, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
        cache: "no-store",
      });

      if (raspuns.redirected || raspuns.status === 401 || raspuns.status === 419) {
        window.location.href = URL_LOGIN;
        return;
      }

      const date = await raspuns.json().catch(() => ({}));

      if (!raspuns.ok || date.succes === false) {
        throw new Error(date.mesaj || "Nu s-au putut încărca datele live.");
      }

      stare.dateTablou = date;
      randeazaTablou(date);

      liveDot.className = "ca-dot-live" + (stare.autoRefresh ? "" : " pauza");
      liveText.textContent = `Actualizat la ${date.actualizat_la} (${date.data_curenta})`;
    } catch (err) {
      liveDot.className = "ca-dot-live eroare";
      liveText.textContent = "Eroare la actualizare";
      tablouEroare.textContent = err.message || "Eroare neașteptată la încărcarea datelor.";
      tablouEroare.hidden = false;
    } finally {
      btnReincarca.disabled = false;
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

  // ----- Randare KPI -----

  function randeazaKpi(kpi) {
    const eq = kpi.echipamente;
    const ses = kpi.sesizari;
    const st = kpi.stoc;
    const sec = kpi.securitate;
    const perf = kpi.performanta_30z;

    // 1. Disponibilitate hală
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

    // 2. Sesizări deschise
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

    // 3. Alerte stoc (C-08)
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

    // 4. Conturi & Securitate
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

    // 5. Downtime 30z
    const downVal = document.getElementById("kpi-down-val");
    const downBadge = document.getElementById("kpi-down-badge");
    const downSub = document.getElementById("kpi-down-sub");

    downVal.textContent = perf.downtime_total_secunde > 0 ? formateazaDurata(perf.downtime_total_secunde) : "0 m";
    downBadge.textContent = `${perf.opriri_active} opriri active`;
    downBadge.className = "ca-chip " + (perf.opriri_active > 0 ? "ca-chip-rosu" : "ca-chip-verde");
    downSub.textContent = "Cumulat din opriri active și închise în ultimele 30 de zile";

    // 6. MTTR & MTTA 30z
    const mttrVal = document.getElementById("kpi-mttr-val");
    const mttrBadge = document.getElementById("kpi-mttr-badge");
    const mttrSub = document.getElementById("kpi-mttr-sub");

    mttrVal.textContent = perf.mttr_secunde !== null ? formateazaDurata(perf.mttr_secunde) : "—";
    mttrBadge.textContent = `${perf.interventii_finalizate_30z}/${perf.interventii_preluate_30z} finalizate`;
    mttrSub.textContent =
      `MTTA (timp mediu preluare): ` +
      (perf.mtta_secunde !== null ? formateazaDurata(perf.mtta_secunde) : "fără date în ultimele 30 zile");
  }

  // ----- Randare Alerte C-27 -----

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

  // ----- Grafic 1: Distribuția stării utilajelor pe hale (SVG nativ) -----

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

      // Etichetă hală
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

      // Fundal bară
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

      // Procent disponibilitate dreapta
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

  // ----- Grafic 2: Evoluție zilnică Sesizări vs Mișcări de stoc (SVG nativ) -----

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
    // Rotunjim în sus la un multiplu curat pentru axe.
    const yMax = Math.ceil(maxVal / 2) * 2;

    const svg = svgEl("svg", {
      viewBox: `0 0 ${width} ${height}`,
      role: "img",
      "aria-label": "Evoluție zilnică sesizări și mișcări de stoc",
    });

    // Linii orizontale de grilă (4 trepte)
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

      // Bară mișcări stoc (portocaliu)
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

      // Bară eliberări (albastru, suprapusă subtil sau alăturată)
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

      // Etichetă axă X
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

    // Linie + puncte pentru sesizări (roșu)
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

    // Zone transparente interactive pe fiecare zi (hover tooltip precis)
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

  // ----- Randare Coadă Operativă Live (RF-019) -----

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

  // ----- Evenimente & Polling -----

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

  btnReincarca.addEventListener("click", () => incarcaTablou());

  function configureazaPolling() {
    clearInterval(stare.timer);
    if (stare.autoRefresh) {
      stare.timer = setInterval(() => {
        if (!document.hidden && stare.tabActiv === "tablou") {
          incarcaTablou();
        }
      }, 30000);
    }
  }

  toggleAuto.addEventListener("change", () => {
    stare.autoRefresh = toggleAuto.checked;
    liveDot.className = "ca-dot-live" + (stare.autoRefresh ? "" : " pauza");
    configureazaPolling();
  });

  // Inițializare la încărcarea paginii
  const hashInitial = window.location.hash.replace(/^#/, "");
  if (TABURI_VALIDE.includes(hashInitial)) {
    activeazaTab(hashInitial, false);
  }

  incarcaTablou();
  configureazaPolling();
})();
