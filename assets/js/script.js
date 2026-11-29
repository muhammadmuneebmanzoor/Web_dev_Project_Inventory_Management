document.addEventListener("DOMContentLoaded", function () {
    const themeBtn = document.getElementById("themeToggleBtn");
    let currentTheme = localStorage.getItem("mk_theme") || "slate";
    if (currentTheme !== "slate" && currentTheme !== "sand") {
        currentTheme = "slate";
    }
    document.documentElement.setAttribute("data-theme", currentTheme);

    function updateThemeLabel() {
        if (themeBtn) {
            themeBtn.textContent = currentTheme === "sand" ? "Slate Theme" : "Sand Theme";
        }
    }

    updateThemeLabel();

    if (themeBtn) {
        themeBtn.addEventListener("click", function () {
            currentTheme = currentTheme === "slate" ? "sand" : "slate";
            localStorage.setItem("mk_theme", currentTheme);
            document.documentElement.setAttribute("data-theme", currentTheme);
            updateThemeLabel();
        });
    }

    const searchInput = document.getElementById("globalSearch");
    if (searchInput) {
        searchInput.addEventListener("keyup", function () {
            const filter = searchInput.value.toLowerCase();
            const rows = document.querySelectorAll("table tbody tr");
            const cards = document.querySelectorAll(".product-card");

            rows.forEach(function (row) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });

            cards.forEach(function (card) {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(filter) ? "" : "none";
            });
        });
    }

    const qtyInput = document.getElementById("sellQty");
    const priceInput = document.getElementById("unitPrice");
    const totalDisplay = document.getElementById("totalAmount");
    const maxStockInput = document.getElementById("maxStock");

    if (qtyInput && priceInput && totalDisplay) {
        qtyInput.addEventListener("input", function () {
            let qty = parseInt(qtyInput.value) || 0;
            const maxStock = maxStockInput ? parseInt(maxStockInput.value) || 0 : 0;
            const price = parseFloat(priceInput.value) || 0;

            if (qty > maxStock) {
                qty = maxStock;
                qtyInput.value = maxStock;
                alert("Quantity cannot exceed available stock (" + maxStock + ").");
            }
            if (qty < 0) {
                qty = 0;
                qtyInput.value = 0;
            }

            const total = (qty * price).toFixed(2);
            totalDisplay.value = total;
        });
    }
});

function confirmDelete(message) {
    return confirm(message || "Are you sure you want to delete this item?");
}