
<?php
session_start();

require_once "../config/database.php";

// =============================================
// ADMIN SESSION PROTECTION
// =============================================

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['admin_name'] ?? "Administrator";


// =============================================
// HELPER FUNCTIONS
// =============================================

function reportEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}


// Validate a date in YYYY-MM-DD format.
function reportValidDate($value) {

    if ($value === "") {
        return "";
    }

    $date = DateTime::createFromFormat("!Y-m-d", $value);
    $errors = DateTime::getLastErrors();

    if (
        !$date ||
        ($errors !== false && (
            $errors['warning_count'] > 0 ||
            $errors['error_count'] > 0
        )) ||
        $date->format("Y-m-d") !== $value
    ) {
        return false;
    }

    return $value;
}


// Execute a prepared SELECT query and return all rows.
function reportFetchAll($conn, $sql, $types = "", $params = []) {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    if ($types !== "") {

        $bindArgs = [];
        $bindArgs[] = $types;

        foreach ($params as $key => &$value) {
            $bindArgs[] = &$value;
        }

        unset($value);

        if (!call_user_func_array([$stmt, "bind_param"], $bindArgs)) {
            $stmt->close();
            return false;
        }
    }

    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }

    $result = $stmt->get_result();

    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $stmt->close();

    return $rows;
}


// Build optional report filters safely.
function reportBuildWhere(
    $dateColumn,
    $wardColumn,
    $vaccineColumn,
    $startDate,
    $endDate,
    $wardId,
    $vaccineId,
    &$types,
    &$params
) {

    $conditions = [];

    if ($startDate !== "") {
        $conditions[] = "$dateColumn >= ?";
        $types .= "s";
        $params[] = $startDate;
    }

    if ($endDate !== "") {
        $conditions[] = "$dateColumn <= ?";
        $types .= "s";
        $params[] = $endDate;
    }

    if ($wardId > 0) {
        $conditions[] = "$wardColumn = ?";
        $types .= "i";
        $params[] = $wardId;
    }

    if ($vaccineId > 0) {
        $conditions[] = "$vaccineColumn = ?";
        $types .= "i";
        $params[] = $vaccineId;
    }

    return empty($conditions)
        ? ""
        : " WHERE " . implode(" AND ", $conditions);
}


// Return a CSS width percentage for bar charts.
function reportBarWidth($value, $maximum) {

    if ($maximum <= 0 || $value <= 0) {
        return 0;
    }

    return min(100, max(3, ($value / $maximum) * 100));
}


// =============================================
// GET FILTER VALUES
// =============================================

$filterError = "";

$startDateInput = trim($_GET['start_date'] ?? "");
$endDateInput = trim($_GET['end_date'] ?? "");

$startDate = reportValidDate($startDateInput);
$endDate = reportValidDate($endDateInput);


// Validate dates.
if ($startDate === false || $endDate === false) {

    $filterError = "Please select valid start and end dates.";

    $startDate = "";
    $endDate = "";

}


// Start date must not be later than end date.
if (
    $startDate !== "" &&
    $endDate !== "" &&
    $startDate > $endDate
) {

    $filterError = "Start date cannot be later than end date.";

    $startDate = "";
    $endDate = "";

}


// Validate ward ID.
$wardId = filter_var(
    $_GET['ward_id'] ?? 0,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0]]
);

$wardId = ($wardId === false) ? 0 : (int) $wardId;


// Validate vaccine ID.
$vaccineId = filter_var(
    $_GET['vaccine_id'] ?? 0,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0]]
);

$vaccineId = ($vaccineId === false) ? 0 : (int) $vaccineId;


// =============================================
// LOAD FILTER OPTIONS
// =============================================

$wardOptions = reportFetchAll(
    $conn,
    "SELECT id, name FROM wards ORDER BY name ASC"
);

$vaccineOptions = reportFetchAll(
    $conn,
    "SELECT id, name FROM vaccines ORDER BY name ASC"
);

if ($wardOptions === false || $vaccineOptions === false) {

    $filterError = "Unable to load report filter options.";

    $wardOptions = [];
    $vaccineOptions = [];

}


// Check whether selected filter IDs exist.
if ($wardId > 0) {

    $wardExists = false;

    foreach ($wardOptions as $ward) {
        if ((int) $ward['id'] === $wardId) {
            $wardExists = true;
            break;
        }
    }

    if (!$wardExists) {
        $wardId = 0;
    }

}


if ($vaccineId > 0) {

    $vaccineExists = false;

    foreach ($vaccineOptions as $vaccine) {
        if ((int) $vaccine['id'] === $vaccineId) {
            $vaccineExists = true;
            break;
        }
    }

    if (!$vaccineExists) {
        $vaccineId = 0;
    }

}


// =============================================
// GLOBAL SUMMARY COUNTS
// =============================================

$totalWards = 0;
$totalVaccines = 0;

$globalWardResult = reportFetchAll(
    $conn,
    "SELECT COUNT(*) AS total FROM wards"
);

$globalVaccineResult = reportFetchAll(
    $conn,
    "SELECT COUNT(*) AS total FROM vaccines"
);

if ($globalWardResult !== false) {
    $totalWards = (int) ($globalWardResult[0]['total'] ?? 0);
}

if ($globalVaccineResult !== false) {
    $totalVaccines = (int) ($globalVaccineResult[0]['total'] ?? 0);
}


// =============================================
// APPOINTMENT STATUS REPORT
// Filters use appointment_date.
// =============================================

$appointmentTypes = "";
$appointmentParams = [];

$appointmentWhere = reportBuildWhere(
    "a.appointment_date",
    "a.ward_id",
    "a.vaccine_id",
    $startDate,
    $endDate,
    $wardId,
    $vaccineId,
    $appointmentTypes,
    $appointmentParams
);

$appointmentStats = [
    "total" => 0,
    "pending" => 0,
    "approved" => 0,
    "rejected" => 0,
    "completed" => 0
];


$appointmentStatsResult = reportFetchAll(
    $conn,

    "SELECT
        COUNT(*) AS total,

        COALESCE(SUM(a.status = 'Pending'), 0) AS pending,

        COALESCE(SUM(a.status = 'Approved'), 0) AS approved,

        COALESCE(SUM(a.status = 'Rejected'), 0) AS rejected,

        COALESCE(SUM(a.status = 'Completed'), 0) AS completed

     FROM appointments a
     $appointmentWhere",

    $appointmentTypes,
    $appointmentParams
);


if ($appointmentStatsResult !== false && !empty($appointmentStatsResult)) {

    $appointmentStats = [
        "total" => (int) $appointmentStatsResult[0]['total'],
        "pending" => (int) $appointmentStatsResult[0]['pending'],
        "approved" => (int) $appointmentStatsResult[0]['approved'],
        "rejected" => (int) $appointmentStatsResult[0]['rejected'],
        "completed" => (int) $appointmentStatsResult[0]['completed']
    ];

}


// =============================================
// VACCINATION RECORD FILTERS
// Filters use vaccination_date.
// =============================================

$vaccinationTypes = "";
$vaccinationParams = [];

$vaccinationWhere = reportBuildWhere(
    "vr.vaccination_date",
    "vr.ward_id",
    "vr.vaccine_id",
    $startDate,
    $endDate,
    $wardId,
    $vaccineId,
    $vaccinationTypes,
    $vaccinationParams
);


// =============================================
// COMPLETED VACCINATION COUNT
// =============================================

$totalCompletedVaccinations = 0;

$vaccinationCountResult = reportFetchAll(
    $conn,

    "SELECT COUNT(*) AS total
     FROM vaccination_records vr
     $vaccinationWhere",

    $vaccinationTypes,
    $vaccinationParams
);

if ($vaccinationCountResult !== false) {
    $totalCompletedVaccinations = (int) (
        $vaccinationCountResult[0]['total'] ?? 0
    );
}


// =============================================
// VACCINATIONS GROUPED BY VACCINE
// =============================================

$vaccinationsByVaccine = reportFetchAll(
    $conn,

    "SELECT
        v.id,
        v.name,
        COUNT(vr.id) AS total

     FROM vaccination_records vr

     INNER JOIN vaccines v
        ON vr.vaccine_id = v.id

     $vaccinationWhere

     GROUP BY v.id, v.name

     ORDER BY total DESC, v.name ASC

     LIMIT 10",

    $vaccinationTypes,
    $vaccinationParams
);

if ($vaccinationsByVaccine === false) {
    $vaccinationsByVaccine = [];
}


// =============================================
// VACCINATIONS GROUPED BY WARD
// =============================================

$vaccinationsByWard = reportFetchAll(
    $conn,

    "SELECT
        w.id,
        w.name,
        COUNT(vr.id) AS total

     FROM vaccination_records vr

     INNER JOIN wards w
        ON vr.ward_id = w.id

     $vaccinationWhere

     GROUP BY w.id, w.name

     ORDER BY total DESC, w.name ASC

     LIMIT 10",

    $vaccinationTypes,
    $vaccinationParams
);

if ($vaccinationsByWard === false) {
    $vaccinationsByWard = [];
}


// =============================================
// DETAILED VACCINATION REPORT
// =============================================

$detailedReport = reportFetchAll(
    $conn,

    "SELECT
        w.id AS ward_id,
        w.name AS ward_name,

        v.id AS vaccine_id,
        v.name AS vaccine_name,

        COUNT(vr.id) AS total_vaccinations,

        MAX(vr.vaccination_date) AS latest_vaccination_date

     FROM vaccination_records vr

     INNER JOIN wards w
        ON vr.ward_id = w.id

     INNER JOIN vaccines v
        ON vr.vaccine_id = v.id

     $vaccinationWhere

     GROUP BY
        w.id,
        w.name,
        v.id,
        v.name

     ORDER BY w.name ASC, v.name ASC",

    $vaccinationTypes,
    $vaccinationParams
);

if ($detailedReport === false) {
    $detailedReport = [];
}


// =============================================
// CHART MAXIMUM VALUES
// =============================================

$maxVaccineCount = 0;

foreach ($vaccinationsByVaccine as $item) {
    $maxVaccineCount = max(
        $maxVaccineCount,
        (int) $item['total']
    );
}

$maxWardCount = 0;

foreach ($vaccinationsByWard as $item) {
    $maxWardCount = max(
        $maxWardCount,
        (int) $item['total']
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports &amp; Analytics — ImmuniCare</title>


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


<body class="admin-reports-page">

<div class="ar-layout">

    <!-- SHARED ADMIN SIDEBAR -->
    <?php
        $activePage = "reports";
        require __DIR__ . "/sidebar.php";
    ?>


    <!-- MAIN WORKSPACE -->
    <div class="ar-workspace">


        <!-- HEADER -->
        <header class="ar-header">


            <div class="ar-header-left">

                <!-- Shared Mobile Sidebar Button -->
                <button
                    type="button"
                    id="admin-shared-open"
                    class="ar-menu-button admin-mobile-menu"
                    aria-label="Open navigation menu"
                    aria-controls="admin-shared-sidebar"
                    aria-expanded="false"
                >

                    <span class="material-symbols-outlined">
                        menu
                    </span>

                </button>


                <div class="ar-header-heading">

                    <h1>Reports &amp; Analytics</h1>

                    <p>
                        System-wide vaccination coverage, appointment status, and ward performance
                    </p>

                </div>

            </div>



            <!-- Report Actions -->
            <div class="ar-header-actions">

                <button
                    type="button"
                    id="print-report-btn"
                    class="ar-print-button"
                >

                    <span class="material-symbols-outlined">
                        print
                    </span>

                    <span>Print Report</span>

                </button>



                <form
                    method="GET"
                    action="export_reports_csv.php"
                    id="csv-export-form"
                >

                    <input
                        type="hidden"
                        name="start_date"
                        id="export-start-date"
                        value="<?php echo reportEscape($startDate); ?>"
                    >

                    <input
                        type="hidden"
                        name="end_date"
                        id="export-end-date"
                        value="<?php echo reportEscape($endDate); ?>"
                    >

                    <input
                        type="hidden"
                        name="ward_id"
                        id="export-ward-id"
                        value="<?php echo $wardId; ?>"
                    >

                    <input
                        type="hidden"
                        name="vaccine_id"
                        id="export-vaccine-id"
                        value="<?php echo $vaccineId; ?>"
                    >


                    <button type="submit" class="ar-export-button">

                        <span class="material-symbols-outlined">
                            download
                        </span>

                        <span>Export CSV</span>

                    </button>

                </form>

            </div>

        </header>




        <!-- MAIN CONTENT -->
        <main id="reports" class="ar-main">



            <!-- Filter Error -->
            <?php if (!empty($filterError)): ?>

                <div class="ar-alert ar-alert-error">

                    <span class="material-symbols-outlined">
                        error
                    </span>

                    <span><?php echo reportEscape($filterError); ?></span>

                </div>

            <?php endif; ?>



            <!-- REPORT FILTERS -->
            <section class="ar-panel">

                <div class="ar-panel-heading">

                    <h2>Filter Reports</h2>

                    <p>
                        Narrow statistics and report rows by date range, ward, or vaccine.
                    </p>

                </div>



                <form
                    id="reports-filter-form"
                    method="GET"
                    action="reports.php"
                    class="ar-filter-form"
                >


                    <!-- Start Date -->
                    <div class="ar-filter-group">

                        <label for="filter-start-date">
                            Start Date
                        </label>

                        <input
                            id="filter-start-date"
                            name="start_date"
                            type="date"
                            value="<?php echo reportEscape($startDate); ?>"
                        >

                    </div>



                    <!-- End Date -->
                    <div class="ar-filter-group">

                        <label for="filter-end-date">
                            End Date
                        </label>

                        <input
                            id="filter-end-date"
                            name="end_date"
                            type="date"
                            value="<?php echo reportEscape($endDate); ?>"
                        >

                    </div>



                    <!-- Ward -->
                    <div class="ar-filter-group">

                        <label for="filter-ward">
                            Ward
                        </label>

                        <select id="filter-ward" name="ward_id">

                            <option value="0">
                                All Wards
                            </option>


                            <?php foreach ($wardOptions as $ward): ?>

                                <option
                                    value="<?php echo (int) $ward['id']; ?>"
                                    <?php echo $wardId === (int) $ward['id'] ? 'selected' : ''; ?>
                                >
                                    <?php echo reportEscape($ward['name']); ?>
                                </option>

                            <?php endforeach; ?>


                        </select>

                    </div>



                    <!-- Vaccine -->
                    <div class="ar-filter-group">

                        <label for="filter-vaccine">
                            Vaccine
                        </label>

                        <select id="filter-vaccine" name="vaccine_id">

                            <option value="0">
                                All Vaccines
                            </option>


                            <?php foreach ($vaccineOptions as $vaccine): ?>

                                <option
                                    value="<?php echo (int) $vaccine['id']; ?>"
                                    <?php echo $vaccineId === (int) $vaccine['id'] ? 'selected' : ''; ?>
                                >
                                    <?php echo reportEscape($vaccine['name']); ?>
                                </option>

                            <?php endforeach; ?>


                        </select>

                    </div>



                    <!-- Filter Buttons -->
                    <div class="ar-filter-actions">

                        <button type="submit" class="ar-apply-button">
                            Apply Filters
                        </button>

                        <a href="reports.php" class="ar-reset-button">
                            Reset
                        </a>

                    </div>


                </form>


                <p class="ar-filter-note">
                    Appointment statistics use appointment dates. Vaccination reports use actual vaccination dates.
                    Total registered wards and vaccines are system-wide counts.
                </p>

            </section>




            <!-- SUMMARY STATISTICS -->
            <section
                class="ar-summary-grid"
                aria-label="Summary statistics"
            >


                <!-- Total Wards -->
                <article class="ar-stat-card">

                    <div class="ar-stat-top">

                        <span>Total Wards</span>

                        <span class="material-symbols-outlined">
                            local_hospital
                        </span>

                    </div>

                    <p class="ar-stat-number">
                        <?php echo $totalWards; ?>
                    </p>

                    <p class="ar-stat-description">
                        Registered wards in MySQL
                    </p>

                </article>



                <!-- Total Vaccines -->
                <article class="ar-stat-card">

                    <div class="ar-stat-top">

                        <span>Total Vaccines</span>

                        <span class="material-symbols-outlined">
                            vaccines
                        </span>

                    </div>

                    <p class="ar-stat-number">
                        <?php echo $totalVaccines; ?>
                    </p>

                    <p class="ar-stat-description">
                        Vaccines in the catalogue
                    </p>

                </article>



                <!-- Total Appointments -->
                <article class="ar-stat-card">

                    <div class="ar-stat-top">

                        <span>Total Appointments</span>

                        <span class="material-symbols-outlined">
                            event_note
                        </span>

                    </div>

                    <p class="ar-stat-number">
                        <?php echo $appointmentStats['total']; ?>
                    </p>

                    <p class="ar-stat-description">
                        Matching appointment records
                    </p>

                </article>



                <!-- Completed Vaccinations -->
                <article class="ar-stat-card">

                    <div class="ar-stat-top">

                        <span>Completed Vaccinations</span>

                        <span class="material-symbols-outlined">
                            verified
                        </span>

                    </div>

                    <p class="ar-stat-number">
                        <?php echo $totalCompletedVaccinations; ?>
                    </p>

                    <p class="ar-stat-description">
                        Administered doses recorded
                    </p>

                </article>


            </section>




            <!-- APPOINTMENT STATUS REPORT -->
            <section class="ar-panel">


                <div class="ar-panel-heading">

                    <h2>Appointment Status Report</h2>

                    <p>
                        Distribution of appointment records by current workflow status.
                    </p>

                </div>



                <div class="ar-status-grid">


                    <!-- Pending -->
                    <article class="ar-status-card">

                        <div>

                            <span class="ar-status-badge ar-status-pending">
                                Pending
                            </span>

                            <span class="material-symbols-outlined ar-status-icon">
                                schedule
                            </span>

                        </div>

                        <p>
                            <?php echo $appointmentStats['pending']; ?>
                        </p>

                    </article>



                    <!-- Approved -->
                    <article class="ar-status-card">

                        <div>

                            <span class="ar-status-badge ar-status-approved">
                                Approved
                            </span>

                            <span class="material-symbols-outlined ar-status-icon">
                                event_available
                            </span>

                        </div>

                        <p>
                            <?php echo $appointmentStats['approved']; ?>
                        </p>

                    </article>



                    <!-- Rejected -->
                    <article class="ar-status-card">

                        <div>

                            <span class="ar-status-badge ar-status-rejected">
                                Rejected
                            </span>

                            <span class="material-symbols-outlined ar-status-icon">
                                cancel
                            </span>

                        </div>

                        <p>
                            <?php echo $appointmentStats['rejected']; ?>
                        </p>

                    </article>



                    <!-- Completed -->
                    <article class="ar-status-card">

                        <div>

                            <span class="ar-status-badge ar-status-completed">
                                Completed
                            </span>

                            <span class="material-symbols-outlined ar-status-icon">
                                check_circle
                            </span>

                        </div>

                        <p>
                            <?php echo $appointmentStats['completed']; ?>
                        </p>

                    </article>


                </div>

            </section>




            <!-- VACCINATION ANALYTICS -->
            <section class="ar-chart-grid">



                <!-- Vaccinations by Vaccine -->
                <article class="ar-panel ar-chart-panel">

                    <div class="ar-panel-heading ar-chart-heading">

                        <div>

                            <h2>Vaccinations by Vaccine</h2>

                            <p>
                                Completed doses grouped by vaccine type.
                            </p>

                        </div>

                        <span class="material-symbols-outlined">
                            bar_chart
                        </span>

                    </div>



                    <div class="ar-chart-content">


                        <?php if (empty($vaccinationsByVaccine)): ?>

                            <div class="ar-chart-empty">

                                <span class="material-symbols-outlined">
                                    bar_chart
                                </span>

                                <p>No vaccination records available for the selected filters.</p>

                            </div>


                        <?php else: ?>


                            <?php foreach ($vaccinationsByVaccine as $item): ?>

                                <div class="ar-bar-row">

                                    <div class="ar-bar-label">

                                        <span>
                                            <?php echo reportEscape($item['name']); ?>
                                        </span>

                                        <strong>
                                            <?php echo (int) $item['total']; ?>
                                        </strong>

                                    </div>


                                    <div class="ar-bar-track">

                                        <div
                                            class="ar-bar-fill"
                                            style="width: <?php echo reportBarWidth(
                                                (int) $item['total'],
                                                $maxVaccineCount
                                            ); ?>%;"
                                        ></div>

                                    </div>

                                </div>

                            <?php endforeach; ?>


                        <?php endif; ?>


                    </div>

                </article>




                <!-- Vaccinations by Ward -->
                <article class="ar-panel ar-chart-panel">

                    <div class="ar-panel-heading ar-chart-heading">

                        <div>

                            <h2>Vaccinations by Ward</h2>

                            <p>
                                Completed doses grouped by registered ward.
                            </p>

                        </div>

                        <span class="material-symbols-outlined">
                            leaderboard
                        </span>

                    </div>



                    <div class="ar-chart-content">


                        <?php if (empty($vaccinationsByWard)): ?>

                            <div class="ar-chart-empty">

                                <span class="material-symbols-outlined">
                                    leaderboard
                                </span>

                                <p>No ward vaccination records available for the selected filters.</p>

                            </div>


                        <?php else: ?>


                            <?php foreach ($vaccinationsByWard as $item): ?>

                                <div class="ar-bar-row">

                                    <div class="ar-bar-label">

                                        <span>
                                            <?php echo reportEscape($item['name']); ?>
                                        </span>

                                        <strong>
                                            <?php echo (int) $item['total']; ?>
                                        </strong>

                                    </div>


                                    <div class="ar-bar-track">

                                        <div
                                            class="ar-bar-fill ar-bar-fill-secondary"
                                            style="width: <?php echo reportBarWidth(
                                                (int) $item['total'],
                                                $maxWardCount
                                            ); ?>%;"
                                        ></div>

                                    </div>

                                </div>

                            <?php endforeach; ?>


                        <?php endif; ?>


                    </div>

                </article>


            </section>




            <!-- DETAILED REPORT -->
            <section class="ar-panel">


                <div class="ar-panel-heading">

                    <h2>Detailed Report</h2>

                    <p>
                        Ward and vaccine vaccination totals loaded from MySQL.
                    </p>

                </div>



                <div class="ar-table-wrapper">

                    <table class="ar-table">

                        <thead>

                            <tr>

                                <th>Ward Name</th>

                                <th>Vaccine Name</th>

                                <th>Total Vaccinations</th>

                                <th>Latest Vaccination Date</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($detailedReport)): ?>

                                <tr>

                                    <td colspan="4">

                                        <div class="ar-empty-state">

                                            <span class="material-symbols-outlined">
                                                database
                                            </span>

                                            <strong>No report records found</strong>

                                            <p>
                                                Vaccination summaries will appear here when matching records exist.
                                            </p>

                                        </div>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($detailedReport as $record): ?>

                                    <tr>

                                        <td>
                                            <?php echo reportEscape($record['ward_name']); ?>
                                        </td>


                                        <td>
                                            <?php echo reportEscape($record['vaccine_name']); ?>
                                        </td>


                                        <td class="ar-count-cell">
                                            <?php echo (int) $record['total_vaccinations']; ?>
                                        </td>


                                        <td>
                                            <?php
                                                echo reportEscape(
                                                    $record['latest_vaccination_date']
                                                        ? date(
                                                            "d M Y",
                                                            strtotime($record['latest_vaccination_date'])
                                                        )
                                                        : "—"
                                                );
                                            ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>


                            <?php endif; ?>


                        </tbody>

                    </table>

                </div>


                <div class="ar-table-footer">

                    <span>
                        Showing <?php echo count($detailedReport); ?> grouped report rows.
                    </span>

                    <span>
                        Completed vaccination records only.
                    </span>

                </div>


            </section>



        </main>




        <!-- FOOTER -->
        <footer class="ar-footer">

            <p>© 2027 ImmuniCare</p>

            <p>Child Vaccination Management System</p>

        </footer>


    </div>

</div>



<!-- External JavaScript -->
<script src="../js/reports.js"></script>
<script src="../js/admin-sidebar.js"></script>

</body>
</html>
