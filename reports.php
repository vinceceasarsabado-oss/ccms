<?php
$pageTitle = 'Reports - CCMS';

require_once 'auth.php';
requireRole(['admin', 'teacher']);

$start = $_GET['start'] ?? date('Y-m-d', strtotime('-7 days'));
$end = $_GET['end'] ?? date('Y-m-d');

$startDate = date('Y-m-d', strtotime($start));
$endDate = date('Y-m-d', strtotime($end));

/*
|--------------------------------------------------------------------------
| SAFE QUERY (FIXED)
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT a.*, s.full_name, s.grade_section 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    WHERE DATE(a.checkin_time) BETWEEN ? AND ?
    ORDER BY a.checkin_time DESC
");

$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();

$result = $stmt->get_result();

/*
|--------------------------------------------------------------------------
| DATA PROCESSING
|--------------------------------------------------------------------------
*/

$total = 0;
$present = 0;
$late = 0;
$failed = 0;
$daily = [];

while ($row = $result->fetch_assoc()) {

    $total++;

    if ($row['status'] == 'present') {
        $present++;
    } elseif ($row['status'] == 'late') {
        $late++;
    } elseif ($row['status'] == 'failed') {
        $failed++;
    }

    $dateKey = date('Y-m-d', strtotime($row['checkin_time']));

    if (!isset($daily[$dateKey])) {
        $daily[$dateKey] = [
            'present' => 0,
            'late' => 0,
            'failed' => 0,
            'total' => 0
        ];
    }

    $daily[$dateKey]['total']++;
    $daily[$dateKey][$row['status']]++;
}

require_once 'header.php';
?>

<div class="row mb-4">

    <div class="col-12">

        <h2 class="fw-bold">
            <i class="bi bi-graph-up me-2 text-primary"></i>
            Attendance Reports
        </h2>

        <p class="text-muted">
            Generate and analyze attendance data
        </p>

    </div>

</div>

<div class="row g-4 mb-4">

    <!-- DATE FILTER -->
    <div class="col-md-6">

        <div class="card">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Date Range</h5>
            </div>

            <div class="card-body">

                <form method="GET" class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">Start Date</label>

                        <input type="date"
                               class="form-control"
                               name="start"
                               value="<?php echo $startDate; ?>">

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">End Date</label>

                        <input type="date"
                               class="form-control"
                               name="end"
                               value="<?php echo $endDate; ?>">

                    </div>

                    <div class="col-12">

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-2"></i>
                            Generate Report
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- SUMMARY -->
    <div class="col-md-6">

        <div class="card">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Summary</h5>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-6 text-center p-3 bg-light rounded">
                        <h4 class="fw-bold text-primary"><?php echo $total; ?></h4>
                        <small>Total Check-ins</small>
                    </div>

                    <div class="col-6 text-center p-3 bg-light rounded">
                        <h4 class="fw-bold text-success"><?php echo $present; ?></h4>
                        <small>Present</small>
                    </div>

                    <div class="col-6 text-center p-3 bg-light rounded">
                        <h4 class="fw-bold text-warning"><?php echo $late; ?></h4>
                        <small>Late</small>
                    </div>

                    <div class="col-6 text-center p-3 bg-light rounded">
                        <h4 class="fw-bold text-danger"><?php echo $failed; ?></h4>
                        <small>Failed</small>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- DAILY REPORT -->
<?php if (!empty($daily)): ?>

<div class="card">

    <div class="card-header bg-white py-3 d-flex justify-content-between">

        <h5 class="fw-bold mb-0">Daily Breakdown</h5>

        <button class="btn btn-sm btn-outline-success"
                onclick="exportReport()">

            <i class="bi bi-download me-1"></i>
            Export

        </button>

    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-hover" id="reportTable">

                <thead class="table-light">

                    <tr>
                        <th>Date</th>
                        <th>Present</th>
                        <th>Late</th>
                        <th>Failed</th>
                        <th>Total</th>
                        <th>Attendance Rate</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($daily as $date => $stats):

                        $rate = $stats['total'] > 0
                            ? round(($stats['present'] / $stats['total']) * 100)
                            : 0;
                    ?>

                    <tr>

                        <td class="fw-semibold">
                            <?php echo date('F d, Y', strtotime($date)); ?>
                        </td>

                        <td class="text-success">
                            <?php echo $stats['present']; ?>
                        </td>

                        <td class="text-warning">
                            <?php echo $stats['late']; ?>
                        </td>

                        <td class="text-danger">
                            <?php echo $stats['failed']; ?>
                        </td>

                        <td class="fw-bold">
                            <?php echo $stats['total']; ?>
                        </td>

                        <td>

                            <div class="d-flex align-items-center">

                                <div class="progress flex-grow-1 me-2"
                                     style="height:8px;">

                                    <div class="progress-bar bg-success"
                                         style="width:<?php echo $rate; ?>%">
                                    </div>

                                </div>

                                <small class="fw-semibold">
                                    <?php echo $rate; ?>%
                                </small>

                            </div>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php endif; ?>

<!-- EXPORT SCRIPT (FIXED) -->
<script>

function exportReport() {

    const table = document.getElementById('reportTable');

    if (!table) {
        alert("No data to export.");
        return;
    }

    let csv = [];

    const rows = table.querySelectorAll('tr');

    rows.forEach(row => {

        const cols = row.querySelectorAll('td, th');
        let rowData = [];

        cols.forEach(col => {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });

        csv.push(rowData.join(','));

    });

    const csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");

    const encodedUri = encodeURI(csvContent);

    const link = document.createElement("a");

    link.setAttribute("href", encodedUri);
    link.setAttribute(
        "download",
        "attendance_report_<?php echo $startDate; ?>_to_<?php echo $endDate; ?>.csv"
    );

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

}

</script>

<?php require_once 'footer.php'; ?>