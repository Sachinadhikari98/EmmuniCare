
<?php
session_start();

require_once "../config/database.php";

// If admin is already logged in, go to dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

// Check if login form was submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    if (empty($email) || empty($password)) {

        $error = "Please enter both email and password.";

    } else {

        // Find admin using email
        $sql = "SELECT id, name, email, password FROM admins WHERE email = ?";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $admin = $result->fetch_assoc();

                // Verify password
                if (password_verify($password, $admin['password'])) {

                    // Create a new session ID
                    session_regenerate_id(true);

                    // Store admin information in session
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_email'] = $admin['email'];

                    // Redirect to admin dashboard
                    header("Location: dashboard.php");
                    exit;

                } else {

                    $error = "Invalid email or password.";

                }

            } else {

                $error = "Invalid email or password.";

            }

            $stmt->close();

        } else {

            $error = "Something went wrong. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — ImmuniCare</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&family=Instrument+Sans:wght@400;600&family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">

    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <!-- External CSS -->
    <link rel="stylesheet" href="../css/style.css">

    <!-- External JavaScript -->
    <script src="../js/admin.js" defer></script>
</head>

<body>

<div class="admin-login-page">

    <!-- Header -->
    <header class="admin-login-header">

        <div class="admin-login-header-inner">

            <a href="../index.php" class="admin-brand">

                <span class="admin-brand-icon">
                    <span class="material-symbols-outlined admin-filled-icon">
                        health_and_safety
                    </span>
                </span>

                <span class="admin-brand-text">
                    <span class="admin-brand-name">ImmuniCare</span>
                    <span class="admin-brand-subtitle">Ward Vaccination Portal</span>
                </span>

            </a>

            <a href="../index.php" class="admin-back-link">
                <span class="material-symbols-outlined">arrow_back</span>
                Back to Home
            </a>

        </div>

    </header>

    <!-- Main Login Section -->
    <main class="admin-login-main">

        <div class="admin-login-container">

            <!-- Login Card -->
            <section class="admin-login-card" aria-labelledby="admin-login-heading">

                <div class="admin-login-intro">

                    <div class="admin-login-label">
                        <span class="material-symbols-outlined">
                            admin_panel_settings
                        </span>

                        <span>System Administration</span>
                    </div>

                    <h1 id="admin-login-heading">Admin Login</h1>

                    <p>
                        Sign in to manage ward vaccine inventory, clinic schedules, and staff accounts.
                    </p>

                </div>

                <!-- Error Message -->
                <?php if (!empty($error)): ?>
                    <div class="admin-error-message" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form action="login.php" method="POST" class="admin-login-form">

                    <!-- Email -->
                    <div class="admin-form-group">

                        <label for="admin-email">
                            Administrator Email
                        </label>

                        <input
                            type="email"
                            id="admin-email"
                            name="email"
                            placeholder="admin@immunicare.org"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <!-- Password -->
                    <div class="admin-form-group">

                        <div class="admin-password-heading">

                            <label for="admin-password">
                                Password
                            </label>

                            <a href="#forgot-password" class="admin-forgot-link">
                                Forgot password?
                            </a>

                        </div>

                        <div class="admin-password-wrapper">

                            <input
                                type="password"
                                id="admin-password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                id="toggle-password"
                                class="admin-password-toggle"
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

                    </div>

                    <!-- Remember Me -->
                    <div class="admin-remember-group">

                        <input
                            type="checkbox"
                            id="remember-me"
                            name="remember"
                            value="1"
                        >

                        <label for="remember-me">
                            Keep me signed in on this workstation
                        </label>

                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="admin-login-button">

                        <span>Sign In to Admin Portal</span>

                        <span class="material-symbols-outlined">
                            arrow_forward
                        </span>

                    </button>

                </form>

            </section>

            <!-- Other Login Portals -->
            <div class="admin-other-portals">

                <span>Not an administrator?</span>

                <a href="../ward/login.php" class="admin-ward-link">
                    Ward Login
                </a>

                <a href="../user/login.php" class="admin-parent-link">
                    Parent Login
                </a>

            </div>

        </div>

    </main>

    <!-- Footer -->
    <footer class="admin-login-footer">

        <div class="admin-footer-inner">

            <p>© 2026 ImmuniCare</p>

            <p>Child Vaccination Management System</p>

        </div>

    </footer>

</div>

</body>
</html>
