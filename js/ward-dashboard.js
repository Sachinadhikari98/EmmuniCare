
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // ELEMENTS
    // =====================================

    const sidebar = document.getElementById("ward-sidebar");
    const backdrop = document.getElementById("sidebar-backdrop");

    const openButton = document.getElementById("open-sidebar-btn");
    const closeButton = document.getElementById("close-sidebar-btn");


    if (!sidebar || !backdrop) {
        return;
    }


    // =====================================
    // OPEN SIDEBAR
    // =====================================

    function openSidebar() {

        if (window.innerWidth > 1024) {
            return;
        }

        sidebar.classList.add("is-open");
        backdrop.hidden = false;

        document.body.classList.add("sidebar-open");

        if (openButton) {
            openButton.setAttribute("aria-expanded", "true");
        }

    }


    // =====================================
    // CLOSE SIDEBAR
    // =====================================

    function closeSidebar() {

        sidebar.classList.remove("is-open");
        backdrop.hidden = true;

        document.body.classList.remove("sidebar-open");

        if (openButton) {
            openButton.setAttribute("aria-expanded", "false");
        }

    }


    // =====================================
    // OPEN BUTTON
    // =====================================

    if (openButton) {

        openButton.setAttribute("aria-expanded", "false");

        openButton.addEventListener("click", function () {

            openSidebar();

        });

    }


    // =====================================
    // CLOSE BUTTON
    // =====================================

    if (closeButton) {

        closeButton.addEventListener("click", function () {

            closeSidebar();

        });

    }


    // =====================================
    // BACKDROP CLICK
    // =====================================

    backdrop.addEventListener("click", function () {

        closeSidebar();

    });


    // =====================================
    // ESCAPE KEY
    // =====================================

    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {

            closeSidebar();

        }

    });


    // =====================================
    // CLOSE AFTER NAVIGATION
    // =====================================

    const sidebarLinks = sidebar.querySelectorAll("a");

    sidebarLinks.forEach(function (link) {

        link.addEventListener("click", function () {

            if (window.innerWidth <= 1024) {

                closeSidebar();

            }

        });

    });


    // =====================================
    // WINDOW RESIZE
    // =====================================

    window.addEventListener("resize", function () {

        if (window.innerWidth > 1024) {

            closeSidebar();

        }

    });


});
