
<?php

session_start();

require_once "../config/database.php";


// =====================================
// INITIAL VALUES
// =====================================

$errors = [];

$wardName = "";
$email = "";
$phone = "";
$address = "";


// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION['ward_register_token'])) {

    $_SESSION['ward_register_token'] = bin2hex(random_bytes(32));

}


// =====================================
// FORM SUBMISSION
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate CSRF token.
    $submittedToken = $_POST['csrf_token'] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals(
            $_SESSION['ward_register_token'],
            $submittedToken
        )
    ) {

        $errors[] = "Invalid form submission. Please refresh and try again.";

    } else {

        // =====================================
        // COLLECT FORM DATA SAFELY
        // =====================================

        $wardName = is_string($_POST['ward_name'] ?? null)
            ? trim($_POST['ward_name'])
            : "";

        $email = is_string($_POST['email'] ?? null)
            ? trim($_POST['email'])
            : "";

        $phone = is_string($_POST['phone'] ?? null)
            ? trim($_POST['phone'])
            : "";

        $address = is_string($_POST['address'] ?? null)
            ? trim($_POST['address'])
            : "";

        $password = is_string($_POST['password'] ?? null)
            ? $_POST['password']
            : "";

        $confirmPassword = is_string($_POST['confirm_password'] ?? null)
            ? $_POST['confirm_password']
            : "";


        // =====================================
        // WARD NAME VALIDATION
        // =====================================

        if ($wardName === "") {

            $errors[] = "Please enter the ward name.";

        } elseif (strlen($wardName) > 150) {

            $errors[] = "Ward name cannot exceed 150 characters.";

        }


        // =====================================
        // EMAIL VALIDATION
        // =====================================

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $errors[] = "Please enter a valid email address.";

        } elseif (strlen($email) > 255) {

            $errors[] = "Email address is too long.";

        }


        // =====================================
        // PHONE VALIDATION
        // =====================================

        $phoneDigits = preg_replace('/\D/', '', $phone);

        if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {

            $errors[] = "Please enter a valid phone number.";

        }


        // =====================================
        // ADDRESS VALIDATION
        // =====================================

        if ($address === "") {

            $errors[] = "Please enter the complete address.";

        } elseif (strlen($address) > 500) {

            $errors[] = "Address cannot exceed 500 characters.";

        }


        // =====================================
        // PASSWORD VALIDATION
        // =====================================

        if (
            strlen($password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {

            $errors[] = "Password must contain at least 8 characters, one uppercase letter, one lowercase letter and one number.";

        }


        // =====================================
        // CONFIRM PASSWORD
        // =====================================

        if ($password !== $confirmPassword) {

            $errors[] = "Passwords do not match.";

        }


        // =====================================
        // CHECK DUPLICATE EMAIL
        // =====================================

        if (empty($errors)) {

            $checkEmail = $conn->prepare(
                "SELECT id FROM wards WHERE email = ? LIMIT 1"
            );

            if (!$checkEmail) {

                $errors[] = "Unable to verify the email address. Please try again.";

            } else {

                $checkEmail->bind_param("s", $email);

                if ($checkEmail->execute()) {

                    $result = $checkEmail->get_result();

                    if ($result && $result->num_rows > 0) {

                        $errors[] = "This email address is already registered.";

                    }

                } else {

                    $errors[] = "Unable to verify the email address. Please try again.";

                }

                $checkEmail->close();

            }

        }


        // =====================================
        // REGISTER WARD
        // =====================================

        if (empty($errors)) {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {

                $errors[] = "Unable to secure your password. Please try again.";

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO wards
                    (name, email, password, phone, address, status)
                    VALUES (?, ?, ?, ?, ?, 'Pending')"
                );

                if (!$stmt) {

                    $errors[] = "Registration failed. Please try again.";

                } else {

                    $stmt->bind_param(
                        "sssss",
                        $wardName,
                        $email,
                        $hashedPassword,
                        $phone,
                        $address
                    );


                    if ($stmt->execute()) {

                        $stmt->close();

                        // Prevent reuse of the registration token.
                        unset($_SESSION['ward_register_token']);

                        // Redirect after successful registration.
                        header("Location: register.php?success=1");
                        exit();

                    } else {

                        // Handle duplicate email database constraint.
                        if ($stmt->errno === 1062) {

                            $errors[] = "This email address is already registered.";

                        } else {

                            $errors[] = "Registration failed. Please try again.";

                        }

                        $stmt->close();

                    }

                }

            }

        }

    }

}


// =====================================
// ESCAPE OUTPUT
// =====================================

function escapeOutput($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register Your Ward — ImmuniCare</title>


    <!-- Main CSS -->
    <link rel="stylesheet" href="../css/style.css">


    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">


    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1" rel="stylesheet">

</head>


<body class="ward-register-body">


<header class="wr-header">

    <div class="wr-header-inner">


        <a href="../index.php" class="wr-brand">

            <span class="wr-brand-icon">

                <span class="material-symbols-outlined">
                    health_and_safety
                </span>

            </span>


            <span class="wr-brand-text">

                <strong>ImmuniCare</strong>

                <small>Ward Vaccination Portal</small>

            </span>

        </a>


        <a href="../index.php" class="wr-back-link">

            <span class="material-symbols-outlined">
                arrow_back
            </span>

            Back to ImmuniCare homepage

        </a>


    </div>

</header>



<main class="wr-main">


    <section class="wr-card">


        <!-- Heading -->
        <div class="wr-heading">


            <div class="wr-network-badge">

                <span class="material-symbols-outlined">
                    health_and_safety
                </span>

                ImmuniCare Ward Network

            </div>


            <h1>Register Your Ward</h1>

            <p>Join the ImmuniCare vaccination network</p>


        </div>



        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>

            <div class="wr-alert wr-error" role="alert">


                <span class="material-symbols-outlined">
                    error
                </span>


                <div>

                    <strong>Please fix the following errors</strong>


                    <ul>

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= escapeOutput($error) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>


            </div>

        <?php endif; ?>



        <!-- Success Message -->
        <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>


            <div class="wr-alert wr-success" role="status">


                <span class="material-symbols-outlined">
                    check_circle
                </span>


                <div>

                    <strong>Registration submitted successfully!</strong>


                    <p>

                        Your ward application has been received and is
                        pending system administrator approval.

                    </p>

                </div>


            </div>

        <?php endif; ?>



        <!-- Registration Form -->
        <form
            id="ward-register-form"
            method="POST"
            action="register.php"
            novalidate
        >


            <!-- CSRF Token -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeOutput($_SESSION['ward_register_token']) ?>"
            >



            <!-- Ward Name -->
            <div class="wr-field">


                <label for="ward-name">
                    Ward / Health Facility Name
                </label>


                <input
                    type="text"
                    id="ward-name"
                    name="ward_name"
                    value="<?= escapeOutput($wardName) ?>"
                    placeholder="e.g., North Pediatric Ward"
                    maxlength="150"
                    required
                >


                <small
                    class="wr-field-error"
                    id="err-ward-name"
                ></small>


            </div>



            <!-- Email and Phone -->
            <div class="wr-grid">


                <div class="wr-field">


                    <label for="ward-email">
                        Official Email Address
                    </label>


                    <input
                        type="email"
                        id="ward-email"
                        name="email"
                        value="<?= escapeOutput($email) ?>"
                        placeholder="ward@healthcenter.org"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >


                    <small
                        class="wr-field-error"
                        id="err-ward-email"
                    ></small>


                </div>



                <div class="wr-field">


                    <label for="ward-phone">
                        Phone Number
                    </label>


                    <input
                        type="tel"
                        id="ward-phone"
                        name="phone"
                        value="<?= escapeOutput($phone) ?>"
                        placeholder="98XXXXXXXX"
                        autocomplete="tel"
                        required
                    >


                    <small
                        class="wr-field-error"
                        id="err-ward-phone"
                    ></small>


                </div>


            </div>



            <!-- Address -->
            <div class="wr-field">


                <label for="ward-address">
                    Complete Address
                </label>


                <textarea
                    id="ward-address"
                    name="address"
                    rows="2"
                    maxlength="500"
                    placeholder="Building, street address, city and postal code"
                    required
                ><?= escapeOutput($address) ?></textarea>


                <small
                    class="wr-field-error"
                    id="err-ward-address"
                ></small>


            </div>



            <!-- Password and Confirm Password -->
            <div class="wr-grid">


                <!-- Password -->
                <div class="wr-field">


                    <label for="ward-password">
                        Password
                    </label>


                    <div class="wr-password-wrapper">


                        <input
                            type="password"
                            id="ward-password"
                            name="password"
                            placeholder="Create password"
                            autocomplete="new-password"
                            required
                        >


                        <button
                            type="button"
                            class="wr-toggle-password"
                            data-target="ward-password"
                            aria-label="Show password"
                        >

                            <span class="material-symbols-outlined">
                                visibility
                            </span>

                        </button>


                    </div>


                    <small
                        class="wr-field-error"
                        id="err-ward-password"
                    ></small>


                </div>



                <!-- Confirm Password -->
                <div class="wr-field">


                    <label for="ward-confirm-password">
                        Confirm Password
                    </label>


                    <div class="wr-password-wrapper">


                        <input
                            type="password"
                            id="ward-confirm-password"
                            name="confirm_password"
                            placeholder="Re-enter password"
                            autocomplete="new-password"
                            required
                        >


                        <button
                            type="button"
                            class="wr-toggle-password"
                            data-target="ward-confirm-password"
                            aria-label="Show password"
                        >

                            <span class="material-symbols-outlined">
                                visibility
                            </span>

                        </button>


                    </div>


                    <small
                        class="wr-field-error"
                        id="err-ward-confirm"
                    ></small>


                </div>


            </div>



            <!-- Password Information -->
            <div class="wr-password-info">


                <span class="material-symbols-outlined">
                    info
                </span>


                <p>

                    Password must be at least 8 characters and include an
                    uppercase letter, a lowercase letter, and a number.

                </p>


            </div>



            <!-- Submit Button -->
            <button
                type="submit"
                class="wr-submit-btn"
            >

                Submit Registration


                <span class="material-symbols-outlined">
                    arrow_forward
                </span>


            </button>


        </form>



        <!-- Footer Links -->
        <div class="wr-card-footer">


            <p>

                Already registered?

                <a href="login.php">
                    Login here.
                </a>

            </p>



            <p class="wr-security-note">


                <span class="material-symbols-outlined">
                    lock
                </span>


                Privacy &amp; Security: Facility credentials are securely stored
                and verified prior to activation.


            </p>


        </div>


    </section>


</main>



<!-- Footer -->
<footer class="wr-footer">


    <p>© 2027 ImmuniCare</p>

    <p>Child Vaccination Management System</p>


</footer>



<!-- External JavaScript -->
<script src="../js/ward-register.js"></script>


</body>

</html>
