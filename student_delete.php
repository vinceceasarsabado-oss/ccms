<?php

require_once 'auth.php';
requireRole(['admin']);

$id = (int)($_GET['id'] ?? 0);

// Delete student
$stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: students.php");
exit();
?>