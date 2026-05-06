<?php
session_start();

// Decode incoming JSON data
$data = json_decode(file_get_contents("php://input"), true);

// Set session variables based on freelancer fields
$_SESSION["freelancer_id"] = $data["freelancers_id"];
$_SESSION["name"] = $data["name"];
$_SESSION["email"] = $data["email"];
$_SESSION["phone"] = $data["phone"];
$_SESSION["profile_pic"] = $data["profile_pic"]; // This should be the file path
$_SESSION["bio"] = $data["bio"];
$_SESSION["category_id"] = $data["category_id"];
$_SESSION["status"] = $data["status"]; // Optional, depending on your use
$_SESSION["isAvailable"] = $data["isAvailable"]; // Optional too


echo json_encode(["status" => "session set"]);
?>
