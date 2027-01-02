
document.addEventListener("DOMContentLoaded", function () {

    const sidebar = document.getElementById("admin-shared-sidebar");
    const backdrop = document.getElementById("admin-shared-backdrop");

    const openButton = document.getElementById("admin-shared-open");
    const closeButton = document.getElementById("admin-shared-close");

    if (!sidebar || !backdrop) return;

    function openSidebar() {
        sidebar.classList.add("is-open");
        backdrop.hidden = false;
        document.body.classList.add("sidebar-open");

        if (openButton) {
            openButton.setAttribute("aria-expanded", "true");
        }
    }

    function closeSidebar() {
        sidebar.classList.remove("is-open");
        backdrop.hidden = true;
        document.body.classList.remove("sidebar-open");

        if (openButton) {
            openButton.setAttribute("aria-expanded", "false");
        }
    }

    if (openButton) {
        openButton.addEventListener("click", openSidebar);
    }

    if (closeButton) {
        closeButton.addEventListener("click", closeSidebar);
    }

    backdrop.addEventListener("click", closeSidebar);

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeSidebar();
        }
    });

    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) {
            closeSidebar();
        }
    });

});
