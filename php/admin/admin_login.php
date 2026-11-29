<?php
session_start();
require_once __DIR__ . '/../db_connect.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please fill in all fields.";
        header("Location: ../../admin_login.php");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT admin_id, email, password FROM admin WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        // Plain text comparison
        if ($admin && $password === $admin['password']) {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['email'] = $admin['email'];
            header("Location: ../../admin/admin_dashboard.php");
            exit;
        } else {
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: ../../admin_login.php");
            exit;
        }

    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error.";
        header("Location: ../../admin_login.php");
        exit;
    }

} else {
    header("Location: ../../admin_login.php");
    exit;
}