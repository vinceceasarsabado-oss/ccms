<?php
$pageTitle = 'Welcome - CCMS';
require_once 'auth.php';
if (isLoggedIn()) { header("Location: dashboard.php"); exit(); }
require_once 'header.php';
?>

<div class="row align-items-center min-vh-100">
    <div class="col-lg-6">
        <div class="mb-4">
            <span class="badge bg-primary px-3 py-2">Systems Analysis & Design</span>
        </div>
        <h1 class="display-3 fw-bold mb-4" style="color: var(--primary);">
            Campus Check-in<br>Monitoring System
        </h1>
        <p class="lead mb-4 text-muted">
            Real-time alerts for student check-ins using QR code scanning. 
            Keeping parents informed, teachers updated, and campuses secure.
        </p>
        <div class="d-flex gap-3 mb-5">
            <a href="login.php" class="btn btn-primary btn-lg">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login to System
            </a>
        </div>
        <div class="row g-3">
            <div class="col-6">
                <div class="d-flex align-items-center">
                    <i class="bi bi-qr-code-scan fs-2 text-primary me-3"></i>
                    <div>
                        <h6 class="mb-0 fw-bold">QR Scanning</h6>
                        <small class="text-muted">Under 5 seconds</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="d-flex align-items-center">
                    <i class="bi bi-bell-fill fs-2 text-success me-3"></i>
                    <div>
                        <h6 class="mb-0 fw-bold">Instant Alerts</h6>
                        <small class="text-muted">Under 3 seconds</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="d-flex align-items-center">
                    <i class="bi bi-shield-check fs-2 text-warning me-3"></i>
                    <div>
                        <h6 class="mb-0 fw-bold">Live Security</h6>
                        <small class="text-muted">Digital monitoring</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="d-flex align-items-center">
                    <i class="bi bi-clock-history fs-2 text-info me-3"></i>
                    <div>
                        <h6 class="mb-0 fw-bold">Attendance</h6>
                        <small class="text-muted">Under 1 minute</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-lg">
            <div class="card-body p-5">
                <h4 class="mb-4 text-center">System Objectives</h4>
                <div class="timeline">
                    <div class="timeline-item">
                        <h6 class="fw-bold">Objective 1: QR Code Scanning</h6>
                        <p class="text-muted small mb-0">Student identification via QR codes scanned in less than 5 seconds per student.</p>
                    </div>
                    <div class="timeline-item">
                        <h6 class="fw-bold">Objective 2: Instant Notifications</h6>
                        <p class="text-muted small mb-0">Automated messaging to parents within 3 seconds after successful scan.</p>
                    </div>
                    <div class="timeline-item">
                        <h6 class="fw-bold">Objective 3: Live Digital Log</h6>
                        <p class="text-muted small mb-0">Real-time check-in records viewable by security guards and teachers.</p>
                    </div>
                    <div class="timeline-item">
                        <h6 class="fw-bold">Objective 4: Fast Attendance</h6>
                        <p class="text-muted small mb-0">Reduce teacher attendance-taking time from 5-10 minutes to under 1 minute.</p>
                    </div>
                    <div class="timeline-item">
                        <h6 class="fw-bold">Objective 5: Parent Satisfaction</h6>
                        <p class="text-muted small mb-0">Achieve 90% parent satisfaction through reliable real-time alerts.</p>
                    </div>
                    <div class="timeline-item">
                        <h6 class="fw-bold">Objective 6: Failure Recovery</h6>
                        <p class="text-muted small mb-0">Handle lost QR codes, no internet, and forgotten IDs gracefully.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>