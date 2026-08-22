// ================= SIDEBAR =================
const sidebar = document.getElementById("sidebar");

document.getElementById("openSidebar").onclick = () =>
    sidebar.classList.add("show");

document.getElementById("closeSidebar").onclick = () =>
    sidebar.classList.remove("show");


// ================= FILTER PANEL =================
const filterBox = document.getElementById("filterBox");

document.getElementById("openFilter").onclick = () =>
    filterBox.classList.add("show");

document.getElementById("closeFilter").onclick = () =>
    filterBox.classList.remove("show");


// ================= SEARCH FEATURE =================
const searchInput = document.getElementById("searchKeyword");
const results = document.getElementById("results");

// simpan hasil dari API (mentah) dan yang ditampilkan
let lastHitsRaw = null;      // hits mentah dari API Edamam
let displayedHits = null;    // hits yang sudah difilter & ditampilkan

// simpan filter terakhir (untuk filtering front-end)
let lastFilter = {
    calFrom: null,
    calTo: null,
    diet: "",
    health: ""
};

// fungsi utama search
async function searchRecipe() {
    const keyword = searchInput.value.trim();
    const calFromStr = document.getElementById("calFrom").value;
    const calToStr   = document.getElementById("calTo").value;
    const diet       = document.getElementById("diet").value;
    const health     = document.getElementById("health").value;

    if (keyword === "") {
        results.innerHTML = `<p>Silakan masukkan kata kunci makanan.</p>`;
        return;
    }

    results.innerHTML = `<p>Mengambil hasil...</p>`;

    // simpan filter terakhir dalam bentuk angka/string
    lastFilter.calFrom = calFromStr !== "" ? parseInt(calFromStr, 10) : null;
    lastFilter.calTo   = calToStr   !== "" ? parseInt(calToStr, 10)   : null;
    lastFilter.diet    = diet;
    lastFilter.health  = health;

    const params = new URLSearchParams();
    params.set("keyword", keyword);
    if (calFromStr !== "") params.set("calFrom", calFromStr);
    if (calToStr   !== "") params.set("calTo", calToStr);
    if (diet       !== "") params.set("diet", diet);
    if (health     !== "") params.set("health", health);

    try {
        const response = await fetch("../api/search.php?" + params.toString(), {
            method: "GET",
            headers: {
                "Accept": "application/json"
            }
        });

        if (!response.ok) {
            results.innerHTML = `<p>Gagal memuat hasil. (HTTP ${response.status})</p>`;
            return;
        }

        const data = await response.json();

        if (!data || !data.hits || data.hits.length === 0) {
            results.innerHTML = `<p>Tidak ada hasil ditemukan.</p>`;
            lastHitsRaw   = [];
            displayedHits = [];
            return;
        }

        // simpan hits mentah dari API
        lastHitsRaw = data.hits;

        // render dengan filter front-end (kalori per porsi)
        renderResults();

    } catch (err) {
        console.error("Error:", err);
        results.innerHTML = `<p>Terjadi error saat mengambil data.</p>`;
    }
}

// render hasil ke HTML + filter lagi di sisi client
function renderResults() {
    if (!lastHitsRaw || lastHitsRaw.length === 0) {
        results.innerHTML = `<p>Tidak ada hasil.</p>`;
        displayedHits = [];
        return;
    }

    let hits = [...lastHitsRaw];

    // filter kalori per porsi di sisi client
    const f = lastFilter;
    if (f.calFrom !== null && f.calTo !== null) {
        hits = hits.filter(h => {
            const item = h.recipe;
            const totalCal = item.calories || 0;
            const servings = item.yield || 1;
            const calPerServing = servings > 0 ? (totalCal / servings) : totalCal;

            return calPerServing >= f.calFrom && calPerServing <= f.calTo;
        });
    }

    // simpan yang benar-benar ditampilkan
    displayedHits = hits;

    if (!hits.length) {
        results.innerHTML = `<p>Tidak ada hasil yang cocok dengan filter.</p>`;
        return;
    }

    let html = `<div class="grid">`;

    hits.forEach((r, index) => {
        const item = r.recipe;
        const img = item.image || "";
        const label = item.label || "Tanpa nama";

        const totalCal = item.calories || 0;
        const servings = item.yield || 1;
        const calPerServing = servings > 0 ? Math.round(totalCal / servings) : Math.round(totalCal);

        const ingCount = item.ingredientLines ? item.ingredientLines.length : 0;
        const source = item.source || "";

        html += `
            <div class="card" onclick="viewDetail(${index})">
                <img src="${img}" alt="${label}" class="card-img">
                <div class="card-body">
                    <h3 class="card-title">${label}</h3>
                    <p class="card-cal">🔥 ${calPerServing} kcal / porsi</p>
                    <p class="card-ing">🥗 ${ingCount} ingredients</p>
                    <p class="card-src">📘 ${source}</p>
                </div>
            </div>
        `;
    });

    html += `</div>`;
    results.innerHTML = html;
}

// Tekan ENTER pada input search = cari
searchInput.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
        e.preventDefault();
        searchRecipe();
    }
});

// Klik tombol "Terapkan" di filter = cari
document.getElementById("applyFilter").addEventListener("click", () => {
    filterBox.classList.remove("show");
    searchRecipe();
});

// =================== DETAIL NAVIGATION ===================
function viewDetail(index) {
    const hit = displayedHits && displayedHits[index];
    if (!hit || !hit.recipe) return;

    // simpan recipe yang diklik ke sessionStorage
    sessionStorage.setItem("mealify_selected_recipe", JSON.stringify(hit.recipe));

    // pindah ke halaman detail
    window.location.href = "detail.php";
}

feather.replace();