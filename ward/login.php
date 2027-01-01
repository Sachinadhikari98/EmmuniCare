
<?php
session_start();

require_once "../config/database.php";

// If a ward is already logged in, open its dashboard.
if (isset($_SESSION['ward_id'])) {
    header("Location: dashboard.php");
    exit;
}

$loginError = "";
$email = "";

// Generate CSRF token.
if (empty($_SESSION['ward_login_csrf'])) {
    $_SESSION['ward_login_csrf'] = bin2hex(random_bytes(32));
}

// Handle login submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";
    $csrfToken = $_POST['csrf_token'] ?? "";

    // Verify CSRF token.
    if (
        empty($csrfToken) ||
        !hash_equals($_SESSION['ward_login_csrf'], $csrfToken)
    ) {
        $loginError = "Invalid form submission. Please refresh the page and try again.";
    }

    // Validate email.
    elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginError = "Please enter a valid official email address.";
    }

    // Validate password.
    elseif ($password === "") {
        $loginError = "Please enter your password.";
    }

    else {

        // Find ward account using a prepared statement.
        $stmt = $conn->prepare(
            "SELECT id, name, email, password, status
             FROM wards
             WHERE email = ?
             LIMIT 1"
        );

        if (!$stmt) {
            $loginError = "Something went wrong. Please try again.";
        } else {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {

                $ward = $result->fetch_assoc();

                // Verify password.
                if (password_verify($password, $ward['password'])) {

                    // Only approved wards can log in.
                    if ($ward['status'] === "Approved") {

                        // Prevent session fixation.
                        session_regenerate_id(true);

                        $_SESSION['ward_id'] = $ward['id'];
                        $_SESSION['ward_name'] = $ward['name'];
                        $_SESSION['ward_email'] = $ward['email'];

                        // Generate a fresh CSRF token after login.
                        $_SESSION['ward_login_csrf'] = bin2hex(random_bytes(32));

                        $stmt->close();

                        header("Location: dashboard.php");
                        exit;
                    }

                    elseif ($ward['status'] === "Pending") {
                        $loginError = "Your ward registration is still pending approval. Please wait for administrator approval.";
                    }

                    elseif ($ward['status'] === "Rejected") {
                        $loginError = "Your ward registration has been rejected. Please contact the administrator.";
                    }

                    else {
                        $loginError = "Your ward account is not authorized to log in.";
                    }

                } else {
                    $loginError = "Invalid email address or password.";
                }

            } else {
                $loginError = "Invalid email address or password.";
            }

            $stmt->close();
        }
    }
}

function wardEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ward Login — ImmuniCare</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <!-- Main CSS -->
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="ward-login-page">

    <div class="wl-page">

        <!-- Header -->
        <header class="wl-header">

            <div class="wl-header-inner">

                <a href="../index.php" class="wl-brand">

                    <span class="wl-brand-icon">
                        <span class="material-symbols-outlined">health_and_safety</span>
                    </span>

                    <span class="wl-brand-text">
                        <span class="wl-brand-name">ImmuniCare</span>
                        <span class="wl-brand-subtitle">WARD NETWORK PORTAL</span>
                    </span>

                </a>

                <nav class="wl-navigation">
                    <a href="../index.php" class="wl-home-link">
                        <span class="material-symbols-outlined">home</span>
                        <span>Home</span>
                    </a>
                </nav>

            </div>

        </header>


        <!-- Login Main Section -->
        <main class="wl-main">

            <section class="wl-card">

                <!-- Card Heading -->
                <div class="wl-heading">

                    <div class="wl-access-badge">
                        <span class="material-symbols-outlined">medical_services</span>
                        <span>Ward Staff Access</span>
                    </div>

                    <h1>Welcome Back</h1>

                    <p>
                        Sign in to access your ward's vaccination
                        management portal.
                    </p>

                </div>


                <!-- PHP Login Error -->
                <div
                    id="login-error-banner"
                    class="wl-error-banner"
                    role="alert"
                    aria-live="polite"
                    <?php echo empty($loginError) ? 'hidden' : ''; ?>
                >

                    <span class="material-symbols-outlined">error</span>

                    <p id="login-error-text">
                        <?php echo wardEscape($loginError); ?>
                    </p>

                </div>


                <!-- Login Form -->
                <form
                    id="ward-login-form"
                    action="login.php"
                    method="POST"
                    novalidate
                >

                    <!-- CSRF Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo wardEscape($_SESSION['ward_login_csrf']); ?>"
                    >


                    <!-- Email -->
                    <div class="wl-form-group">

                        <label for="ward-email">
                            Official Email Address
                        </label>

                        <div class="wl-input-wrapper">

                            <span class="material-symbols-outlined wl-input-icon">
                                mail
                            </span>

                            <input
                                type="email"
                                id="ward-email"
                                name="email"
                                autocomplete="email"
                                placeholder="Enter your registered email address"
                                value="<?php echo wardEscape($email); ?>"
                                required
                                aria-describedby="err-ward-email"
                            >

                        </div>

                        <p id="err-ward-email" class="wl-field-error" hidden></p>

                    </div>


                    <!-- Password -->
                    <div class="wl-form-group">

                        <div class="wl-password-label">

                            <label for="ward-password">
                                Password
                            </label>

                            <span class="wl-forgot-text">
                                Forgot password? Contact your administrator.
                            </span>

                        </div>

                        <div class="wl-input-wrapper">

                            <span class="material-symbols-outlined wl-input-icon">
                                lock
                            </span>

                            <input
                                type="password"
                                id="ward-password"
                                name="password"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                required
                                aria-describedby="err-ward-password"
                            >

                            <button
                                type="button"
                                id="toggle-password"
                                class="wl-password-toggle"
                                aria-label="Show password"
                                aria-pressed="false"
                            >

                                <span
                                    id="toggle-password-icon"
                                    class="material-symbols-outlined"
                                >
                                    visibility
                                </span>

                            </button>

                        </div>

                        <p id="err-ward-password" class="wl-field-error" hidden></p>

                    </div>


                    <!-- Remember Me -->
                    <div class="wl-remember">

                        <input
                            type="checkbox"
                            id="remember-me"
                        >

                        <label for="remember-me">
                            Remember Me
                        </label>

                    </div>


                    <!-- Submit Button -->
                    <button type="submit" class="wl-submit-button">

                        <span>Sign In</span>

                        <span class="material-symbols-outlined">
                            arrow_forward
                        </span>

                    </button>

                </form>


                <!-- Registration Links -->
                <div class="wl-registration">

                    <p>
                        Don't have a ward account yet?

                        <a href="register.php">
                            Register Your Ward
                        </a>
                    </p>

                    <a href="../index.php" class="wl-back-link">

                        <span class="material-symbols-outlined">
                            arrow_back
                        </span>

                        <span>Return to ImmuniCare homepage</span>

                    </a>

                </div>

            </section>

        </main>


        <!-- Footer -->
        <footer class="wl-footer">

            <div class="wl-footer-inner">

                <p>
                    © 2027 ImmuniCare. Child Vaccination Management System.
                </p>

                <p class="wl-footer-security">

                    <span class="material-symbols-outlined">
                        verified_user
                    </span>

                    <span>
                        Secure access for authorized ward staff only.
                    </span>

                </p>

            </div>

        </footer>

    </div>

    <!-- External JavaScript -->
    <script src="../js/ward-login.js"></script>

</body>
</html>
