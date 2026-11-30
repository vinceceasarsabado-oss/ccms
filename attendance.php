<?php
$pageTitle = 'Attendance - CCMS';
require_once 'auth.php';
requireLogin();

$date = $_GET['date'] ?? date('Y-m-d');
$viewDate = date('Y-m-d', strtotime($date));

$attendance = $conn->query("SELECT a.*, s.full_name, s.student_id, s.grade_section 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    WHERE DATE(a.checkin_time) = '$viewDate'
    ORDER BY a.checkin_time DESC");

// Group by section
$sections = [];
while ($row = $attendance->fetch_assoc()) {
    $section = $row['grade_section'];
    if (!isset($sections[$section])) $sections[$section] = [];
    $sections[$section][] = $row;
}
// Reset pointer for table display
$attendance = $conn->query("SELECT a.*, s.full_name, s.student_id, s.grade_section 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    WHERE DATE(a.checkin_time) = '$viewDate'
    ORDER BY a.checkin_time DESC");

// Stats
$present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE DATE(checkin_time) = '$viewDate' AND status = 'present'")->fetch_assoc()['c'];
$late = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE DATE(checkin_time) = '$viewDate' AND status = 'late'")->fetch_assoc()['c'];
$total = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE DATE(checkin_time) = '$viewDate'")->fetch_assoc()['c'];

require_once 'header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="fw-bold"><i class="bi bi-calendar-check me-2 text-primary"></i>Attendance Records</h2>
        <p class="text-muted">Live digital log of all student check-ins</p>
    </div>
    <div class="col-md-4 text-md-end">
        <form method="GET" class="d-flex gap-2">
            <input type="date" class="form-control" name="date" value="<?php echo $viewDate; ?>">
            <button type="submit" class="btn btn-primary">Go</button>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card success">
            <div class="card-body text-center">
                <h3 class="fw-bold text-success"><?php echo $present; ?></h3>
                <small class="text-muted">Present</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card warning">
            <div class="card-body text-center">
                <h3 class="fw-bold text-warning"><?php echo $late; ?></h3>
                <small class="text-muted">Late</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="card-body text-center">
                <h3 class="fw-bold text-primary"><?php echo $total; ?></h3>
                <small class="text-muted">Total Check-ins</small>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($sections)): ?>
<div class="row mb-4">
    <?php foreach ($sections as $section => $section_attendance): ?>
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="fw-bold mb-0"><?php echo $section; ?></h6>
                <small class="text-muted"><?php echo count($section_attendance); ?> students checked in</small>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($section_attendance, 0, 5) as $att): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold"><?php echo htmlspecialchars($att['full_name']); ?></div>
                            <small class="text-muted"><?php echo date('h:i A', strtotime($att['checkin_time'])); ?></small>
                        </div>
                        <span class="status-badge status-<?php echo $att['status']; ?>"><?php echo ucfirst($att['status']); ?></span>
                    </li>
                    <?php endforeach; ?>
                    <?php if (count($section_attendance) > 5): ?>
                    <li class="list-group-item text-center text-muted">
                        <small>+<?php echo count($section_attendance) - 5; ?> more students</small>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="table-container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Detailed Log</h5>
        <button class="btn btn-sm btn-outline-success" onclick="exportTable()">
            <i class="bi bi-download me-1"></i>Export CSV
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover" id="attendanceTable">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Student Name</th>
                    <th>ID</th>
                    <th>Section</th>
                    <th>Check-in Time</th>
                    <th>Status</th>
                    <th>Method</th>
                    <th>Notified</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($att = $attendance->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:30px;height:30px;font-size:0.7rem;">
                                <?php echo substr($att['full_name'], 0, 1); ?>
                            </div>
                            <span class="fw-semibold"><?php echo htmlspecialchars($att['full_name']); ?></span>
                        </div>
                    </td>
                    <td><?php echo $att['student_id']; ?></td>
                    <td><span class="badge bg-info"><?php echo $att['grade_section']; ?></span></td>
                    <td><?php echo date('h:i:s A', strtotime($att['checkin_time'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $att['status']; ?>">
                            <?php echo ucfirst($att['status']); ?>
                        </span>
                    </td>
                    <td><span class="badge bg-secondary"><?php echo strtoupper($att['scan_method']); ?></span></td>
                    <td>
                        <?php if ($att['notified']): ?>
                        <span class="badge bg-success"><i class="bi bi-check-lg"></i> Yes</span>
                        <small class="text-muted d-block"><?php echo $att['notification_time'] ? date('h:i:s A', strtotime($att['notification_time'])) : ''; ?></small>
                        <?php else: ?>
                        <span class="badge bg-warning">Pending</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($attendance->num_rows == 0): ?>
                <tr><td colspan="8" class="text-center py-4 text-muted">No attendance records for this date</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Auto-refresh every 10 seconds for live updates
setInterval(() => {
    fetch('api_live_attendance.php')
        .then(r => r.json())
        .then(data => console.log('Live update:', data.total, 'check-ins'));
}, 10000);

function exportTable() {
    const table = document.getElementById('attendanceTable');
    let csv = [];
    const rows = table.querySelectorAll('tr');
    for (let i = 0; i < rows.length; i++) {
        const row = [], cols = rows[i].querySelectorAll('td, th');
        for (let j = 0; j < cols.length; j++) row.push(cols[j].innerText.replace(/,/g, ' '));
        csv.push(row.join(','));
    }
    const csvContent = 'data:text/csv;charset=utf-8,' + encodeURI(csv.join('
'));
    const link = document.createElement('a');
    link.setAttribute('href', csvContent);
    link.setAttribute('download', 'attendance_<?php echo $viewDate; ?>.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php require_once 'footer.php'; ?>
