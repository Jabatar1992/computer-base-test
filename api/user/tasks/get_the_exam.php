<?php
$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// Check required POST parameter
if (!isset($_POST['exam_id'])) {
    respondBadRequest("Exam ID is required.");
}

$exam_id = cleanme(trim($_POST['exam_id']));

// Validate API Token and get student ID
$datasentin = ValidateAPITokenSentIN();
$student_id = $datasentin->usertoken;

// Check if exam exists
$stmt = $connect->prepare("SELECT id, duration FROM exams WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    respondBadRequest("Exam not found.");
}
$exam = $result->fetch_assoc();

// Check if student already has an ongoing attempt
$stmt2 = $connect->prepare("SELECT id, start_time FROM exam_attempts WHERE exam_id = ? AND student_id = ? AND status = 'ongoing' LIMIT 1");
$stmt2->bind_param("ii", $exam_id, $student_id);
$stmt2->execute();
$res2 = $stmt2->get_result();

if ($res2->num_rows > 0) {
    $attempt = $res2->fetch_assoc();
    respondOK("Exam already started.", [
        "attempt_id" => $attempt['id'],
        "start_time" => $attempt['start_time']
    ]);
}

// Create new exam attempt
$start_time = date("Y-m-d H:i:s");
$stmt3 = $connect->prepare("INSERT INTO exam_attempts (exam_id, student_id, start_time, status) VALUES (?, ?, ?, 'ongoing')");
$stmt3->bind_param("iis", $exam_id, $student_id, $start_time);

if ($stmt3->execute()) {
    $attempt_id = $connect->insert_id;
    respondOK("Exam started successfully.", [
        "attempt_id" => $attempt_id,
        "start_time" => $start_time,
        "duration" => $exam['duration']
    ]);
} else {
    respondServerError("Failed to start exam.");
}
?>