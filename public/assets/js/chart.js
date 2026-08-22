// public/assets/js/chart.js

// Ambil data dari variabel global yang dikirim PHP
const nutriLabels  = window.nutriLabels  || [];
const kaloriData   = window.kaloriData   || [];
const proteinData  = window.proteinData  || [];
const carbsData    = window.carbsData    || [];
const fatData      = window.fatData      || [];

const streakLabels = window.streakLabels || [];
const streakValues = window.streakValues || [];

// ==================== Chart Asupan Nutrisi ====================
(function initNutriChart() {
    const canvas = document.getElementById('nutriChart');
    if (!canvas) return;

    const ctxNutri = canvas.getContext('2d');

    new Chart(ctxNutri, {
        type: 'bar',
        data: {
            labels: nutriLabels,
            datasets: [
                {
                    label: 'Kalori',
                    data: kaloriData,
                    borderWidth: 1
                },
                {
                    label: 'Protein',
                    data: proteinData,
                    borderWidth: 1
                },
                {
                    label: 'Karbo',
                    data: carbsData,
                    borderWidth: 1
                },
                {
                    label: 'Lemak',
                    data: fatData,
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            scales: {
                y: {
                    beginAtZero: true,
                    suggestedMax: 2500 // bisa kamu sesuaikan
                }
            }
        }
    });
})();

// ==================== Chart Streak Harian ====================
(function initStreakChart() {
    const canvas = document.getElementById('streakChart');
    if (!canvas) return;

    const ctxStreak = canvas.getContext('2d');

    new Chart(ctxStreak, {
        type: 'bar',
        data: {
            labels: streakLabels,
            datasets: [
                {
                    label: 'Mahasiswa aktif (streak lengkap)',
                    data: streakValues,
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            scales: {
                y: {
                    beginAtZero: true,
                    suggestedMax: 10 // kira-kira jumlah max aktif/hari
                }
            }
        }
    });
})();
