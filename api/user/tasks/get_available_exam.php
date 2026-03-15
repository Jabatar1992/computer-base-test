<?php

$method = "GET";
$cache  = "no-cache";
include "../../head.php";

// ======================
// FETCH EXAMS
// ======================

$query = $connect->query("
    SELECT
        id,
        title,
        duration,
        total_questions
    FROM exams
    ORDER BY id DESC
");

$data = [];

// Loop through results
while ($row = $query->fetch_assoc()) {
    $data[] = [
        "exam_id"        => $row['id'],
        "title"          => $row['title'],
        "duration"       => $row['duration'],
        "total_questions"=> $row['total_questions']
    ];
}

// ======================
// RESPOND
// ======================
respondOK($data, "Available exams fetched successfully.");

?>