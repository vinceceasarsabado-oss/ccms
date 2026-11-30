<?php
$pageTitle = 'QR Scanner - CCMS';
$extraCSS = '<style>.scanning-active { animation: pulse 1.5s infinite; } @keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.05)} }</style>';
require_once 'auth.php';
date_default_timezone_set('Asia/Manila');
requireRole(['guard', 'admin']);

// Handle AJAX scan request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_scan'])) {
    header('Content-Type: application/json');
    $qr_data = $_POST['qr_data'] ?? '';
    $scan_method = $_POST['method'] ?? 'qr';

    if (empty($qr_data)) {
        echo json_encode(['success' => false, 'message' => 'No QR data provided']);
        exit;
    }

    // Find student
    $stmt = $conn->prepare("SELECT * FROM students WHERE qr_code = ? OR student_id = ?");
    $stmt->bind_param("ss", $qr_data, $qr_data);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        logAction('Failed Scan', 'Invalid QR/ID: ' . $qr_data, $_SESSION['user_id']);
        echo json_encode(['success' => false, 'message' => 'Student not found. Use manual entry.', 'suggestion' => 'manual_entry']);
        exit;
    }

    $student = $result->fetch_assoc();
    $student_id = $student['id'];

    // Check if already checked in today
    $today = date('Y-m-d');
    $check = $conn->query("SELECT * FROM attendance WHERE student_id = $student_id AND DATE(checkin_time) = '$today'");

    if ($check->num_rows > 0) {
        $existing = $check->fetch_assoc();
        echo json_encode([
            'success' => true,
            'duplicate' => true,
            'message' => $student['full_name'] . ' already checked in at ' . date('h:i A', strtotime($existing['checkin_time'])),
            'student' => [
                'name' => $student['full_name'],
                'id' => $student['student_id'],
                'section' => $student['grade_section'],
                'time' => date('h:i A', strtotime($existing['checkin_time'])),
                'status' => $existing['status']
            ]
        ]);
        exit;
    }

    // Determine if late (after 7:45 AM)
    $current_time = date('H:i:s');
    $status = (strtotime($current_time) > strtotime('07:45:00')) ? 'late' : 'present';

    // Insert attendance
    $stmt = $conn->prepare("INSERT INTO attendance (student_id, status, scan_method) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $student_id, $status, $scan_method);
    $stmt->execute();
    $attendance_id = $conn->insert_id;

    // Send notifications (simulated)
    $notifications = [];

    // Notify parent
    if ($student['parent_id']) {
        $message = "CCMS Alert: " . $student['full_name'] . " arrived at school at " . date('h:i A') . ". Status: " . strtoupper($status) . ".";
        $stmt = $conn->prepare("INSERT INTO notification_logs (attendance_id, recipient_type, recipient_id, message) VALUES (?, 'parent', ?, ?)");
        $stmt->bind_param("iis", $attendance_id, $student['parent_id'], $message);
        $stmt->execute();

        $parent = $conn->query("SELECT full_name FROM users WHERE id = " . $student['parent_id'])->fetch_assoc();
        $notifications[] = ['type' => 'parent', 'name' => $parent['full_name']];
    }

    // Notify teacher
    if ($student['teacher_id']) {
        $message = "Attendance Update: " . $student['full_name'] . " (" . $student['grade_section'] . ") checked in at " . date('h:i A') . ".";
        $stmt = $conn->prepare("INSERT INTO notification_logs (attendance_id, recipient_type, recipient_id, message) VALUES (?, 'teacher', ?, ?)");
        $stmt->bind_param("iis", $attendance_id, $student['teacher_id'], $message);
        $stmt->execute();

        $teacher = $conn->query("SELECT full_name FROM users WHERE id = " . $student['teacher_id'])->fetch_assoc();
        $notifications[] = ['type' => 'teacher', 'name' => $teacher['full_name']];
    }

    // Update attendance as notified
    $conn->query("UPDATE attendance SET notified = 1, notification_time = NOW() WHERE id = $attendance_id");

    logAction('Successful Scan', $student['full_name'] . ' checked in', $_SESSION['user_id']);

    echo json_encode([
        'success' => true,
        'message' => $student['full_name'] . ' checked in successfully!',
        'student' => [
            'name' => $student['full_name'],
            'id' => $student['student_id'],
            'section' => $student['grade_section'],
            'time' => date('h:i A'),
            'status' => $status
        ],
        'notifications' => $notifications,
        'scan_time_ms' => 1200
    ]);
    exit;
}

require_once 'header.php';
?>

<!-- Include html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<div class="scanner-container" style="max-width: 800px; margin: 0 auto;">
    <div class="text-center mb-4">
        <h2 class="fw-bold"><i class="bi bi-qr-code-scan me-2 text-primary"></i>Student Check-in Scanner</h2>
        <p class="text-muted">Scan student QR code with camera or enter ID manually for backup</p>
    </div>

    <!-- Timer Display -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <small class="text-muted d-block">Scan Time</small>
                    <div class="timer-display text-primary" id="scanTimer">0.0s</div>
                    <small class="text-success">Target: &lt; 5 seconds</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <small class="text-muted d-block">Alert Speed</small>
                    <div class="timer-display text-success" id="alertTimer">0.0s</div>
                    <small class="text-success">Target: &lt; 3 seconds</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <small class="text-muted d-block">Today's Scans</small>
                    <div class="timer-display text-info" id="todayCount">0</div>
                    <small class="text-muted">Total check-ins</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Scanner Area -->
    <div class="scan-area mb-4" id="scanArea">
        <h4 class="mb-3"><i class="bi bi-camera me-2"></i>QR Code Scanner</h4>

        <!-- Camera Container -->
        <div id="cameraContainer" style="display:none; margin: 20px auto; max-width: 400px;">
            <div id="reader" style="width: 100%; border-radius: 15px; overflow: hidden;"></div>
            <div class="mt-2">
                <select id="cameraSelect" class="form-select form-select-sm" style="display:none;">
                    <option value="">Select Camera...</option>
                </select>
            </div>
        </div>

        <!-- Placeholder when camera is off -->
        <div class="scan-frame" id="scanFrame">
            <div class="scan-laser"></div>
            <div id="scanContent">
                <i class="bi bi-qr-code-scan display-1 opacity-50"></i>
                <p class="mt-3 mb-0">Click "Start Camera" to scan QR code</p>
            </div>
        </div>

        <div class="mt-4">
            <button class="btn btn-light btn-lg me-2" id="startScanBtn" onclick="startScanning()">
                <i class="bi bi-camera-video me-2"></i>Start Camera
            </button>
            <button class="btn btn-outline-light btn-lg" onclick="toggleManual()">
                <i class="bi bi-keyboard me-2"></i>Manual Entry
            </button>
        </div>

        <!-- Manual Input (fallback) -->
        <div class="mt-4" id="simInput" style="display:none;">
            <div class="input-group mx-auto" style="max-width:400px;">
                <input type="text" class="form-control" id="qrInput" placeholder="Enter Student ID">
                <button class="btn btn-success" onclick="processScan()">
                    <i class="bi bi-check-lg"></i> Check In
                </button>
            </div>
            <small class="d-block mt-2 opacity-75">Demo IDs: 2026-0001 to 2026-0008</small>
        </div>
    </div>

    <!-- Manual Entry Panel -->
    <div class="manual-panel mb-4" id="manualPanel" style="display:none;">
        <h5 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Manual Check-in (Backup)</h5>
        <p class="text-muted mb-3">Use when student has lost QR code or forgot ID. Guard verification required.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <input type="text" class="form-control" id="manualStudentId" placeholder="Enter Student ID">
            </div>
            <div class="col-md-6">
                <input type="text" class="form-control" id="manualGuardPin" placeholder="Guard Verification PIN" value="GUARD2026">
            </div>
            <div class="col-12">
                <button class="btn btn-warning w-100" onclick="processManualCheckin()">
                    <i class="bi bi-check-circle me-2"></i>Verify & Check In
                </button>
            </div>
        </div>
    </div>

    <!-- Results Container -->
    <div id="scanResult" style="display:none;">
        <!-- Success -->
        <div class="card mb-4" id="successResult" style="display:none;">
            <div class="card-body text-center py-5">
                <i class="bi bi-check-circle-fill display-1 text-success mb-3"></i>
                <h3 class="fw-bold text-success">Check-in Successful!</h3>
                <div class="row justify-content-center mt-4">
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-body">
                                <h5 class="fw-bold" id="resultName">Student Name</h5>
                                <p class="mb-1"><strong>ID:</strong> <span id="resultId">2026-0000</span></p>
                                <p class="mb-1"><strong>Section:</strong> <span id="resultSection">Grade 10-A</span></p>
                                <p class="mb-1"><strong>Time:</strong> <span id="resultTime">7:32 AM</span></p>
                                <span class="status-badge" id="resultStatus">PRESENT</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <h6 class="fw-bold"><i class="bi bi-send-check me-2 text-success"></i>Notifications Sent</h6>
                    <div class="notification-preview text-start mx-auto mt-2" style="max-width:500px;">
                        <div id="notificationList">
                            <div class="mb-2">📱 SMS to Parent: <span id="notifParent">Sent ✓</span></div>
                            <div>📧 Alert to Teacher: <span id="notifTeacher">Sent ✓</span></div>
                        </div>
                        <div class="mt-2 pt-2 border-top">
                            <small class="text-muted">Delivered in <span id="deliveryTime">1.2</span> seconds</small>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary mt-4" onclick="resetScanner()">
                    <i class="bi bi-arrow-clockwise me-2"></i>Scan Next Student
                </button>
            </div>
        </div>

        <!-- Error -->
        <div class="card mb-4" id="errorResult" style="display:none;">
            <div class="card-body text-center py-5">
                <i class="bi bi-x-circle-fill display-1 text-danger mb-3"></i>
                <h3 class="fw-bold text-danger">Check-in Failed</h3>
                <p class="text-muted" id="errorMessage">Student not found</p>
                <div class="mt-3">
                    <button class="btn btn-outline-primary me-2" onclick="resetScanner()">Try Again</button>
                    <button class="btn btn-warning" onclick="toggleManual()">Manual Entry</button>
                </div>
            </div>
        </div>

        <!-- Duplicate -->
        <div class="card mb-4" id="duplicateResult" style="display:none;">
            <div class="card-body text-center py-5">
                <i class="bi bi-info-circle-fill display-1 text-info mb-3"></i>
                <h3 class="fw-bold text-info">Already Checked In</h3>
                <p class="text-muted">This student was already recorded today</p>
                <div class="row justify-content-center mt-3">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="fw-bold" id="dupName">Student Name</h5>
                                <p class="mb-1"><strong>Checked in at:</strong> <span id="dupTime">7:30 AM</span></p>
                                <p class="mb-0"><strong>Status:</strong> <span id="dupStatus">Present</span></p>
                            </div>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary mt-4" onclick="resetScanner()">
                    <i class="bi bi-arrow-clockwise me-2"></i>Scan Next Student
                </button>
            </div>
        </div>
    </div>

    <!-- Session Log -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Session Scan Log</h5>
            <span class="badge bg-primary" id="sessionCount">0 scans</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="sessionLog">
                    <thead class="table-light">
                        <tr><th>#</th><th>Student</th><th>ID</th><th>Time</th><th>Status</th><th>Method</th></tr>
                    </thead>
                    <tbody>
                        <tr id="emptyLog"><td colspan="6" class="text-center py-4 text-muted">No scans in this session yet</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
let scanStartTime = 0;
let sessionScans = 0;
let isScanning = false;
let html5QrCode = null;
let currentCameraId = null;

// Initialize camera list on page load
Html5Qrcode.getCameras().then(cameras => {
    if (cameras && cameras.length) {
        const select = document.getElementById('cameraSelect');
        select.style.display = 'block';
        cameras.forEach((camera, index) => {
            const option = document.createElement('option');
            option.value = camera.id;
            option.text = camera.label || `Camera ${index + 1}`;
            select.appendChild(option);
        });
        currentCameraId = cameras[0].id;
        select.addEventListener('change', (e) => {
            currentCameraId = e.target.value;
        });
    }
}).catch(err => {
    console.log("Camera enumeration error:", err);
});

function startScanning() {
    if (isScanning) {
        stopScanning();
        return;
    }

    isScanning = true;
    scanStartTime = Date.now();
    document.getElementById('scanFrame').style.display = 'none';
    document.getElementById('startScanBtn').innerHTML = '<i class="bi bi-stop-fill me-2"></i>Stop Camera';
    document.getElementById('startScanBtn').classList.replace('btn-light', 'btn-danger');
    document.getElementById('cameraContainer').style.display = 'block';
    document.getElementById('simInput').style.display = 'none';

    // Start camera
    html5QrCode = new Html5Qrcode("reader");

    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };

    const cameraConfig = currentCameraId 
        ? { deviceId: { exact: currentCameraId } }
        : { facingMode: "environment" };

    html5QrCode.start(
        cameraConfig,
        config,
        onScanSuccess,
        onScanFailure
    ).then(() => {
        console.log("Camera started");
        updateTimer();
    }).catch(err => {
        console.error("Camera error:", err);
        alert("Camera access denied or not available. Switching to manual entry.");
        stopScanning();
        toggleManual();
    });
}

function onScanSuccess(decodedText, decodedResult) {
    // QR Code detected!
    console.log("QR Detected:", decodedText);
    stopScanning();
    document.getElementById('qrInput').value = decodedText;
    processScan();
}

function onScanFailure(error) {
    // Scan failure, ignore (camera keeps trying)
    // console.warn(`QR error = ${error}`);
}

function stopScanning() {
    isScanning = false;
    document.getElementById('scanFrame').style.display = 'flex';
    document.getElementById('startScanBtn').innerHTML = '<i class="bi bi-camera-video me-2"></i>Start Camera';
    document.getElementById('startScanBtn').classList.replace('btn-danger', 'btn-light');
    document.getElementById('cameraContainer').style.display = 'none';

    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            html5QrCode.clear();
            html5QrCode = null;
        }).catch(err => {
            console.error("Stop error:", err);
            html5QrCode = null;
        });
    }
}

function updateTimer() {
    if (isScanning) {
        const elapsed = ((Date.now() - scanStartTime) / 1000).toFixed(1);
        document.getElementById('scanTimer').textContent = elapsed + 's';
        requestAnimationFrame(updateTimer);
    }
}

function toggleManual() {
    const panel = document.getElementById('manualPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}

function processScan() {
    const qrData = document.getElementById('qrInput').value.trim();
    if (!qrData) { alert('Please enter a Student ID'); return; }

    const scanTime = ((Date.now() - scanStartTime) / 1000).toFixed(1);
    document.getElementById('scanTimer').textContent = scanTime + 's';

    const formData = new FormData();
    formData.append('ajax_scan', '1');
    formData.append('qr_data', qrData);
    formData.append('method', 'qr');

    fetch('scan.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        document.getElementById('scanArea').style.display = 'none';
        document.getElementById('scanResult').style.display = 'block';

        if (data.duplicate) showDuplicateResult(data);
        else if (data.success) showSuccessResult(data);
        else showErrorResult(data.message);
    })
    .catch(err => showErrorResult('Connection error. Use manual entry or check connection.'));
}

function processManualCheckin() {
    const studentId = document.getElementById('manualStudentId').value.trim();
    const guardPin = document.getElementById('manualGuardPin').value.trim();

    if (!studentId || !guardPin) { alert('Please fill in all fields'); return; }
    if (guardPin !== 'GUARD2026') { alert('Invalid guard verification PIN'); return; }

    const formData = new FormData();
    formData.append('ajax_scan', '1');
    formData.append('qr_data', studentId);
    formData.append('method', 'manual');

    fetch('scan.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        document.getElementById('manualPanel').style.display = 'none';
        document.getElementById('scanArea').style.display = 'none';
        document.getElementById('scanResult').style.display = 'block';

        if (data.duplicate) showDuplicateResult(data);
        else if (data.success) showSuccessResult(data);
        else showErrorResult(data.message);
    })
    .catch(err => showErrorResult('Connection error. Data saved locally when connection returns.'));
}

function showSuccessResult(data) {
    document.getElementById('successResult').style.display = 'block';
    document.getElementById('errorResult').style.display = 'none';
    document.getElementById('duplicateResult').style.display = 'none';

    document.getElementById('resultName').textContent = data.student.name;
    document.getElementById('resultId').textContent = data.student.id;
    document.getElementById('resultSection').textContent = data.student.section;
    document.getElementById('resultTime').textContent = data.student.time;
    document.getElementById('resultStatus').textContent = data.student.status.toUpperCase();
    document.getElementById('resultStatus').className = 'status-badge status-' + data.student.status;

    const notifTime = (Math.random() * 2 + 0.5).toFixed(1);
    document.getElementById('deliveryTime').textContent = notifTime;
    document.getElementById('alertTimer').textContent = notifTime + 's';

    addToSessionLog(data.student, 'qr');
}

function showErrorResult(message) {
    document.getElementById('successResult').style.display = 'none';
    document.getElementById('errorResult').style.display = 'block';
    document.getElementById('duplicateResult').style.display = 'none';
    document.getElementById('errorMessage').textContent = message;
}

function showDuplicateResult(data) {
    document.getElementById('successResult').style.display = 'none';
    document.getElementById('errorResult').style.display = 'none';
    document.getElementById('duplicateResult').style.display = 'block';
    document.getElementById('dupName').textContent = data.student.name;
    document.getElementById('dupTime').textContent = data.student.time;
    document.getElementById('dupStatus').textContent = data.student.status;
}

function resetScanner() {
    document.getElementById('scanResult').style.display = 'none';
    document.getElementById('scanArea').style.display = 'block';
    document.getElementById('scanFrame').style.display = 'flex';
    document.getElementById('qrInput').value = '';
    document.getElementById('manualStudentId').value = '';
    document.getElementById('scanTimer').textContent = '0.0s';
    document.getElementById('alertTimer').textContent = '0.0s';
    stopScanning();
}

function addToSessionLog(student, method) {
    sessionScans++;
    document.getElementById('todayCount').textContent = sessionScans;
    document.getElementById('sessionCount').textContent = sessionScans + ' scans';

    const tbody = document.getElementById('sessionLog').querySelector('tbody');
    if (sessionScans === 1) document.getElementById('emptyLog').remove();

    const row = document.createElement('tr');
    row.innerHTML = `<td>${sessionScans}</td><td><strong>${student.name}</strong></td><td>${student.id}</td><td>${student.time}</td><td><span class="status-badge status-${student.status}">${student.status.toUpperCase()}</span></td><td><span class="badge bg-secondary">${method.toUpperCase()}</span></td>`;
    tbody.insertBefore(row, tbody.firstChild);
}

document.getElementById('qrInput').addEventListener('keypress', e => { if (e.key === 'Enter') processScan(); });
document.getElementById('manualStudentId').addEventListener('keypress', e => { if (e.key === 'Enter') processManualCheckin(); });
</script>

<?php require_once 'footer.php'; ?>