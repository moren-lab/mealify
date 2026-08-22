// public/assets/js/nutrition.js

document.addEventListener('DOMContentLoaded', function () {
    // tombol "Resep baru" -> kembali ke state awal (kosong)
    var newBtn = document.getElementById('btn-new-recipe');
    if (newBtn) {
        newBtn.addEventListener('click', function (e) {
            e.preventDefault();
            window.location.href = 'nutrition.php';
        });
    }

    // kalau ada tabel hasil, scroll ke sana
    var tableWrap = document.getElementById('nutri-table-wrap');
    if (tableWrap) {
        tableWrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
