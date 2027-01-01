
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

// Escape HTML output
function escapeHtml($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Status CSS class
function statusClass($status) {
    switch (strtolower((string)$status)) {
        case "approved":
            return "ward-status-approved";

        case "rejected":
            return "ward-status-rejected";

        default:
            return "ward-status-pending";
    }
}

// Handle approval and rejection
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ward_action"])) {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $message = "Invalid security token. Please refresh the page.";
        $messageType = "error";

    } else {

        $wardId = filter_input(INPUT_POST, "ward_id", FILTER_VALIDATE_INT);
        $action = $_POST["ward_action"];

        if (!$wardId || !in_array($action, ["Approved", "Rejected"], true)) {

            $message = "Invalid ward information.";
            $messageType = "error";

        } else {

            $stmt = $conn->prepare(
                "UPDATE wards SET status = ? WHERE id = ?"
            );

            if ($stmt) {

                $stmt->bind_param("si", $action, $wardId);

                if ($stmt->execute()) {
                    $message = "Ward status updated successfully.";
                    $messageType = "success";
                } else {
                    $message = "Unable to update ward status.";
                    $messageType = "error";
                }

                $stmt->close();

            } else {

                $message = "Database error while updating ward.";
                $messageType = "error";

            }
        }
    }
}

// Get ward statistics
$totalWards = 0;
$approvedWards = 0;
$pendingWards = 0;
$rejectedWards = 0;

$statsQuery = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected
    FROM wards
";

$statsResult = $conn->query($statsQuery);

if ($statsResult) {
    $stats = $statsResult->fetch_assoc();

    $totalWards = (int)($stats["total"] ?? 0);
    $approvedWards = (int)($stats["approved"] ?? 0);
    $pendingWards = (int)($stats["pending"] ?? 0);
    $rejectedWards = (int)($stats["rejected"] ?? 0);
}

// Get all wards
$wards = [];

$wardQuery = "
    SELECT id, name, email, phone, address, status, created_at
    FROM wards
    ORDER BY created_at DESC
";

$wardResult = $conn->query($wardQuery);

if ($wardResult) {
    while ($row = $wardResult->fetch_assoc()) {
        $wards[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ward Management — ImmuniCare</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <!-- Modal visibility fix -->
    <style>
        .ward-modal[hidden] {
            display: none !important;
        }

        .ward-modal:not([hidden]) {
            display: flex;
        }
    </style>
</head>

<body class="ward-admin-body">

<div class="ward-admin-layout">

    <!-- Shared Admin Sidebar -->
    <?php
        $activePage = "wards";
        require __DIR__ . "/sidebar.php";
    ?>

    <!-- Main Workspace -->
    <main class="ward-main-workspace">

        <!-- Header -->
        <header class="ward-page-header">

            <div class="ward-header-left">

                <button
                    type="button"
                    id="admin-shared-open"
                    class="admin-mobile-menu"
                    aria-label="Open navigation"
                    aria-controls="admin-shared-sidebar"
                    aria-expanded="false">

                    <span class="material-symbols-outlined">menu</span>

                </button>

                <div>
                    <h1>Ward Management</h1>
                    <p>Manage and review registered vaccination wards.</p>
                </div>

            </div>

        </header>

        <section class="ward-page-content">

            <!-- Notification -->
            <?php if (!empty($message)): ?>

                <div class="ward-notification <?php echo $messageType === "success" ? "success" : "error"; ?>">

                    <span class="material-symbols-outlined">
                        <?php echo $messageType === "success" ? "check_circle" : "error"; ?>
                    </span>

                    <?php echo escapeHtml($message); ?>

                </div>

            <?php endif; ?>

            <!-- Statistics -->
            <div class="ward-statistics">

                <div class="ward-stat-card">
                    <div>
                        <p>Total Wards</p>
                        <h2><?php echo $totalWards; ?></h2>
                    </div>
                    <span class="material-symbols-outlined">local_hospital</span>
                </div>

                <div class="ward-stat-card">
                    <div>
                        <p>Approved Wards</p>
                        <h2><?php echo $approvedWards; ?></h2>
                    </div>
                    <span class="material-symbols-outlined">verified</span>
                </div>

                <div class="ward-stat-card">
                    <div>
                        <p>Pending Requests</p>
                        <h2><?php echo $pendingWards; ?></h2>
                    </div>
                    <span class="material-symbols-outlined">pending_actions</span>
                </div>

                <div class="ward-stat-card">
                    <div>
                        <p>Rejected Wards</p>
                        <h2><?php echo $rejectedWards; ?></h2>
                    </div>
                    <span class="material-symbols-outlined">cancel</span>
                </div>

            </div>

            <!-- Registered Wards -->
            <section class="ward-list-section">

                <div class="ward-list-header">

                    <div>
                        <h2>Registered Wards</h2>
                        <p>View and manage all vaccination ward registrations.</p>
                    </div>

                    <div class="ward-search-box">

                        <span class="material-symbols-outlined">search</span>

                        <input
                            type="text"
                            id="wardSearch"
                            placeholder="Search wards..."
                            autocomplete="off">

                    </div>

                </div>

                <!-- Ward Table -->
                <div class="ward-table-wrapper">

                    <table class="ward-table">

                        <thead>
                            <tr>
                                <th>Ward</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody id="wardTableBody">

                            <?php if (count($wards) > 0): ?>

                                <?php foreach ($wards as $ward): ?>

                                    <?php
                                        $wardDate = !empty($ward["created_at"])
                                            ? date("M d, Y", strtotime($ward["created_at"]))
                                            : "N/A";
                                    ?>

                                    <tr class="ward-row">

                                        <td>
                                            <div class="ward-name-cell">
                                                <strong>
                                                    <?php echo escapeHtml($ward["name"]); ?>
                                                </strong>
                                                <small>
                                                    ID: <?php echo (int)$ward["id"]; ?>
                                                </small>
                                            </div>
                                        </td>

                                        <td><?php echo escapeHtml($ward["email"]); ?></td>

                                        <td><?php echo escapeHtml($ward["phone"]); ?></td>

                                        <td><?php echo escapeHtml($ward["address"]); ?></td>

                                        <td>
                                            <span class="ward-status <?php echo statusClass($ward["status"]); ?>">
                                                <?php echo escapeHtml($ward["status"]); ?>
                                            </span>
                                        </td>

                                        <td><?php echo escapeHtml($wardDate); ?></td>

                                        <td>

                                            <div class="ward-action-buttons">

                                                <!-- View Details -->
                                                <button
                                                    type="button"
                                                    class="ward-action-view"
                                                    data-ward-id="<?php echo (int)$ward["id"]; ?>"
                                                    data-ward-name="<?php echo escapeHtml($ward["name"]); ?>"
                                                    data-ward-email="<?php echo escapeHtml($ward["email"]); ?>"
                                                    data-ward-phone="<?php echo escapeHtml($ward["phone"]); ?>"
                                                    data-ward-address="<?php echo escapeHtml($ward["address"]); ?>"
                                                    data-ward-status="<?php echo escapeHtml($ward["status"]); ?>"
                                                    data-ward-date="<?php echo escapeHtml($wardDate); ?>"
                                                    title="View ward details">

                                                    <span class="material-symbols-outlined">visibility</span>

                                                </button>

                                                <!-- Approve -->
                                                <?php if ($ward["status"] !== "Approved"): ?>

                                                    <form method="POST" class="ward-action-form">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?php echo escapeHtml($_SESSION["csrf_token"]); ?>">

                                                        <input
                                                            type="hidden"
                                                            name="ward_id"
                                                            value="<?php echo (int)$ward["id"]; ?>">

                                                        <input
                                                            type="hidden"
                                                            name="ward_action"
                                                            value="Approved">

                                                        <button
                                                            type="submit"
                                                            class="ward-action-approve"
                                                            title="Approve ward"
                                                            onclick="return confirm('Are you sure you want to approve this ward?')">

                                                            <span class="material-symbols-outlined">check</span>

                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                                <!-- Reject -->
                                                <?php if ($ward["status"] !== "Rejected"): ?>

                                                    <form method="POST" class="ward-action-form">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?php echo escapeHtml($_SESSION["csrf_token"]); ?>">

                                                        <input
                                                            type="hidden"
                                                            name="ward_id"
                                                            value="<?php echo (int)$ward["id"]; ?>">

                                                        <input
                                                            type="hidden"
                                                            name="ward_action"
                                                            value="Rejected">

                                                        <button
                                                            type="submit"
                                                            class="ward-action-reject"
                                                            title="Reject ward"
                                                            onclick="return confirm('Are you sure you want to reject this ward?')">

                                                            <span class="material-symbols-outlined">close</span>

                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="ward-empty-state">
                                        <span class="material-symbols-outlined">domain_disabled</span>
                                        <p>No wards have registered yet.</p>
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                    <p id="wardNoResults" class="ward-no-results" hidden>
                        No matching wards found.
                    </p>

                </div>

            </section>

        </section>

    </main>

</div>


<!-- Ward Details Modal -->
<div
    class="ward-modal"
    id="wardDetailsModal"
    aria-hidden="true"
    hidden>

    <div class="ward-modal-content">

        <div class="ward-modal-header">

            <div>
                <h2>Ward Details</h2>
                <p>Registration information</p>
            </div>

            <button
                type="button"
                id="closeWardModal"
                aria-label="Close modal">

                <span class="material-symbols-outlined">close</span>

            </button>

        </div>

        <div class="ward-detail-grid">

            <div>
                <small>Ward ID</small>
                <strong id="detailWardId">-</strong>
            </div>

            <div>
                <small>Ward Name</small>
                <strong id="detailWardName">-</strong>
            </div>

            <div>
                <small>Email Address</small>
                <strong id="detailWardEmail">-</strong>
            </div>

            <div>
                <small>Phone Number</small>
                <strong id="detailWardPhone">-</strong>
            </div>

            <div>
                <small>Address</small>
                <strong id="detailWardAddress">-</strong>
            </div>

            <div>
                <small>Status</small>
                <strong id="detailWardStatus">-</strong>
            </div>

            <div>
                <small>Registration Date</small>
                <strong id="detailWardDate">-</strong>
            </div>

        </div>

        <div class="ward-modal-footer">

            <button type="button" id="closeWardModalFooter">
                Close
            </button>

        </div>

    </div>

</div>


<!-- Shared Sidebar JavaScript -->
<script src="../js/admin-sidebar.js"></script>

<!-- Ward Page JavaScript -->
<script>
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // WARD SEARCH
    // =====================================

    const searchInput = document.getElementById("wardSearch");
    const tableBody = document.getElementById("wardTableBody");
    const noResults = document.getElementById("wardNoResults");

    if (searchInput && tableBody) {

        searchInput.addEventListener("input", function () {

            const searchValue = this.value.toLowerCase().trim();
            const rows = tableBody.querySelectorAll(".ward-row");

            let visibleCount = 0;

            rows.forEach(function (row) {

                const matches = row.textContent.toLowerCase().includes(searchValue);

                row.style.display = matches ? "" : "none";

                if (matches) {
                    visibleCount++;
                }

            });

            if (noResults) {
                noResults.hidden = visibleCount !== 0;
            }

        });

    }


    // =====================================
    // WARD DETAILS MODAL
    // =====================================

    const modal = document.getElementById("wardDetailsModal");

    const closeButton = document.getElementById("closeWardModal");

    const footerCloseButton = document.getElementById("closeWardModalFooter");


    // Open modal
    document.querySelectorAll(".ward-action-view").forEach(function (button) {

        button.addEventListener("click", function () {

            document.getElementById("detailWardId").textContent =
                button.getAttribute("data-ward-id") || "-";

            document.getElementById("detailWardName").textContent =
                button.getAttribute("data-ward-name") || "-";

            document.getElementById("detailWardEmail").textContent =
                button.getAttribute("data-ward-email") || "-";

            document.getElementById("detailWardPhone").textContent =
                button.getAttribute("data-ward-phone") || "-";

            document.getElementById("detailWardAddress").textContent =
                button.getAttribute("data-ward-address") || "-";

            document.getElementById("detailWardStatus").textContent =
                button.getAttribute("data-ward-status") || "-";

            document.getElementById("detailWardDate").textContent =
                button.getAttribute("data-ward-date") || "-";

            modal.hidden = false;
            modal.setAttribute("aria-hidden", "false");

        });

    });


    // One function for every closing method
    function closeWardDetailsModal() {

        modal.hidden = true;
        modal.setAttribute("aria-hidden", "true");

    }


    // X button
    closeButton.addEventListener("click", function () {
        closeWardDetailsModal();
    });


    // Bottom Close button
    footerCloseButton.addEventListener("click", function () {
        closeWardDetailsModal();
    });


    // Click outside the modal content
    modal.addEventListener("click", function (event) {

        if (event.target === modal) {
            closeWardDetailsModal();
        }

    });


    // Escape key
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape" && !modal.hidden) {
            closeWardDetailsModal();
        }

    });

});
</script>

</body>
</html>
