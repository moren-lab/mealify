document.addEventListener("DOMContentLoaded", function () {
    // ============ SIDEBAR ============
    const sidebar = document.getElementById("sidebar");
    const openSidebarBtn = document.getElementById("openSidebar");
    const closeSidebarBtn = document.getElementById("closeSidebar");

    if (openSidebarBtn && sidebar) {
        openSidebarBtn.onclick = () => sidebar.classList.add("show");
    }
    if (closeSidebarBtn && sidebar) {
        closeSidebarBtn.onclick = () => sidebar.classList.remove("show");
    }

    // ============ COUNTER ============
    const favCountEl = document.getElementById("favCount");

    function updateCount(delta) {
        if (!favCountEl) return;
        let current = parseInt(favCountEl.textContent || "0", 10);
        if (isNaN(current)) current = 0;
        const next = current + delta;
        favCountEl.textContent = next < 0 ? 0 : next;
    }

    // ============ MODAL KONFIRMASI HAPUS ============
    const modalOverlay   = document.getElementById("favDeleteModal");
    const modalConfirmBtn = document.getElementById("favModalConfirm");
    const modalCancelBtn  = document.getElementById("favModalCancel");

    let cardToDelete = null;

    function openModal(card) {
        cardToDelete = card;
        if (modalOverlay) {
            modalOverlay.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    }

    function closeModal() {
        cardToDelete = null;
        if (modalOverlay) {
            modalOverlay.classList.remove("show");
            document.body.style.overflow = "";
        }
    }

    if (modalCancelBtn) {
        modalCancelBtn.addEventListener("click", function () {
            closeModal();
        });
    }

    if (modalOverlay) {
        // klik area gelap di luar box menutup modal
        modalOverlay.addEventListener("click", function (e) {
            if (e.target === modalOverlay) {
                closeModal();
            }
        });
    }

    if (modalConfirmBtn) {
        modalConfirmBtn.addEventListener("click", function () {
            if (!cardToDelete) {
                closeModal();
                return;
            }

            const uri = cardToDelete.dataset.uri;
            if (!uri) {
                alert("URI favorit tidak ditemukan.");
                closeModal();
                return;
            }

            fetch("../api/favorite_delete.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify({ uri: uri })
            })
                .then(res => res.json())
                .then(data => {
                    alert(data.message || "Favorit dihapus.");

                    if (data.success) {
                        // hapus card
                        cardToDelete.remove();
                        updateCount(-1);

                        // hapus cache detail kalau ada
                        try {
                            localStorage.removeItem("mealify_recipe_" + uri);
                        } catch (e) {
                            console.warn("Gagal remove localStorage", e);
                        }

                        // kalau sudah tidak ada card, tampilkan pesan kosong
                        const anyCardLeft = document.querySelector(".favorites-grid .card");
                        if (!anyCardLeft) {
                            const wrapper = document.querySelector(".favorites-wrapper");
                            if (wrapper) {
                                wrapper.insertAdjacentHTML(
                                    "beforeend",
                                    `<div class="fav-empty">
                                        Belum ada resep favorit.<br>
                                        Tambahkan dulu dari halaman detail resep.
                                     </div>`
                                );
                            }
                        }
                    }
                })
                .catch(() => {
                    alert("Gagal menghapus favorit.");
                })
                .finally(() => {
                    closeModal();
                });
        });
    }

    // ============ TOMBOL HAPUS (BUKA MODAL) ============
    document.querySelectorAll(".fav-remove-btn").forEach(btn => {
        btn.addEventListener("click", function (e) {
            e.stopPropagation(); // biar nggak ikut klik card
            const card = btn.closest(".card");
            if (!card) return;
            openModal(card);
        });
    });

    // ============ KLIK KARTU → BUKA DETAIL ============
    document.querySelectorAll(".favorites-grid .card").forEach(card => {
        card.addEventListener("click", function (e) {
            // kalau klik link "lihat resep asli" atau tombol hapus, jangan buka detail
            if (e.target.closest(".fav-remove-btn") || e.target.closest(".fav-view-link")) {
                return;
            }

            const uri = card.dataset.uri;
            if (!uri) {
                alert("URI resep tidak ditemukan.");
                return;
            }

            const key = "mealify_recipe_" + uri;
            const stored = localStorage.getItem(key);

            if (!stored) {
                alert("Detail resep lengkap tidak tersedia di perangkat ini.\nBuka dulu resep ini dari pencarian untuk menyimpan detailnya.");
                return;
            }

            // kirim ke sessionStorage (dipakai detail.js)
            sessionStorage.setItem("mealify_selected_recipe", stored);

            // redirect ke halaman detail
            window.location.href = "detail.php";
        });
    });
});
