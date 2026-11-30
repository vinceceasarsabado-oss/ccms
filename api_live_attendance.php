<?php
require_once 'auth.php';
header('Content-Type: application/json');

$today = date('Y-m-d');
$result = $conn->query("SELECT a.*, s.full_name, s.student_id, s.grade_section 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    WHERE DATE(a.checkin_time) = '$today'
    ORDER BY a.checkin_time DESC LIMIT 50");

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'student_name' => $row['full_name'],
        'student_id' => $row['student_id'],
        'section' => $row['grade_section'],
        'time' => date('h:i A', strtotime($row['checkin_time'])),
        'status' => $row['status'],
        'scan_method' => $row['scan_method']
    ];
}

echo json_encode(['attendance' => $data, 'total' => count($data)]);
