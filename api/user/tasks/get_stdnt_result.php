<?php
$method = "GET";  // Can also be POST if you prefer
$cache  = "no-cache";
include "../../head.php";

// Validate API Token and get student ID
$datasentin = ValidateAPITokenSentIN();
$student_id = $datasentin->usertoken;

// Fetch all exam attempts for this student
$stmt = $connect->prepare("
    SELECT ea.id AS attempt_id, ea.score, ea.status, ea.start_time, ea.end_time,
           e.title AS exam_title, e.total_questions
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id = e.id
    WHERE ea.student_id = ?
    ORDER BY ea.start_time DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();

$results = [];
while ($row = $res->fetch_assoc()) {
    $percentage = ($row['total_questions'] > 0) ? round(($row['score'] / $row['total_questions']) * 100, 2) : 0;
    $results[] = [
        "attempt_id"      => $row['attempt_id'],
        "exam_title"      => $row['exam_title'],
        "score"           => $row['score'],
        "total_questions" => $row['total_questions'],
        "percentage"      => $percentage,
        "status"          => $row['status'],
        "start_time"      => $row['start_time'],
        "end_time"        => $row['end_time']
    ];
}

respondOK("Exam results fetched successfully.", $results);
?>