<?php
$pageTitle = 'Students - CCMS';
require_once 'auth.php';
requireRole(['admin', 'teacher']);

$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$sql = "SELECT s.*, p.full_name as parent_name, t.full_name as teacher_name 
        FROM students s 
        LEFT JOIN users p ON s.parent_id = p.id 
        LEFT JOIN users t ON s.teacher_id = t.id 
        WHERE 1=1";

if ($search) {
    $sql .= " AND (s.full_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR s.grade_section LIKE '%$search%')";
}

$countSql = str_replace("s.*, p.full_name as parent_name, t.full_name as teacher_name", "COUNT(*) as total", $sql);
$totalResult = $conn->query($countSql);
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $perPage);

$sql .= " ORDER BY s.grade_section, s.full_name LIMIT $offset, $perPage";
$result = $conn->query($sql);

require_once 'header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="fw-bold"><i class="bi bi-people me-2 text-primary"></i>Student Management</h2>
        <p class="text-muted">Manage student records, QR codes, and assignments</p>
    </div>
    <div class="col-md-4 text-md-end">
        <a href="student_form.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-2"></i>Add New Student
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-10">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="search" placeholder="Search by name, ID, or section..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="table-container">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Grade & Section</th>
                    <th>Parent</th>
                    <th>Teacher</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($student = $result->fetch_assoc()): ?>
                <tr>
                    <td><span class="fw-semibold"><?php echo $student['student_id']; ?></span></td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:35px;height:35px;font-size:0.8rem;">
                                <?php echo substr($student['full_name'], 0, 1); ?>
                            </div>
                            <?php echo htmlspecialchars($student['full_name']); ?>
                        </div>
                    </td>
                    <td><span class="badge bg-info"><?php echo $student['grade_section']; ?></span></td>
                    <td><?php echo $student['parent_name'] ?? 'Not assigned'; ?></td>
                    <td><?php echo $student['teacher_name'] ?? 'Not assigned'; ?></td>
                    <td>
                        <span class="badge bg-<?php echo $student['status'] == 'active' ? 'success' : 'secondary'; ?>">
                            <?php echo ucfirst($student['status']); ?>
                        </span>
                    </td>
                    <td>

    <div class="d-flex gap-1">

        <!-- VIEW QR -->
        <a href="qr_view.php?id=<?php echo $student['id']; ?>" 
           class="btn btn-sm btn-outline-primary"
           title="View QR Code">

            <i class="bi bi-qr-code"></i>

        </a>

        <!-- EDIT -->
        <a href="student_edit.php?id=<?php echo $student['id']; ?>" 
           class="btn btn-sm btn-outline-warning"
           title="Edit Student">

            <i class="bi bi-pencil-square"></i>

        </a>

        <!-- DELETE -->
        <a href="student_delete.php?id=<?php echo $student['id']; ?>" 
           class="btn btn-sm btn-outline-danger"
           title="Delete Student"
           onclick="return confirm('Are you sure you want to delete this student?');">

            <i class="bi bi-trash"></i>

        </a>

    </div>

</td>
                </tr>
                <?php endwhile; ?>
                <?php if ($result->num_rows == 0): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">No students found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
            <li class="page-item"><a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">Previous</a></li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == $page): ?>
                <li class="page-item active"><span class="page-link"><?php echo $i; ?></span></li>
                <?php else: ?>
                <li class="page-item"><a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a></li>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
            <li class="page-item"><a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">Next</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
