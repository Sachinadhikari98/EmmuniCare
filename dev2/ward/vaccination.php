
<?php
session_start();

require_once "../config/database.php";

// =============================================
// WARD SESSION PROTECTION
// =============================================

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


// Verify that the ward still exists and is approved.
$wardStmt = $conn->prepare(
    "SELECT name, status FROM wards WHERE id = ? LIMIT 1"
);

if (!$wardStmt) {
    die("Unable to verify ward account.");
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


// =============================================
// HELPER FUNCTIONS
// =============================================

function wvEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}


function wvFormatId($id) {
    return "APT-" . str_pad((string) $id, 5, "0", STR_PAD_LEFT);
}


function wvFormatDate($date) {
    if (empty($date)) {
        return "Not specified";
    }

    $timestamp = strtotime($date);

    return $timestamp ? date("d M Y", $timestamp) : $date;
}


function wvRedirectWithFlash($type, $message, $appointmentId = 0) {

    $_SESSION['ward_vaccination_flash'] = [
        "type" => $type,
        "message" => $message
    ];

    $url = "vaccination.php";

    if ($appointmentId > 0) {
        $url .= "?appointment_id=" . $appointmentId;
    }

    header("Location: " . $url);
    exit;
}


function wvGetCount($conn, $sql, $wardId) {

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


// =============================================
// CSRF TOKEN
// =============================================

if (empty($_SESSION['ward_vaccination_csrf'])) {
    $_SESSION['ward_vaccination_csrf'] = bin2hex(random_bytes(32));
}


// =============================================
// HANDLE VACCINATION FORM SUBMISSION
// =============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $appointmentId = filter_var(
        $_POST['appointment_id'] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $csrfToken = $_POST['csrf_token'] ?? "";

    $vaccinationDate = trim($_POST['actual_vaccination_date'] ?? "");

    $remarks = trim($_POST['remarks'] ?? "");


    // Check CSRF token.
    if (
        empty($csrfToken) ||
        !hash_equals($_SESSION['ward_vaccination_csrf'], $csrfToken)
    ) {
        wvRedirectWithFlash(
            "error",
            "Invalid form submission. Please refresh the page and try again."
        );
    }


    // Validate appointment ID.
    if (!$appointmentId) {
        wvRedirectWithFlash(
            "error",
            "Please select a valid approved appointment."
        );
    }


    // Validate vaccination date format.
    $dateObject = DateTime::createFromFormat('!Y-m-d', $vaccinationDate);
    $dateErrors = DateTime::getLastErrors();

    $invalidDate = (
        !$dateObject ||
        ($dateErrors !== false && (
            $dateErrors['warning_count'] > 0 ||
            $dateErrors['error_count'] > 0
        )) ||
        ($dateObject && $dateObject->format('Y-m-d') !== $vaccinationDate)
    );

    if ($invalidDate) {
        wvRedirectWithFlash(
            "error",
            "Please enter a valid vaccination date.",
            $appointmentId
        );
    }


    // Prevent future vaccination dates.
    if ($vaccinationDate > date("Y-m-d")) {
        wvRedirectWithFlash(
            "error",
            "Vaccination date cannot be in the future.",
            $appointmentId
        );
    }


    // Keep remarks within a reasonable length.
    if (strlen($remarks) > 5000) {
        wvRedirectWithFlash(
            "error",
            "Remarks cannot exceed 5000 characters.",
            $appointmentId
        );
    }


    // =============================================
    // DATABASE TRANSACTION
    // =============================================

    try {

        $conn->begin_transaction();


        // Get appointment details and lock the appointment row.
        // Only appointments approved for this ward are accepted.

        $appointmentStmt = $conn->prepare(
            "SELECT
                a.id,
                a.child_id,
                a.vaccine_id,
                a.ward_id,
                a.status,
                v.dose_number

             FROM appointments a

             INNER JOIN vaccines v
                ON a.vaccine_id = v.id

             WHERE a.id = ?
               AND a.ward_id = ?
               AND a.status = 'Approved'

             LIMIT 1
             FOR UPDATE"
        );

        if (!$appointmentStmt) {
            throw new RuntimeException("Unable to prepare appointment query.");
        }

        $appointmentStmt->bind_param(
            "ii",
            $appointmentId,
            $wardId
        );

        $appointmentStmt->execute();

        $appointmentResult = $appointmentStmt->get_result();

        $appointment = $appointmentResult->fetch_assoc();

        $appointmentStmt->close();


        if (!$appointment) {
            throw new DomainException(
                "This appointment is not approved, does not belong to your ward, or has already been processed."
            );
        }


        // Check whether a vaccination record already exists.
        $duplicateStmt = $conn->prepare(
            "SELECT id
             FROM vaccination_records
             WHERE appointment_id = ?
             LIMIT 1"
        );

        if (!$duplicateStmt) {
            throw new RuntimeException("Unable to check existing vaccination records.");
        }

        $duplicateStmt->bind_param("i", $appointmentId);

        $duplicateStmt->execute();

        $duplicateResult = $duplicateStmt->get_result();

        $existingRecord = $duplicateResult->fetch_assoc();

        $duplicateStmt->close();


        if ($existingRecord) {
            throw new DomainException(
                "A vaccination record already exists for this appointment."
            );
        }


        // Get trusted database values.
        // Do not trust child, vaccine or dose values submitted by the browser.

        $childId = (int) $appointment['child_id'];

        $vaccineId = (int) $appointment['vaccine_id'];

        $doseNumber = (int) $appointment['dose_number'];


        // Insert vaccination record.
        $insertStmt = $conn->prepare(
            "INSERT INTO vaccination_records
                (
                    child_id,
                    vaccine_id,
                    ward_id,
                    appointment_id,
                    vaccination_date,
                    dose_number,
                    remarks
                )

             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$insertStmt) {
            throw new RuntimeException("Unable to prepare vaccination record.");
        }

        $insertStmt->bind_param(
            "iiiisis",
            $childId,
            $vaccineId,
            $wardId,
            $appointmentId,
            $vaccinationDate,
            $doseNumber,
            $remarks
        );

        if (!$insertStmt->execute()) {
            $insertStmt->close();
            throw new RuntimeException("Unable to save vaccination record.");
        }

        $insertStmt->close();


        // Change appointment status to Completed.
        $updateStmt = $conn->prepare(
            "UPDATE appointments
             SET status = 'Completed'
             WHERE id = ?
               AND ward_id = ?
               AND status = 'Approved'"
        );

        if (!$updateStmt) {
            throw new RuntimeException("Unable to prepare appointment update.");
        }

        $updateStmt->bind_param("ii", $appointmentId, $wardId);

        if (!$updateStmt->execute()) {
            $updateStmt->close();
            throw new RuntimeException("Unable to update appointment status.");
        }

        $updatedRows = $updateStmt->affected_rows;

        $updateStmt->close();

        if ($updatedRows !== 1) {
            throw new DomainException(
                "The appointment status could not be updated. Please try again."
            );
        }


        // Commit both database changes together.
        $conn->commit();


        // Redirect after successful submission.
        wvRedirectWithFlash(
            "success",
            "Vaccination record saved successfully. Appointment marked as Completed."
        );


    } catch (DomainException $e) {

        $conn->rollback();

        wvRedirectWithFlash(
            "error",
            $e->getMessage(),
            $appointmentId
        );


    } catch (Throwable $e) {

        $conn->rollback();

        // Do not display internal database details to users.
        error_log("ImmuniCare vaccination error: " . $e->getMessage());

        wvRedirectWithFlash(
            "error",
            "Unable to save the vaccination record. Please try again.",
            $appointmentId
        );

    }

}


// =============================================
// GET FLASH MESSAGE
// =============================================

$flash = $_SESSION['ward_vaccination_flash'] ?? null;

unset($_SESSION['ward_vaccination_flash']);


// Regenerate CSRF token after a successful form submission.
$_SESSION['ward_vaccination_csrf'] = bin2hex(random_bytes(32));


// =============================================
// VACCINATION STATISTICS
// =============================================

$totalVaccinations = wvGetCount(
    $conn,
    "SELECT COUNT(*)
     FROM vaccination_records
     WHERE ward_id = ?",
    $wardId
);


$approvedAwaiting = wvGetCount(
    $conn,
    "SELECT COUNT(*)
     FROM appointments a

     WHERE a.ward_id = ?
       AND a.status = 'Approved'

       AND NOT EXISTS (
           SELECT 1
           FROM vaccination_records vr
           WHERE vr.appointment_id = a.id
       )",
    $wardId
);


// Completed appointments backed by actual vaccination records.
$completedVaccinations = $totalVaccinations;


// =============================================
// FETCH APPROVED APPOINTMENTS
// =============================================

$approvedAppointments = [];

$approvedStmt = $conn->prepare(
    "SELECT
        a.id,
        a.appointment_date,

        c.name AS child_name,
        c.date_of_birth,

        v.name AS vaccine_name,
        v.dose_number

     FROM appointments a

     INNER JOIN children c
        ON a.child_id = c.id

     INNER JOIN vaccines v
        ON a.vaccine_id = v.id

     WHERE a.ward_id = ?
       AND a.status = 'Approved'

       AND NOT EXISTS (
           SELECT 1
           FROM vaccination_records vr
           WHERE vr.appointment_id = a.id
       )

     ORDER BY a.appointment_date ASC, a.id ASC"
);

if ($approvedStmt) {

    $approvedStmt->bind_param("i", $wardId);

    if ($approvedStmt->execute()) {

        $approvedResult = $approvedStmt->get_result();

        while ($row = $approvedResult->fetch_assoc()) {
            $approvedAppointments[] = $row;
        }

    }

    $approvedStmt->close();

}


// =============================================
// FETCH VACCINATION HISTORY
// =============================================

$vaccinationHistory = [];

$historyStmt = $conn->prepare(
    "SELECT
        vr.id,
        vr.vaccination_date,
        vr.dose_number,
        vr.remarks,

        c.name AS child_name,
        v.name AS vaccine_name

     FROM vaccination_records vr

     INNER JOIN children c
        ON vr.child_id = c.id

     INNER JOIN vaccines v
        ON vr.vaccine_id = v.id

     WHERE vr.ward_id = ?

     ORDER BY vr.vaccination_date DESC, vr.id DESC

     LIMIT 50"
);

if ($historyStmt) {

    $historyStmt->bind_param("i", $wardId);

    if ($historyStmt->execute()) {

        $historyResult = $historyStmt->get_result();

        while ($row = $historyResult->fetch_assoc()) {
            $vaccinationHistory[] = $row;
        }

    }

    $historyStmt->close();

}


// Appointment requested from the previous page.
$requestedAppointmentId = isset($_GET['appointment_id'])
    ? (int) $_GET['appointment_id']
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vaccination Management — ImmuniCare</title>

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


<body
    class="ward-dashboard-page"
    data-prefill-appointment-id="<?php echo $requestedAppointmentId; ?>"
>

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


                <a href="appointments.php" class="wd-nav-link">

                    <span class="material-symbols-outlined">
                        calendar_month
                    </span>

                    <span>Appointments</span>

                </a>


                <a
                    href="vaccination.php"
                    class="wd-nav-link active"
                    aria-current="page"
                >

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
                    <?php echo wvEscape($wardName); ?>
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
                    <span class="material-symbols-outlined">menu</span>
                </button>


                <div class="wd-header-heading">

                    <h1>Vaccination Management</h1>

                    <p>
                        Record and manage completed child vaccinations at your ward.
                    </p>

                </div>

            </div>


            <div class="wv-ward-pill">

                <span class="material-symbols-outlined">local_hospital</span>

                <span><?php echo wvEscape($wardName); ?></span>

            </div>

        </header>



        <!-- Main Content -->
        <main class="wd-main">


            <!-- Flash Message -->
            <?php if ($flash): ?>

                <div class="wv-alert wv-alert-<?php echo wvEscape($flash['type']); ?>">

                    <span class="material-symbols-outlined">
                        <?php echo $flash['type'] === 'success' ? 'check_circle' : 'error'; ?>
                    </span>

                    <p><?php echo wvEscape($flash['message']); ?></p>

                </div>

            <?php endif; ?>



            <!-- Statistics -->
            <section
                class="wv-stats-grid"
                aria-label="Ward vaccination statistics"
            >

                <!-- Total Vaccinations -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Total Vaccinations Recorded</span>

                        <span class="material-symbols-outlined">
                            vaccines
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $totalVaccinations; ?>
                    </p>

                    <p class="wd-stat-description">
                        Recorded by your ward
                    </p>

                </article>


                <!-- Awaiting Vaccination -->
                <article class="wd-stat-card">

                    <div class="wd-stat-top">

                        <span>Approved Appointments Awaiting Vaccination</span>

                        <span class="material-symbols-outlined">
                            event_available
                        </span>

                    </div>

                    <p class="wd-stat-number">
                        <?php echo $approvedAwaiting; ?>
                    </p>

                    <p class="wd-stat-description wd-approved-description">
                        Ready to be recorded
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
                        Verified ward records
                    </p>

                </article>

            </section>



            <!-- Approved Appointments -->
            <section class="wv-section">

                <div class="wv-section-heading">

                    <div>

                        <h2>Approved Appointments</h2>

                        <p>
                            Approved appointments assigned to your ward awaiting vaccination.
                        </p>

                    </div>

                </div>


                <div class="wv-table-wrapper">

                    <table class="wv-table">

                        <thead>

                            <tr>

                                <th>Appointment ID</th>

                                <th>Child Name</th>

                                <th>Vaccine Name</th>

                                <th>Dose Number</th>

                                <th>Appointment Date</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($approvedAppointments)): ?>

                                <tr>

                                    <td colspan="6">

                                        <div class="wv-empty-state">

                                            <span class="material-symbols-outlined">
                                                event_available
                                            </span>

                                            <strong>No approved appointments</strong>

                                            <p>
                                                Approved appointments assigned to your ward will appear here.
                                            </p>

                                        </div>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($approvedAppointments as $appointment): ?>

                                    <?php
                                        $appointmentId = (int) $appointment['id'];
                                        $displayId = wvFormatId($appointmentId);
                                    ?>

                                    <tr
                                        class="wv-appointment-row"

                                        data-appointment-id="<?php echo $appointmentId; ?>"

                                        data-child-name="<?php echo wvEscape($appointment['child_name']); ?>"

                                        data-vaccine-name="<?php echo wvEscape($appointment['vaccine_name']); ?>"

                                        data-dose-number="<?php echo (int) $appointment['dose_number']; ?>"

                                        data-appointment-date="<?php echo wvEscape($appointment['appointment_date']); ?>"
                                    >

                                        <td class="wv-id-cell">
                                            <?php echo wvEscape($displayId); ?>
                                        </td>


                                        <td class="wv-child-cell">
                                            <?php echo wvEscape($appointment['child_name']); ?>
                                        </td>


                                        <td>
                                            <?php echo wvEscape($appointment['vaccine_name']); ?>
                                        </td>


                                        <td>
                                            <?php echo (int) $appointment['dose_number']; ?>
                                        </td>


                                        <td>
                                            <?php echo wvEscape(
                                                wvFormatDate($appointment['appointment_date'])
                                            ); ?>
                                        </td>


                                        <td>

                                            <button
                                                type="button"
                                                class="wv-select-appointment"
                                            >
                                                <span class="material-symbols-outlined">
                                                    edit_note
                                                </span>

                                                Record Vaccination
                                            </button>

                                        </td>

                                    </tr>


                                <?php endforeach; ?>


                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>



            <!-- Record Vaccination Form -->
            <section
                id="record-vaccination-section"
                class="wv-section"
            >

                <div class="wv-section-heading">

                    <div>

                        <h2>Record Vaccination</h2>

                        <p>
                            Select an approved appointment above to record the administered dose.
                        </p>

                    </div>

                </div>


                <!-- Form Error -->
                <div
                    id="wv-form-alert"
                    class="wv-form-alert"
                    role="alert"
                    hidden
                >

                    <span class="material-symbols-outlined">error</span>

                    <p id="wv-form-alert-text"></p>

                </div>


                <!-- Vaccination Form -->
                <form
                    id="record-vaccination-form"
                    method="POST"
                    action="vaccination.php"
                    class="wv-form"
                >

                    <!-- CSRF Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo wvEscape($_SESSION['ward_vaccination_csrf']); ?>"
                    >


                    <!-- Selected Appointment ID -->
                    <input
                        type="hidden"
                        id="record-appointment-id"
                        name="appointment_id"
                        value=""
                    >


                    <div class="wv-form-grid">


                        <!-- Child Name -->
                        <div class="wv-form-group">

                            <label for="record-child-name">
                                Child Name
                            </label>

                            <input
                                id="record-child-name"
                                type="text"
                                readonly
                                placeholder="Select an appointment above"
                            >

                        </div>


                        <!-- Vaccine Name -->
                        <div class="wv-form-group">

                            <label for="record-vaccine-name">
                                Vaccine Name
                            </label>

                            <input
                                id="record-vaccine-name"
                                type="text"
                                readonly
                                placeholder="Select an appointment above"
                            >

                        </div>


                        <!-- Dose Number -->
                        <div class="wv-form-group">

                            <label for="record-dose-number">
                                Dose Number
                            </label>

                            <input
                                id="record-dose-number"
                                type="text"
                                readonly
                                placeholder="Select an appointment above"
                            >

                        </div>


                        <!-- Appointment Date -->
                        <div class="wv-form-group">

                            <label for="record-appointment-date">
                                Appointment Date
                            </label>

                            <input
                                id="record-appointment-date"
                                type="text"
                                readonly
                                placeholder="Select an appointment above"
                            >

                        </div>


                        <!-- Actual Vaccination Date -->
                        <div class="wv-form-group">

                            <label for="record-actual-date">
                                Actual Vaccination Date
                            </label>

                            <input
                                id="record-actual-date"
                                name="actual_vaccination_date"
                                type="date"
                                max="<?php echo date('Y-m-d'); ?>"
                                required
                            >

                        </div>


                    </div>


                    <!-- Remarks -->
                    <div class="wv-form-group">

                        <label for="record-remarks">
                            Remarks
                        </label>

                        <textarea
                            id="record-remarks"
                            name="remarks"
                            rows="3"
                            maxlength="5000"
                            placeholder="Enter relevant vaccination observations or follow-up instructions..."
                        ></textarea>

                        <span class="wv-help-text">
                            Optional. Maximum 5000 characters.
                        </span>

                    </div>


                    <!-- Form Actions -->
                    <div class="wv-form-actions">

                        <button
                            id="cancel-record-btn"
                            type="button"
                            class="wv-cancel-button"
                        >
                            Cancel
                        </button>


                        <button
                            id="submit-record-btn"
                            type="submit"
                            class="wv-submit-button"
                        >

                            <span class="material-symbols-outlined">
                                check_circle
                            </span>

                            <span>Submit Vaccination Record</span>

                        </button>

                    </div>

                </form>

            </section>



            <!-- Vaccination History -->
            <section class="wv-section">

                <div class="wv-section-heading">

                    <div>

                        <h2>Vaccination History</h2>

                        <p>
                            Previously completed vaccination records for your ward.
                        </p>

                    </div>

                </div>


                <div class="wv-table-wrapper">

                    <table class="wv-table">

                        <thead>

                            <tr>

                                <th>Child Name</th>

                                <th>Vaccine Name</th>

                                <th>Dose Number</th>

                                <th>Vaccination Date</th>

                                <th>Remarks</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($vaccinationHistory)): ?>

                                <tr>

                                    <td colspan="5">

                                        <div class="wv-empty-state">

                                            <span class="material-symbols-outlined">
                                                database
                                            </span>

                                            <strong>No vaccination history</strong>

                                            <p>
                                                Recorded vaccinations will appear here after submission.
                                            </p>

                                        </div>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($vaccinationHistory as $record): ?>

                                    <tr>

                                        <td class="wv-child-cell">
                                            <?php echo wvEscape($record['child_name']); ?>
                                        </td>


                                        <td>
                                            <?php echo wvEscape($record['vaccine_name']); ?>
                                        </td>


                                        <td>
                                            <?php echo (int) $record['dose_number']; ?>
                                        </td>


                                        <td>
                                            <?php echo wvEscape(
                                                wvFormatDate($record['vaccination_date'])
                                            ); ?>
                                        </td>


                                        <td class="wv-remarks-cell">
                                            <?php
                                                echo trim((string) $record['remarks']) !== ""
                                                    ? nl2br(wvEscape($record['remarks']))
                                                    : "—";
                                            ?>
                                        </td>

                                    </tr>


                                <?php endforeach; ?>


                            <?php endif; ?>


                        </tbody>

                    </table>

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



<!-- External JavaScript -->
<script src="../js/ward-vaccination.js"></script>

</body>
</html>
