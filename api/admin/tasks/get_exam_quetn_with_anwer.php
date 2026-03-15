<?php
$method = "GET";  // Can also be POST if preferred
$cache  = "no-cache";
include "../../head.php";

// Check required parameter
if (!isset($_GET['attempt_id'])) {
    respondBadRequest("Attempt ID is required.");
}

$attempt_id = cleanme(trim($_GET['attempt_id']));

// Validate API Token and get teacher ID
$datasentin = ValidateAPITokenSentIN();
$teacher_id = $datasentin->usertoken;

// Check if attempt exists and belongs to a teacher's exam
$stmt = $conn->prepare("
    SELECT ea.student_id, ea.exam_id, ea.score, ea.status, e.title AS exam_title
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id = e.id
    WHERE ea.id = ? AND e.teacher_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $attempt_id, $teacher_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    respondBadRequest("Exam attempt not found or you do not have permission to view it.");
}

$attempt = $res->fetch_assoc();

// Fetch student answers with questions
$stmt2 = $conn->prepare("
    SELECT q.id AS question_id, q.question, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option,
           sa.selected_option, sa.is_correct
    FROM student_answers sa
    JOIN questions q ON sa.question_id = q.id
    WHERE sa.attempt_id = ?
");
$stmt2->bind_param("i", $attempt_id);
$stmt2->execute();
$res2 = $stmt2->get_result();

$answers = [];
while ($row = $res2->fetch_assoc()) {
    $answers[] = [
        "question_id"     => $row['question_id'],
        "question"        => $row['question'],
        "options"         => [
            "A" => $row['option_a'],
            "B" => $row['option_b'],
            "C" => $row['option_c'],
            "D" => $row['option_d']
        ],
        "correct_option"  => $row['correct_option'],
        "selected_option" => $row['selected_option'],
        "is_correct"      => $row['is_correct']
    ];
}

respondOK("Student exam answers fetched successfully.", [
    "attempt_id"   => $attempt_id,
    "student_id"   => $attempt['student_id'],
    "exam_title"   => $attempt['exam_title'],
    "score"        => $attempt['score'],
    "status"       => $attempt['status'],
    "answers"      => $answers
]);
?>