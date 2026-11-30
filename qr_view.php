<?php
$pageTitle = 'QR Code - CCMS';
require_once 'auth.php';
requireRole(['admin', 'teacher']);

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: students.php");
    exit();
}

$student = $result->fetch_assoc();

// Create images folder if not exists
if (!file_exists("images")) {
    mkdir("images", 0777, true);
}

// QR file path
$qrFile = "images/qr_" . $student['student_id'] . ".png";

// Generate QR if not exists
if (!file_exists($qrFile)) {

    // New working QR API
    $qrUrl = "https://quickchart.io/qr?text=" . urlencode($student['student_id']) . "&size=300";

    // Get QR image
    $qrImage = file_get_contents($qrUrl);

    // Save image
    if ($qrImage !== false) {
        file_put_contents($qrFile, $qrImage);
    }
}

// Read QR image safely
$qrBase64 = '';

if (file_exists($qrFile)) {
    $qrBase64 = base64_encode(file_get_contents($qrFile));
}

require_once 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card text-center">
            
            <div class="card-header bg-white py-3">
                <h4 class="fw-bold mb-0">Student QR Code</h4>
            </div>

            <div class="card-body">

                <div class="qr-display mb-3">

                    <?php if ($qrBase64): ?>

                        <img 
                            src="data:image/png;base64,<?php echo $qrBase64; ?>" 
                            alt="QR Code" 
                            style="max-width:250px;"
                        >

                    <?php else: ?>

                        <div class="alert alert-danger">
                            Failed to generate QR Code.
                        </div>

                    <?php endif; ?>

                </div>

                <h5 class="fw-bold">
                    <?php echo htmlspecialchars($student['full_name']); ?>
                </h5>

                <p class="text-muted mb-1">
                    <?php echo htmlspecialchars($student['student_id']); ?>
                </p>

                <p class="text-muted">
                    <?php echo htmlspecialchars($student['grade_section']); ?>
                </p>

                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Instructions:</strong>
                    Print this QR code and attach to student's ID or lanyard.
                    Lost QR codes can be reprinted from this page.
                </div>

                <div class="mt-3">

                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="bi bi-printer me-2"></i>
                        Print QR Code
                    </button>

                    <a href="students.php" class="btn btn-outline-secondary ms-2">
                        Back to List
                    </a>

                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>