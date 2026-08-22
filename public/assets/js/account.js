document.addEventListener('DOMContentLoaded', () => {
    // upload avatar
    const avatarTrigger = document.getElementById('avatar-upload-trigger');
    const avatarInput   = document.getElementById('avatarInput');

    if (avatarTrigger && avatarInput) {
        avatarTrigger.addEventListener('click', (e) => {
            e.preventDefault();
            avatarInput.click();
        });

        avatarInput.addEventListener('change', () => {
            if (avatarInput.files.length > 0) {
                document.getElementById('avatarForm').submit();
            }
        });
    }

    // modal hapus akun
    const deleteBtn = document.getElementById('btn-delete-account');

    if (deleteBtn) {
        // buat elemen modal di JS (supaya tidak terlalu banyak di HTML)
        const backdrop = document.createElement('div');
        backdrop.className = 'account-modal-backdrop';
        backdrop.id = 'account-delete-modal';

        backdrop.innerHTML = `
            <div class="account-modal">
                <h2>Apakah Anda yakin?</h2>
                <p>Apakah Anda ingin menghapus akun ini? Tindakan ini tidak dapat dibatalkan.</p>
                <div class="account-modal-actions">
                    <button class="account-modal-btn account-modal-btn--danger" id="delete-confirm">Hapus</button>
                    <button class="account-modal-btn account-modal-btn--secondary" id="delete-cancel">Batal</button>
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);

        const showModal   = () => backdrop.classList.add('show');
        const hideModal   = () => backdrop.classList.remove('show');
        const cancelBtn   = backdrop.querySelector('#delete-cancel');
        const confirmBtn  = backdrop.querySelector('#delete-confirm');

        deleteBtn.addEventListener('click', (e) => {
            e.preventDefault();
            showModal();
        });

        cancelBtn.addEventListener('click', (e) => {
            e.preventDefault();
            hideModal();
        });

        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) hideModal();
        });

        confirmBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const form = document.getElementById('delete-account-form');
            if (form) form.submit();
        });
    }
});
