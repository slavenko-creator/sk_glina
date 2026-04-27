// news.js - modularno upravljanje vijestima
document.addEventListener("DOMContentLoaded", function() {
    // Brisanje vijesti
    const deleteButtons = document.querySelectorAll(".btn-delete");
    deleteButtons.forEach(btn => {
        btn.addEventListener("click", function(e) {
            if(!confirm("Jeste li sigurni da želite obrisati ovu vijest?")) {
                e.preventDefault();
            }
        });
    });

    // Future: live search, filter po statusu ili kategoriji
    // Example stub
    const searchInput = document.getElementById("news-search");
    if(searchInput) {
        searchInput.addEventListener("input", function() {
            const filter = searchInput.value.toLowerCase();
            const rows = document.querySelectorAll(".news-table tbody tr");
            rows.forEach(row => {
                const title = row.cells[1].textContent.toLowerCase();
                row.style.display = title.includes(filter) ? "" : "none";
            });
        });
    }
});
