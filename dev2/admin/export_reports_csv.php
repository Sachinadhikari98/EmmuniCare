
<?php
session_start();

require_once "../config/database.php";

// =====================================
// ADMIN AUTHENTICATION
// =====================================

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}


// =====================================
// DATE VALIDATION
// =====================================

function csvValidDate($value) {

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


$startDate = csvValidDate(trim($_GET['start_date'] ?? ""));
$endDate = csvValidDate(trim($_GET['end_date'] ?? ""));

if ($startDate === false || $endDate === false) {
    die("Invalid report date.");
}

if (
    $startDate !== "" &&
    $endDate !== "" &&
    $startDate > $endDate
) {
    die("Start date cannot be later than end date.");
}


// =====================================
// FILTER VALIDATION
// =====================================

$wardId = filter_var(
    $_GET['ward_id'] ?? 0,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0]]
);

$vaccineId = filter_var(
    $_GET['vaccine_id'] ?? 0,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0]]
);

if ($wardId === false || $vaccineId === false) {
    die("Invalid report filter.");
}

$wardId = (int) $wardId;
$vaccineId = (int) $vaccineId;


// Verify selected ward.
if ($wardId > 0) {

    $check = $conn->prepare(
        "SELECT id FROM wards WHERE id = ? LIMIT 1"
    );

    if (!$check) {
        die("Unable to validate ward filter.");
    }

    $check->bind_param("i", $wardId);
    $check->execute();

    $exists = $check->get_result()->num_rows > 0;

    $check->close();

    if (!$exists) {
        die("Selected ward does not exist.");
    }
}


// Verify selected vaccine.
if ($vaccineId > 0) {

    $check = $conn->prepare(
        "SELECT id FROM vaccines WHERE id = ? LIMIT 1"
    );

    if (!$check) {
        die("Unable to validate vaccine filter.");
    }

    $check->bind_param("i", $vaccineId);
    $check->execute();

    $exists = $check->get_result()->num_rows > 0;

    $check->close();

    if (!$exists) {
        die("Selected vaccine does not exist.");
    }
}


// =====================================
// REUSABLE QUERY EXECUTION
// =====================================

function csvExecuteQuery($conn, $sql, $types, $params) {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Unable to prepare report query.");
    }

    if ($types !== "") {

        $bindArgs = [$types];

        foreach ($params as &$value) {
            $bindArgs[] = &$value;
        }

        unset($value);

        if (!call_user_func_array(
            [$stmt, "bind_param"],
            $bindArgs
        )) {
            $stmt->close();
            die("Unable to apply report filters.");
        }
    }

    if (!$stmt->execute()) {
        $stmt->close();
        die("Unable to generate report.");
    }

    $result = $stmt->get_result();

    if (!$result) {
        $stmt->close();
        die("Unable to retrieve report data.");
    }

    $rows = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $rows;
}


// =====================================
// CSV FILTER BUILDER
// =====================================

function csvBuildConditions(
    $dateColumn,
    $dateStart,
    $dateEnd,
    $wardId,
    $vaccineId,
    $wardColumn,
    $vaccineColumn
) {

    $conditions = [];
    $types = "";
    $params = [];

    if ($dateStart !== "") {
        $conditions[] = "$dateColumn >= ?";
        $types .= "s";
        $params[] = $dateStart;
    }

    if ($dateEnd !== "") {
        $conditions[] = "$dateColumn <= ?";
        $types .= "s";
        $params[] = $dateEnd;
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

    $where = empty($conditions)
        ? ""
        : " WHERE " . implode(" AND ", $conditions);

    return [
        "where" => $where,
        "types" => $types,
        "params" => $params
    ];
}


// =====================================
// APPOINTMENT STATISTICS
// =====================================

$appointmentFilters = csvBuildConditions(
    "a.appointment_date",
    $startDate,
    $endDate,
    $wardId,
    $vaccineId,
    "a.ward_id",
    "a.vaccine_id"
);

$appointmentSql = "
    SELECT
        a.status,
        COUNT(*) AS total

    FROM appointments a

    {$appointmentFilters['where']}

    GROUP BY a.status

    ORDER BY a.status ASC
";

$appointmentRows = csvExecuteQuery(
    $conn,
    $appointmentSql,
    $appointmentFilters['types'],
    $appointmentFilters['params']
);


// Initialize all statuses.
$appointmentStats = [
    "Pending" => 0,
    "Approved" => 0,
    "Rejected" => 0,
    "Completed" => 0
];

foreach ($appointmentRows as $row) {

    $status = $row['status'];

    if (array_key_exists($status, $appointmentStats)) {
        $appointmentStats[$status] = (int) $row['total'];
    }
}


// =====================================
// VACCINATION DETAILS
// =====================================

$vaccinationFilters = csvBuildConditions(
    "vr.vaccination_date",
    $startDate,
    $endDate,
    $wardId,
    $vaccineId,
    "vr.ward_id",
    "vr.vaccine_id"
);

$vaccinationSql = "
    SELECT
        w.name AS ward_name,
        v.name AS vaccine_name,
        COUNT(vr.id) AS total_vaccinations,
        MAX(vr.vaccination_date) AS latest_vaccination_date

    FROM vaccination_records vr

    INNER JOIN wards w
        ON vr.ward_id = w.id

    INNER JOIN vaccines v
        ON vr.vaccine_id = v.id

    {$vaccinationFilters['where']}

    GROUP BY
        w.id,
        w.name,
        v.id,
        v.name

    ORDER BY
        w.name ASC,
        v.name ASC
";

$vaccinationRows = csvExecuteQuery(
    $conn,
    $vaccinationSql,
    $vaccinationFilters['types'],
    $vaccinationFilters['params']
);


// =====================================
// CSV OUTPUT
// =====================================

$filename = "immunicare_report_" . date("Y-m-d_H-i-s") . ".csv";

header("Content-Type: text/csv; charset=UTF-8");

header(
    'Content-Disposition: attachment; filename="' . $filename . '"'
);

header("Pragma: no-cache");
header("Expires: 0");

$output = fopen("php://output", "w");

if ($output === false) {
    exit;
}


// Excel UTF-8 compatibility.
fwrite($output, "\xEF\xBB\xBF");


// Prevent spreadsheet formula injection in text fields.
function csvSafeText($value) {

    $value = (string) $value;

    if (
        preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value)
    ) {
        return "'" . $value;
    }

    return $value;
}


// =====================================
// REPORT INFORMATION
// =====================================

fputcsv($output, ["ImmuniCare - Reports & Analytics"]);

fputcsv($output, ["Generated On", date("d M Y H:i:s")]);

fputcsv($output, ["Start Date", $startDate ?: "All Dates"]);

fputcsv($output, ["End Date", $endDate ?: "All Dates"]);

fputcsv($output, ["Ward ID", $wardId ?: "All Wards"]);

fputcsv($output, ["Vaccine ID", $vaccineId ?: "All Vaccines"]);

fputcsv($output, []);


// =====================================
// SECTION 1: APPOINTMENT STATISTICS
// =====================================

fputcsv($output, ["APPOINTMENT STATISTICS"]);

fputcsv($output, ["Appointment Status", "Total Appointments"]);

foreach ($appointmentStats as $status => $total) {

    fputcsv(
        $output,
        [
            $status,
            $total
        ]
    );
}

fputcsv($output, []);


// =====================================
// SECTION 2: VACCINATION DETAILS
// =====================================

fputcsv($output, ["VACCINATION DETAILS"]);

fputcsv(
    $output,
    [
        "Ward Name",
        "Vaccine Name",
        "Total Vaccinations",
        "Latest Vaccination Date"
    ]
);


foreach ($vaccinationRows as $row) {

    fputcsv(
        $output,
        [
            csvSafeText($row['ward_name']),
            csvSafeText($row['vaccine_name']),
            (int) $row['total_vaccinations'],
            $row['latest_vaccination_date']
                ? date(
                    "d M Y",
                    strtotime($row['latest_vaccination_date'])
                )
                : ""
        ]
    );
}


fclose($output);

exit;
