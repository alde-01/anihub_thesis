<?php

session_start();

require_once 'db_connect.php';

header('Content-Type: application/json; charset=utf-8');

/* =========================================================
   JSON RESPONSE HELPER
========================================================= */

function jsonResponse(
    bool $success,
    string $message,
    array $extra = []
): void {

    http_response_code($success ? 200 : 400);

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/* =========================================================
   CHECK DATABASE CONNECTION
========================================================= */

if (!isset($pdo)) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Database connection is not available.'
    ]);

    exit;
}


/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {

    jsonResponse(
        false,
        'Your session has expired. Please log in again.'
    );
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   CHECK REQUEST METHOD
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    jsonResponse(
        false,
        'Invalid request method.'
    );
}


/* =========================================================
   GET FORM DATA
========================================================= */

$current_password = trim(
    $_POST['current_password'] ?? ''
);

$new_password = trim(
    $_POST['new_password'] ?? ''
);

$confirm_password = trim(
    $_POST['confirm_password'] ?? ''
);


/* =========================================================
   BASIC VALIDATION
========================================================= */

if ($current_password === '') {

    jsonResponse(
        false,
        'Please enter your current password.'
    );
}

if ($new_password === '') {

    jsonResponse(
        false,
        'Please enter a new password.'
    );
}

if ($confirm_password === '') {

    jsonResponse(
        false,
        'Please confirm your new password.'
    );
}


/* =========================================================
   PASSWORD LENGTH
========================================================= */

if (strlen($new_password) < 8) {

    jsonResponse(
        false,
        'New password must be at least 8 characters long.'
    );
}


/* =========================================================
   CONFIRM PASSWORD
========================================================= */

if ($new_password !== $confirm_password) {

    jsonResponse(
        false,
        'New password and confirmation password do not match.'
    );
}


/* =========================================================
   PREVENT SAME PASSWORD
========================================================= */

if ($current_password === $new_password) {

    jsonResponse(
        false,
        'Your new password must be different from your current password.'
    );
}


/* =========================================================
   GET CURRENT PASSWORD
========================================================= */

try {

    $stmt = $pdo->prepare("
        SELECT
            user_id,
            password
        FROM `user`
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $user_id
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        'Change password - user lookup error: ' .
        $e->getMessage()
    );

    jsonResponse(
        false,
        'Unable to retrieve your account information.'
    );
}


/* =========================================================
   CHECK USER
========================================================= */

if (!$user) {

    jsonResponse(
        false,
        'User account could not be found.'
    );
}


/* =========================================================
   VERIFY CURRENT PASSWORD
========================================================= */

$storedPassword = (string) ($user['password'] ?? '');

$passwordVerified = false;


/*
 * First support passwords stored using password_hash().
 */
if ($storedPassword !== '') {

    $passwordVerified = password_verify(
        $current_password,
        $storedPassword
    );
}


/*
 * Fallback for existing accounts whose passwords
 * are currently stored as plain text.
 *
 * This allows old AniHub accounts to continue working
 * while changing their password.
 */
if (!$passwordVerified) {

    $passwordVerified = hash_equals(
        $storedPassword,
        $current_password
    );
}


if (!$passwordVerified) {

    jsonResponse(
        false,
        'Your current password is incorrect.'
    );
}


/* =========================================================
   CREATE NEW PASSWORD HASH
========================================================= */

$newPasswordHash = password_hash(
    $new_password,
    PASSWORD_DEFAULT
);

if ($newPasswordHash === false) {

    jsonResponse(
        false,
        'Unable to secure your new password.'
    );
}


/* =========================================================
   UPDATE PASSWORD
========================================================= */

try {

    $stmt = $pdo->prepare("
        UPDATE `user`
        SET password = ?
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $newPasswordHash,
        $user_id
    ]);

} catch (PDOException $e) {

    error_log(
        'Change password - database update error: ' .
        $e->getMessage()
    );

    jsonResponse(
        false,
        'Failed to change your password. Please try again.'
    );
}


/* =========================================================
   CHECK UPDATE
========================================================= */

if ($stmt->rowCount() === 0) {

    /*
     * This can happen if the database considers the value
     * unchanged. Since a new password hash is generated,
     * normally rowCount() should be 1.
     */
}


/* =========================================================
   SUCCESS
========================================================= */

jsonResponse(
    true,
    'Your password has been changed successfully.'
);

?>