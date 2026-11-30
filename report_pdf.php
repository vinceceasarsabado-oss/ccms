<?php
require_once 'auth.php';
requireRole(['admin', 'teacher']);

require 'vendor/autoload.php';

use Dompdf\Dompdf;

$start = $_GET['start'] ?? date('Y-m-d', strtotime('-7 days'));
$end = $_GET['end'] ?? date('Y-m-d');

$startDate = date('Y-m-d', strtotime($start));
$endDate = date('Y-m-d', strtotime($end));

$startDateTime = $startDate . " 00:00:00";
$endDateTime = $endDate . " 23:59:59";

$stmt = $conn->prepare("
    SELECT a.*, s.full_name, s.grade_section
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    WHERE a.checkin_time BETWEEN ? AND ?
    ORDER BY a.checkin_time DESC
");

$stmt->bind_param("ss", $startDateTime, $endDateTime);
$stmt->execute();

$result = $stmt->get_result();

$html = "
<h2 style='text-align:center;'>Attendance Report</h2>
<p style='text-align:center;'>$startDate to $endDate</p>

<table border='1' width='100%' cellpadding='5'>
<tr>
<th>Date</th>
<th>Student</th>
<th>Grade</th>
<th>Status</th>
<th>Time</th>
</tr>
";

while ($row = $result->fetch_assoc()) {

    $html .= "
    <tr>
        <td>" . date('Y-m-d', strtotime($row['checkin_time'])) . "</td>
        <td>{$row['full_name']}</td>
        <td>{$row['grade_section']}</td>
        <td>{$row['status']}</td>
        <td>" . date('H:i', strtotime($row['checkin_time'])) . "</td>
    </tr>
    ";
}

$html .= "</table>";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("attendance_report.pdf", ["Attachment" => true]);