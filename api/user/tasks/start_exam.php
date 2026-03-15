<?php

$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// // Check required POST parameters
// if (isset($_POST['exam_id'])) {

//     $exam_id = cleanme(trim($_POST['exam_id']));
    
//     // Validate API Token
//     $datasentin = ValidateAPITokenSentIN();
//     $student_id = $datasentin->usertoken; // assuming token returns user ID

//     // ======================
//     // VALIDATION SECTION
//     // ======================

//     if (input_is_invalid($exam_id) || input_is_invalid($student_id)) {
//         respondBadRequest("Exam ID and Student ID are required.");
//     } else if (!is_numeric($exam_id) || $exam_id <= 0) {
//         respondBadRequest("Invalid Exam ID.");
//     } else if (!is_numeric($student_id) || $student_id <= 0) {
//         respondBadRequest("Invalid Student ID.");
//     } else {

//         // ======================
//         // CHECK IF EXAM EXISTS
//         // ======================
//         $checkExam = $connect->prepare("SELECT duration FROM exams WHERE id = ? LIMIT 1");
//         $checkExam->bind_param("i", $exam_id);
//         $checkExam->execute();
//         $examResult = $checkExam->get_result();

//         if ($examResult->num_rows == 0) {
//             respondBadRequest("Exam not found.");
//         } else {

//             $exam = $examResult->fetch_assoc();
//             $duration = $exam['duration'];
//             $start = date("Y-m-d H:i:s");

//             // ======================
//             // CREATE EXAM ATTEMPT
//             // ======================
//             $insertAttempt = $connect->prepare("
//                 INSERT INTO exam_attempts (exam_id, student_id, start_time, duration)
//                 VALUES (?, ?, ?, ?)
//             ");
//             $insertAttempt->bind_param("iisi", $exam_id, $student_id, $start, $duration);
//             $insertAttempt->execute();

//             $attempt_id = $insertAttempt->insert_id;

//             // ======================
//             // ASSIGN RANDOM QUESTIONS
//             // ======================
//             $questions = $connect->query("
//                 SELECT id FROM questions WHERE exam_id = $exam_id ORDER BY RAND()
//             ");

//             $order = 1;
//             while ($q = $questions->fetch_assoc()) {
//                 $qid = $q['id'];
//                 $insertQ = $connect->prepare("
//                     INSERT INTO attempt_questions (attempt_id, question_id, question_order)
//                     VALUES (?, ?, ?)
//                 ");
//                 $insertQ->bind_param("iii", $attempt_id, $qid, $order);
//                 $insertQ->execute();
//                 $order++;
//             }

//             respondOK([
//                 "attempt_id" => $attempt_id
//             ], "Exam started successfully.");
//         }
//     }

// } else {
//     respondBadRequest("Invalid request. Required fields missing.");
// }


// ======================
// CHECK REQUIRED POST PARAMETERS
// ======================
if (isset($_POST['exam_id'])) {

    $exam_id = cleanme(trim($_POST['exam_id']));
    
    // ======================
    // VALIDATE API TOKEN
    // ======================
    $datasentin = ValidateAPITokenSentIN();
    $student_id = $datasentin->usertoken; // token returns student ID

    // ======================
    // INPUT VALIDATION
    // ======================
    if (input_is_invalid($exam_id) || input_is_invalid($student_id)) {
        respondBadRequest("Exam ID and Student ID are required.");
    } else if (!is_numeric($exam_id) || $exam_id <= 0) {
        respondBadRequest("Invalid Exam ID.");
    } else if (!is_numeric($student_id) || $student_id <= 0) {
        respondBadRequest("Invalid Student ID.");
    } else {

        // ======================
        // CHECK IF EXAM EXISTS
        // ======================
        $checkExam = $connect->prepare("SELECT duration, total_questions FROM exams WHERE id = ? LIMIT 1");
        $checkExam->bind_param("i", $exam_id);
        $checkExam->execute();
        $examResult = $checkExam->get_result();

        if ($examResult->num_rows == 0) {
            respondBadRequest("Exam not found.");
        } else {

            $exam = $examResult->fetch_assoc();
            $duration = $exam['duration'];
            $total_questions = $exam['total_questions'];
            $start_time = date("Y-m-d H:i:s");

            // ======================
            // CREATE EXAM ATTEMPT
            // ======================
            $insertAttempt = $connect->prepare("
                INSERT INTO exam_attempts (exam_id, student_id, start_time)
                VALUES (?, ?, ?)
            ");
            $insertAttempt->bind_param("iis", $exam_id, $student_id, $start_time);
            $insertAttempt->execute();

            $attempt_id = $insertAttempt->insert_id;

            // ======================
            // ASSIGN RANDOM QUESTIONS
            // ======================
            $questionQuery = $connect->prepare("
                SELECT id FROM questions WHERE exam_id = ? ORDER BY RAND() LIMIT ?
            ");
            $questionQuery->bind_param("ii", $exam_id, $total_questions);
            $questionQuery->execute();
            $questionsResult = $questionQuery->get_result();

            $order = 1;
            while ($q = $questionsResult->fetch_assoc()) {
                $question_id = $q['id'];
                $insertStudentAnswer = $connect->prepare("
                    INSERT INTO student_answers (attempt_id, question_id, selected_option, is_correct)
                    VALUES (?, ?, NULL, NULL)
                ");
                $insertStudentAnswer->bind_param("ii", $attempt_id, $question_id);
                $insertStudentAnswer->execute();
                $order++;
            }

            // ======================
            // RESPOND SUCCESS
            // ======================
            respondOK([
                "attempt_id" => $attempt_id,
                "exam_duration" => $duration,
                "total_questions" => $total_questions
            ], "Exam started successfully.");
        }
    }

} else {
    respondBadRequest("Invalid request. Required fields missing.");
}
?>