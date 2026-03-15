<?php

$method="POST";
$cache="no-cache";
include "../../head.php";

//users id and password
if(isset($_POST['users_id']) && isset($_POST['password'])){

    $users_id = cleanme($_POST['users_id']);
    $password = cleanme($_POST['password']);

    // ======================
    // VALIDATION
    // ======================
    if(input_is_invalid($users_id) || input_is_invalid($password)){
        respondBadRequest("users ID and password are required");
    }
    else if(!is_numeric($users_id)){
        respondBadRequest("users ID must be numeric");
    }
    else{

        // ======================
        // CHECK IF USER EXISTS
        // ======================
        $query = $connect->prepare("
            SELECT id,password
            FROM users
            WHERE id=?
        ");

        $query->bind_param("i",$users_id);
        $query->execute();

        $result = $query->get_result();

        if($result->num_rows > 0){

            $data = $result->fetch_assoc();

            // ======================
            // CHECK PASSWORD
            // ======================
            if($password == $data['password']){

                $accesstoken = getTokenToSendAPI($users_id);

                respondOK([
                    "access_token"=>$accesstoken
                ],"Login successful");

            }else{

                respondBadRequest("Incorrect password");

            }

        }else{

            respondBadRequest("User not found");

        }

    }

}else{

    respondBadRequest("Invalid request. users ID and password are required.");

}






// // users id and password
// if(isset($_POST['users_id']) && isset($_POST['password'])){

//     $users_id = cleanme($_POST['users_id']);
//     $password = cleanme($_POST['password']);

//     // ======================
//     // VALIDATION
//     // ======================
//     if(input_is_invalid($users_id) || input_is_invalid($password)){
//         respondBadRequest("users ID and password are required");
//     }
//     else if(!is_numeric($users_id)){
//         respondBadRequest("users ID must be numeric");
//     }
//     else{

//         // ======================
//         // CHECK IF USER EXISTS
//         // ======================
//         $query = $connect->prepare("
//             SELECT id, password, fullname, email, role
//             FROM users
//             WHERE id=?
//         ");

//         $query->bind_param("i",$users_id);
//         $query->execute();

//         $result = $query->get_result();

//         if($result->num_rows > 0){

//             $data = $result->fetch_assoc();

//             // ======================
//             // CHECK PASSWORD
//             // ======================
//             if(password_verify($password, $data['password'])){

//                 $accesstoken = getTokenToSendAPI($users_id);

//                 respondOK([
//                     "access_token"=>$accesstoken,
//                     "user"=>[
//                         "id"=>$data['id'],
//                         "fullname"=>$data['fullname'],
//                         "email"=>$data['email'],
//                         "role"=>$data['role']
//                     ]
//                 ],"Login successful");

//             }else{

//                 respondBadRequest("Incorrect password");

//             }

//         }else{

//             respondBadRequest("User not found");

//         }

//     }

// }else{

//     respondBadRequest("Invalid request. users ID and password are required.");

// }



?>