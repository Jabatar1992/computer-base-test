<?php
$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// Check required POST parameters
if (!isset($_POST['attempt_id'], $_POST['question_id'], $_POST['selected_option'])) {
    respondBadRequest("All parameters (attempt_id, question_id, selected_option) are required.");
}

$attempt_id      = cleanme(trim($_POST['attempt_id']));
$question_id     = cleanme(trim($_POST['question_id']));
$selected_option = strtoupper(cleanme(trim($_POST['selected_option'])));
$valid_options   = ['A','B','C','D'];

if (!in_array($selected_option, $valid_options)) {
    respondBadRequest("Selected option must be A, B, C, or D.");
}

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

// Get correct option for the question
$stmt2 = $connect->prepare("SELECT correct_option FROM questions WHERE id = ? AND exam_id = ? LIMIT 1");
$stmt2->bind_param("ii", $question_id, $attempt['exam_id']);
$stmt2->execute();
$res2 = $stmt2->get_result();

if ($res2->num_rows == 0) {
    respondBadRequest("Question not found for this exam.");
}

$question = $res2->fetch_assoc();
$is_correct = ($selected_option == $question['correct_option']) ? 1 : 0;

// Insert or update student answer
$stmt3 = $connect->prepare("SELECT id FROM student_answers WHERE attempt_id = ? AND question_id = ? LIMIT 1");
$stmt3->bind_param("ii", $attempt_id, $question_id);
$stmt3->execute();
$res3 = $stmt3->get_result();

if ($res3->num_rows > 0) {
    // Update existing answer
    $stmt4 = $connect->prepare("UPDATE student_answers SET selected_option = ?, is_correct = ? WHERE attempt_id = ? AND question_id = ?");
    $stmt4->bind_param("siii", $selected_option, $is_correct, $attempt_id, $question_id);
    $stmt4->execute();
} else {
    // Insert new answer
    $stmt4 = $connect->prepare("INSERT INTO student_answers (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?)");
    $stmt4->bind_param("iisi", $attempt_id, $question_id, $selected_option, $is_correct);
    $stmt4->execute();
}

respondOK("Answer recorded successfully.", [
    "question_id" => $question_id,
    "selected_option" => $selected_option,
    "is_correct" => $is_correct
]);
?>