
// ==========================================
// IMMUNICARE - ADMIN LOGIN JAVASCRIPT
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    const toggleButton = document.getElementById("toggle-password");
    const passwordInput = document.getElementById("admin-password");
    const passwordIcon = document.getElementById("toggle-password-icon");

    // Show and hide password
    if (toggleButton && passwordInput && passwordIcon) {

        toggleButton.addEventListener("click", function () {

            const isPassword = passwordInput.type === "password";

            if (isPassword) {
                passwordInput.type = "text";
                passwordIcon.textContent = "visibility_off";
                toggleButton.setAttribute("aria-label", "Hide password");
                toggleButton.setAttribute("aria-pressed", "true");
            } else {
                passwordInput.type = "password";
                passwordIcon.textContent = "visibility";
                toggleButton.setAttribute("aria-label", "Show password");
                toggleButton.setAttribute("aria-pressed", "false");
            }

        });

    }

});

/* =========================================
   IMMUNICARE - VACCINE INVENTORY
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("vaccine-search");
    const vaccineTable = document.getElementById("vaccine-tbody");

    const vaccineModal = document.getElementById("vaccine-modal");
    const deleteModal = document.getElementById("delete-modal");

    const vaccineForm = document.getElementById("vaccine-form");

    const modalTitle = document.getElementById("modal-title");
    const editIdInput = document.getElementById("vaccine-edit-id");

    const nameInput = document.getElementById("field-name");
    const descriptionInput = document.getElementById("field-description");
    const ageInput = document.getElementById("field-age");
    const doseInput = document.getElementById("field-dose");
    const intervalInput = document.getElementById("field-interval");

    const deleteMessage = document.getElementById("delete-message");
    const deleteIdInput = document.getElementById("delete-vaccine-id");

    if (!vaccineTable || !vaccineModal || !vaccineForm) {
        return;
    }

    // Open Add Vaccine Modal
    const addButton = document.getElementById("open-add-vaccine");

    if (addButton) {
        addButton.addEventListener("click", function () {

            vaccineForm.reset();
            editIdInput.value = "";

            modalTitle.textContent = "Add Vaccine";

            vaccineModal.hidden = false;

            nameInput.focus();
        });
    }

    // Close Add/Edit Modal
    function closeVaccineModal() {
        vaccineModal.hidden = true;
    }

    document.getElementById("close-vaccine-modal")
        .addEventListener("click", closeVaccineModal);

    document.getElementById("cancel-vaccine-modal")
        .addEventListener("click", closeVaccineModal);

    // Edit Vaccine
    vaccineTable.addEventListener("click", function (event) {

        const editButton = event.target.closest(".edit-vaccine-btn");

        if (!editButton) {
            return;
        }

        const row = editButton.closest("tr");

        if (!row) {
            return;
        }

        modalTitle.textContent = "Edit Vaccine";

        editIdInput.value = row.dataset.id;

        nameInput.value = row.dataset.name;
        descriptionInput.value = row.dataset.description;
        ageInput.value = row.dataset.age;
        doseInput.value = row.dataset.dose;
        intervalInput.value = row.dataset.interval;

        vaccineModal.hidden = false;

        nameInput.focus();

    });

    // Delete Vaccine - Open Confirmation
    vaccineTable.addEventListener("click", function (event) {

        const deleteButton = event.target.closest(".delete-vaccine-btn");

        if (!deleteButton) {
            return;
        }

        const row = deleteButton.closest("tr");

        if (!row) {
            return;
        }

        deleteIdInput.value = row.dataset.id;

        deleteMessage.textContent =
            'Are you sure you want to delete "' +
            row.dataset.name +
            '" from the vaccine catalog?';

        deleteModal.hidden = false;

    });

    // Cancel Delete
    document.getElementById("cancel-delete-btn")
        .addEventListener("click", function () {

            deleteModal.hidden = true;

            deleteIdInput.value = "";

        });

    // Close modal by clicking outside
    vaccineModal.addEventListener("click", function (event) {

        if (event.target === vaccineModal) {
            closeVaccineModal();
        }

    });

    deleteModal.addEventListener("click", function (event) {

        if (event.target === deleteModal) {
            deleteModal.hidden = true;
        }

    });

    // Close modal using Escape key
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {

            vaccineModal.hidden = true;
            deleteModal.hidden = true;

        }

    });

    // Search Vaccines
    if (searchInput) {

        searchInput.addEventListener("input", function () {

            const searchText = searchInput.value
                .toLowerCase()
                .trim();

            const rows = vaccineTable.querySelectorAll(
                "tr[data-id]"
            );

            rows.forEach(function (row) {

                const vaccineName = (
                    row.dataset.name || ""
                ).toLowerCase();

                row.hidden = !vaccineName.includes(searchText);

            });

        });

    }

    // Form validation before submitting to PHP
    vaccineForm.addEventListener("submit", function (event) {

        const name = nameInput.value.trim();
        const description = descriptionInput.value.trim();
        const age = ageInput.value.trim();

        const dose = Number(doseInput.value);
        const interval = Number(intervalInput.value);

        if (
            !name ||
            !description ||
            !age ||
            !Number.isInteger(dose) ||
            dose < 1 ||
            !Number.isInteger(interval) ||
            interval < 0
        ) {

            event.preventDefault();

            alert("Please enter valid vaccine information.");

            return;

        }

    });

});
