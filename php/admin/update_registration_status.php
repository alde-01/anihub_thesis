<?php

session_start();

require_once '../db_connect.php';

/*
|--------------------------------------------------------------------------
| PHPMailer
|--------------------------------------------------------------------------
*/

require_once '../../PHPMailer/src/Exception.php';
require_once '../../PHPMailer/src/PHPMailer.php';
require_once '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

try {

    /* =========================================================
       CHECK ADMIN LOGIN
    ========================================================= */

    if (!isset($_SESSION['admin_id'])) {

        echo json_encode([
            'success' => false,
            'message' => 'Admin not logged in.'
        ]);

        exit;
    }


    /* =========================================================
       GET JSON DATA
    ========================================================= */

    $data = json_decode(
        file_get_contents("php://input"),
        true
    );


    if (
        empty($data['user_id']) ||
        empty($data['registration_status'])
    ) {

        echo json_encode([
            'success' => false,
            'message' => 'Missing required information.'
        ]);

        exit;
    }


    $user_id = (int) $data['user_id'];

    $registration_status =
        strtolower(trim($data['registration_status']));


    /* =========================================================
       VALIDATE STATUS
    ========================================================= */

    $allowed_statuses = [
        'approved',
        'declined'
    ];

    if (!in_array(
        $registration_status,
        $allowed_statuses,
        true
    )) {

        echo json_encode([
            'success' => false,
            'message' => 'Invalid registration status.'
        ]);

        exit;
    }


    /* =========================================================
       GET USER INFORMATION
    ========================================================= */

    $userStmt = $pdo->prepare("
        SELECT
            user_id,
            firstname,
            lastname,
            email,
            registration_status
        FROM `user`
        WHERE user_id = ?
        LIMIT 1
    ");

    $userStmt->execute([$user_id]);

    $user = $userStmt->fetch(PDO::FETCH_ASSOC);


    if (!$user) {

        echo json_encode([
            'success' => false,
            'message' => 'User not found.'
        ]);

        exit;
    }


    /* =========================================================
       PREVENT REPEATED APPROVAL / DECLINE
    ========================================================= */

    $currentStatus = strtolower(
        trim($user['registration_status'] ?? 'pending')
    );

    if ($currentStatus === $registration_status) {

        echo json_encode([
            'success' => false,
            'message' =>
                'This registration is already ' .
                ucfirst($registration_status) . '.'
        ]);

        exit;
    }


    /* =========================================================
       UPDATE REGISTRATION STATUS
    ========================================================= */

    $updateStmt = $pdo->prepare("
        UPDATE `user`
        SET registration_status = ?
        WHERE user_id = ?
    ");

    $updateStmt->execute([
        $registration_status,
        $user_id
    ]);


    /* =========================================================
       PREPARE EMAIL INFORMATION
    ========================================================= */

    $fullname = trim(
        ($user['firstname'] ?? '') . ' ' .
        ($user['lastname'] ?? '')
    );

    $email = trim($user['email']);


    /* =========================================================
       SEND EMAIL
    ========================================================= */

    $mail = new PHPMailer(true);

    try {

        /* -----------------------------------------------------
           SMTP SETTINGS
        ----------------------------------------------------- */

        $mail->isSMTP();

        $mail->Host = 'smtp.gmail.com';

        $mail->SMTPAuth = true;

        /*
         * USE THE SAME GMAIL ACCOUNT AND APP PASSWORD
         * FROM YOUR REGISTRATION EMAIL.
         */
        $mail->Username = 'anihub.scal@gmail.com';

        $mail->Password = 'djlk oica igcw hfwb';

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_STARTTLS;

        $mail->Port = 587;


        /* -----------------------------------------------------
           SENDER
        ----------------------------------------------------- */

        $mail->setFrom(
            'anihub.scal@gmail.com',
            'AniHub'
        );


        /* -----------------------------------------------------
           RECIPIENT
        ----------------------------------------------------- */

        $mail->addAddress(
            $email,
            $fullname
        );


        $mail->isHTML(true);


        /* =====================================================
           APPROVED EMAIL
        ===================================================== */

        if ($registration_status === 'approved') {

            $mail->Subject =
                'AniHub Account Approved';


            $mail->Body = '

                <div style="
                    font-family: Arial, sans-serif;
                    background-color: #f4fff4;
                    padding: 30px;
                ">

                    <div style="
                        max-width: 600px;
                        margin: auto;
                        background: #ffffff;
                        padding: 30px;
                        border-radius: 10px;
                        border: 1px solid #d8efd8;
                    ">

                        <h2 style="
                            color: #2e7d32;
                            margin-bottom: 20px;
                        ">
                            Congratulations!
                        </h2>

                        <p>
                            Hello <strong>'
                            . htmlspecialchars($fullname) .
                            '</strong>,
                        </p>

                        <p>
                            Your account for
                            <strong>AniHub</strong>
                            is successfully approved.
                        </p>

                        <p>
                            You can now login to your AniHub
                            account and start using the system.
                        </p>

                        <div style="
                            margin: 25px 0;
                            padding: 15px;
                            background: #e8f5e9;
                            border-radius: 8px;
                            color: #2e7d32;
                        ">
                            <strong>
                                Your registration has been approved.
                            </strong>
                        </div>

                        <p>
                            Thank you for registering with AniHub.
                        </p>

                        <p>
                            Regards,<br>
                            <strong>AniHub Team</strong>
                        </p>

                    </div>

                </div>
            ';


            $mail->AltBody =
                "Congratulations! Your account for AniHub " .
                "is successfully approved. " .
                "You can now login.";
        }


        /* =====================================================
           DECLINED EMAIL
        ===================================================== */

        else {

            $mail->Subject =
                'AniHub Registration Status';


            $mail->Body = '

                <div style="
                    font-family: Arial, sans-serif;
                    background-color: #fff5f5;
                    padding: 30px;
                ">

                    <div style="
                        max-width: 600px;
                        margin: auto;
                        background: #ffffff;
                        padding: 30px;
                        border-radius: 10px;
                        border: 1px solid #f0d0d0;
                    ">

                        <h2 style="
                            color: #c62828;
                            margin-bottom: 20px;
                        ">
                            AniHub Registration Update
                        </h2>

                        <p>
                            Hello <strong>'
                            . htmlspecialchars($fullname) .
                            '</strong>,
                        </p>

                        <p>
                            We regret to inform you that your
                            registration for
                            <strong>AniHub</strong>
                            has been declined.
                        </p>

                        <div style="
                            margin: 25px 0;
                            padding: 15px;
                            background: #ffebee;
                            border-radius: 8px;
                            color: #c62828;
                        ">
                            <strong>
                                Registration Status: Declined
                            </strong>
                        </div>

                        <p>
                            If you believe this was made in error,
                            please contact the AniHub administrator
                            for further assistance.
                        </p>

                        <p>
                            Regards,<br>
                            <strong>AniHub Team</strong>
                        </p>

                    </div>

                </div>
            ';


            $mail->AltBody =
                "Your registration for AniHub has been declined. " .
                "Please contact the AniHub administrator " .
                "for further assistance.";
        }


        /* -----------------------------------------------------
           SEND
        ----------------------------------------------------- */

        $mail->send();


        echo json_encode([
            'success' => true,
            'message' =>
                $registration_status === 'approved'
                    ? 'Registration approved and email sent successfully.'
                    : 'Registration declined and email sent successfully.'
        ]);

        exit;


    } catch (Exception $mailError) {

        /*
         * The database status was already updated.
         * Therefore, don't undo the approval/decline just
         * because the email could not be sent.
         */

        error_log(
            "AniHub registration email error: " .
            $mailError->getMessage()
        );


        echo json_encode([
            'success' => true,
            'email_sent' => false,
            'message' =>
                $registration_status === 'approved'
                    ? 'Registration approved, but the email could not be sent.'
                    : 'Registration declined, but the email could not be sent.'
        ]);

        exit;
    }


} catch (PDOException $e) {

    error_log(
        "AniHub registration status database error: " .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' =>
            'Database error while updating registration status.'
    ]);

    exit;


} catch (Exception $e) {

    error_log(
        "AniHub registration status error: " .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

    exit;
}
?>

