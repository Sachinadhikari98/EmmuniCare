
// ==========================================
// IMMUNICARE - WARD APPOINTMENTS JAVASCRIPT
// ==========================================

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
    // SEARCH AND STATUS FILTER
    // =====================================

    const searchInput = document.getElementById("ward-appt-search");
    const statusFilter = document.getElementById("ward-status-filter");

    const clearButton = document.getElementById("clear-appt-filters");

    const tbody = document.getElementById("ward-appt-tbody");
    const noResults = document.getElementById("wa-no-results");


    const appointmentRows = tbody
        ? Array.from(
            tbody.querySelectorAll(".wa-appointment-row")
        )
        : [];


    function applyFilters() {

        const searchValue = searchInput
            ? searchInput.value.trim().toLowerCase()
            : "";

        const selectedStatus = statusFilter
            ? statusFilter.value
            : "all";

        let visibleCount = 0;


        appointmentRows.forEach(function (row) {

            const searchableText = (
                row.dataset.search || ""
            ).toLowerCase();

            const rowStatus = row.dataset.status || "";

            const matchesSearch =
                searchValue === "" ||
                searchableText.includes(searchValue);

            const matchesStatus =
                selectedStatus === "all" ||
                rowStatus === selectedStatus;

            const showRow = matchesSearch && matchesStatus;

            row.hidden = !showRow;

            if (showRow) {
                visibleCount++;
            }

        });


        if (noResults) {

            noResults.hidden = visibleCount > 0;

        }

    }


    if (searchInput) {
        searchInput.addEventListener("input", applyFilters);
    }


    if (statusFilter) {
        statusFilter.addEventListener("change", applyFilters);
    }


    if (clearButton) {

        clearButton.addEventListener("click", function () {

            if (searchInput) {
                searchInput.value = "";
            }

            if (statusFilter) {
                statusFilter.value = "all";
            }

            applyFilters();

            if (searchInput) {
                searchInput.focus();
            }

        });

    }


    // =====================================
    // APPOINTMENT DETAILS MODAL
    // =====================================

    const modal = document.getElementById("wa-appt-modal");

    const modalClose = document.getElementById("wa-modal-close");

    const modalCloseBottom = document.getElementById(
        "wa-modal-close-bottom"
    );

    const modalStatus = document.getElementById("wa-modal-status");

    const recordLink = document.getElementById(
        "wa-modal-record-link"
    );


    let previouslyFocusedElement = null;


    function setText(elementId, value) {

        const element = document.getElementById(elementId);

        if (element) {

            element.textContent =
                value !== undefined && value !== ""
                    ? value
                    : "Not provided";

        }

    }


    function getStatusClass(status) {

        switch (status) {

            case "Pending":
                return "wa-status-pending";

            case "Approved":
                return "wa-status-approved";

            case "Rejected":
                return "wa-status-rejected";

            case "Completed":
                return "wa-status-completed";

            default:
                return "wa-status-default";

        }

    }


    // =====================================
    // OPEN APPOINTMENT MODAL
    // =====================================

    function openAppointmentModal(row) {

        if (!modal || !row) return;

        previouslyFocusedElement = document.activeElement;

        const status = row.dataset.status || "Unknown";


        // Appointment information
        setText("wa-modal-id", row.dataset.id);
        setText("wa-modal-date", row.dataset.date);


        // Child information
        setText("wa-modal-child", row.dataset.child);
        setText("wa-modal-dob", row.dataset.dob);


        // Parent information
        setText("wa-modal-parent", row.dataset.parent);
        setText("wa-modal-email", row.dataset.email);
        setText("wa-modal-phone", row.dataset.phone);


        // Vaccine information
        setText("wa-modal-vaccine", row.dataset.vaccine);
        setText("wa-modal-dose", row.dataset.dose);
        setText("wa-modal-age", row.dataset.recommendedAge);
        setText("wa-modal-interval", row.dataset.interval);


        // Status badge
        if (modalStatus) {

            modalStatus.textContent = status;

            modalStatus.className =
                "wa-status-badge " + getStatusClass(status);

        }


        // Record vaccination link
        if (recordLink) {

            if (status === "Approved" && row.dataset.dbId) {

                recordLink.href =
                    "vaccination.php?appointment_id=" +
                    encodeURIComponent(row.dataset.dbId);

                recordLink.hidden = false;

            } else {

                recordLink.hidden = true;

                recordLink.removeAttribute("href");

            }

        }


        modal.hidden = false;

        document.body.style.overflow = "hidden";


        if (modalClose) {
            modalClose.focus();
        }

    }


    // =====================================
    // CLOSE APPOINTMENT MODAL
    // =====================================

    function closeAppointmentModal() {

        if (!modal || modal.hidden) return;

        modal.hidden = true;

        document.body.style.overflow = "";

        if (
            previouslyFocusedElement &&
            document.contains(previouslyFocusedElement)
        ) {

            previouslyFocusedElement.focus();

        }

        previouslyFocusedElement = null;

    }


    // =====================================
    // VIEW DETAILS BUTTONS
    // =====================================

    if (tbody) {

        tbody.addEventListener("click", function (event) {

            const viewButton = event.target.closest(
                ".wa-view-button"
            );

            if (!viewButton) return;

            const row = viewButton.closest(
                ".wa-appointment-row"
            );

            if (row) {
                openAppointmentModal(row);
            }

        });

    }


    // =====================================
    // MODAL CLOSE BUTTONS
    // =====================================

    if (modalClose) {

        modalClose.addEventListener(
            "click",
            closeAppointmentModal
        );

    }


    if (modalCloseBottom) {

        modalCloseBottom.addEventListener(
            "click",
            closeAppointmentModal
        );

    }


    // =====================================
    // MODAL BACKDROP
    // =====================================

    if (modal) {

        const modalBackdrop = modal.querySelector(
            "[data-close-modal]"
        );

        if (modalBackdrop) {

            modalBackdrop.addEventListener(
                "click",
                closeAppointmentModal
            );

        }

    }


    // =====================================
    // ESCAPE KEY
    // =====================================

    document.addEventListener("keydown", function (event) {

        if (event.key !== "Escape") return;

        if (modal && !modal.hidden) {

            closeAppointmentModal();

        } else {

            closeSidebar();

        }

    });


    // =====================================
    // INITIAL FILTERING
    // =====================================

    applyFilters();

});
