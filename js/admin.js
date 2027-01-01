
// ==========================================
// IMMUNICARE - ADMIN LOGIN JAVASCRIPT
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    const toggleButton = document.getElementById("toggle-password");
    const passwordInput = document.getElementById("admin-password");
    const passwordIcon = document.getElementById("toggle-password-icon");

    // Show and hide admin password
    if (toggleButton && passwordInput && passwordIcon) {

        toggleButton.addEventListener("click", function () {

            const isPassword = passwordInput.type === "password";

            passwordInput.type = isPassword ? "text" : "password";

            passwordIcon.textContent = isPassword
                ? "visibility_off"
                : "visibility";

            toggleButton.setAttribute(
                "aria-label",
                isPassword ? "Hide password" : "Show password"
            );

            toggleButton.setAttribute(
                "aria-pressed",
                isPassword ? "true" : "false"
            );

        });

    }

});


// ==========================================
// IMMUNICARE - VACCINE INVENTORY
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    // Elements
    const searchInput = document.getElementById("vaccine-search");
    const vaccineTable = document.getElementById("vaccine-tbody");

    const vaccineModal = document.getElementById("vaccine-modal");
    const deleteModal = document.getElementById("delete-modal");

    const vaccineForm = document.getElementById("vaccine-form");
    const deleteForm = document.getElementById("delete-form");

    const addButton = document.getElementById("open-add-vaccine");

    const modalTitle = document.getElementById("modal-title");
    const editIdInput = document.getElementById("vaccine-edit-id");

    const nameInput = document.getElementById("field-name");
    const descriptionInput = document.getElementById("field-description");
    const ageInput = document.getElementById("field-age");
    const doseInput = document.getElementById("field-dose");
    const intervalInput = document.getElementById("field-interval");

    const deleteMessage = document.getElementById("delete-message");
    const deleteIdInput = document.getElementById("delete-vaccine-id");

    const closeVaccineButton = document.getElementById("close-vaccine-modal");
    const cancelVaccineButton = document.getElementById("cancel-vaccine-modal");
    const cancelDeleteButton = document.getElementById("cancel-delete-btn");

    let lastFocusedElement = null;

    // Stop if this page does not contain vaccine inventory.
    if (
        !vaccineTable ||
        !vaccineModal ||
        !deleteModal ||
        !vaccineForm
    ) {
        return;
    }


    // ==========================================
    // VACCINE MODAL FUNCTIONS
    // ==========================================

    function openVaccineModal() {

        vaccineModal.hidden = false;

        if (nameInput) {
            nameInput.focus();
        }

    }


    function closeVaccineModal() {

        vaccineModal.hidden = true;

        if (lastFocusedElement) {
            lastFocusedElement.focus();
            lastFocusedElement = null;
        }

    }


    // ==========================================
    // ADD VACCINE
    // ==========================================

    if (addButton) {

        addButton.addEventListener("click", function () {

            lastFocusedElement = addButton;

            vaccineForm.reset();

            editIdInput.value = "";

            modalTitle.textContent = "Add Vaccine";

            openVaccineModal();

        });

    }


    // ==========================================
    // CLOSE ADD / EDIT MODAL
    // ==========================================

    if (closeVaccineButton) {
        closeVaccineButton.addEventListener(
            "click",
            closeVaccineModal
        );
    }

    if (cancelVaccineButton) {
        cancelVaccineButton.addEventListener(
            "click",
            closeVaccineModal
        );
    }


    // ==========================================
    // EDIT VACCINE
    // ==========================================

    vaccineTable.addEventListener("click", function (event) {

        const editButton = event.target.closest(".edit-vaccine-btn");

        if (!editButton) {
            return;
        }

        const row = editButton.closest("tr");

        if (!row || !row.dataset.id) {
            return;
        }

        lastFocusedElement = editButton;

        modalTitle.textContent = "Edit Vaccine";

        editIdInput.value = row.dataset.id;

        nameInput.value = row.dataset.name || "";
        descriptionInput.value = row.dataset.description || "";
        ageInput.value = row.dataset.age || "";
        doseInput.value = row.dataset.dose || "";
        intervalInput.value = row.dataset.interval || "";

        openVaccineModal();

    });


    // ==========================================
    // DELETE MODAL FUNCTIONS
    // ==========================================

    function openDeleteModal() {

        deleteModal.hidden = false;

        const cancelButton = document.getElementById("cancel-delete-btn");

        if (cancelButton) {
            cancelButton.focus();
        }

    }


    function closeDeleteModal() {

        deleteModal.hidden = true;

        if (deleteIdInput) {
            deleteIdInput.value = "";
        }

        if (lastFocusedElement) {
            lastFocusedElement.focus();
            lastFocusedElement = null;
        }

    }


    // ==========================================
    // DELETE VACCINE - OPEN CONFIRMATION
    // ==========================================

    vaccineTable.addEventListener("click", function (event) {

        const deleteButton = event.target.closest(".delete-vaccine-btn");

        if (!deleteButton) {
            return;
        }

        const row = deleteButton.closest("tr");

        if (!row || !row.dataset.id) {
            return;
        }

        lastFocusedElement = deleteButton;

        deleteIdInput.value = row.dataset.id;

        deleteMessage.textContent =
            'Are you sure you want to delete "' +
            (row.dataset.name || "this vaccine") +
            '" from the vaccine catalog?';

        openDeleteModal();

    });


    // ==========================================
    // CANCEL DELETE
    // ==========================================

    if (cancelDeleteButton) {

        cancelDeleteButton.addEventListener(
            "click",
            closeDeleteModal
        );

    }


    // ==========================================
    // CLOSE MODALS BY CLICKING OUTSIDE
    // ==========================================

    vaccineModal.addEventListener("click", function (event) {

        if (event.target === vaccineModal) {
            closeVaccineModal();
        }

    });


    deleteModal.addEventListener("click", function (event) {

        if (event.target === deleteModal) {
            closeDeleteModal();
        }

    });


    // ==========================================
    // CLOSE MODALS USING ESCAPE
    // ==========================================

    document.addEventListener("keydown", function (event) {

        if (event.key !== "Escape") {
            return;
        }

        if (!deleteModal.hidden) {

            closeDeleteModal();

        } else if (!vaccineModal.hidden) {

            closeVaccineModal();

        }

    });


    // ==========================================
    // SEARCH VACCINES
    // ==========================================

    if (searchInput) {

        searchInput.addEventListener("input", function () {

            const searchText = searchInput.value
                .toLowerCase()
                .trim();

            const rows = vaccineTable.querySelectorAll("tr[data-id]");

            let visibleCount = 0;

            rows.forEach(function (row) {

                const vaccineName = (
                    row.dataset.name || ""
                ).toLowerCase();

                const matches = vaccineName.includes(searchText);

                row.hidden = !matches;

                if (matches) {
                    visibleCount++;
                }

            });


            // Display a message when no search results are found.
            let noResultsRow = vaccineTable.querySelector(
                ".vaccine-no-results"
            );

            if (visibleCount === 0 && rows.length > 0) {

                if (!noResultsRow) {

                    noResultsRow = document.createElement("tr");

                    noResultsRow.className = "vaccine-no-results";

                    const cell = document.createElement("td");

                    cell.colSpan = 6;

                    cell.textContent = "No matching vaccines found.";

                    noResultsRow.appendChild(cell);

                    vaccineTable.appendChild(noResultsRow);

                }

                noResultsRow.hidden = false;

            } else if (noResultsRow) {

                noResultsRow.hidden = true;

            }

        });

    }


    // ==========================================
    // VACCINE FORM VALIDATION
    // ==========================================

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


    // ==========================================
    // DELETE FORM VALIDATION
    // ==========================================

    if (deleteForm) {

        deleteForm.addEventListener("submit", function (event) {

            const vaccineId = Number(deleteIdInput.value);

            if (
                !Number.isInteger(vaccineId) ||
                vaccineId < 1
            ) {

                event.preventDefault();

                alert("Invalid vaccine selected.");

            }

        });

    }

});
