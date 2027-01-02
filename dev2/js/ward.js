
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("ward-search");
    const tbody = document.getElementById("ward-tbody");
    const noResults = document.getElementById("ward-no-results");

    const modal = document.getElementById("ward-details-modal");
    const closeModalBtn = document.getElementById("close-ward-modal");

    let activeRow = null;

    // Search wards
    if (searchInput && tbody) {

        searchInput.addEventListener("input", function () {

            const query = searchInput.value.toLowerCase().trim();
            const rows = tbody.querySelectorAll("tr[data-id]");

            let visibleCount = 0;

            rows.forEach(function (row) {

                const name = (row.dataset.name || "").toLowerCase();
                const id = (row.dataset.id || "").toLowerCase();
                const email = (row.dataset.email || "").toLowerCase();

                const matches =
                    name.includes(query) ||
                    id.includes(query) ||
                    email.includes(query);

                row.hidden = !matches;

                if (matches) {
                    visibleCount++;
                }

            });

            if (noResults) {
                noResults.hidden = visibleCount !== 0 || rows.length === 0;
            }

        });

    }

    // Display ward details
    function openWardDetails(row) {

        activeRow = row;

        const data = row.dataset;

        document.getElementById("detail-ward-id").textContent =
            "WRD-" + String(data.id).padStart(3, "0");

        document.getElementById("detail-ward-id-copy").textContent =
            "WRD-" + String(data.id).padStart(3, "0");

        document.getElementById("detail-ward-name").textContent =
            data.name || "Not provided";

        document.getElementById("detail-ward-email").textContent =
            data.email || "Not provided";

        document.getElementById("detail-ward-phone").textContent =
            data.phone || "Not provided";

        document.getElementById("detail-ward-address").textContent =
            data.address || "Not provided";

        document.getElementById("detail-ward-created").textContent =
            data.created
                ? new Date(data.created.replace(" ", "T")).toLocaleDateString()
                : "Not available";

        const statusElement =
            document.getElementById("detail-ward-status");

        statusElement.textContent = data.status || "Pending";

        statusElement.className =
            "ward-status ward-status-" +
            (data.status || "pending").toLowerCase();

        const approveButton =
            document.getElementById("modal-approve-btn");

        const rejectButton =
            document.getElementById("modal-reject-btn");

        approveButton.hidden = data.status === "Approved";
        rejectButton.hidden = data.status === "Rejected";

        modal.hidden = false;
        document.body.style.overflow = "hidden";

    }

    // Close modal
    function closeWardModal() {

        modal.hidden = true;
        document.body.style.overflow = "";

        activeRow = null;

    }

    // View Details buttons
    document.querySelectorAll(".ward-view-btn").forEach(function (button) {

        button.addEventListener("click", function () {

            const row = button.closest("tr");

            if (row) {
                openWardDetails(row);
            }

        });

    });

    // Close button
    closeModalBtn.addEventListener("click", closeWardModal);

    // Close when clicking outside the modal
    modal.addEventListener("click", function (event) {

        if (event.target === modal) {
            closeWardModal();
        }

    });

    // Close with Escape key
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape" && !modal.hidden) {
            closeWardModal();
        }

    });

    // Approve ward from modal
    document.getElementById("modal-approve-btn")
        .addEventListener("click", function () {

            if (!activeRow) return;

            const form = activeRow.querySelector(
                'form.ward-action-form button[value="Approved"]'
            );

            if (form) {
                form.closest("form").requestSubmit(form);
            }

        });

    // Reject ward from modal
    document.getElementById("modal-reject-btn")
        .addEventListener("click", function () {

            if (!activeRow) return;

            const form = activeRow.querySelector(
                'form.ward-action-form button[value="Rejected"]'
            );

            if (form) {
                form.closest("form").requestSubmit(form);
            }

        });

});
