
<?php
session_start();

require_once "../config/database.php";

// Protect dashboard: only logged-in wards can access it.
if (!isset($_SESSION['ward_id'])) {
    header("Location: login.php");
    exit;
}

$wardId = (int) $_SESSION['ward_id'];

if ($wardId <= 0) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

$wardName = $_SESSION['ward_name'] ?? "Ward Staff";


// Safely count records belonging to the logged-in ward.
function getWardCount($conn, $sql, $wardId) {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param("i", $wardId);
    $stmt->execute();
    $stmt->bind_result($count);

    $count = 0;

    if ($stmt->fetch()) {
        $count = (int) $count;
    }

    $stmt->close();

    return $count;
}


// Dashboard statistics
$totalAppointments = getWardCount(
    $conn,
    "SELECT COUNT(*) FROM appointments WHERE ward_id = ?",
    $wardId
);

$pendingAppointments = getWardCount(
    $conn,
    "SELECT COUNT(*) FROM appointments
     WHERE ward_id = ? AND status = 'Pending'",
    $wardId
);

$approvedAppointments = getWardCount(
    $conn,
    "SELECT COUNT(*) FROM appointments
     WHERE ward_id = ? AND status = 'Approved'",
    $wardId
);

// Count actual vaccination records saved by this ward.
$completedVaccinations = getWardCount(
    $conn,
    "SELECT COUNT(*) FROM vaccination_records WHERE ward_id = ?",
    $wardId
);


// Fetch the latest appointments assigned to this ward.
$recentAppointments = [];
$dashboardError = "";

$stmt = $conn->prepare(
    "SELECT
        a.id,
        a.appointment_date,
        a.status,
        c.name AS child_name,
        v.name AS vaccine_name
     FROM appointments a
     INNER JOIN children c ON a.child_id = c.id
     INNER JOIN vaccines v ON a.vaccine_id = v.id
     WHERE a.ward_id = ?
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT 8"
);

if ($stmt) {

    $stmt->bind_param("i", $wardId);

    if ($stmt->execute()) {

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $recentAppointments[] = $row;
        }

    } else {
        $dashboardError = "Unable to load recent appointments.";
    }

    $stmt->close();

} else {
    $dashboardError = "Unable to load recent appointments.";
}


// Escape output before displaying it.
function wardDashboardEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}


// Format appointment ID.
function formatAppointmentId($id) {
    return "APT-" . str_pad((string) $id, 5, "0", STR_PAD_LEFT);
}


// Return a safe CSS class for appointment status.
function appointmentStatusClass($status) {

    switch ($status) {

        case "Pending":
            return "wd-status-pending";

        case "Approved":
            return "wd-status-approved";

        case "Rejected":
            return "wd-status-rejected";

        case "Completed":
            return "wd-status-completed";

        default:
            return "wd-status-default";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ward Dashboard — ImmuniCare</title>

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

<body class="ward-dashboard-page">

<div class="wd-layout">

    <!-- Mobile Sidebar Backdrop -->
    <div
        id="sidebar-backdrop"
        class="wd-sidebar-backdrop"
        hidden
    ></div>


    <!-- Sidebar -->
    <aside
        id="ward-sidebar"
        class="wd-sidebar"
        aria-label="Ward sidebar"
    >

        <!-- Sidebar Brand -->
        <div class="wd-sidebar-top">

            <div class="wd-brand-section">

                <a href="../index.php" class="wd-brand">

                    <span class="wd-brand-icon">
                        <span class="material-symbols-outlined">health_and_safety</span>
                    </span>

                    <span class="wd-brand-text">

                        <span class="wd-brand-name">
                            ImmuniCare
                        </span>

                        <span class="wd-brand-subtitle">
                            WARD NETWORK PORTAL
                        </span>

                    </span>

                </a>


                <button
                    type="button"
                    id="close-sidebar-btn"
                    class="wd-close-sidebar"
                    aria-label="Close navigation menu"
                >
                    <span class="material-symbols-outlined">close</span>
                </button>

            </div>


            <!-- Navigation -->
            <nav class="wd-navigation" aria-label="Ward navigation">

                <a
                    href="dashboard.php"
                    class="wd-nav-link active"
                    aria-current="page"
                >
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Ward Dashboard</span>
                </a>


                <a href="appointments.php" class="wd-nav-link">

                    <span class="material-symbols-outlined">calendar_month</span>
                    <span>Appointments</span>

                </a>


                <a href="vaccination.php" class="wd-nav-link">

                    <span class="material-symbols-outlined">vaccines</span>
                    <span>Vaccination Management</span>

                </a>

            </nav>

        </div>


        <!-- Ward Profile and Logout -->
        <div class="wd-sidebar-bottom">

            <div class="wd-ward-profile">

                <span class="wd-profile-name">
                    <?php echo wardDashboardEscape($wardName); ?>
                </span>

                <span class="wd-profile-role">
                    Ward Staff Session
                </span>

            </div>


            <a href="logout.php" class="wd-logout-link">

                <span class="material-symbols-outlined">logout</span>

                <span>Logout</span>

            </a>

        </div>

    </aside>


    <!-- Main Workspace -->
    <div class="wd-workspace">

        <!-- Top Header -->
        <header class="wd-header">

            <div class="wd-header-left">

                <button
                    type="button"
                    id="open-sidebar-btn"
                    class="wd-menu-button"
                    aria-label="Open navigation menu"
                    aria-controls="ward-sidebar"
                >
                    <span class="material-symbols-outlined">menu</span>
                </button>


                <div class="wd-header-heading">

                    <h1>Ward Dashboard</h1>

                    <p>
                        Welcome back,
                        <strong>
                            <?php echo wardDashboardEscape($wardName); ?>
                        </strong>
                    </p>

                </div>

            </div>

        </header>


        <!-- Main Content -->
        <main class="wd-main">


            <!-- Statistics -->
            <section
                class="wd-stats-grid"
                aria-label="Ward appointment and vaccination statistics"
            >

                <!-- Total Appointments -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Total Appointments</span>

                        <span class="material-symbols-outlined">
                            event_note
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $totalAppointments; ?>
                    </p>

                    <p class="wd-stat-description">
                        All appointments assigned to this ward
                    </p>

                </article>


                <!-- Pending Appointments -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Pending Appointments</span>

                        <span class="material-symbols-outlined wd-pending-icon">
                            schedule
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $pendingAppointments; ?>
                    </p>

                    <p class="wd-stat-description">
                        Awaiting confirmation
                    </p>

                </article>


                <!-- Approved Appointments -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Approved Appointments</span>

                        <span class="material-symbols-outlined">
                            event_available
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $approvedAppointments; ?>
                    </p>

                    <p class="wd-stat-description wd-approved-description">
                        Scheduled for this ward
                    </p>

                </article>


                <!-- Completed Vaccinations -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Completed Vaccinations</span>

                        <span class="material-symbols-outlined">
                            verified
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $completedVaccinations; ?>
                    </p>

                    <p class="wd-stat-description">
                        Recorded vaccination doses
                    </p>

                </article>

            </section>


            <!-- Quick Actions -->
            <section class="wd-quick-section">

                <h2>Quick Actions</h2>

                <div class="wd-quick-grid">

                    <!-- View Appointments -->
                    <a
                        href="appointments.php"
                        class="wd-quick-card"
                    >

                        <div class="wd-quick-left">

                            <span class="wd-quick-icon">
                                <span class="material-symbols-outlined">
                                    calendar_month
                                </span>
                            </span>

                            <span class="wd-quick-text">

                                <strong>View Appointments</strong>

                                <span>
                                    View appointments assigned to your ward
                                </span>

                            </span>

                        </div>

                        <span class="material-symbols-outlined wd-quick-arrow">
                            arrow_forward
                        </span>

                    </a>


                    <!-- Manage Vaccinations -->
                    <a
                        href="vaccination.php"
                        class="wd-quick-card"
                    >

                        <div class="wd-quick-left">

                            <span class="wd-quick-icon wd-quick-icon-primary">
                                <span class="material-symbols-outlined">
                                    vaccines
                                </span>
                            </span>

                            <span class="wd-quick-text">

                                <strong>Manage Vaccinations</strong>

                                <span>
                                    Record administered vaccination doses
                                </span>

                            </span>

                        </div>

                        <span class="material-symbols-outlined wd-quick-arrow">
                            arrow_forward
                        </span>

                    </a>

                </div>

            </section>


            <!-- Recent Appointments -->
            <section class="wd-appointments-section">

                <div class="wd-section-heading">

                    <div>

                        <h2>Recent Appointments</h2>

                        <p>
                            Appointment records assigned to your ward
                        </p>

                    </div>

                </div>


                <?php if (!empty($dashboardError)): ?>

                    <div class="wd-empty-state">
                        <?php echo wardDashboardEscape($dashboardError); ?>
                    </div>

                <?php elseif (empty($recentAppointments)): ?>

                    <div class="wd-empty-state">

                        <span class="material-symbols-outlined">
                            database
                        </span>

                        <p>
                            No appointment records found for your ward yet.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="wd-table-wrapper">

                        <table class="wd-table">

                            <thead>

                                <tr>

                                    <th>Appointment ID</th>

                                    <th>Child Name</th>

                                    <th>Vaccine Name</th>

                                    <th>Appointment Date</th>

                                    <th>Appointment Status</th>

                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($recentAppointments as $appointment): ?>

                                    <tr>

                                        <td class="wd-appointment-id">
                                            <?php
                                            echo wardDashboardEscape(
                                                formatAppointmentId($appointment['id'])
                                            );
                                            ?>
                                        </td>


                                        <td>
                                            <?php
                                            echo wardDashboardEscape(
                                                $appointment['child_name']
                                            );
                                            ?>
                                        </td>


                                        <td>
                                            <?php
                                            echo wardDashboardEscape(
                                                $appointment['vaccine_name']
                                            );
                                            ?>
                                        </td>


                                        <td>
                                            <?php

                                            $appointmentDate = $appointment['appointment_date'];

                                            $formattedDate = strtotime($appointmentDate)
                                                ? date("d M Y", strtotime($appointmentDate))
                                                : $appointmentDate;

                                            echo wardDashboardEscape($formattedDate);

                                            ?>
                                        </td>


                                        <td>

                                            <span class="wd-status-badge <?php
                                                echo wardDashboardEscape(
                                                    appointmentStatusClass($appointment['status'])
                                                );
                                            ?>">

                                                <?php
                                                echo wardDashboardEscape(
                                                    $appointment['status']
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <td>

                                            <a
                                                href="appointments.php"
                                                class="wd-view-link"
                                            >
                                                View
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>


        </main>


        <!-- Footer -->
        <footer class="wd-footer">

            <p>© 2027 ImmuniCare</p>

            <p>Child Vaccination Management System</p>

        </footer>

    </div>

</div>


<!-- External JavaScript -->
<script src="../js/ward-dashboard.js"></script>

</body>
</html>
