
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$adminName = $_SESSION['admin_name'] ?? "Administrator";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

// Handle Add, Edit and Delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === "save") {
                $id = (int)($_POST['vaccine_id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $recommendedAge = trim($_POST['recommended_age'] ?? '');
                $doseNumber = filter_var(
                    $_POST['dose_number'] ?? null,
                    FILTER_VALIDATE_INT
                );
                $interval = filter_var(
                    $_POST['next_dose_interval'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (
                    $name === '' ||
                    $description === '' ||
                    $recommendedAge === '' ||
                    $doseNumber === false ||
                    $interval === false ||
                    $doseNumber < 1 ||
                    $interval < 0
                ) {
                    throw new Exception("Please enter valid information in all fields.");
                }

                if ($id > 0) {
                    $stmt = $conn->prepare(
                        "UPDATE vaccines
                         SET name = ?, description = ?, recommended_age = ?,
                             dose_number = ?, next_dose_interval = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "sssiii",
                        $name,
                        $description,
                        $recommendedAge,
                        $doseNumber,
                        $interval,
                        $id
                    );

                    $stmt->execute();
                    $stmt->close();

                    $message = "Vaccine updated successfully.";
                } else {
                    $stmt = $conn->prepare(
                        "INSERT INTO vaccines
                         (name, description, recommended_age, dose_number, next_dose_interval)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "sssii",
                        $name,
                        $description,
                        $recommendedAge,
                        $doseNumber,
                        $interval
                    );

                    $stmt->execute();
                    $stmt->close();

                    $message = "Vaccine added successfully.";
                }
            } elseif ($action === "delete") {
                $id = (int)($_POST['vaccine_id'] ?? 0);

                if ($id < 1) {
                    throw new Exception("Invalid vaccine selected.");
                }

                $stmt = $conn->prepare("DELETE FROM vaccines WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();

                if ($stmt->affected_rows === 0) {
                    throw new Exception("Vaccine not found.");
                }

                $stmt->close();
                $message = "Vaccine deleted successfully.";
            }
        } catch (mysqli_sql_exception $e) {
            if ($action === "delete") {
                $message = "This vaccine cannot be deleted because it is already linked to an appointment or vaccination record.";
            } else {
                $message = "Database error. Please check the information and try again.";
            }

            $messageType = "error";
        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

// Get vaccine statistics
$totalVaccines = 0;
$multiDoseSchedules = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM vaccines");
if ($result) {
    $totalVaccines = (int)$result->fetch_assoc()['total'];
}

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM vaccines
     WHERE next_dose_interval > 0"
);

if ($result) {
    $multiDoseSchedules = (int)$result->fetch_assoc()['total'];
}

// Get vaccine list
$vaccines = [];

$result = $conn->query(
    "SELECT id, name, description, recommended_age,
            dose_number, next_dose_interval
     FROM vaccines
     ORDER BY id DESC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vaccines[] = $row;
    }
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vaccine Inventory — ImmuniCare</title>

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

    <!-- Sidebar -->
    <aside class="stitch-sidebar">

        <div class="stitch-sidebar-top">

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

            <nav class="stitch-navigation">

                <a href="dashboard.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Overview</span>
                </a>

                <a href="vaccines.php" class="stitch-nav-link active">
                    <span class="material-symbols-outlined">vaccines</span>
                    <span>Vaccine Inventory</span>
                </a>

                <a href="wards.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">group</span>
                    <span>Ward Staff</span>
                </a>

                <a href="appointments.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">calendar_month</span>
                    <span>Clinic Schedules</span>
                </a>

                <a href="reports.php" class="stitch-nav-link">
                    <span class="material-symbols-outlined">child_care</span>
                    <span>Reports</span>
                </a>

            </nav>

        </div>

        <div class="stitch-sidebar-bottom">

            <div class="stitch-admin-info">
                <strong><?= escape($adminName) ?></strong>
                <small>System Administrator</small>
            </div>

            <a href="logout.php" class="stitch-nav-link">
                <span class="material-symbols-outlined">logout</span>
                <span>Sign Out</span>
            </a>

        </div>

    </aside>

    <!-- Main Workspace -->
    <div class="stitch-workspace">

        <!-- Header -->
        <header class="stitch-header">

            <div>
                <h1>Vaccine Inventory</h1>
                <p>Ward Vaccination Portal · <?= date("M d, Y") ?></p>
            </div>

            <button type="button" id="open-add-vaccine" class="stitch-primary-btn">
                <span class="material-symbols-outlined">add</span>
                Add Vaccine
            </button>

        </header>

        <!-- Main Content -->
        <main class="stitch-main">

            <?php if ($message !== ""): ?>
                <div class="stitch-alert <?= $messageType === 'error' ? 'stitch-alert-error' : 'stitch-alert-success' ?>">
                    <?= escape($message) ?>
                </div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <section class="stitch-summary-grid">

                <article class="stitch-summary-card">

                    <div class="stitch-summary-top">
                        <span>Registered Vaccines</span>
                        <span class="material-symbols-outlined">vaccines</span>
                    </div>

                    <p id="vaccine-count"><?= $totalVaccines ?></p>

                    <small>Stored in MySQL catalog</small>

                </article>

                <article class="stitch-summary-card">

                    <div class="stitch-summary-top">
                        <span>Multi-Dose Schedules</span>
                        <span class="material-symbols-outlined">calendar_month</span>
                    </div>

                    <p><?= $multiDoseSchedules ?></p>

                    <small>With next dose intervals</small>

                </article>

                <article class="stitch-summary-card">

                    <div class="stitch-summary-top">
                        <span>Age Coverage</span>
                        <span class="material-symbols-outlined">child_care</span>
                    </div>

                    <p>Catalog</p>

                    <small>Based on registered vaccine ages</small>

                </article>

            </section>

            <!-- Vaccine List -->
            <section class="stitch-vaccine-panel">

                <div class="stitch-panel-heading">

                    <div>
                        <h2>Vaccine List</h2>
                        <p>
                            Vaccines stored in MySQL with recommended age,
                            dose number, and next dose interval.
                        </p>
                    </div>

                    <div class="stitch-search">
                        <span class="material-symbols-outlined">search</span>

                        <input
                            type="search"
                            id="vaccine-search"
                            placeholder="Search vaccines by name..."
                            aria-label="Search vaccines by name"
                        >
                    </div>

                </div>

                <div class="stitch-table-wrapper">

                    <table class="stitch-vaccine-table">

                        <thead>
                            <tr>
                                <th>Vaccine Name</th>
                                <th>Description</th>
                                <th>Recommended Age</th>
                                <th>Dose Number</th>
                                <th>Next Dose Interval</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="vaccine-tbody">

                        <?php if (count($vaccines) > 0): ?>

                            <?php foreach ($vaccines as $vaccine): ?>

                                <tr
                                    data-id="<?= (int)$vaccine['id'] ?>"
                                    data-name="<?= escape($vaccine['name']) ?>"
                                    data-description="<?= escape($vaccine['description']) ?>"
                                    data-age="<?= escape($vaccine['recommended_age']) ?>"
                                    data-dose="<?= (int)$vaccine['dose_number'] ?>"
                                    data-interval="<?= (int)$vaccine['next_dose_interval'] ?>"
                                >

                                    <td class="vaccine-name">
                                        <?= escape($vaccine['name']) ?>
                                    </td>

                                    <td class="vaccine-description">
                                        <?= escape($vaccine['description']) ?>
                                    </td>

                                    <td>
                                        <?= escape($vaccine['recommended_age']) ?>
                                    </td>

                                    <td class="vaccine-mono">
                                        <?= (int)$vaccine['dose_number'] ?>
                                    </td>

                                    <td>
                                        <?php if ((int)$vaccine['next_dose_interval'] > 0): ?>
                                            <?= (int)$vaccine['next_dose_interval'] ?> weeks
                                        <?php else: ?>
                                            None
                                        <?php endif; ?>
                                    </td>

                                    <td class="vaccine-actions">

                                        <button
                                            type="button"
                                            class="edit-vaccine-btn"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            type="button"
                                            class="delete-vaccine-btn"
                                        >
                                            Delete
                                        </button>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr class="empty-vaccine-row">
                                <td colspan="6">
                                    No vaccines registered yet. Click "Add Vaccine" to add one.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

        <!-- Footer -->
        <footer class="stitch-footer">
            <p>© 2027 ImmuniCare</p>
            <p>Child Vaccination Management System</p>
        </footer>

    </div>

</div>


<!-- Add / Edit Vaccine Modal -->
<div id="vaccine-modal" class="stitch-modal" hidden>

    <div class="stitch-modal-box">

        <div class="stitch-modal-heading">

            <h2 id="modal-title">Add Vaccine</h2>

            <button type="button" id="close-vaccine-modal" class="stitch-close-btn">
                <span class="material-symbols-outlined">close</span>
            </button>

        </div>

        <form id="vaccine-form" method="POST" action="vaccines.php">

            <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="vaccine_id" id="vaccine-edit-id" value="">

            <div class="stitch-form-group">

                <label for="field-name">Vaccine Name</label>

                <input
                    type="text"
                    name="name"
                    id="field-name"
                    required
                    maxlength="100"
                    placeholder="Enter vaccine name"
                >

            </div>

            <div class="stitch-form-group">

                <label for="field-description">Description</label>

                <textarea
                    name="description"
                    id="field-description"
                    rows="3"
                    required
                    placeholder="Enter vaccine description"
                ></textarea>

            </div>

            <div class="stitch-form-grid">

                <div class="stitch-form-group">

                    <label for="field-age">Recommended Age</label>

                    <input
                        type="text"
                        name="recommended_age"
                        id="field-age"
                        required
                        maxlength="50"
                        placeholder="e.g. 2 months"
                    >

                </div>

                <div class="stitch-form-group">

                    <label for="field-dose">Dose Number</label>

                    <input
                        type="number"
                        name="dose_number"
                        id="field-dose"
                        min="1"
                        step="1"
                        required
                        placeholder="e.g. 1"
                    >

                </div>

                <div class="stitch-form-group">

                    <label for="field-interval">Next Dose Interval (weeks)</label>

                    <input
                        type="number"
                        name="next_dose_interval"
                        id="field-interval"
                        min="0"
                        step="1"
                        required
                        placeholder="0 = None"
                    >

                </div>

            </div>

            <div class="stitch-modal-actions">

                <button
                    type="button"
                    id="cancel-vaccine-modal"
                    class="stitch-secondary-btn"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="stitch-primary-btn"
                >
                    Save Vaccine
                </button>

            </div>

        </form>

    </div>

</div>


<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="stitch-modal" hidden>

    <div class="stitch-modal-box stitch-delete-box">

        <h2>Delete Vaccine</h2>

        <p id="delete-message">
            Are you sure you want to delete this vaccine?
        </p>

        <form method="POST" action="vaccines.php" id="delete-form">

            <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="vaccine_id" id="delete-vaccine-id">

            <div class="stitch-modal-actions">

                <button
                    type="button"
                    id="cancel-delete-btn"
                    class="stitch-secondary-btn"
                >
                    Cancel
                </button>

                <button type="submit" class="stitch-danger-btn">
                    Delete Vaccine
                </button>

            </div>

        </form>

    </div>

</div>

<script src="../js/admin.js"></script>

</body>
</html>
