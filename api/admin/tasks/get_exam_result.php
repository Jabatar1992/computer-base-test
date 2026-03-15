<?php

$method = "GET";
$cache  = "no-cache";
include "../../head.php";

// ======================
// CHECK REQUIRED PARAM
// ======================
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
        // FETCH EXAM RESULT
        // ======================
        $query = $connect->prepare("
            SELECT score, status
            FROM exam_attempts
            WHERE id = ?
            LIMIT 1
        ");
        $query->bind_param("i", $attempt_id);
        $query->execute();
        $result = $query->get_result();

        if ($result->num_rows == 0) {
            respondBadRequest("Exam attempt not found.");
        }

        $data = $result->fetch_assoc();

        // ======================
        // RESPONSE
        // ======================
        respondOK($data, "Result fetched successfully.");
    }

} else {
    respondBadRequest("Invalid request. Required fields missing.");
}

?>