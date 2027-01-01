
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // ELEMENTS
    // =====================================

    const searchInput = document.getElementById("appt-search");
    const tbody = document.getElementById("appt-tbody");
    const modal = document.getElementById("appt-details-modal");

    const closeButton = document.getElementById("close-appt-modal");

    const noResults = document.getElementById("appt-no-results");

    const approveForm = document.getElementById("modal-approve-form");
    const rejectForm = document.getElementById("modal-reject-form");

    if (!tbody || !modal) {
        return;
    }


    // =====================================
    // SEARCH APPOINTMENTS
    // =====================================

    if (searchInput) {

        searchInput.addEventListener("input", function () {

            const query = searchInput.value.toLowerCase().trim();

            const rows = tbody.querySelectorAll("tr[data-id]");

            let visibleCount = 0;

            rows.forEach(function (row) {

                const searchableText = [
                    row.dataset.id,
                    row.dataset.child,
                    row.dataset.vaccine,
                    row.dataset.ward,
                    row.dataset.status
                ].join(" ").toLowerCase();

                const matches = searchableText.includes(query);

                row.hidden = !matches;

                if (matches) {
                    visibleCount++;
                }

            });

            if (noResults) {
                noResults.hidden = visibleCount !== 0;
            }

        });

    }


    // =====================================
    // OPEN APPOINTMENT DETAILS
    // =====================================

    function openAppointmentDetails(row) {

        const data = row.dataset;

        const setText = function (id, value) {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || "";
            }

        };


        setText("detail-appt-id", data.id);

        setText("detail-appt-date", data.date);

        setText(
            "detail-child",
            (data.child || "") + " (" + (data.childAge || "") + ")"
        );

        setText("detail-guardian", data.guardian);

        setText("detail-phone", data.guardianPhone || "Not provided");

        setText("detail-email", data.guardianEmail || "Not provided");

        setText(
            "detail-vaccine",
            (data.vaccine || "") + " — " + (data.dose || "")
        );

        setText("detail-interval", data.interval);

        setText("detail-ward", data.ward);

        setText(
            "detail-ward-phone",
            data.wardPhone || "Not provided"
        );

        setText(
            "detail-ward-address",
            data.wardAddress || "Not provided"
        );


        // =====================================
        // APPOINTMENT STATUS
        // =====================================

        const statusElement =
            document.getElementById("detail-appt-status");

        const status = data.status || "Pending";

        if (statusElement) {

            statusElement.textContent = status;

            const statusClass = {
                "Pending": "appt-status-pending",
                "Approved": "appt-status-approved",
                "Rejected": "appt-status-rejected",
                "Completed": "appt-status-completed",
                "Vaccinated": "appt-status-completed"
            };

            statusElement.className =
                "appt-status " +
                (statusClass[status] || "appt-status-pending");

        }


        // =====================================
        // MODAL ACTIONS
        // =====================================

        const appointmentId =
            row.querySelector('input[name="appointment_id"]')?.value ||
            (data.id || "").replace("APT-", "");

        if (approveForm && rejectForm) {

            const approveId =
                document.getElementById("modal-approve-id");

            const rejectId =
                document.getElementById("modal-reject-id");

            if (approveId) {
                approveId.value = appointmentId;
            }

            if (rejectId) {
                rejectId.value = appointmentId;
            }

            // Only pending appointments can be changed.
            approveForm.hidden = status !== "Pending";
            rejectForm.hidden = status !== "Pending";

        }


        // =====================================
        // SHOW MODAL
        // =====================================

        modal.hidden = false;

        document.body.style.overflow = "hidden";

        if (closeButton) {
            closeButton.focus();
        }

    }


    // =====================================
    // CLOSE APPOINTMENT DETAILS
    // =====================================

    function closeAppointmentDetails() {

        modal.hidden = true;

        document.body.style.overflow = "";

        const previousButton = document.querySelector(
            '.appt-view-btn[data-last-open="true"]'
        );

        if (previousButton) {
            previousButton.focus();
            previousButton.removeAttribute("data-last-open");
        }

    }


    // =====================================
    // VIEW DETAILS BUTTONS
    // =====================================

    tbody.addEventListener("click", function (event) {

        const button = event.target.closest(".appt-view-btn");

        if (!button) {
            return;
        }

        const row = button.closest("tr");

        if (row) {

            document.querySelectorAll(
                '.appt-view-btn[data-last-open="true"]'
            ).forEach(function (oldButton) {
                oldButton.removeAttribute("data-last-open");
            });

            button.setAttribute("data-last-open", "true");

            openAppointmentDetails(row);

        }

    });


    // =====================================
    // CLOSE BUTTON
    // =====================================

    if (closeButton) {

        closeButton.addEventListener(
            "click",
            closeAppointmentDetails
        );

    }


    // =====================================
    // CLICK OUTSIDE MODAL
    // =====================================

    modal.addEventListener("click", function (event) {

        if (event.target === modal) {
            closeAppointmentDetails();
        }

    });


    // =====================================
    // ESCAPE KEY
    // =====================================

    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape" && !modal.hidden) {
            closeAppointmentDetails();
        }

    });


    // =====================================
    // APPROVAL / REJECTION CONFIRMATION
    // =====================================

    function addConfirmation(form, message) {

        if (!form) {
            return;
        }

        form.addEventListener("submit", function (event) {

            if (!confirm(message)) {
                event.preventDefault();
            }

        });

    }


    // Table approval forms.
    document.querySelectorAll(
        '.appt-actions form'
    ).forEach(function (form) {

        const action = form.querySelector('input[name="action"]');

        if (!action) {
            return;
        }

        if (action.value === "approve") {

            addConfirmation(
                form,
                "Are you sure you want to approve this appointment?"
            );

        } else if (action.value === "reject") {

            addConfirmation(
                form,
                "Are you sure you want to reject this appointment?"
            );

        }

    });


    // Modal approval form.
    addConfirmation(
        approveForm,
        "Are you sure you want to approve this appointment?"
    );


    // Modal rejection form.
    addConfirmation(
        rejectForm,
        "Are you sure you want to reject this appointment?"
    );


});
