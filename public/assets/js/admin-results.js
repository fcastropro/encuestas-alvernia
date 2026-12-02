(function () {
    'use strict';
    const el = document.getElementById('results-data');
    if (!el || typeof Chart === 'undefined') return;
    const data = JSON.parse(el.textContent || '{}');
    const colors = ['#0b2545', '#13315c', '#8da9c4', '#2e7d32', '#ef6c00', '#c62828', '#7cb342', '#f9a825'];

    function doughnut(id, labels, values) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{ data: values, backgroundColor: colors.slice(0, labels.length) }]
            },
            options: {
                plugins: { legend: { position: 'bottom' } },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    function bars(id, labels, values, label) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{ label: label, data: values, backgroundColor: '#13315c' }]
            },
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, max: 100 } },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    const cons = data.consumption || [];
    doughnut('chart-consumption', cons.map(function (o) { return o.label; }), cons.map(function (o) { return o.count; }));

    const dist = data.overall || {};
    const overallLabels = [];
    const overallValues = [];
    const likert = data.likert || {};
    [1, 2, 3, 4, 5].forEach(function (v) {
        overallLabels.push((likert[v] && likert[v].label) || String(v));
        overallValues.push(dist[v] || 0);
    });
    doughnut('chart-overall', overallLabels, overallValues);

    const pq = (data.perQuestion || []).filter(function (q) { return q.pct !== null && q.pct !== undefined; });
    bars('chart-questions', pq.map(function (q) { return q.label; }), pq.map(function (q) { return q.pct; }), 'Satisfacción %');

    const imp = data.improvements || [];
    bars('chart-improvements', imp.map(function (o) { return o.label; }), imp.map(function (o) { return o.pct || 0; }), '% de padres');
})();
