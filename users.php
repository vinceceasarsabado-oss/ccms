<?php
$pageTitle = 'Users - CCMS';
require_once 'auth.php';
requireRole(['admin']);

$users = $conn->query("SELECT * FROM users ORDER BY role, full_name");

require_once 'header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="fw-bold"><i class="bi bi-person-gear me-2 text-primary"></i>User Management</h2>
        <p class="text-muted">Manage system users and their roles</p>
    </div>
    <div class="col-md-4 text-md-end">
        <a href="user_form.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-2"></i>Add User
        </a>
    </div>
</div>

<div class="table-container">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $users->fetch_assoc()): ?>
                <tr>
                    <td><span class="fw-semibold"><?php echo htmlspecialchars($user['username']); ?></span></td>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $user['role'] == 'admin' ? 'danger' : 
                                ($user['role'] == 'teacher' ? 'primary' : 
                                ($user['role'] == 'guard' ? 'success' : 'info')); 
                        ?>">
                            <?php echo ucfirst($user['role']); ?>
                        </span>
                    </td>
                    <td><?php echo $user['email'] ?? 'N/A'; ?></td>
                    <td><?php echo $user['phone'] ?? 'N/A'; ?></td>
                    <td><?php echo $user['created_at'] ? date('Y-m-d', strtotime($user['created_at'])) : 'N/A'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
