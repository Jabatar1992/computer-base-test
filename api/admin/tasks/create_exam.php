<?php

$method = "POST";
$cache  = "no-cache";
include "../../head.php";

// // Check required POST parameters
// if (isset($_POST['title'], $_POST['duration'])) {

//     $title       = cleanme(trim($_POST['title']));
//     $description = isset($_POST['description']) ? cleanme(trim($_POST['description'])) : null;
//     $duration    = cleanme(trim($_POST['duration']));

//     $datasentin = ValidateAPITokenSentIN();
//     $teacher_id = $datasentin->usertoken;

//     // ======================
//     // VALIDATION SECTION
//     // ======================

//     if (input_is_invalid($title) || input_is_invalid($duration) || input_is_invalid($teacher_id)) {
//         respondBadRequest("Title, Duration, and Teacher ID are required.");

//     } else if (!is_numeric($teacher_id) || $teacher_id <= 0) {
//         respondBadRequest("Invalid Teacher ID.");

//     } else if (!is_numeric($duration) || $duration <= 0) {
//         respondBadRequest("Duration must be a positive number.");

//     } else {

//         // ======================
//         // CHECK IF EXAM ALREADY EXISTS
//         // ======================

//         $checkExam = $connect->prepare("
//             SELECT id FROM exams 
//             WHERE teacher_id = ? AND title = ?
//         ");
//         $checkExam->bind_param("is", $teacher_id, $title);
//         $checkExam->execute();
//         $examResult = $checkExam->get_result();

//         if ($examResult->num_rows > 0) {
//             respondBadRequest("An exam with this title already exists.");

//         } else {

//             // ======================
//             // INSERT EXAM
//             // ======================

//             $insertExam = $connect->prepare("
//                 INSERT INTO exams (teacher_id, title, description, duration)
//                 VALUES (?, ?, ?, ?)
//             ");
//             $insertExam->bind_param("issi", $teacher_id, $title, $description, $duration);
//             $insertExam->execute();

//             if ($insertExam->affected_rows > 0) {

//                 respondOK([
//                     "exam_id"    => $insertExam->insert_id,
//                     "teacher_id" => $teacher_id,
//                     "title"      => $title,
//                     "duration"   => $duration
//                 ], "Exam created successfully.");

//             } else {
//                 respondBadRequest("Failed to create exam.");
//             }
//         }
//     }

// } else {
//     respondBadRequest("Invalid request. Required fields missing.");
// }







// Check required POST parameters
if (isset($_POST['title'], $_POST['duration'])) {

    $title       = cleanme(trim($_POST['title']));
    $description = isset($_POST['description']) ? cleanme(trim($_POST['description'])) : null;
    $duration    = cleanme(trim($_POST['duration']));

    $datasentin = ValidateAPITokenSentIN();
    $teacher_id = $datasentin->usertoken;

    // ======================
    // VALIDATION SECTION
    // ======================

    if (input_is_invalid($title) || input_is_invalid($duration) || input_is_invalid($teacher_id)) {
        respondBadRequest("Title, Duration, and Teacher ID are required.");

    } else if (!is_numeric($teacher_id) || $teacher_id <= 0) {
        respondBadRequest("Invalid Teacher ID.");

    } else if (!is_numeric($duration) || $duration <= 0) {
        respondBadRequest("Duration must be a positive number.");

    } else {

        // ======================
        // CHECK USER ROLE
        // ======================

        $checkUser = $connect->prepare("
            SELECT role 
            FROM users 
            WHERE id = ?
        ");
        $checkUser->bind_param("i", $teacher_id);
        $checkUser->execute();
        $userResult = $checkUser->get_result()->fetch_assoc();

        if (!$userResult) {
            respondBadRequest("User not found.");

        } else if ($userResult['role'] !== 'teacher') {
            respondBadRequest("Only teachers are allowed to create exams.");

        } else {

            // ======================
            // CHECK IF EXAM ALREADY EXISTS
            // ======================

            $checkExam = $connect->prepare("
                SELECT id FROM exams 
                WHERE teacher_id = ? AND title = ?
            ");
            $checkExam->bind_param("is", $teacher_id, $title);
            $checkExam->execute();
            $examResult = $checkExam->get_result();

            if ($examResult->num_rows > 0) {
                respondBadRequest("An exam with this title already exists.");

            } else {

                // ======================
                // INSERT EXAM
                // ======================

                $insertExam = $connect->prepare("
                    INSERT INTO exams (teacher_id, title, description, duration)
                    VALUES (?, ?, ?, ?)
                ");
                $insertExam->bind_param("issi", $teacher_id, $title, $description, $duration);
                $insertExam->execute();

                if ($insertExam->affected_rows > 0) {

                    respondOK([
                        "exam_id"    => $insertExam->insert_id,
                        "teacher_id" => $teacher_id,
                        "title"      => $title,
                        "duration"   => $duration
                    ], "Exam created successfully.");

                } else {
                    respondBadRequest("Failed to create exam.");
                }
            }
        }
    }

} else {
    respondBadRequest("Invalid request. Required fields missing.");
}


?>