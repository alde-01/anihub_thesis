<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please fill in all fields.";
        header("Location: ../users/login.php");
        exit;
    }

    try {
        // =========================
        // FIND USER
        // =========================
        $stmt = $pdo->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: ../users/login.php");
            exit;
        }

        // =========================
        // VERIFY PASSWORD
        // =========================
        if (!password_verify($password, $user['password'])) {
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: ../users/login.php");
            exit;
        }

        // =========================
        // LOGIN SUCCESS
        // =========================
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['fullname'];


        // REDIRECT
        header("Location: ../users/dashboard.php");
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error.";
        header("Location: ../users/login.php");
        exit;
    }
}