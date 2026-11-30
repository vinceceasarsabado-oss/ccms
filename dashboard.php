<?php
$pageTitle = 'Dashboard - CCMS';
require_once 'auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Statistics
$today = date('Y-m-d');
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$checked_in_today = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(checkin_time) = '$today'")->fetch_assoc()['count'];
$pending = $total_students - $checked_in_today;
$late_today = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(checkin_time) = '$today' AND status = 'late'")->fetch_assoc()['count'];

// Recent check-ins
$recent = $conn->query("SELECT a.*, s.full_name, s.student_id, s.grade_section 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    ORDER BY a.checkin_time DESC LIMIT 10");

// My students (for teacher/parent)
$my_students = [];
if ($role == 'teacher') {
    $stmt = $conn->prepare("SELECT * FROM students WHERE teacher_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $my_students = $stmt->get_result();
} elseif ($role == 'parent') {
    $stmt = $conn->prepare("SELECT * FROM students WHERE parent_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $my_students = $stmt->get_result();
}

require_once 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1">Dashboard</h2>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($user['full_name']); ?> | <?php echo date('F d, Y'); ?></p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card success h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Total Students</h6>
                        <h3 class="fw-bold mb-0"><?php echo $total_students; ?></h3>
                    </div>
                    <i class="bi bi-people-fill fs-1 text-success opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Checked In Today</h6>
                        <h3 class="fw-bold mb-0 text-primary"><?php echo $checked_in_today; ?></h3>
                    </div>
                    <i class="bi bi-check-circle-fill fs-1 text-primary opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card warning h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Pending Check-in</h6>
                        <h3 class="fw-bold mb-0 text-warning"><?php echo $pending; ?></h3>
                    </div>
                    <i class="bi bi-hourglass-split fs-1 text-warning opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card danger h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Late Today</h6>
                        <h3 class="fw-bold mb-0 text-danger"><?php echo $late_today; ?></h3>
                    </div>
                    <i class="bi bi-alarm-fill fs-1 text-danger opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Check-ins</h5>
                <a href="attendance.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Section</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $recent->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:35px;height:35px;font-size:0.8rem;">
                                            <?php echo substr($row['full_name'], 0, 1); ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                            <small class="text-muted"><?php echo $row['student_id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo $row['grade_section']; ?></td>
                                <td><?php echo date('h:i A', strtotime($row['checkin_time'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo strtoupper($row['scan_method']); ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($recent->num_rows == 0): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No check-ins recorded today</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-lightning-charge me-2 text-warning"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <?php if (in_array($role, ['guard', 'admin'])): ?>
                <a href="scan.php" class="btn btn-scan w-100 mb-3 text-white">
                    <i class="bi bi-qr-code-scan me-2"></i>Scan QR Code
                </a>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'teacher'])): ?>
                <a href="students.php" class="btn btn-outline-primary w-100 mb-3">
                    <i class="bi bi-people me-2"></i>Manage Students
                </a>
                <a href="attendance.php" class="btn btn-outline-success w-100 mb-3">
                    <i class="bi bi-calendar-check me-2"></i>View Attendance
                </a>
                <?php endif; ?>

                <?php if ($role == 'parent'): ?>
                <a href="parent_view.php" class="btn btn-outline-info w-100 mb-3">
                    <i class="bi bi-heart me-2"></i>View My Child
                </a>
                <?php endif; ?>

                <?php if ($role == 'admin'): ?>
                <a href="reports.php" class="btn btn-outline-dark w-100 mb-3">
                    <i class="bi bi-graph-up me-2"></i>Generate Reports
                </a>
                <a href="users.php" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-person-gear me-2"></i>Manage Users
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($my_students && $my_students->num_rows > 0): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-person-lines-fill me-2 text-info"></i>
                    <?php echo $role == 'teacher' ? 'My Students' : 'My Children'; ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php while ($student = $my_students->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card border">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width:50px;height:50px;font-size:1.2rem;">
                                        <?php echo substr($student['full_name'], 0, 1); ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($student['full_name']); ?></h6>
                                        <small class="text-muted"><?php echo $student['student_id']; ?></small>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between text-center">
                                    <div>
                                        <small class="text-muted d-block">Section</small>
                                        <span class="fw-semibold"><?php echo $student['grade_section']; ?></span>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Status</small>
                                        <span class="badge bg-success"><?php echo ucfirst($student['status']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
