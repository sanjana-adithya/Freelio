<?php
session_start();
$data = json_decode(file_get_contents("php://input"), true);

$_SESSION["user"] = [
    "id" => $data["id"],
    "name" => $data["name"],
    "photo" => $data["photo"]
];

echo json_encode(["status" => "session set"]);
?>