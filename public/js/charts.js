/**
 * EcoLoop - charts.js
 * Gráficas interactivas del panel de resumen con Chart.js (librería local UMD):
 *  1. Tendencia de kg y litros (líneas/áreas) según el filtro de fechas.
 *  2. Barras comparativas de volumen por zona del campus.
 *  3. Dona de distribución porcentual por tipo de material (kg).
 * Los datos llegan desde el servidor en <script id="datos-graficas" type="application/json">.
 */
document.addEventListener('DOMContentLoaded', () => {
    const nodoDatos = document.getElementById('datos-graficas');
    if (!nodoDatos || typeof Chart === 'undefined') { return; }

    let datos;
    try {
        datos = JSON.parse(nodoDatos.textContent);
    } catch (_) {
        return;
    }

    // Paleta acorde a la identidad visual EcoLoop (verdes/esmeralda/lima + acentos)
    const PALETA = ['#16a34a', '#10b981', '#84cc16', '#0f5132', '#059669', '#a3e635', '#22c55e', '#65a30d', '#0ea5e9', '#14b8a6', '#eab308', '#f97316', '#8b5cf6', '#ec4899'];
    const VERDE = '#16a34a';
    const AZUL = '#0ea5e9';

    Chart.defaults.font.family = "'Inter', system-ui, 'Segoe UI', sans-serif";
    Chart.defaults.color = '#334155';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;

    const fmtNum = (v) => Number(v).toLocaleString('es-CO', { maximumFractionDigits: 2 });

    // ---------- 1) Tendencia: líneas/áreas de kg y litros ----------
    const canvasTend = document.getElementById('chart-tendencia');
    if (canvasTend && datos.tendencia.labels.length) {
        const ctx = canvasTend.getContext('2d');
        const gradKg = ctx.createLinearGradient(0, 0, 0, 320);
        gradKg.addColorStop(0, 'rgba(22,163,74,.35)');
        gradKg.addColorStop(1, 'rgba(22,163,74,.02)');
        const gradL = ctx.createLinearGradient(0, 0, 0, 320);
        gradL.addColorStop(0, 'rgba(14,165,233,.30)');
        gradL.addColorStop(1, 'rgba(14,165,233,.02)');

        new Chart(canvasTend, {
            type: 'line',
            data: {
                labels: datos.tendencia.labels,
                datasets: [
                    {
                        label: 'Kg recolectados', unidad: 'kg', data: datos.tendencia.kg,
                        borderColor: VERDE, backgroundColor: gradKg, fill: true,
                        tension: 0.38, borderWidth: 3, pointRadius: 3, pointHoverRadius: 7,
                        pointBackgroundColor: VERDE,
                    },
                    {
                        label: 'Litros recolectados', unidad: 'l', data: datos.tendencia.litros,
                        borderColor: AZUL, backgroundColor: gradL, fill: true,
                        tension: 0.38, borderWidth: 3, pointRadius: 3, pointHoverRadius: 7,
                        pointBackgroundColor: AZUL, yAxisID: 'y1',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (c) => ` ${c.dataset.label}: ${fmtNum(c.parsed.y)} ${c.dataset.unidad}`,
                        },
                    },
                },
                scales: {
                    x: { ticks: { maxRotation: 45, autoSkip: true, maxTicksLimit: 12 } },
                    y: { beginAtZero: true, title: { display: true, text: 'kg' }, grid: { color: 'rgba(15,23,42,.06)' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'litros' } },
                },
            },
        });
    }

    // ---------- 2) Barras comparativas por zona ----------
    const canvasZonas = document.getElementById('chart-zonas');
    if (canvasZonas && datos.zonas.labels.length) {
        new Chart(canvasZonas, {
            type: 'bar',
            data: {
                labels: datos.zonas.labels,
                datasets: [
                    {
                        label: 'kg', unidad: 'kg', data: datos.zonas.kg,
                        backgroundColor: 'rgba(22,163,74,.85)', hoverBackgroundColor: VERDE,
                        borderRadius: 8, maxBarThickness: 46,
                    },
                    {
                        label: 'litros', unidad: 'l', data: datos.zonas.litros,
                        backgroundColor: 'rgba(14,165,233,.85)', hoverBackgroundColor: AZUL,
                        borderRadius: 8, maxBarThickness: 46, yAxisID: 'y1',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (c) => ` ${c.dataset.label === 'kg' ? 'Kilogramos' : 'Litros'}: ${fmtNum(c.parsed.y)} ${c.dataset.label}`,
                        },
                    },
                },
                scales: {
                    x: { ticks: { autoSkip: false, maxRotation: 55, minRotation: 35, font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, title: { display: true, text: 'kg' }, grid: { color: 'rgba(15,23,42,.06)' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'l' } },
                },
            },
        });
    }

    // ---------- 3) Dona: distribución porcentual por tipo de material ----------
    const canvasMat = document.getElementById('chart-materiales');
    if (canvasMat && datos.materiales.labels.length) {
        const total = datos.materiales.kg.reduce((a, b) => a + b, 0);
        new Chart(canvasMat, {
            type: 'doughnut',
            data: {
                labels: datos.materiales.labels,
                datasets: [{
                    label: 'kg',
                    data: datos.materiales.kg,
                    backgroundColor: PALETA.slice(0, datos.materiales.labels.length),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 10,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: (c) => {
                                const v = c.parsed;
                                const pct = total > 0 ? ((v / total) * 100).toFixed(1) : '0.0';
                                return ` ${c.label}: ${fmtNum(v)} kg (${pct} %)`;
                            },
                        },
                    },
                },
            },
        });
    }
});
