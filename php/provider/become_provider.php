<?php
session_start();
require_once '../db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$provider_type = $POST['provider_type'];
$association_name = $POST['association_name'] ?? null;
$contact_person = $_POST['contact_person'] ?? null;



// OPTIONAL: store extra info if you want later
$business_name = $_POST['business_name'] ?? null;
$contact = $_POST['contact'] ?? null;



$_SESSION['success_message'] = "You are now a provider! Start listing equipment.";

header("Location: ../../users/equipment.php");
exit;