/* Dashboard y estadísticas: consume los endpoints privados /admin/api/* y dibuja los gráficos con Chart.js. */
(function () {
  'use strict';

  const root = document.getElementById('stats-app');
  if (!root || typeof Chart === 'undefined') return;

  const LIKERT = ['Muy insatisfecho', 'Insatisfecho', 'Ni satisfecho ni insatisfecho', 'Satisfecho', 'Muy satisfecho'];
  const LIKERT_COLORS = ['#c62828', '#ef6c00', '#f9a825', '#7cb342', '#2e7d32'];
  const PALETTE = ['#0b2545', '#13315c', '#1d4e89', '#3a7ca5', '#81c3d7', '#2e7d32', '#f9a825', '#ef6c00', '#8e24aa', '#546e7a'];
  const charts = {};

  Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
  Chart.defaults.color = '#37474f';
  Chart.defaults.maintainAspectRatio = false;

  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const num = (v, d = 2) => (v === null || v === undefined ? 'Sin datos' : Number(v).toLocaleString('es-EC', { minimumFractionDigits: d, maximumFractionDigits: d }));
  const pct = (v) => (v === null || v === undefined ? 'Sin datos' : num(v) + ' %');
  const int = (v) => (v === null || v === undefined ? 'Oculto' : Number(v).toLocaleString('es-EC'));
  const truncate = (s, n = 48) => (s.length > n ? s.slice(0, n - 1) + '…' : s);

  /* Etiquetas de valor sobre barras y sectores (sin plugins externos). */
  const valueLabels = {
    id: 'valueLabels',
    afterDatasetsDraw(chart, _args, opts) {
      if (!opts || opts.display === false) return;
      const { ctx } = chart;
      ctx.save();
      ctx.font = '600 11px ' + Chart.defaults.font.family;
      chart.data.datasets.forEach((ds, di) => {
        const meta = chart.getDatasetMeta(di);
        if (meta.hidden) return;
        meta.data.forEach((el, i) => {
          const raw = ds.data[i];
          if (raw === null || raw === undefined || raw === 0) return;
          const text = opts.format ? opts.format(raw, i, ds) : String(raw);
          if (meta.type === 'doughnut' || meta.type === 'pie') {
            const p = el.tooltipPosition();
            ctx.fillStyle = '#fff';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            if (el.circumference > 0.3) ctx.fillText(text, p.x, p.y);
          } else if (meta.type === 'bar') {
            const horizontal = chart.options.indexAxis === 'y';
            ctx.fillStyle = '#263238';
            ctx.textAlign = horizontal ? 'left' : 'center';
            ctx.textBaseline = horizontal ? 'middle' : 'bottom';
            ctx.fillText(text, horizontal ? el.x + 4 : el.x, horizontal ? el.y : el.y - 3);
          } else if (meta.type === 'line') {
            ctx.fillStyle = '#263238';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            ctx.fillText(text, el.x, el.y - 5);
          }
        });
      });
      ctx.restore();
    },
  };
  Chart.register(valueLabels);

  function setMeta(id, text) {
    const el = root.querySelector(`[data-chart-meta="${id}"]`);
    if (el) el.textContent = text || '';
  }

  function setEmpty(id, empty, message) {
    const canvas = document.getElementById(id);
    const box = root.querySelector(`[data-chart-empty="${id}"]`);
    if (!canvas || !box) return;
    canvas.classList.toggle('d-none', empty);
    box.classList.toggle('d-none', !empty);
    if (message) box.querySelector('[data-chart-empty-text]').textContent = message;
    if (empty && charts[id]) {
      charts[id].destroy();
      delete charts[id];
    }
  }

  function draw(id, config, meta) {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    setEmpty(id, false);
    setMeta(id, meta);
    if (charts[id]) charts[id].destroy();
    charts[id] = new Chart(canvas, config);
  }

  function bar(id, labels, values, opts = {}) {
    if (!document.getElementById(id)) return;
    if (!labels.length || values.every((v) => v === null || v === 0)) {
      setEmpty(id, true, opts.emptyText);
      setMeta(id, opts.meta);
      return;
    }
    const horizontal = !!opts.horizontal;
    const isPct = !!opts.percent;
    draw(id, {
      type: 'bar',
      data: {
        labels: labels.map((l) => truncate(l, horizontal ? 60 : 28)),
        datasets: [{ label: opts.label || '', data: values, backgroundColor: opts.colors || PALETTE[2], borderRadius: 4, maxBarThickness: 46 }],
      },
      options: {
        indexAxis: horizontal ? 'y' : 'x',
        layout: { padding: { right: horizontal ? 56 : 8, top: horizontal ? 4 : 18 } },
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { title: (items) => labels[items[0].dataIndex], label: (c) => (isPct ? pct(c.raw) : int(c.raw)) + (opts.tooltipExtra ? opts.tooltipExtra(c.dataIndex) : '') } },
          valueLabels: { format: (v) => (isPct ? num(v, 1) + '%' : String(v)) },
        },
        scales: {
          [horizontal ? 'x' : 'y']: { beginAtZero: true, max: isPct ? 100 : undefined, ticks: { precision: 0, callback: (v) => (isPct ? v + '%' : v) } },
          [horizontal ? 'y' : 'x']: { ticks: { autoSkip: false } },
        },
      },
    }, opts.meta);
  }

  function doughnut(id, labels, values, colors, meta) {
    if (!document.getElementById(id)) return;
    const total = values.reduce((a, b) => a + (b || 0), 0);
    if (!total) {
      setEmpty(id, true);
      setMeta(id, meta);
      return;
    }
    draw(id, {
      type: 'doughnut',
      data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 2 }] },
      options: {
        cutout: '55%',
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12 } },
          tooltip: { callbacks: { label: (c) => `${c.label}: ${c.raw} (${num((c.raw / total) * 100)} %)` } },
          valueLabels: { format: (v) => num((v / total) * 100, 0) + '%' },
        },
      },
    }, meta);
  }

  const semBadge = (s) => `<span class="sem-badge sem-${esc(s.class)}">${esc(s.label)}</span>`;
  const suppressedText = (k) => `Oculto: menos de ${k} respuestas`;

  function table(name, head, rows) {
    const box = root.querySelector(`[data-table="${name}"]`);
    if (!box) return;
    if (!rows.length) {
      box.innerHTML = '<p class="text-muted small p-3 mb-0">Sin datos para los filtros seleccionados.</p>';
      return;
    }
    box.innerHTML = `<table class="table table-sm table-hover align-middle mb-0"><thead class="table-light"><tr>${head.map((h) => `<th scope="col">${esc(h)}</th>`).join('')}</tr></thead><tbody>${rows.map((r) => `<tr>${r.map((c) => `<td>${c}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
  }

  function renderKpis(d) {
    const k = d.kpis || {};
    const set = (key, text, foot) => {
      const el = root.querySelector(`[data-kpi="${key}"]`);
      if (el) el.innerHTML = text;
      const f = root.querySelector(`[data-kpi-foot="${key}"]`);
      if (f && foot !== undefined) f.textContent = foot;
    };
    const ok = d.state === 'ok';
    set('total', ok ? int(k.total) : d.state === 'suppressed' ? `&lt; ${d.k}` : '0', ok ? 'Respuestas registradas' : undefined);
    set('overall_avg', ok && k.overall_avg !== null ? esc(num(k.overall_avg)) + '<small class="text-muted fs-6"> / 5</small>' : 'Sin datos', ok ? `Base: ${k.overall_valid} respuestas válidas` : undefined);
    set('satisfaction_pct', ok ? esc(pct(k.satisfaction_pct)) : 'Sin datos', ok ? `Respuestas 4 y 5 · base ${k.overall_valid}` : undefined);
    set('neutral_pct', ok ? esc(pct(k.neutral_pct)) : 'Sin datos', ok ? `Respuestas 3 · base ${k.overall_valid}` : undefined);
    set('dissatisfaction_pct', ok ? esc(pct(k.dissatisfaction_pct)) : 'Sin datos', ok ? `Respuestas 1 y 2 · base ${k.overall_valid}` : undefined);
    set('recommendation_pct', ok ? esc(pct(k.recommendation_pct)) : 'Sin datos', ok ? `Sí / (Sí + Tal vez + No) · base ${k.recommendation_valid}` : undefined);
    ['students', 'teachers', 'administrative', 'parents'].forEach((g) => set(g, ok ? (k[g] === null ? `<span class="fs-6 text-muted">Oculto (&lt; ${d.k})</span>` : int(k[g])) : '—'));
    set('suggestions', ok ? int(k.suggestions) : '—');
    const cat = (c) => (c ? `${esc(c.label)} <span class="text-muted">· ${esc(pct(c.satisfaction_pct))}</span> ${semBadge(c.semaphore)}` : 'Sin datos');
    set('best_category', ok ? cat(k.best_category) : 'Sin datos');
    set('worst_category', ok ? cat(k.worst_category) : 'Sin datos');
  }

  function render(d) {
    const msg = root.querySelector('[data-state-message]');
    const gen = document.querySelector('[data-generated-at]');
    if (gen) gen.textContent = d.generated_at || '—';
    renderKpis(d);

    const chartIds = Array.from(root.querySelectorAll('canvas')).map((c) => c.id);
    if (d.state !== 'ok') {
      msg.textContent = d.message;
      msg.classList.remove('d-none');
      msg.classList.toggle('alert-warning', d.state === 'suppressed');
      msg.classList.toggle('alert-info', d.state !== 'suppressed');
      chartIds.forEach((id) => { setEmpty(id, true, d.message); setMeta(id, ''); });
      root.querySelectorAll('[data-table]').forEach((t) => { t.innerHTML = `<p class="text-muted small p-3 mb-0">${esc(d.message)}</p>`; });
      return;
    }
    msg.classList.add('d-none');
    const k = d.k;

    // 1. Satisfacción general
    const o = d.overall;
    doughnut('chart-overall', LIKERT, [1, 2, 3, 4, 5].map((v) => o.distribution[v] || 0), LIKERT_COLORS, `n = ${o.valid} válidas · ${o.na} N/A`);

    // 2. Categorías
    const cats = d.categories;
    bar('chart-categories', cats.map((c) => c.label), cats.map((c) => c.satisfaction_pct), {
      percent: true, horizontal: true, colors: cats.map((c) => c.semaphore.color), meta: 'Base: respuestas válidas por categoría',
      tooltipExtra: (i) => ` · ${cats[i].valid} válidas · promedio ${num(cats[i].avg)}`,
    });

    // 3-6. Participación
    const p = d.participation;
    const partBar = (id, rows, label) => {
      const visible = rows.filter((r) => !r.suppressed);
      const hidden = rows.length - visible.length;
      bar(id, visible.map((r) => r.label), visible.map((r) => r.count), {
        label, meta: hidden ? `${hidden} oculto(s) por privacidad (< ${k})` : `Total: ${d.total}`,
        emptyText: rows.length ? suppressedText(k) : 'Sin datos para los filtros seleccionados.',
        tooltipExtra: (i) => ` (${num((visible[i].count / d.total) * 100)} % del total)`,
      });
    };
    partBar('chart-groups', p.group, 'Participantes');
    partBar('chart-courses', p.course, 'Participantes');
    partBar('chart-sections', p.section, 'Participantes');
    partBar('chart-frequency', p.frequency, 'Participantes');

    // 7. Evolución diaria
    if (document.getElementById('chart-daily')) {
      if (!p.daily.length) {
        setEmpty('chart-daily', true);
      } else {
        draw('chart-daily', {
          type: 'line',
          data: {
            labels: p.daily.map((r) => r.date.split('-').reverse().join('/')),
            datasets: [{ label: 'Respuestas', data: p.daily.map((r) => r.count), borderColor: PALETTE[2], backgroundColor: 'rgba(29,78,137,.15)', fill: true, tension: 0.25, pointRadius: 4 }],
          },
          options: { layout: { padding: { top: 18 } }, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        }, `${p.daily.length} día(s) · hora de Ecuador`);
      }
    }

    // 8. Preguntas
    const qs = d.questions.filter((q) => q.satisfaction_pct !== null);
    bar('chart-questions', qs.map((q) => q.label), qs.map((q) => q.satisfaction_pct), {
      percent: true, horizontal: true, colors: qs.map((q) => q.semaphore.color), meta: 'Respuestas 4 y 5 / válidas',
      tooltipExtra: (i) => ` · ${qs[i].valid} válidas · ${qs[i].na} N/A · promedio ${num(qs[i].avg)}`,
    });
    const qChart = document.getElementById('chart-questions');
    if (qChart) qChart.parentElement.style.height = Math.max(320, qs.length * 30 + 60) + 'px';

    // 9-10. Comparaciones
    const cmp = (id, rows, what) => {
      const visible = rows.filter((r) => !r.suppressed && r.satisfaction_pct !== null);
      const hidden = rows.length - visible.length;
      bar(id, visible.map((r) => r.label), visible.map((r) => r.satisfaction_pct), {
        percent: true, colors: visible.map((r) => r.semaphore.color),
        meta: hidden ? `${hidden} ${what} oculto(s) (< ${k})` : '',
        emptyText: rows.length ? `Ningún ${what} alcanza ${k} respuestas válidas.` : 'Sin datos para los filtros seleccionados.',
        tooltipExtra: (i) => ` · ${visible[i].valid} válidas · promedio ${num(visible[i].avg)}`,
      });
    };
    cmp('chart-compare-courses', d.comparison.course, 'curso');
    cmp('chart-compare-groups', d.comparison.group, 'grupo');

    // 11. Recomendación
    const rec = d.recommendation;
    const recColors = { yes: '#2e7d32', maybe: '#f9a825', no: '#c62828', cannot_evaluate: '#90a4ae' };
    doughnut('chart-recommendation', rec.options.map((r) => r.label), rec.options.map((r) => r.count), rec.options.map((r, i) => recColors[r.code] || PALETTE[i]), `Base: ${rec.valid} (Sí + Tal vez + No)`);

    // 12-13. Selección múltiple
    const multi = (id, dist) => {
      bar(id, dist.options.map((x) => x.label), dist.options.map((x) => x.pct), {
        percent: true, horizontal: true, colors: PALETTE[3], meta: `Base: ${dist.respondents} participantes`,
        tooltipExtra: (i) => ` · ${dist.options[i].count} menciones`,
      });
    };
    multi('chart-improvements', d.improvements);
    multi('chart-reasons', d.non_consumption);

    // 14. Histórico
    if (document.getElementById('chart-historical')) {
      const eds = d.historical.editions;
      const catKeys = Object.keys(d.historical.categories);
      const datasets = [{ label: 'Satisfacción general', data: eds.map((e) => e.overall_pct), backgroundColor: PALETTE[0] }]
        .concat(catKeys.map((key, i) => ({ label: d.historical.categories[key], data: eds.map((e) => e.categories[key]), backgroundColor: PALETTE[(i + 3) % PALETTE.length] })));
      if (!eds.some((e) => !e.suppressed)) {
        setEmpty('chart-historical', true, suppressedText(k));
      } else {
        draw('chart-historical', {
          type: 'bar',
          data: { labels: eds.map((e) => e.label), datasets },
          options: {
            layout: { padding: { top: 18 } },
            plugins: { legend: { position: 'bottom' }, valueLabels: { display: eds.length * datasets.length <= 24, format: (v) => num(v, 0) + '%' }, tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${pct(c.raw)}` } } },
            scales: { y: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' } } },
          },
        }, eds.length === 1 ? 'Solo existe una edición: la comparación se completará con las siguientes' : `${eds.length} ediciones`);
      }
      table('historical', ['Edición', 'Respuestas', 'Satisfacción general', 'Promedio'].concat(catKeys.map((key) => d.historical.categories[key])),
        eds.map((e) => [esc(e.title) + (e.label !== e.title ? ` <span class="text-muted small">(${esc(e.label)})</span>` : ''), e.suppressed ? esc(suppressedText(k)) : int(e.total), esc(pct(e.overall_pct)), esc(num(e.overall_avg))].concat(catKeys.map((key) => esc(pct(e.categories[key]))))));
    }

    // Tablas
    table('categories', ['Categoría', 'Válidas', 'N/A', 'Satisfacción', 'Neutral', 'Insatisfacción', 'Promedio', 'Nivel'],
      cats.map((c) => [esc(c.label), c.valid, c.na, esc(pct(c.satisfaction_pct)), esc(pct(c.neutral_pct)), esc(pct(c.dissatisfaction_pct)), esc(num(c.avg)), semBadge(c.semaphore)]));
    table('questions', ['Pregunta', 'Categoría', 'Válidas', 'N/A', '1', '2', '3', '4', '5', 'Satisfacción', 'Promedio', 'Nivel'],
      d.questions.map((q) => [esc(q.label), esc(q.category || ''), q.valid, q.na, q.distribution[1], q.distribution[2], q.distribution[3], q.distribution[4], q.distribution[5], esc(pct(q.satisfaction_pct)), esc(num(q.avg)), semBadge(q.semaphore)]));
    const qRow = (q) => [esc(q.label), esc(q.category || ''), esc(pct(q.satisfaction_pct)), `${q.valid}`, semBadge(q.semaphore)];
    table('opportunities', ['Pregunta', 'Categoría', 'Satisfacción', 'Válidas', 'Nivel'], d.opportunities.map(qRow));
    table('strengths', ['Pregunta', 'Categoría', 'Satisfacción', 'Válidas', 'Nivel'], d.strengths.map(qRow));
  }

  function loadTerms() {
    const box = root.querySelector('[data-terms]');
    const url = root.dataset.termsApi;
    if (!box || !url) return;
    fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then((r) => (r.ok ? r.json() : Promise.reject(r)))
      .then((data) => {
        box.innerHTML = data.terms.length
          ? data.terms.map((t) => `<span class="badge rounded-pill text-bg-light border fs-6 fw-normal">${esc(t.term)} <span class="text-muted">${t.count}</span></span>`).join('')
          : '<span class="text-muted small">Sin términos frecuentes para los filtros seleccionados.</span>';
      })
      .catch(() => { box.innerHTML = '<span class="text-danger small">No se pudieron cargar los términos.</span>'; });
  }

  function load() {
    root.setAttribute('aria-busy', 'true');
    return fetch(root.dataset.api, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then((r) => {
        if (r.status === 401) { window.location.href = '/admin/login'; return Promise.reject(new Error('auth')); }
        return r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status));
      })
      .then(render)
      .catch((err) => {
        if (err.message === 'auth') return;
        const msg = root.querySelector('[data-state-message]');
        msg.textContent = 'No se pudieron cargar las estadísticas. Intente nuevamente.';
        msg.classList.remove('d-none', 'alert-info');
        msg.classList.add('alert-danger');
      })
      .finally(() => root.removeAttribute('aria-busy'));
  }

  load();
  loadTerms();
  document.querySelectorAll('[data-refresh]').forEach((b) => b.addEventListener('click', () => { load(); loadTerms(); }));
  const every = parseInt(root.dataset.autoRefresh || '0', 10);
  if (every > 0) setInterval(() => { if (!document.hidden) load(); }, every * 1000);

  /* Filtros en cascada: nivel → curso → paralelo. */
  const level = document.getElementById('f-level');
  const course = document.getElementById('f-course');
  const section = document.getElementById('f-section');
  if (level && course) {
    const filterCourses = () => {
      Array.from(course.options).forEach((o) => { if (o.value) o.hidden = !!level.value && o.dataset.level !== level.value; });
      if (course.selectedOptions[0] && course.selectedOptions[0].hidden) course.value = '';
    };
    level.addEventListener('change', () => { filterCourses(); course.dispatchEvent(new Event('change')); });
    filterCourses();
  }
  if (course && section) {
    course.addEventListener('change', () => {
      section.innerHTML = '<option value="">Todos</option>';
      if (!course.value) return;
      fetch('/admin/api/paralelos?course_id=' + encodeURIComponent(course.value), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((r) => r.json())
        .then((data) => data.sections.forEach((s) => section.add(new Option(`${s.name} (${s.period})`, s.id))))
        .catch(() => {});
    });
  }
})();
