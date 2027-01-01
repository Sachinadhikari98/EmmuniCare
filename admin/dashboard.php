
<?php
session_start();

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once "../config/database.php";

$adminName = $_SESSION['admin_name'] ?? "Administrator";

// Dashboard statistics
$dosesResult = $conn->query(
    "SELECT COUNT(*) AS total FROM vaccination_records"
);

$vaccinesResult = $conn->query(
    "SELECT COUNT(*) AS total FROM vaccines"
);

$wardsResult = $conn->query(
    "SELECT COUNT(*) AS total FROM wards WHERE status = 'Approved'"
);

$appointmentsResult = $conn->query(
    "SELECT COUNT(*) AS total
     FROM appointments
     WHERE appointment_date = CURDATE()"
);

$totalDoses = $dosesResult
    ? (int)$dosesResult->fetch_assoc()['total']
    : 0;

$totalVaccines = $vaccinesResult
    ? (int)$vaccinesResult->fetch_assoc()['total']
    : 0;

$totalWards = $wardsResult
    ? (int)$wardsResult->fetch_assoc()['total']
    : 0;

$totalAppointments = $appointmentsResult
    ? (int)$appointmentsResult->fetch_assoc()['total']
    : 0;

// Latest vaccine information
$vaccineQuery = $conn->query(
    "SELECT name, recommended_age, dose_number
     FROM vaccines
     ORDER BY id DESC
     LIMIT 10"
);

// Approved wards
$wardQuery = $conn->query(
    "SELECT
        w.id,
        w.name,
        w.address,
        COUNT(a.id) AS today_appointments
     FROM wards w
     LEFT JOIN appointments a
        ON w.id = a.ward_id
        AND a.appointment_date = CURDATE()
     WHERE w.status = 'Approved'
     GROUP BY w.id, w.name, w.address
     ORDER BY w.id DESC
     LIMIT 10"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard — ImmuniCare</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&family=Instrument+Sans:wght@400;500;600;700&family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">

    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="stitch-dashboard-body">

<div class="stitch-dashboard">

    <!-- SIDEBAR -->
    <aside class="stitch-sidebar">

        <div class="stitch-sidebar-top">

            <!-- BRAND -->
            <div class="stitch-brand">

                <a href="../index.php" class="stitch-brand-link">

                    <span class="stitch-brand-icon">
                        <span class="material-symbols-outlined">health_and_safety</span>
                    </span>

                    <span class="stitch-brand-text">
                        <strong>ImmuniCare</strong>
                        <small>System Admin</small>
                    </span>

                </a>

            </div>


            <!-- NAVIGATION -->
            <nav class="stitch-navigation">

                <a href="dashboard.php" class="stitch-nav-link active">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Overview</span>
                </a>

                <a href="vaccines.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">vaccines</span>
                    <span>Vaccine Management</span>
                </a>

                <a href="wards.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">group</span>
                    <span>Ward Management</span>
                </a>

                <a href="appointments.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">calendar_month</span>
                    <span>Appointments</span>
                </a>

                <a href="reports.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">bar_chart</span>
                    <span>Reports</span>
                </a>

            </nav>

        </div>


        <!-- ADMIN PROFILE AND LOGOUT -->
        <div class="stitch-sidebar-bottom">

            <div class="stitch-admin-profile">

                <span class="material-symbols-outlined">person</span>

                <div>
                    <strong>
                        <?php echo htmlspecialchars($adminName); ?>
                    </strong>

                    <small>System Administrator</small>
                </div>

            </div>

            <a href="logout.php" class="stitch-nav-link stitch-logout">
                <span class="material-symbols-outlined">logout</span>
                <span>Sign Out</span>
            </a>

        </div>

    </aside>


    <!-- MAIN WORKSPACE -->
    <div class="stitch-workspace">


        <!-- HEADER -->
        <header class="stitch-header">

            <div>
                <h1>Admin Dashboard</h1>

                <p>
                    Ward Vaccination Portal ·
                    <?php echo date("M d, Y"); ?>
                </p>
            </div>

            <a href="vaccines.php" class="stitch-add-button">
                <span class="material-symbols-outlined">add</span>
                Add Vaccine
            </a>

        </header>


        <!-- DASHBOARD CONTENT -->
        <main class="stitch-main">


            <!-- STATISTICS CARDS -->
            <section class="stitch-statistics">


                <!-- DOSES ADMINISTERED -->
                <article class="stitch-stat-card">

                    <div class="stitch-stat-heading">
                        <span>Doses Administered</span>

                        <span class="material-symbols-outlined">
                            vaccines
                        </span>
                    </div>

                    <p class="stitch-stat-number">
                        <?php echo number_format($totalDoses); ?>
                    </p>

                    <p class="stitch-stat-description">
                        Recorded vaccinations
                    </p>

                </article>


                <!-- TOTAL VACCINES -->
                <article class="stitch-stat-card">

                    <div class="stitch-stat-heading">
                        <span>Vaccine Types</span>

                        <span class="material-symbols-outlined">
                            inventory_2
                        </span>
                    </div>

                    <p class="stitch-stat-number">
                        <?php echo number_format($totalVaccines); ?>
                    </p>

                    <p class="stitch-stat-description">
                        Registered vaccine types
                    </p>

                </article>


                <!-- ACTIVE WARDS -->
                <article class="stitch-stat-card">

                    <div class="stitch-stat-heading">
                        <span>Active Wards</span>

                        <span class="material-symbols-outlined">
                            group
                        </span>
                    </div>

                    <p class="stitch-stat-number">
                        <?php echo number_format($totalWards); ?>
                    </p>

                    <p class="stitch-stat-description">
                        Approved ward accounts
                    </p>

                </article>


                <!-- SCHEDULED VISITS -->
                <article class="stitch-stat-card">

                    <div class="stitch-stat-heading">
                        <span>Scheduled Visits</span>

                        <span class="material-symbols-outlined">
                            calendar_month
                        </span>
                    </div>

                    <p class="stitch-stat-number">
                        <?php echo number_format($totalAppointments); ?>
                    </p>

                    <p class="stitch-stat-description">
                        Appointments scheduled today
                    </p>

                </article>

            </section>



            <!-- MAIN TWO-COLUMN SECTION -->
            <div class="stitch-dashboard-grid">


                <!-- VACCINE MANAGEMENT -->
                <section class="stitch-panel stitch-vaccine-panel" id="inventory">

                    <div class="stitch-panel-heading">

                        <div>
                            <h2>Ward Vaccine Management</h2>

                            <p>
                                Registered vaccines and recommended doses
                            </p>
                        </div>

                        <a href="vaccines.php">View all</a>

                    </div>


                    <div class="stitch-table-wrapper">

                        <table class="stitch-table">

                            <thead>
                                <tr>
                                    <th>Vaccine</th>
                                    <th>Recommended Age</th>
                                    <th>Dose Number</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($vaccineQuery && $vaccineQuery->num_rows > 0): ?>

                                    <?php while ($vaccine = $vaccineQuery->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?php echo htmlspecialchars($vaccine['name']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($vaccine['recommended_age'] ?? 'Not specified'); ?>
                                            </td>

                                            <td>
                                                <?php echo (int)$vaccine['dose_number']; ?>
                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="3" class="stitch-empty-message">
                                            No vaccines have been added yet.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>



                <!-- ACTIVE WARDS -->
                <section class="stitch-panel stitch-ward-panel" id="wards">

                    <div class="stitch-panel-heading stitch-ward-heading">

                        <div>
                            <h2>Active Healthcare Wards</h2>

                            <p>
                                Approved ward accounts and today's appointments
                            </p>
                        </div>

                    </div>


                    <div class="stitch-ward-list">

                        <?php if ($wardQuery && $wardQuery->num_rows > 0): ?>

                            <?php while ($ward = $wardQuery->fetch_assoc()): ?>

                                <div class="stitch-ward-item">

                                    <div class="stitch-ward-information">

                                        <span class="stitch-ward-icon">
                                            <span class="material-symbols-outlined">
                                                local_hospital
                                            </span>
                                        </span>

                                        <div>
                                            <strong>
                                                <?php echo htmlspecialchars($ward['name']); ?>
                                            </strong>

                                            <small>
                                                <?php echo htmlspecialchars($ward['address'] ?: 'Address not provided'); ?>
                                            </small>
                                        </div>

                                    </div>

                                    <span class="stitch-ward-doses">
                                        <?php echo (int)$ward['today_appointments']; ?>
                                        appointments
                                    </span>

                                </div>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <div class="stitch-empty-wards">
                                No approved wards have been registered yet.
                            </div>

                        <?php endif; ?>

                    </div>


                    <a href="wards.php" class="stitch-manage-wards">
                        Manage Wards

                        <span class="material-symbols-outlined">
                            arrow_forward
                        </span>
                    </a>

                </section>


            </div>

        </main>


        <!-- FOOTER -->
        <footer class="stitch-footer">

            <p>
                © <?php echo date("Y"); ?> ImmuniCare
            </p>

            <p>
                Child Vaccination Management System
            </p>

        </footer>


    </div>

</div>

</body>
</html>
