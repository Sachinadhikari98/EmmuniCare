
document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("ward-register-form");

    if (!form) return;

    // Show and hide password
    document.querySelectorAll(".wr-toggle-password").forEach(function (button) {

        button.addEventListener("click", function () {

            const targetId = button.dataset.target;
            const input = document.getElementById(targetId);
            const icon = button.querySelector(".material-symbols-outlined");

            if (input.type === "password") {
                input.type = "text";
                icon.textContent = "visibility_off";
                button.setAttribute("aria-label", "Hide password");
            } else {
                input.type = "password";
                icon.textContent = "visibility";
                button.setAttribute("aria-label", "Show password");
            }

        });

    });

    // Field error function
    function showError(input, errorElement, message) {

        errorElement.textContent = message;
        errorElement.classList.add("show");
        input.classList.add("wr-input-error");

    }

    // Clear field error
    function clearError(input, errorElement) {

        errorElement.textContent = "";
        errorElement.classList.remove("show");
        input.classList.remove("wr-input-error");

    }

    // Form submission validation
    form.addEventListener("submit", function (event) {

        let valid = true;

        const name = document.getElementById("ward-name");
        const email = document.getElementById("ward-email");
        const phone = document.getElementById("ward-phone");
        const address = document.getElementById("ward-address");
        const password = document.getElementById("ward-password");
        const confirmPassword = document.getElementById("ward-confirm-password");

        const fields = [
            {
                input: name,
                error: document.getElementById("err-ward-name"),
                message: "Please enter the ward name."
            },
            {
                input: email,
                error: document.getElementById("err-ward-email"),
                message: "Please enter a valid email address."
            },
            {
                input: phone,
                error: document.getElementById("err-ward-phone"),
                message: "Please enter a valid phone number."
            },
            {
                input: address,
                error: document.getElementById("err-ward-address"),
                message: "Please enter the complete address."
            }
        ];

        fields.forEach(function (field) {

            clearError(field.input, field.error);

            if (!field.input.value.trim()) {
                showError(field.input, field.error, field.message);
                valid = false;
            }

        });

        // Email format
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (email.value.trim() && !emailPattern.test(email.value.trim())) {

            showError(
                email,
                document.getElementById("err-ward-email"),
                "Please enter a valid email address."
            );

            valid = false;

        }

        // Phone validation
        const phoneDigits = phone.value.replace(/\D/g, "");

        if (phone.value.trim() && phoneDigits.length < 7) {

            showError(
                phone,
                document.getElementById("err-ward-phone"),
                "Please enter a valid phone number."
            );

            valid = false;

        }

        // Password validation
        const passwordError = document.getElementById("err-ward-password");

        clearError(password, passwordError);

        const strongPassword =
            password.value.length >= 8 &&
            /[A-Z]/.test(password.value) &&
            /[a-z]/.test(password.value) &&
            /[0-9]/.test(password.value);

        if (!strongPassword) {

            showError(
                password,
                passwordError,
                "Password must contain 8 characters, uppercase, lowercase and a number."
            );

            valid = false;

        }

        // Confirm password
        const confirmError = document.getElementById("err-ward-confirm");

        clearError(confirmPassword, confirmError);

        if (!confirmPassword.value || confirmPassword.value !== password.value) {

            showError(
                confirmPassword,
                confirmError,
                "Passwords do not match."
            );

            valid = false;

        }

        if (!valid) {
            event.preventDefault();

            const firstError = document.querySelector(".wr-input-error");

            if (firstError) {
                firstError.focus();
            }
        }

    });

});
