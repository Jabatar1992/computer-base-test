<?php

$method = "GET";
$cache  = "no-cache";
include "../../head.php";

// Check required GET parameter
if (isset($_GET['attempt_id'])) {

    $attempt_id = cleanme(trim($_GET['attempt_id']));

    // ======================
    // VALIDATION SECTION
    // ======================
    if (input_is_invalid($attempt_id)) {
        respondBadRequest("Attempt ID is required.");
    } else if (!is_numeric($attempt_id) || $attempt_id <= 0) {
        respondBadRequest("Invalid Attempt ID.");
    } else {

        // ======================
        // FETCH ATTEMPT INFO
        // ======================
        $check = $connect->prepare("
            SELECT TIMESTAMPDIFF(MINUTE, start_time, NOW()) AS used_time, duration, status
            FROM exam_attempts
            WHERE id = ?
            LIMIT 1
        ");
        $check->bind_param("i", $attempt_id);
        $check->execute();
        $res = $check->get_result()->fetch_assoc();

        if (!$res) {
            respondBadRequest("Exam attempt not found.");
        }

        if ($res['status'] !== 'ongoing') {
            respondBadRequest("Exam already finished or expired.");
        }

        // ======================
        // CHECK IF TIME EXPIRED
        // ======================
        if ($res['used_time'] >= $res['duration']) {

            // Calculate score
            $score_query = $connect->prepare("
                SELECT COUNT(*) AS score
                FROM student_answers
                WHERE attempt_id = ? AND is_correct = 1
            ");
            $score_query->bind_param("i", $attempt_id);
            $score_query->execute();
            $score = $score_query->get_result()->fetch_assoc()['score'];

            // Mark attempt as expired
            $update = $connect->prepare("
                UPDATE exam_attempts
                SET score = ?, status = 'expired', end_time = NOW()
                WHERE id = ?
            ");
            $update->bind_param("ii", $score, $attempt_id);
            $update->execute();

            respondOK(["score" => $score], "Exam time expired. Auto-submitted.");
        }

        // ======================
        // RETURN REMAINING TIME
        // ======================
        $remaining_time = $res['duration'] - $res['used_time'];
        respondOK(["remaining_time" => $remaining_time], "Exam ongoing.");
    }

} else {
    respondBadRequest("Invalid request. Required fields missing.");
}

?>