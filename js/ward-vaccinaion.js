
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // MOBILE SIDEBAR
    // =====================================

    const sidebar = document.getElementById("ward-sidebar");
    const backdrop = document.getElementById("sidebar-backdrop");

    const openButton = document.getElementById("open-sidebar-btn");
    const closeButton = document.getElementById("close-sidebar-btn");


    function openSidebar() {

        if (!sidebar || !backdrop) return;

        if (window.innerWidth > 1024) return;

        sidebar.classList.add("is-open");
        backdrop.hidden = false;

        document.body.classList.add("sidebar-open");

        if (openButton) {
            openButton.setAttribute("aria-expanded", "true");
        }

    }


    function closeSidebar() {

        if (!sidebar || !backdrop) return;

        sidebar.classList.remove("is-open");
        backdrop.hidden = true;

        document.body.classList.remove("sidebar-open");

        if (openButton) {
            openButton.setAttribute("aria-expanded", "false");
        }

    }


    if (openButton) {

        openButton.setAttribute("aria-expanded", "false");

        openButton.addEventListener("click", openSidebar);

    }


    if (closeButton) {
        closeButton.addEventListener("click", closeSidebar);
    }


    if (backdrop) {
        backdrop.addEventListener("click", closeSidebar);
    }


    if (sidebar) {

        sidebar.querySelectorAll("a").forEach(function (link) {

            link.addEventListener("click", function () {

                if (window.innerWidth <= 1024) {
                    closeSidebar();
                }

            });

        });

    }


    window.addEventListener("resize", function () {

        if (window.innerWidth > 1024) {
            closeSidebar();
        }

    });


    // =====================================
    // VACCINATION FORM ELEMENTS
    // =====================================

    const form = document.getElementById(
        "record-vaccination-form"
    );

    const appointmentIdInput = document.getElementById(
        "record-appointment-id"
    );

    const childInput = document.getElementById(
        "record-child-name"
    );

    const vaccineInput = document.getElementById(
        "record-vaccine-name"
    );

    const doseInput = document.getElementById(
        "record-dose-number"
    );

    const appointmentDateInput = document.getElementById(
        "record-appointment-date"
    );

    const actualDateInput = document.getElementById(
        "record-actual-date"
    );

    const remarksInput = document.getElementById(
        "record-remarks"
    );

    const alertBox = document.getElementById(
        "wv-form-alert"
    );

    const alertText = document.getElementById(
        "wv-form-alert-text"
    );

    const cancelButton = document.getElementById(
        "cancel-record-btn"
    );

    const submitButton = document.getElementById(
        "submit-record-btn"
    );


    let selectedRow = null;
    let submissionInProgress = false;


    // =====================================
    // ALERT FUNCTIONS
    // =====================================

    function showAlert(message) {

        if (!alertBox || !alertText) return;

        alertText.textContent = message;
        alertBox.hidden = false;

    }


    function hideAlert() {

        if (alertBox) {
            alertBox.hidden = true;
        }

    }


    // =====================================
    // FORMAT DATE
    // =====================================

    function formatDate(dateValue) {

        if (!dateValue) {
            return "";
        }

        const parts = dateValue.split("-");

        if (parts.length !== 3) {
            return dateValue;
        }

        const year = Number(parts[0]);
        const month = Number(parts[1]);
        const day = Number(parts[2]);

        const date = new Date(year, month - 1, day);

        if (
            Number.isNaN(date.getTime()) ||
            date.getFullYear() !== year ||
            date.getMonth() !== month - 1 ||
            date.getDate() !== day
        ) {
            return dateValue;
        }

        return date.toLocaleDateString("en-GB", {
            day: "2-digit",
            month: "short",
            year: "numeric"
        });

    }


    // =====================================
    // UPDATE APPOINTMENT BUTTON
    // =====================================

    function updateAppointmentButton(row, selected) {

        const button = row.querySelector(
            ".wv-select-appointment"
        );

        if (!button) return;

        if (selected) {

            button.innerHTML =
                '<span class="material-symbols-outlined">check_circle</span> Selected';

        } else {

            button.innerHTML =
                '<span class="material-symbols-outlined">edit_note</span> Record Vaccination';

        }

    }


    // =====================================
    // APPOINTMENT ROWS
    // =====================================

    const appointmentRows = Array.from(
        document.querySelectorAll(".wv-appointment-row")
    );


    // =====================================
    // SELECT APPROVED APPOINTMENT
    // =====================================

    function selectAppointment(row) {

        if (!row || !appointmentIdInput || !form) return;

        selectedRow = row;

        submissionInProgress = false;

        hideAlert();


        // Reset the selected style on all rows.
        appointmentRows.forEach(function (item) {

            item.classList.remove("wv-selected-row");

            updateAppointmentButton(item, false);

        });


        // Highlight selected appointment.
        row.classList.add("wv-selected-row");

        updateAppointmentButton(row, true);


        // Fill appointment information.
        appointmentIdInput.value =
            row.dataset.appointmentId || "";

        if (childInput) {
            childInput.value = row.dataset.childName || "";
        }

        if (vaccineInput) {
            vaccineInput.value = row.dataset.vaccineName || "";
        }

        if (doseInput) {
            doseInput.value = row.dataset.doseNumber || "";
        }

        if (appointmentDateInput) {

            appointmentDateInput.value = formatDate(
                row.dataset.appointmentDate || ""
            );

        }


        // Reset editable fields when changing appointments.
        if (actualDateInput) {
            actualDateInput.value = "";
        }

        if (remarksInput) {
            remarksInput.value = "";
        }


        // Enable the submit button.
        if (submitButton) {

            submitButton.disabled = false;

            const buttonText = submitButton.querySelector(
                "span:last-child"
            );

            if (buttonText) {
                buttonText.textContent = "Submit Vaccination Record";
            }

        }


        // Scroll to the form.
        const formSection = document.getElementById(
            "record-vaccination-section"
        );

        if (formSection) {

            formSection.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

        }


        // Focus the actual vaccination date.
        if (actualDateInput) {

            setTimeout(function () {
                actualDateInput.focus();
            }, 400);

        }

    }


    // =====================================
    // APPOINTMENT ROW EVENT LISTENERS
    // =====================================

    appointmentRows.forEach(function (row) {

        const selectButton = row.querySelector(
            ".wv-select-appointment"
        );

        if (!selectButton) return;

        selectButton.addEventListener("click", function () {

            selectAppointment(row);

        });

    });


    // =====================================
    // AUTO-SELECT APPOINTMENT FROM URL
    // =====================================

    const requestedAppointmentId =
        document.body.dataset.prefillAppointmentId || "";


    if (requestedAppointmentId) {

        const matchingRow = appointmentRows.find(function (row) {

            return row.dataset.appointmentId ===
                requestedAppointmentId;

        });


        if (matchingRow) {

            selectAppointment(matchingRow);

        } else {

            showAlert(
                "The requested appointment is not available for recording. It may already be completed or may no longer be approved."
            );

        }

    }


    // =====================================
    // RESET FORM
    // =====================================

    function resetForm() {

        if (selectedRow) {

            selectedRow.classList.remove("wv-selected-row");

            updateAppointmentButton(selectedRow, false);

        }


        selectedRow = null;

        submissionInProgress = false;


        if (appointmentIdInput) {
            appointmentIdInput.value = "";
        }

        if (childInput) {
            childInput.value = "";
        }

        if (vaccineInput) {
            vaccineInput.value = "";
        }

        if (doseInput) {
            doseInput.value = "";
        }

        if (appointmentDateInput) {
            appointmentDateInput.value = "";
        }

        if (actualDateInput) {
            actualDateInput.value = "";
        }

        if (remarksInput) {
            remarksInput.value = "";
        }


        if (submitButton) {

            submitButton.disabled = false;

            const buttonText = submitButton.querySelector(
                "span:last-child"
            );

            if (buttonText) {
                buttonText.textContent = "Submit Vaccination Record";
            }

        }


        hideAlert();

    }


    if (cancelButton) {

        cancelButton.addEventListener("click", function () {

            resetForm();

        });

    }


    // =====================================
    // FORM SUBMISSION
    // =====================================

    if (form) {

        form.addEventListener("submit", function (event) {

            // Prevent repeated submission.
            if (submissionInProgress) {

                event.preventDefault();

                return;

            }


            // An appointment must be selected.
            if (
                !appointmentIdInput ||
                !appointmentIdInput.value.trim() ||
                !selectedRow
            ) {

                event.preventDefault();

                showAlert(
                    "Please select an approved appointment from the table above."
                );

                return;

            }


            // Actual vaccination date is required.
            if (
                !actualDateInput ||
                !actualDateInput.value
            ) {

                event.preventDefault();

                showAlert(
                    "Please select the actual vaccination date."
                );

                if (actualDateInput) {
                    actualDateInput.focus();
                }

                return;

            }


            // Validate date format.
            const selectedDate = actualDateInput.value;

            const datePattern = /^\d{4}-\d{2}-\d{2}$/;

            if (!datePattern.test(selectedDate)) {

                event.preventDefault();

                showAlert("Please enter a valid vaccination date.");

                actualDateInput.focus();

                return;

            }


            // Prevent future dates.
            const today = new Date();

            const localToday = [
                today.getFullYear(),
                String(today.getMonth() + 1).padStart(2, "0"),
                String(today.getDate()).padStart(2, "0")
            ].join("-");


            if (selectedDate > localToday) {

                event.preventDefault();

                showAlert(
                    "Vaccination date cannot be in the future."
                );

                actualDateInput.focus();

                return;

            }


            // Validate remarks length.
            if (
                remarksInput &&
                remarksInput.value.length > 5000
            ) {

                event.preventDefault();

                showAlert(
                    "Remarks cannot exceed 5000 characters."
                );

                remarksInput.focus();

                return;

            }


            // Confirm before submission.
            const confirmed = window.confirm(
                "Are you sure you want to save this vaccination record? The appointment will be marked as Completed."
            );


            if (!confirmed) {

                event.preventDefault();

                return;

            }


            // Allow only one submission.
            submissionInProgress = true;

            hideAlert();


            if (submitButton) {

                submitButton.disabled = true;

                const buttonText = submitButton.querySelector(
                    "span:last-child"
                );

                if (buttonText) {
                    buttonText.textContent = "Saving Record...";
                }

            }

        });

    }


    // =====================================
    // ESCAPE KEY
    // =====================================

    document.addEventListener("keydown", function (event) {

        if (event.key !== "Escape") {
            return;
        }

        if (
            sidebar &&
            sidebar.classList.contains("is-open")
        ) {
            closeSidebar();
        }

    });


    // =====================================
    // INITIAL STATE
    // =====================================

    hideAlert();

});
