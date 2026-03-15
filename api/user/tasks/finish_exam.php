<?php
$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// Check required POST parameter
if (!isset($_POST['attempt_id'])) {
    respondBadRequest("Attempt ID is required.");
}

$attempt_id = cleanme(trim($_POST['attempt_id']));

// Validate API Token and get student ID
$datasentin = ValidateAPITokenSentIN();
$student_id = $datasentin->usertoken;

// Check if exam attempt exists and is ongoing
$stmt = $connect->prepare("SELECT exam_id, status FROM exam_attempts WHERE id = ? AND student_id = ? LIMIT 1");
$stmt->bind_param("ii", $attempt_id, $student_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    respondBadRequest("Exam attempt not found.");
}

$attempt = $res->fetch_assoc();
if ($attempt['status'] != 'ongoing') {
    respondBadRequest("This exam attempt is already completed.");
}

// Calculate total score
$stmt2 = $connect->prepare("SELECT SUM(is_correct) AS total_score FROM student_answers WHERE attempt_id = ?");
$stmt2->bind_param("i", $attempt_id);
$stmt2->execute();
$res2 = $stmt2->get_result();
$score_data = $res2->fetch_assoc();
$total_score = $score_data['total_score'] ?? 0;

// Update exam_attempts as completed
$end_time = date("Y-m-d H:i:s");
$stmt3 = $connect->prepare("UPDATE exam_attempts SET score = ?, status = 'completed', end_time = ? WHERE id = ?");
$stmt3->bind_param("isi", $total_score, $end_time, $attempt_id);
$stmt3->execute();

respondOK("Exam completed successfully.", [
    "attempt_id" => $attempt_id,
    "score" => $total_score,
    "end_time" => $end_time
]);
?>