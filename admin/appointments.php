
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$adminName = $_SESSION['admin_name'] ?? "Administrator";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Flash message
$message = $_SESSION['appointment_message'] ?? "";
$messageType = $_SESSION['appointment_message_type'] ?? "success";

unset(
    $_SESSION['appointment_message'],
    $_SESSION['appointment_message_type']
);

// Handle appointment approval and rejection
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST['action'] ?? '';
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $_SESSION['appointment_message'] =
            "Invalid request. Please refresh the page and try again.";
        $_SESSION['appointment_message_type'] = "error";

    } elseif (
        $appointmentId < 1 ||
        !in_array($action, ['approve', 'reject'], true)
    ) {
        $_SESSION['appointment_message'] = "Invalid appointment request.";
        $_SESSION['appointment_message_type'] = "error";

    } else {

        $newStatus = $action === "approve" ? "Approved" : "Rejected";

        try {
            $stmt = $conn->prepare(
                "UPDATE appointments
                 SET status = ?
                 WHERE id = ? AND status = 'Pending'"
            );

            $stmt->bind_param("si", $newStatus, $appointmentId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['appointment_message'] =
                    "Appointment " . strtolower($newStatus) . " successfully.";
                $_SESSION['appointment_message_type'] = "success";
            } else {
                $_SESSION['appointment_message'] =
                    "Appointment not found or its status has already changed.";
                $_SESSION['appointment_message_type'] = "error";
            }

            $stmt->close();

        } catch (mysqli_sql_exception $e) {
            $_SESSION['appointment_message'] =
                "Database error. Please try again.";
            $_SESSION['appointment_message_type'] = "error";
        }
    }

    header("Location: appointments.php");
    exit;
}

// Get appointment statistics
$stats = [
    'total' => 0,
    'approved' => 0,
    'pending' => 0,
    'rejected' => 0
];

$result = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Approved') AS approved,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'Rejected') AS rejected
     FROM appointments"
);

if ($result) {
    $row = $result->fetch_assoc();

    $stats['total'] = (int)$row['total'];
    $stats['approved'] = (int)$row['approved'];
    $stats['pending'] = (int)$row['pending'];
    $stats['rejected'] = (int)$row['rejected'];
}

// Get actual appointments from database
$appointments = [];

$sql = "
    SELECT
        a.id,
        a.appointment_date,
        a.status,

        c.name AS child_name,
        c.date_of_birth,
        c.gender,

        u.name AS guardian_name,
        u.phone AS guardian_phone,
        u.email AS guardian_email,

        v.name AS vaccine_name,
        v.dose_number,
        v.next_dose_interval,

        w.name AS ward_name,
        w.phone AS ward_phone,
        w.address AS ward_address

    FROM appointments a

    INNER JOIN children c ON a.child_id = c.id
    INNER JOIN users u ON a.user_id = u.id
    INNER JOIN vaccines v ON a.vaccine_id = v.id
    INNER JOIN wards w ON a.ward_id = w.id

    ORDER BY a.appointment_date DESC, a.id DESC
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}

// Calculate child age
function getChildAge($dob) {
    if (empty($dob)) {
        return "Not available";
    }

    try {
        $birthDate = new DateTime($dob);
        $today = new DateTime();
        $age = $birthDate->diff($today);

        if ($age->y > 0) {
            return $age->y . " years, " . $age->m . " months";
        }

        if ($age->m > 0) {
            return $age->m . " months";
        }

        return $age->d . " days";

    } catch (Exception $e) {
        return "Not available";
    }
}

function getStatusClass($status) {
    switch ($status) {
        case "Approved":
            return "appt-status-approved";

        case "Rejected":
            return "appt-status-rejected";

        case "Completed":
            return "appt-status-completed";

        case "Vaccinated":
            return "appt-status-completed";

        default:
            return "appt-status-pending";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Appointments — ImmuniCare</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="stitch-dashboard">

    <?php
    $activePage = "appointments";
    require __DIR__ . "/sidebar.php";
    ?>

    <div class="stitch-workspace">

        <header class="stitch-header">

            <div class="stitch-header-left">

                <button
                    type="button"
                    id="admin-shared-open"
                    class="admin-mobile-menu"
                    aria-label="Open navigation menu"
                    aria-controls="admin-shared-sidebar"
                    aria-expanded="false"
                >
                    <span class="material-symbols-outlined">menu</span>
                </button>

                <div>
                    <h1>Vaccination Appointments</h1>
                    <p>Ward Vaccination Portal · <?= date("M d, Y") ?></p>
                </div>

            </div>

        </header>

        <main class="stitch-main">

            <?php if ($message !== ""): ?>
                <div class="appt-alert <?= $messageType === 'error' ? 'appt-alert-error' : 'appt-alert-success' ?>">
                    <?= escape($message) ?>
                </div>
            <?php endif; ?>

            <section class="appt-summary-grid">

                <article class="appt-summary-card">
                    <div class="appt-summary-top">
                        <span>Total Appointments</span>
                        <span class="material-symbols-outlined">event_note</span>
                    </div>
                    <p><?= $stats['total'] ?></p>
                    <small>Linked to child and ward records</small>
                </article>

                <article class="appt-summary-card">
                    <div class="appt-summary-top">
                        <span>Approved</span>
                        <span class="material-symbols-outlined">event_available</span>
                    </div>
                    <p><?= $stats['approved'] ?></p>
                    <small>Confirmed for ward visit</small>
                </article>

                <article class="appt-summary-card">
                    <div class="appt-summary-top">
                        <span>Pending Review</span>
                        <span class="material-symbols-outlined">schedule</span>
                    </div>
                    <p><?= $stats['pending'] ?></p>
                    <small>Awaiting admin confirmation</small>
                </article>

                <article class="appt-summary-card">
                    <div class="appt-summary-top">
                        <span>Rejected</span>
                        <span class="material-symbols-outlined">event_busy</span>
                    </div>
                    <p><?= $stats['rejected'] ?></p>
                    <small>Appointments not approved</small>
                </article>

            </section>

            <section class="appt-panel">

                <div class="appt-panel-heading">

                    <div>
                        <h2>Appointment Requests</h2>
                        <p>
                            Connected child profiles, scheduled vaccines,
                            and assigned healthcare wards.
                        </p>
                    </div>

                    <div class="appt-search">
                        <span class="material-symbols-outlined">search</span>

                        <input
                            type="search"
                            id="appt-search"
                            placeholder="Search child, vaccine, or ward..."
                            aria-label="Search appointments"
                        >
                    </div>

                </div>

                <div class="appt-table-wrapper">

                    <table class="appt-table">

                        <thead>
                            <tr>
                                <th>Appointment</th>
                                <th>Child</th>
                                <th>Vaccine</th>
                                <th>Assigned Ward</th>
                                <th>Status</th>
                                <th class="appt-text-right">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="appt-tbody">

                        <?php if (count($appointments) > 0): ?>

                            <?php foreach ($appointments as $appointment): ?>

                                <?php
                                    $id = (int)$appointment['id'];
                                    $age = getChildAge($appointment['date_of_birth']);
                                    $status = $appointment['status'];

                                    $dose = "Dose " . (int)$appointment['dose_number'];

                                    $interval = (int)$appointment['next_dose_interval'] > 0
                                        ? (int)$appointment['next_dose_interval'] . " weeks"
                                        : "No next dose interval";

                                    $guardianPhone = $appointment['guardian_phone'] ?: "Not provided";
                                ?>

                                <tr
                                    data-id="APT-<?= $id ?>"
                                    data-child="<?= escape($appointment['child_name']) ?>"
                                    data-child-age="<?= escape($age) ?>"
                                    data-guardian="<?= escape($appointment['guardian_name']) ?>"
                                    data-guardian-phone="<?= escape($guardianPhone) ?>"
                                    data-guardian-email="<?= escape($appointment['guardian_email']) ?>"
                                    data-vaccine="<?= escape($appointment['vaccine_name']) ?>"
                                    data-dose="<?= escape($dose) ?>"
                                    data-interval="<?= escape($interval) ?>"
                                    data-ward="<?= escape($appointment['ward_name']) ?>"
                                    data-ward-phone="<?= escape($appointment['ward_phone']) ?>"
                                    data-ward-address="<?= escape($appointment['ward_address']) ?>"
                                    data-date="<?= escape(date("M d, Y", strtotime($appointment['appointment_date']))) ?>"
                                    data-status="<?= escape($status) ?>"
                                >

                                    <td>
                                        <div class="appt-table-main">
                                            <strong>APT-<?= $id ?></strong>
                                            <small>
                                                <?= date("M d, Y", strtotime($appointment['appointment_date'])) ?>
                                            </small>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="appt-table-main">
                                            <strong><?= escape($appointment['child_name']) ?></strong>
                                            <small><?= escape($age) ?></small>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="appt-table-main">
                                            <strong><?= escape($appointment['vaccine_name']) ?></strong>
                                            <small><?= escape($dose) ?></small>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="appt-table-main">
                                            <strong><?= escape($appointment['ward_name']) ?></strong>
                                            <small><?= escape($appointment['ward_address']) ?></small>
                                        </div>
                                    </td>

                                    <td class="appt-status-cell">
                                        <span class="appt-status <?= getStatusClass($status) ?>">
                                            <?= escape($status) ?>
                                        </span>
                                    </td>

                                    <td class="appt-action-cell">
                                        <div class="appt-actions">

                                            <button
                                                type="button"
                                                class="appt-view-btn"
                                            >
                                                View Details
                                            </button>

                                            <?php if ($status === "Pending"): ?>

                                                <form method="POST" action="appointments.php">
                                                    <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                                    <input type="hidden" name="action" value="approve">

                                                    <button type="submit" class="appt-approve-btn">
                                                        Approve
                                                    </button>
                                                </form>

                                                <form method="POST" action="appointments.php">
                                                    <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                                    <input type="hidden" name="action" value="reject">

                                                    <button type="submit" class="appt-reject-btn">
                                                        Reject
                                                    </button>
                                                </form>

                                            <?php endif; ?>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="appt-empty">
                                    No appointments have been registered yet.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                    <p id="appt-no-results" class="appt-empty" hidden>
                        No matching appointments found.
                    </p>

                </div>
            </section>

        </main>

        <footer class="stitch-footer">
            <p>© <?= date("Y") ?> ImmuniCare</p>
            <p>Child Vaccination Management System</p>
        </footer>

    </div>
</div>

<!-- Appointment Details Modal -->
<div id="appt-details-modal" class="appt-modal" hidden>

    <div
        class="appt-modal-box"
        role="dialog"
        aria-modal="true"
        aria-labelledby="detail-appt-title"
    >

        <div class="appt-modal-heading">

            <div>
                <span id="detail-appt-id" class="appt-modal-id"></span>
                <span id="detail-appt-status" class="appt-status"></span>
                <h2 id="detail-appt-title">Appointment Details</h2>
                <p id="detail-appt-date"></p>
            </div>

            <button
                type="button"
                id="close-appt-modal"
                class="appt-close-btn"
            >
                <span class="material-symbols-outlined">close</span>
            </button>

        </div>

        <div class="appt-details-grid">

            <div>
                <label>Child Profile</label>
                <p id="detail-child"></p>
            </div>

            <div>
                <label>Parent / Guardian</label>
                <p id="detail-guardian"></p>
            </div>

            <div>
                <label>Guardian Phone</label>
                <p id="detail-phone"></p>
            </div>

            <div>
                <label>Guardian Email</label>
                <p id="detail-email"></p>
            </div>

            <div>
                <label>Vaccine &amp; Dose</label>
                <p id="detail-vaccine"></p>
            </div>

            <div>
                <label>Next Dose Interval</label>
                <p id="detail-interval"></p>
            </div>

            <div>
                <label>Assigned Ward</label>
                <p id="detail-ward"></p>
            </div>

            <div>
                <label>Ward Phone</label>
                <p id="detail-ward-phone"></p>
            </div>

            <div class="appt-detail-full">
                <label>Ward Address</label>
                <p id="detail-ward-address"></p>
            </div>

        </div>

        <div class="appt-modal-actions" id="appt-modal-actions">

            <form method="POST" action="appointments.php" id="modal-approve-form">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="appointment_id" id="modal-approve-id">
                <input type="hidden" name="action" value="approve">

                <button type="submit" class="appt-modal-approve">
                    Approve Appointment
                </button>
            </form>

            <form method="POST" action="appointments.php" id="modal-reject-form">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="appointment_id" id="modal-reject-id">
                <input type="hidden" name="action" value="reject">

                <button type="submit" class="appt-modal-reject">
                    Reject
                </button>
            </form>

        </div>

    </div>
</div>

<script src="../js/appointments.js"></script>
<script src="../js/admin-sidebar.js"></script>

</body>
</html>
