<?php
$pageTitle = 'My Child - CCMS';

require_once 'auth.php';
requireRole(['parent']);

$user_id = $_SESSION['user_id'];

// Get all children of parent
$children = $conn->query("SELECT * FROM students WHERE parent_id = $user_id");

// Selected child
$selected_child = isset($_GET['child_id']) ? (int)$_GET['child_id'] : 0;

require_once 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">
            <i class="bi bi-heart me-2 text-danger"></i>
            My Child's Attendance
        </h2>

        <p class="text-muted">
            View your child's check-in history and receive real-time alerts
        </p>
    </div>
</div>

<!-- SELECT CHILD -->
<div class="card mb-4">
    <div class="card-body">

        <form method="GET">

            <div class="row align-items-end">

                <div class="col-md-8">
                    <label class="form-label fw-semibold">
                        Select Child
                    </label>

                    <select name="child_id" class="form-select" required>

                        <option value="">
                            -- Choose Child --
                        </option>

                        <?php
                        $children->data_seek(0);

                        while ($child_option = $children->fetch_assoc()):
                        ?>

                        <option 
                            value="<?php echo $child_option['id']; ?>"
                            <?php if ($selected_child == $child_option['id']) echo 'selected'; ?>
                        >
                            <?php echo htmlspecialchars($child_option['full_name']); ?>
                            (<?php echo $child_option['student_id']; ?>)
                        </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-2"></i>
                        View Attendance
                    </button>
                </div>

            </div>

        </form>

    </div>
</div>

<?php
// Show selected child only
if ($selected_child > 0):

$childQuery = $conn->query("
    SELECT * FROM students 
    WHERE id = $selected_child 
    AND parent_id = $user_id
");

if ($childQuery->num_rows > 0):

$child = $childQuery->fetch_assoc();

$weekAgo = date('Y-m-d', strtotime('-7 days'));

$history = $conn->query("
    SELECT * FROM attendance 
    WHERE student_id = {$child['id']} 
    AND DATE(checkin_time) >= '$weekAgo'
    ORDER BY checkin_time DESC
");
?>

<div class="card mb-4">

    <div class="card-header bg-white py-3">

        <div class="d-flex justify-content-between align-items-center">

            <div class="d-flex align-items-center">

                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center me-3"
                     style="width:50px;height:50px;font-size:1.2rem;">

                    <?php echo substr($child['full_name'], 0, 1); ?>

                </div>

                <div>

                    <h5 class="fw-bold mb-0">
                        <?php echo htmlspecialchars($child['full_name']); ?>
                    </h5>

                    <small class="text-muted">
                        <?php echo $child['student_id']; ?> |
                        <?php echo $child['grade_section']; ?>
                    </small>

                </div>

            </div>

            <span class="badge bg-success">Active</span>

        </div>

    </div>

    <div class="card-body">

        <h6 class="fw-bold mb-3">
            <i class="bi bi-clock-history me-2 text-primary"></i>
            Last 7 Days Check-in History
        </h6>

        <?php if ($history->num_rows > 0): ?>

        <div class="timeline">

            <?php while ($att = $history->fetch_assoc()): ?>

            <div class="timeline-item">

                <div class="card border-0 bg-light">

                    <div class="card-body py-2">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>

                                <span class="fw-semibold">
                                    <?php echo date('l, F d, Y', strtotime($att['checkin_time'])); ?>
                                </span>

                                <small class="text-muted d-block">
                                    <?php echo date('h:i:s A', strtotime($att['checkin_time'])); ?>
                                </small>

                            </div>

                            <div class="text-end">

                                <span class="status-badge status-<?php echo $att['status']; ?>">
                                    <?php echo ucfirst($att['status']); ?>
                                </span>

                                <?php if ($att['notified']): ?>

                                <small class="text-success d-block">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    Alert sent
                                </small>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <?php endwhile; ?>

        </div>

        <?php else: ?>

        <div class="text-center py-4 text-muted">

            <i class="bi bi-inbox display-4"></i>

            <p class="mt-2">
                No check-in records for the last 7 days
            </p>

        </div>

        <?php endif; ?>

        <div class="alert alert-info mt-3">

            <i class="bi bi-info-circle me-2"></i>

            <strong>Notification Settings:</strong>

            You will receive SMS alerts instantly when
            <?php echo htmlspecialchars($child['full_name']); ?>
            checks in at school.

        </div>

    </div>

</div>

<?php
endif;
endif;

require_once 'footer.php';
?>