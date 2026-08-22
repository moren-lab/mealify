document.addEventListener('DOMContentLoaded', () => {
    // semua tombol Hapus di tabel meal planner
    const deleteButtons = document.querySelectorAll('.mp-delete-btn');
    if (!deleteButtons.length) return;

    // === buat elemen modal di JS (mirip kode hapus akun) ===
    const backdrop = document.createElement('div');
    backdrop.className = 'account-modal-backdrop';
    backdrop.id = 'mealplanner-delete-modal';

    backdrop.innerHTML = `
        <div class="account-modal">
            <h2>Apakah Anda yakin?</h2>
            <p>Apakah Anda ingin menghapus rencana makan ini? Tindakan ini tidak dapat dibatalkan.</p>
            <div class="account-modal-actions">
                <button class="account-modal-btn account-modal-btn--danger" id="mp-delete-confirm">Hapus</button>
                <button class="account-modal-btn account-modal-btn--secondary" id="mp-delete-cancel">Batal</button>
            </div>
        </div>
    `;

    document.body.appendChild(backdrop);

    const showModal  = () => backdrop.classList.add('show');
    const hideModal  = () => backdrop.classList.remove('show');
    const cancelBtn  = backdrop.querySelector('#mp-delete-cancel');
    const confirmBtn = backdrop.querySelector('#mp-delete-confirm');

    let currentDeleteUrl = null;

    // ketika salah satu tombol Hapus diklik
    deleteButtons.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault(); // cegah redirect langsung
            currentDeleteUrl = btn.getAttribute('href'); // simpan URL hapus
            showModal();
        });
    });

    // tombol Batal
    cancelBtn.addEventListener('click', (e) => {
        e.preventDefault();
        hideModal();
        currentDeleteUrl = null;
    });

    // klik area gelap di luar modal
    backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) {
            hideModal();
            currentDeleteUrl = null;
        }
    });

    // tombol Hapus di modal
    confirmBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (currentDeleteUrl) {
            // jalankan proses delete (sama seperti href tombol Hapus)
            window.location.href = currentDeleteUrl;
        }
    });
});
