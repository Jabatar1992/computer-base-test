<?php

$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// Check required POST parameters
if (isset($_POST['exam_id'], $_POST['question'], $_POST['correct_option'])) {

    $exam_id        = cleanme(trim($_POST['exam_id']));
    $question       = cleanme(trim($_POST['question']));
    $option_a       = isset($_POST['option_a']) ? cleanme(trim($_POST['option_a'])) : null;
    $option_b       = isset($_POST['option_b']) ? cleanme(trim($_POST['option_b'])) : null;
    $option_c       = isset($_POST['option_c']) ? cleanme(trim($_POST['option_c'])) : null;
    $option_d       = isset($_POST['option_d']) ? cleanme(trim($_POST['option_d'])) : null;
    $correct_option = cleanme(trim($_POST['correct_option']));

    $datasentin = ValidateAPITokenSentIN();
    $teacher_id = $datasentin->usertoken;

    // ======================
    // VALIDATION SECTION
    // ======================

    if (
        input_is_invalid($exam_id) ||
        input_is_invalid($question) ||
        input_is_invalid($correct_option) ||
        input_is_invalid($teacher_id)
    ) {
        respondBadRequest("Exam ID, Question, Correct Option and Teacher ID are required.");

    } else if (!is_numeric($exam_id) || $exam_id <= 0) {
        respondBadRequest("Invalid Exam ID.");

    } else if (!in_array($correct_option, ['A','B','C','D'])) {
        respondBadRequest("Correct option must be A, B, C, or D.");

    } else if (!is_numeric($teacher_id) || $teacher_id <= 0) {
        respondBadRequest("Invalid Teacher ID.");

    } else {

        // ======================
        // CHECK IF EXAM EXISTS
        // ======================

        $checkExam = $connect->prepare("
            SELECT id 
            FROM exams 
            WHERE id = ? AND teacher_id = ?
        ");
        $checkExam->bind_param("ii", $exam_id, $teacher_id);
        $checkExam->execute();
        $examResult = $checkExam->get_result();

        if ($examResult->num_rows == 0) {
            respondBadRequest("Exam not found or unauthorized.");

        } else {

            // ======================
            // INSERT QUESTION
            // ======================

            $insertQuestion = $connect->prepare("
                INSERT INTO questions 
                (exam_id, question, option_a, option_b, option_c, option_d, correct_option)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $insertQuestion->bind_param(
                "issssss",
                $exam_id,
                $question,
                $option_a,
                $option_b,
                $option_c,
                $option_d,
                $correct_option
            );

            $insertQuestion->execute();

            if ($insertQuestion->affected_rows > 0) {

                respondOK([
                    "question_id" => $insertQuestion->insert_id,
                    "exam_id"     => $exam_id,
                    "question"    => $question
                ], "Question added successfully.");

            } else {
                respondBadRequest("Failed to add question.");
            }
        }
    }

} else {
    respondBadRequest("Invalid request. Required fields missing.");
}







// // Check required POST parameters
// if (isset($_POST['exam_id'], $_POST['question'], $_POST['correct_option'])) {

//     $exam_id        = cleanme(trim($_POST['exam_id']));
//     $question       = cleanme(trim($_POST['question']));
//     $option_a       = isset($_POST['option_a']) ? cleanme(trim($_POST['option_a'])) : null;
//     $option_b       = isset($_POST['option_b']) ? cleanme(trim($_POST['option_b'])) : null;
//     $option_c       = isset($_POST['option_c']) ? cleanme(trim($_POST['option_c'])) : null;
//     $option_d       = isset($_POST['option_d']) ? cleanme(trim($_POST['option_d'])) : null;
//     $correct_option = cleanme(trim($_POST['correct_option']));

//     // Validate API token
//     $datasentin = ValidateAPITokenSentIN();
//     $teacher_id = $datasentin->usertoken;
//     $user_role  = $datasentin->role ?? null; // get the user's role

//     // ======================
//     // ROLE CHECK
//     // ======================
//     if ($user_role !== 'teacher') {
//         respondBadRequest("Unauthorized. Only teachers can add questions.");
//     }

//     // ======================
//     // VALIDATION SECTION
//     // ======================
//     if (
//         input_is_invalid($exam_id) ||
//         input_is_invalid($question) ||
//         input_is_invalid($correct_option) ||
//         input_is_invalid($teacher_id)
//     ) {
//         respondBadRequest("Exam ID, Question, Correct Option and Teacher ID are required.");

//     } else if (!is_numeric($exam_id) || $exam_id <= 0) {
//         respondBadRequest("Invalid Exam ID.");

//     } else if (!in_array($correct_option, ['A','B','C','D'])) {
//         respondBadRequest("Correct option must be A, B, C, or D.");

//     } else if (!is_numeric($teacher_id) || $teacher_id <= 0) {
//         respondBadRequest("Invalid Teacher ID.");

//     } else {

//         // ======================
//         // CHECK IF EXAM EXISTS
//         // ======================
//         $checkExam = $connect->prepare("
//             SELECT id 
//             FROM exams 
//             WHERE id = ? AND teacher_id = ?
//         ");
//         $checkExam->bind_param("ii", $exam_id, $teacher_id);
//         $checkExam->execute();
//         $examResult = $checkExam->get_result();

//         if ($examResult->num_rows == 0) {
//             respondBadRequest("Exam not found or unauthorized.");

//         } else {

//             // ======================
//             // INSERT QUESTION
//             // ======================
//             $insertQuestion = $connect->prepare("
//                 INSERT INTO questions 
//                 (exam_id, question, option_a, option_b, option_c, option_d, correct_option)
//                 VALUES (?, ?, ?, ?, ?, ?, ?)
//             ");

//             $insertQuestion->bind_param(
//                 "issssss",
//                 $exam_id,
//                 $question,
//                 $option_a,
//                 $option_b,
//                 $option_c,
//                 $option_d,
//                 $correct_option
//             );

//             $insertQuestion->execute();

//             if ($insertQuestion->affected_rows > 0) {

//                 respondOK([
//                     "question_id" => $insertQuestion->insert_id,
//                     "exam_id"     => $exam_id,
//                     "question"    => $question
//                 ], "Question added successfully.");

//             } else {
//                 respondBadRequest("Failed to add question.");
//             }
//         }
//     }

// } else {
//     respondBadRequest("Invalid request. Required fields missing.");
// }
?>