
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // PRINT REPORT
    // =====================================

    const printButton = document.getElementById("print-report-btn");

    if (printButton) {
        printButton.addEventListener("click", function () {
            window.print();
        });
    }


    // =====================================
    // DATE FILTER VALIDATION
    // =====================================

    const filterForm = document.getElementById("reports-filter-form");

    const startDate = document.getElementById("filter-start-date");
    const endDate = document.getElementById("filter-end-date");

    if (filterForm && startDate && endDate) {

        filterForm.addEventListener("submit", function (event) {

            startDate.setCustomValidity("");
            endDate.setCustomValidity("");

            if (
                startDate.value &&
                endDate.value &&
                startDate.value > endDate.value
            ) {
                event.preventDefault();

                endDate.setCustomValidity(
                    "End date must be the same as or later than the start date."
                );

                endDate.reportValidity();
            }
        });
    }


    // =====================================
    // CSV EXPORT FILTERS
    // =====================================

    const exportForm = document.getElementById("csv-export-form");

    if (exportForm) {

        exportForm.addEventListener("submit", function () {

            const exportStart = document.getElementById("export-start-date");
            const exportEnd = document.getElementById("export-end-date");
            const exportWard = document.getElementById("export-ward-id");
            const exportVaccine = document.getElementById("export-vaccine-id");

            const currentStart = document.getElementById("filter-start-date");
            const currentEnd = document.getElementById("filter-end-date");
            const currentWard = document.getElementById("filter-ward");
            const currentVaccine = document.getElementById("filter-vaccine");

            if (exportStart && currentStart) {
                exportStart.value = currentStart.value;
            }

            if (exportEnd && currentEnd) {
                exportEnd.value = currentEnd.value;
            }

            if (exportWard && currentWard) {
                exportWard.value = currentWard.value;
            }

            if (exportVaccine && currentVaccine) {
                exportVaccine.value = currentVaccine.value;
            }
        });
    }

});
