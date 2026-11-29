<?php

session_start();

require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json');

/* =========================================================
   CHECK REQUEST METHOD
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit;
}

/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Provider not logged in.'
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* =========================================================
   GET EQUIPMENT DATA
========================================================= */

$equipment_name  = trim($_POST['equipment_name'] ?? '');
$category        = trim($_POST['category'] ?? '');
$model           = trim($_POST['model'] ?? '');
$brand           = trim($_POST['brand'] ?? '');
$description     = trim($_POST['description'] ?? '');
$rentalrate_type = trim($_POST['rentalrate_type'] ?? '');
$rental_price    = $_POST['rental_price'] ?? '';
$quantity        = $_POST['quantity'] ?? '';
$status          = trim($_POST['status'] ?? 'Active');

/* =========================================================
   VALIDATION
========================================================= */

if (
    $equipment_name === '' ||
    $category === '' ||
    $model === '' ||
    $brand === '' ||
    $description === '' ||
    $rentalrate_type === '' ||
    $rental_price === '' ||
    $quantity === ''
) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please complete all required fields.'
    ]);
    exit;
}

/* =========================================================
   VALIDATE RENTAL PRICE
========================================================= */

if (!is_numeric($rental_price) || $rental_price < 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid rental price.'
    ]);
    exit;
}

/* =========================================================
   VALIDATE QUANTITY
========================================================= */

if (!is_numeric($quantity) || $quantity <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid quantity.'
    ]);
    exit;
}

$rental_price = (float) $rental_price;
$quantity     = (int) $quantity;

/* =========================================================
   IMAGE UPLOAD
========================================================= */

/*
 * Folder:
 *
 * finalfinal_anihub/
 * ├── uploads/
 * │   └── equipment/
 * ├── provider/
 * │   └── add_equipmentv2.php
 */

$upload_dir = __DIR__ . '/../../../AnihubThesis/anihub_php/uploads/equipments/';

/* Create folder if it does not exist */

if (!is_dir($upload_dir)) {

    if (!mkdir($upload_dir, 0755, true)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Unable to create equipment image upload folder.'
        ]);
        exit;
    }
}

/* =========================================================
   CHECK IF IMAGE WAS SUBMITTED
========================================================= */

if (
    !isset($_FILES['equipment_img']) ||
    $_FILES['equipment_img']['error'] === UPLOAD_ERR_NO_FILE
) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please upload an equipment image.'
    ]);
    exit;
}

/* =========================================================
   CHECK UPLOAD ERROR
========================================================= */

if ($_FILES['equipment_img']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        'status' => 'error',
        'message' => 'There was an error uploading the equipment image.'
    ]);
    exit;
}

/* =========================================================
   GET FILE INFORMATION
========================================================= */

$file_tmp  = $_FILES['equipment_img']['tmp_name'];
$file_name = $_FILES['equipment_img']['name'];
$file_size = $_FILES['equipment_img']['size'];

/* =========================================================
   MAXIMUM FILE SIZE: 5 MB
========================================================= */

$max_file_size = 5 * 1024 * 1024;

if ($file_size > $max_file_size) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Image size must not exceed 5 MB.'
    ]);
    exit;
}

/* =========================================================
   CHECK ACTUAL MIME TYPE
========================================================= */

$finfo = finfo_open(FILEINFO_MIME_TYPE);

if ($finfo === false) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to validate image file.'
    ]);
    exit;
}

$file_mime = finfo_file($finfo, $file_tmp);

finfo_close($finfo);

/* Allowed image types */

$allowed_types = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

if (!array_key_exists($file_mime, $allowed_types)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid image format. Please upload JPG, PNG, or WEBP.'
    ]);
    exit;
}


/* =========================================================
   GENERATE NEW RANDOM FILENAME
========================================================= */


$extension = $allowed_types[$file_mime];

do {
    $equipment_img_filename = uniqid() . '.' . $extension;
    $destination = $upload_dir . $equipment_img_filename;
} while (file_exists($destination));

/* =========================================================
   MOVE IMAGE TO LOCAL FOLDER
========================================================= */

if (!move_uploaded_file($file_tmp, $destination)) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to save the equipment image.'
    ]);

    exit;
}

/* =========================================================
   INSERT INTO DATABASE
========================================================= */

try {

    $pdo->beginTransaction();

    /* =====================================================
       1. INSERT INTO equipment
    ===================================================== */

    $stmt = $pdo->prepare("
        INSERT INTO equipment
        (
            equipment_name,
            category,
            model,
            brand,
            equipment_img
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $equipment_name,
        $category,
        $model,
        $brand,
        $equipment_img_filename
    ]);

    $equipment_id = $pdo->lastInsertId();

    /* =====================================================
       2. INSERT INTO user_equipment
    ===================================================== */

    $stmt2 = $pdo->prepare("
        INSERT INTO user_equipment
        (
            user_id,
            equipment_id,
            description,
            rentalrate_type,
            rental_price,
            quantity,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt2->execute([
        $user_id,
        $equipment_id,
        $description,
        $rentalrate_type,
        $rental_price,
        $quantity,
        $status
    ]);

    $user_equipment_id = $pdo->lastInsertId();

    /* =====================================================
       COMMIT
    ===================================================== */

    $pdo->commit();

    /* =====================================================
       SUCCESS RESPONSE
    ===================================================== */

    echo json_encode([
        'status' => 'success',
        'message' => 'Equipment added successfully!',
        'user_equipment_id' => $user_equipment_id,
        'equipment_id' => $equipment_id,
        'equipment_img' => $equipment_img_filename
    ]);

} catch (PDOException $e) {

    /* =====================================================
       ROLLBACK DATABASE
    ===================================================== */

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    /* =====================================================
       DELETE IMAGE IF DATABASE INSERT FAILED
    ===================================================== */

    if (
        isset($destination) &&
        file_exists($destination)
    ) {
        unlink($destination);
    }

    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to add equipment. Please try again.'
    ]);
}
?>