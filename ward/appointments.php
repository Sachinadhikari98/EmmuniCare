
<?php
session_start();

require_once "../config/database.php";

// Only logged-in wards can access this page.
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


// Verify that the ward account still exists and is approved.
$wardStmt = $conn->prepare(
    "SELECT name, status FROM wards WHERE id = ? LIMIT 1"
);

if (!$wardStmt) {
    die("Unable to verify ward account. Please try again.");
}

$wardStmt->bind_param("i", $wardId);
$wardStmt->execute();

$wardResult = $wardStmt->get_result();
$wardAccount = $wardResult->fetch_assoc();

$wardStmt->close();

if (!$wardAccount || $wardAccount['status'] !== "Approved") {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

$wardName = $wardAccount['name'];
$_SESSION['ward_name'] = $wardName;


// Escape output before displaying it.
function waEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}


// Format appointment ID.
function waAppointmentId($id) {
    return "APT-" . str_pad((string) $id, 5, "0", STR_PAD_LEFT);
}


// Format database dates without adding an appointment time.
function waFormatDate($date) {
    if (empty($date)) {
        return "Not specified";
    }

    $timestamp = strtotime($date);

    return $timestamp ? date("d M Y", $timestamp) : $date;
}


// Return a CSS class based on the saved appointment status.
function waStatusClass($status) {
    switch ($status) {
        case "Pending":
            return "wa-status-pending";

        case "Approved":
            return "wa-status-approved";

        case "Rejected":
            return "wa-status-rejected";

        case "Completed":
            return "wa-status-completed";

        default:
            return "wa-status-default";
    }
}


// Default statistics.
$stats = [
    "total" => 0,
    "pending" => 0,
    "approved" => 0,
    "completed" => 0
];

$pageError = "";


// Get appointment statistics for this ward only.
$statsStmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'Pending'), 0) AS pending,
        COALESCE(SUM(status = 'Approved'), 0) AS approved,
        COALESCE(SUM(status = 'Completed'), 0) AS completed
     FROM appointments
     WHERE ward_id = ?"
);

if ($statsStmt) {

    $statsStmt->bind_param("i", $wardId);

    if ($statsStmt->execute()) {
        $statsResult = $statsStmt->get_result();
        $statsRow = $statsResult->fetch_assoc();

        if ($statsRow) {
            $stats = [
                "total" => (int) $statsRow['total'],
                "pending" => (int) $statsRow['pending'],
                "approved" => (int) $statsRow['approved'],
                "completed" => (int) $statsRow['completed']
            ];
        }
    } else {
        $pageError = "Unable to load appointment statistics.";
    }

    $statsStmt->close();

} else {
    $pageError = "Unable to load appointment statistics.";
}


// Get appointments assigned to this ward.
$appointments = [];

$appointmentStmt = $conn->prepare(
    "SELECT
        a.id,
        a.appointment_date,
        a.status,
        a.created_at,

        u.name AS parent_name,
        u.email AS parent_email,
        u.phone AS parent_phone,

        c.name AS child_name,
        c.date_of_birth,

        v.name AS vaccine_name,
        v.recommended_age,
        v.dose_number,
        v.next_dose_interval

     FROM appointments a

     INNER JOIN users u
        ON a.user_id = u.id

     INNER JOIN children c
        ON a.child_id = c.id

     INNER JOIN vaccines v
        ON a.vaccine_id = v.id

     WHERE a.ward_id = ?

     ORDER BY a.appointment_date DESC, a.id DESC"
);

if ($appointmentStmt) {

    $appointmentStmt->bind_param("i", $wardId);

    if ($appointmentStmt->execute()) {

        $appointmentResult = $appointmentStmt->get_result();

        while ($row = $appointmentResult->fetch_assoc()) {
            $appointments[] = $row;
        }

    } else {
        $pageError = "Unable to load appointment records.";
    }

    $appointmentStmt->close();

} else {
    $pageError = "Unable to load appointment records.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Appointment Management — ImmuniCare</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">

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


    <!-- Ward Sidebar -->
    <aside
        id="ward-sidebar"
        class="wd-sidebar"
        aria-label="Ward sidebar"
    >

        <div class="wd-sidebar-top">

            <!-- Brand -->
            <div class="wd-brand-section">

                <a href="../index.php" class="wd-brand">

                    <span class="wd-brand-icon">
                        <span class="material-symbols-outlined">
                            health_and_safety
                        </span>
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

                <a href="dashboard.php" class="wd-nav-link">

                    <span class="material-symbols-outlined">
                        dashboard
                    </span>

                    <span>Ward Dashboard</span>

                </a>


                <a
                    href="appointments.php"
                    class="wd-nav-link active"
                    aria-current="page"
                >

                    <span class="material-symbols-outlined">
                        calendar_month
                    </span>

                    <span>Appointments</span>

                </a>


                <a href="vaccination.php" class="wd-nav-link">

                    <span class="material-symbols-outlined">
                        vaccines
                    </span>

                    <span>Vaccination Management</span>

                </a>

            </nav>

        </div>


        <!-- Ward Profile and Logout -->
        <div class="wd-sidebar-bottom">

            <div class="wd-ward-profile">

                <span class="wd-profile-name">
                    <?php echo waEscape($wardName); ?>
                </span>

                <span class="wd-profile-role">
                    Ward Staff Session
                </span>

            </div>


            <a href="logout.php" class="wd-logout-link">

                <span class="material-symbols-outlined">
                    logout
                </span>

                <span>Logout</span>

            </a>

        </div>

    </aside>


    <!-- Main Workspace -->
    <div class="wd-workspace">


        <!-- Header -->
        <header class="wd-header">

            <div class="wd-header-left">

                <button
                    type="button"
                    id="open-sidebar-btn"
                    class="wd-menu-button"
                    aria-label="Open navigation menu"
                    aria-controls="ward-sidebar"
                    aria-expanded="false"
                >
                    <span class="material-symbols-outlined">
                        menu
                    </span>
                </button>


                <div class="wd-header-heading">

                    <h1>Appointment Management</h1>

                    <p>
                        View and manage vaccination appointments assigned to your ward.
                    </p>

                </div>

            </div>


            <div class="wa-ward-pill">

                <span class="material-symbols-outlined">
                    local_hospital
                </span>

                <span><?php echo waEscape($wardName); ?></span>

            </div>

        </header>



        <!-- Main Content -->
        <main class="wd-main">


            <!-- Statistics -->
            <section
                class="wd-stats-grid"
                aria-label="Ward appointment statistics"
            >

                <!-- Total -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Total Appointments</span>

                        <span class="material-symbols-outlined">
                            event_note
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $stats['total']; ?>
                    </p>

                    <p class="wd-stat-description">
                        Assigned to this ward
                    </p>

                </article>


                <!-- Pending -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Pending Appointments</span>

                        <span class="material-symbols-outlined wa-pending-icon">
                            schedule
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $stats['pending']; ?>
                    </p>

                    <p class="wd-stat-description">
                        Awaiting administrator review
                    </p>

                </article>


                <!-- Approved -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Approved Appointments</span>

                        <span class="material-symbols-outlined">
                            event_available
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $stats['approved']; ?>
                    </p>

                    <p class="wd-stat-description wd-approved-description">
                        Ready for scheduled visit
                    </p>

                </article>


                <!-- Completed -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Completed Appointments</span>

                        <span class="material-symbols-outlined">
                            verified
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $stats['completed']; ?>
                    </p>

                    <p class="wd-stat-description">
                        Completed vaccination appointments
                    </p>

                </article>

            </section>



            <!-- Appointment Management -->
            <section class="wa-appointments-section">

                <!-- Section Heading and Filters -->
                <div class="wa-section-header">

                    <div class="wa-section-title">

                        <h2>Ward Appointments</h2>

                        <p>
                            Search and view appointment records assigned to your ward.
                        </p>

                    </div>


                    <!-- Search and Filter -->
                    <div class="wa-filter-controls">

                        <div class="wa-search-wrapper">

                            <span class="material-symbols-outlined">
                                search
                            </span>

                            <input
                                type="search"
                                id="ward-appt-search"
                                placeholder="Search ID, child, parent or vaccine..."
                                aria-label="Search appointments"
                            >

                        </div>


                        <select
                            id="ward-status-filter"
                            aria-label="Filter by appointment status"
                        >

                            <option value="all">All Statuses</option>

                            <option value="Pending">Pending</option>

                            <option value="Approved">Approved</option>

                            <option value="Completed">Completed</option>

                            <option value="Rejected">Rejected</option>

                        </select>


                        <button
                            type="button"
                            id="clear-appt-filters"
                            class="wa-clear-button"
                        >
                            Clear
                        </button>

                    </div>

                </div>



                <!-- Database Error -->
                <?php if (!empty($pageError)): ?>

                    <div class="wa-error-message">

                        <span class="material-symbols-outlined">error</span>

                        <?php echo waEscape($pageError); ?>

                    </div>

                <?php endif; ?>



                <!-- Appointment Table -->
                <div class="wa-table-wrapper">

                    <table class="wa-table">

                        <thead>

                            <tr>

                                <th>Appointment ID</th>

                                <th>Child Name</th>

                                <th>Parent / Guardian</th>

                                <th>Vaccine Name</th>

                                <th>Appointment Date</th>

                                <th>Appointment Status</th>

                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody id="ward-appt-tbody">


                        <?php if (empty($appointments)): ?>

                            <tr>

                                <td colspan="7">

                                    <div class="wa-empty-state">

                                        <span class="material-symbols-outlined">
                                            calendar_month
                                        </span>

                                        <strong>No appointments found</strong>

                                        <p>
                                            There are currently no appointment records assigned to your ward.
                                        </p>

                                    </div>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach ($appointments as $appointment): ?>

                                <?php

                                $appointmentId = (int) $appointment['id'];

                                $displayId = waAppointmentId($appointmentId);

                                $childDob = waFormatDate(
                                    $appointment['date_of_birth']
                                );

                                $appointmentDate = waFormatDate(
                                    $appointment['appointment_date']
                                );

                                $intervalValue = $appointment['next_dose_interval'];

                                $intervalDisplay = (
                                    $intervalValue === null || $intervalValue === ""
                                )
                                    ? "Not specified"
                                    : $intervalValue . " (unit not specified)";

                                $searchText = implode(" ", [
                                    $displayId,
                                    $appointment['child_name'],
                                    $appointment['parent_name'],
                                    $appointment['vaccine_name']
                                ]);

                                ?>


                                <tr
                                    class="wa-appointment-row"

                                    data-search="<?php echo waEscape($searchText); ?>"

                                    data-status="<?php echo waEscape($appointment['status']); ?>"

                                    data-id="<?php echo waEscape($displayId); ?>"

                                    data-db-id="<?php echo $appointmentId; ?>"

                                    data-date="<?php echo waEscape($appointmentDate); ?>"

                                    data-child="<?php echo waEscape($appointment['child_name']); ?>"

                                    data-dob="<?php echo waEscape($childDob); ?>"

                                    data-parent="<?php echo waEscape($appointment['parent_name']); ?>"

                                    data-email="<?php echo waEscape($appointment['parent_email'] ?? 'Not provided'); ?>"

                                    data-phone="<?php echo waEscape($appointment['parent_phone'] ?? 'Not provided'); ?>"

                                    data-vaccine="<?php echo waEscape($appointment['vaccine_name']); ?>"

                                    data-dose="<?php echo waEscape($appointment['dose_number']); ?>"

                                    data-recommended-age="<?php echo waEscape($appointment['recommended_age'] ?? 'Not specified'); ?>"

                                    data-interval="<?php echo waEscape($intervalDisplay); ?>"
                                >


                                    <!-- Appointment ID -->
                                    <td class="wa-id-cell">

                                        <?php echo waEscape($displayId); ?>

                                    </td>


                                    <!-- Child -->
                                    <td class="wa-child-cell">

                                        <?php echo waEscape($appointment['child_name']); ?>

                                    </td>


                                    <!-- Parent -->
                                    <td>

                                        <?php echo waEscape($appointment['parent_name']); ?>

                                    </td>


                                    <!-- Vaccine -->
                                    <td>

                                        <?php echo waEscape($appointment['vaccine_name']); ?>

                                        <span class="wa-dose-small">
                                            Dose <?php echo (int) $appointment['dose_number']; ?>
                                        </span>

                                    </td>


                                    <!-- Date -->
                                    <td>

                                        <?php echo waEscape($appointmentDate); ?>

                                    </td>


                                    <!-- Status -->
                                    <td>

                                        <span class="wa-status-badge <?php
                                            echo waEscape(
                                                waStatusClass($appointment['status'])
                                            );
                                        ?>">

                                            <?php echo waEscape($appointment['status']); ?>

                                        </span>

                                    </td>


                                    <!-- Actions -->
                                    <td class="wa-actions-cell">

                                        <button
                                            type="button"
                                            class="wa-view-button"
                                        >
                                            View Details
                                        </button>


                                        <?php if ($appointment['status'] === "Approved"): ?>

                                            <a
                                                href="vaccination.php?appointment_id=<?php echo $appointmentId; ?>"
                                                class="wa-record-button"
                                            >
                                                Record Vaccination
                                            </a>

                                        <?php endif; ?>

                                    </td>

                                </tr>


                            <?php endforeach; ?>


                        <?php endif; ?>


                            <!-- JavaScript no-results row -->
                            <tr id="wa-no-results" hidden>

                                <td colspan="7">

                                    <div class="wa-empty-state">

                                        <span class="material-symbols-outlined">
                                            search_off
                                        </span>

                                        <strong>No matching appointments</strong>

                                        <p>
                                            Try another search term or change the status filter.
                                        </p>

                                    </div>

                                </td>

                            </tr>


                        </tbody>

                    </table>

                </div>


                <!-- Table Information -->
                <div class="wa-table-footer">

                    <span>
                        Showing appointments assigned to
                        <?php echo waEscape($wardName); ?>.
                    </span>

                    <span>
                        Total records: <?php echo $stats['total']; ?>
                    </span>

                </div>

            </section>


        </main>



        <!-- Footer -->
        <footer class="wd-footer">

            <p>© 2027 ImmuniCare</p>

            <p>Child Vaccination Management System</p>

        </footer>


    </div>

</div>



<!-- Appointment Details Modal -->
<div
    id="wa-appt-modal"
    class="wa-modal"
    hidden
>

    <div class="wa-modal-backdrop" data-close-modal></div>


    <div
        class="wa-modal-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="wa-modal-title"
    >

        <!-- Modal Heading -->
        <div class="wa-modal-header">

            <div class="wa-modal-heading">

                <div class="wa-modal-meta">

                    <span id="wa-modal-id" class="wa-modal-id"></span>

                    <span id="wa-modal-status" class="wa-status-badge"></span>

                </div>

                <h2 id="wa-modal-title">Appointment Details</h2>

                <p>
                    Appointment Date:
                    <strong id="wa-modal-date"></strong>
                </p>

            </div>


            <button
                type="button"
                id="wa-modal-close"
                class="wa-modal-close"
                aria-label="Close appointment details"
            >

                <span class="material-symbols-outlined">close</span>

            </button>

        </div>



        <!-- Child Information -->
        <div class="wa-detail-section">

            <h3>
                <span class="material-symbols-outlined">child_care</span>
                Child Information
            </h3>

            <div class="wa-detail-grid">

                <div class="wa-detail-item">

                    <span>Child Name</span>

                    <strong id="wa-modal-child"></strong>

                </div>


                <div class="wa-detail-item">

                    <span>Date of Birth</span>

                    <strong id="wa-modal-dob"></strong>

                </div>

            </div>

        </div>



        <!-- Parent Information -->
        <div class="wa-detail-section">

            <h3>
                <span class="material-symbols-outlined">family_restroom</span>
                Parent / Guardian Information
            </h3>

            <div class="wa-detail-grid">

                <div class="wa-detail-item">

                    <span>Parent Name</span>

                    <strong id="wa-modal-parent"></strong>

                </div>


                <div class="wa-detail-item">

                    <span>Email Address</span>

                    <strong id="wa-modal-email"></strong>

                </div>


                <div class="wa-detail-item">

                    <span>Phone Number</span>

                    <strong id="wa-modal-phone"></strong>

                </div>

            </div>

        </div>



        <!-- Vaccine Information -->
        <div class="wa-detail-section">

            <h3>
                <span class="material-symbols-outlined">vaccines</span>
                Vaccine Information
            </h3>

            <div class="wa-detail-grid">

                <div class="wa-detail-item">

                    <span>Vaccine Name</span>

                    <strong id="wa-modal-vaccine"></strong>

                </div>


                <div class="wa-detail-item">

                    <span>Dose Number</span>

                    <strong id="wa-modal-dose"></strong>

                </div>


                <div class="wa-detail-item">

                    <span>Recommended Age</span>

                    <strong id="wa-modal-age"></strong>

                </div>


                <div class="wa-detail-item">

                    <span>Next Dose Interval</span>

                    <strong id="wa-modal-interval"></strong>

                </div>

            </div>

        </div>



        <!-- Modal Footer -->
        <div class="wa-modal-footer">

            <a
                href="#"
                id="wa-modal-record-link"
                class="wa-record-button"
                hidden
            >
                <span class="material-symbols-outlined">vaccines</span>
                Record Vaccination
            </a>


            <button
                type="button"
                id="wa-modal-close-bottom"
                class="wa-close-bottom"
            >
                Close
            </button>

        </div>

    </div>

</div>



<!-- External JavaScript -->
<script src="../js/ward-appointments.js"></script>

</body>
</html>
