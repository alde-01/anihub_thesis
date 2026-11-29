<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

if (!isset($_SESSION['user_id'])) {
    die("Provider not logged in.");
}

$user_id = $_SESSION['user_id'];

$equipment_name   = trim($_POST['equipment_name']);
$category         = trim($_POST['category']);
$model            = trim($_POST['model']);
$brand            = trim($_POST['brand']);

$description      = trim($_POST['description']);
$rentalprice_type = $_POST['rentalprice_type'];
$rental_price     = $_POST['rental_price'];
$quantity         = $_POST['quantity'];
$status           = $_POST['status'];

$equipment_img_path = null;

/*
|--------------------------------------------------------------------------
| Upload Image
|--------------------------------------------------------------------------
*/
if (!empty($_FILES['equipment_img']['name'])) {

    $uploadDir = "../uploads/equipment/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . "_" . basename($_FILES['equipment_img']['name']);
    $targetFile = $uploadDir . $fileName;
}

try {

    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | Insert Equipment
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        INSERT INTO equipment
        (
            equipment_name,
            category,
            model,
            brand,
            equipment_img
        )
        VALUES
        (
            :equipment_name,
            :category,
            :model,
            :brand,
            :equipment_img
        )
    ");

    $stmt->execute([
        ':equipment_name' => $equipment_name,
        ':category'       => $category,
        ':model'          => $model,
        ':brand'          => $brand,
        ':equipment_img'  => $equipment_img_path
    ]);

    $equipment_id = $pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | Insert Provider Equipment
    |--------------------------------------------------------------------------
    */
    $stmt2 = $pdo->prepare("
        INSERT INTO provider_equipment
        (
            description,
            rentalprice_type,
            rental_price,
            quantity,
            status,
            equipment_id,
            user_id
        )
        VALUES
        (
            :description,
            :rentalprice_type,
            :rental_price,
            :quantity,
            :status,
            :equipment_id,
            :user_id
        )
    ");

    $stmt2->execute([
        ':description'      => $description,
        ':rentalprice_type' => $rentalprice_type,
        ':rental_price'     => $rental_price,
        ':quantity'         => $quantity,
        ':status'           => $status,
        ':equipment_id'     => $equipment_id,
        ':user_id'          => $user_id
    ]);

    $pdo->commit();

    $_SESSION['success_message'] = "Equipment added successfully.";

    header("Location: ../users/equipment.php");
    exit;

} catch (PDOException $e) {

    $pdo->rollBack();

    die("Database Error: " . $e->getMessage());
}
?>