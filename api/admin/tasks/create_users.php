<?php

$method = "POST";
$cache  = "no-cache";
include "../../head.php";

if (isset($_POST['fullname'], $_POST['email'], $_POST['password'], $_POST['role'])) {

    $fullname = cleanme(trim($_POST['fullname']));
    $email    = cleanme(trim($_POST['email']));
    $password = cleanme(trim($_POST['password']));
    $role     = cleanme(trim($_POST['role']));

    // ======================
    // VALIDATION SECTION
    // ======================

    if (input_is_invalid($fullname)) {
        respondBadRequest("Fullname is required");
    }

    if (input_is_invalid($email)) {
        respondBadRequest("Email is required");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respondBadRequest("Invalid email format");
    }

    if (input_is_invalid($password)) {
        respondBadRequest("Password is required");
    }

    if (strlen($password) < 6) {
        respondBadRequest("Password must be at least 6 characters");
    }

    if (input_is_invalid($role)) {
        respondBadRequest("Role is required");
    }

    if ($role !== "teacher" && $role !== "student") {
        respondBadRequest("Role must be teacher or student");
    }

    // ======================
    // CHECK IF EMAIL EXISTS
    // ======================

    $check = $connect->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        respondBadRequest("Email already exists");
    }

    // ======================
    // HASH PASSWORD
    // ======================

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // ======================
    // INSERT USER
    // ======================

    $query = $connect->prepare("
        INSERT INTO users
        (fullname, email, password, role)
        VALUES (?, ?, ?, ?)
    ");

    $query->bind_param("ssss", $fullname, $email, $hashed_password, $role);

    if ($query->execute()) {

        $user_id = $connect->insert_id;

        respondOK("User created successfully", [
            "user_id" => $user_id
        ]);

    } else {

        respondServerError("Failed to create user");

    }

} else {

    respondBadRequest("fullname, email, password and role are required");

}