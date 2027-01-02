
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // ELEMENTS
    // =====================================

    const form = document.getElementById("ward-login-form");

    const emailInput = document.getElementById("ward-email");
    const passwordInput = document.getElementById("ward-password");

    const emailError = document.getElementById("err-ward-email");
    const passwordError = document.getElementById("err-ward-password");

    const errorBanner = document.getElementById("login-error-banner");
    const errorText = document.getElementById("login-error-text");

    const toggleButton = document.getElementById("toggle-password");
    const toggleIcon = document.getElementById("toggle-password-icon");


    if (!form || !emailInput || !passwordInput) {
        return;
    }


    // =====================================
    // SHOW / HIDE PASSWORD
    // =====================================

    if (toggleButton && toggleIcon) {

        toggleButton.addEventListener("click", function () {

            const passwordVisible = passwordInput.type === "password";

            passwordInput.type = passwordVisible ? "text" : "password";

            toggleIcon.textContent = passwordVisible
                ? "visibility_off"
                : "visibility";

            toggleButton.setAttribute(
                "aria-label",
                passwordVisible ? "Hide password" : "Show password"
            );

            toggleButton.setAttribute(
                "aria-pressed",
                passwordVisible ? "true" : "false"
            );

        });

    }


    // =====================================
    // FIELD ERROR HANDLING
    // =====================================

    function setFieldError(input, errorElement, message) {

        if (!input || !errorElement) return;

        if (message) {

            errorElement.textContent = message;
            errorElement.hidden = false;

            input.classList.add("wl-invalid");
            input.setAttribute("aria-invalid", "true");

        } else {

            errorElement.textContent = "";
            errorElement.hidden = true;

            input.classList.remove("wl-invalid");
            input.removeAttribute("aria-invalid");

        }

    }


    // =====================================
    // GENERAL ERROR BANNER
    // =====================================

    function clearErrorBanner() {

        if (errorBanner) {
            errorBanner.hidden = true;
        }

        if (errorText) {
            errorText.textContent = "";
        }

    }


    // =====================================
    // CLEAR ERRORS WHEN EDITING
    // =====================================

    emailInput.addEventListener("input", function () {

        setFieldError(emailInput, emailError, "");
        clearErrorBanner();

    });


    passwordInput.addEventListener("input", function () {

        setFieldError(passwordInput, passwordError, "");
        clearErrorBanner();

    });


    // =====================================
    // EMAIL VALIDATION
    // =====================================

    function validateEmail(email) {

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        return emailPattern.test(email);

    }


    // =====================================
    // LOGIN FORM VALIDATION
    // =====================================

    form.addEventListener("submit", function (event) {

        const email = emailInput.value.trim();
        const password = passwordInput.value;

        let invalid = false;

        // Clear previous errors
        setFieldError(emailInput, emailError, "");
        setFieldError(passwordInput, passwordError, "");

        clearErrorBanner();


        // Validate email
        if (email === "") {

            setFieldError(
                emailInput,
                emailError,
                "Official email address is required."
            );

            invalid = true;

        } else if (!validateEmail(email)) {

            setFieldError(
                emailInput,
                emailError,
                "Please enter a valid email address."
            );

            invalid = true;

        }


        // Validate password
        if (password === "") {

            setFieldError(
                passwordInput,
                passwordError,
                "Password is required."
            );

            invalid = true;

        }


        // Stop invalid submission
        if (invalid) {

            event.preventDefault();

            if (errorText && errorBanner) {

                errorText.textContent =
                    "Please correct the highlighted fields.";

                errorBanner.hidden = false;

            }

            // Focus first invalid field
            if (email === "" || !validateEmail(email)) {

                emailInput.focus();

            } else {

                passwordInput.focus();

            }

            return;

        }


        // Valid form:
        // Allow PHP to process the login.
        clearErrorBanner();

    });

});
