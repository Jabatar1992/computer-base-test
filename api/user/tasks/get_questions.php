<?php

$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// Check required GET parameter
if (isset($_GET['exam_id'])) {

    $exam_id = cleanme(trim($_GET['exam_id']));

    // ======================
    // VALIDATION SECTION
    // ======================
    if (input_is_invalid($exam_id)) {
        respondBadRequest("Exam ID is required.");
    } else if (!is_numeric($exam_id) || $exam_id <= 0) {
        respondBadRequest("Invalid Exam ID.");
    } else {

        // ======================
        // CHECK IF EXAM EXISTS
        // ======================
        $checkExam = $connect->prepare("
            SELECT id
            FROM exams
            WHERE id = ?
            LIMIT 1
        ");
        $checkExam->bind_param("i", $exam_id);
        $checkExam->execute();
        $examResult = $checkExam->get_result();

        if ($examResult->num_rows == 0) {
            respondBadRequest("Exam not found.");
        }

        // ======================
        // GET QUESTIONS
        // ======================
        $query = $connect->prepare("
            SELECT 
                id AS question_id,
                question,
                option_a,
                option_b,
                option_c,
                option_d,
                correct_option,
                created_at
            FROM questions
            WHERE exam_id = ?
            ORDER BY id ASC
        ");

        $query->bind_param("i", $exam_id);
        $query->execute();
        $result = $query->get_result();

        if ($result->num_rows == 0) {
            respondBadRequest("No questions found for this exam.");
        }

        $questions = [];

        while ($row = $result->fetch_assoc()) {

            $questions[] = [
                "question_id" => $row['question_id'],
                "question"    => $row['question'],
                "options" => [
                    "A" => $row['option_a'],
                    "B" => $row['option_b'],
                    "C" => $row['option_c'],
                    "D" => $row['option_d']
                ],
               // "correct_option" => $row['correct_option'],
              //  "created_at" => $row['created_at']
            ];
        }

        // ======================
        // RESPONSE
        // ======================
        respondOK($questions, "Questions fetched successfully.");
    }

} else {
    respondBadRequest("Invalid request. Required fields missing.");
}

?>