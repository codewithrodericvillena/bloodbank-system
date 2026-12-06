import Chart from 'chart.js/auto';

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const { type, label, labels, values } = JSON.parse(canvas.dataset.chart);

    new Chart(canvas, {
        type,
        data: { labels, datasets: [{ label, data: values, backgroundColor: '#b91c1c', borderColor: '#b91c1c' }] },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
});
