<?php

session_start();

require_once __DIR__ . '/../db_connect.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);

$reservations = [];
$calendarEvents = [];

try {

    /*
    |--------------------------------------------------------------------------
    | Check Logged-In User
    |--------------------------------------------------------------------------
    */

    if ($user_id <= 0) {
        throw new Exception('User is not logged in.');
    }


    /*
    |--------------------------------------------------------------------------
    | Get Provider's Equipment Rental Schedule
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,

            e.equipment_name,

            r.start_date,
            r.end_date,
            r.status,

            /*
            |--------------------------------------------------------------------------
            | Renter Full Name
            |--------------------------------------------------------------------------
            |
            | Build the name from the actual columns in the new user table.
            |
            */

            TRIM(
                CONCAT_WS(
                    ' ',
                    NULLIF(TRIM(u.firstname), ''),
                    NULLIF(TRIM(u.middlename), ''),
                    NULLIF(TRIM(u.lastname), ''),
                    NULLIF(TRIM(u.suffix), '')
                )
            ) AS renter_name,

            /*
            |--------------------------------------------------------------------------
            | Renter Address
            |--------------------------------------------------------------------------
            */

            TRIM(
                CONCAT_WS(
                    ', ',
                    NULLIF(TRIM(u.barangay), ''),
                    NULLIF(TRIM(u.municipality), ''),
                    NULLIF(TRIM(u.province), '')
                )
            ) AS address,

            u.contact_no,
            u.email

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        INNER JOIN `user` u
            ON r.user_id = u.user_id

        /*
        |--------------------------------------------------------------------------
        | Only the logged-in provider's equipment
        |--------------------------------------------------------------------------
        */

        WHERE ue.user_id = ?

        /*
        |--------------------------------------------------------------------------
        | Show Pending, Approved and Ongoing reservations
        |--------------------------------------------------------------------------
        */

        AND (
            r.status = 'Pending'

            OR (
                r.status = 'Approved'
                AND DATE(r.end_date) >= CURDATE()
            )

            OR r.status = 'Ongoing'
        )

        ORDER BY r.start_date ASC
    ");

    $stmt->execute([$user_id]);

    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | Convert Reservations Into FullCalendar Events
    |--------------------------------------------------------------------------
    */

    foreach ($reservations as $row) {

        /*
        |--------------------------------------------------------------------------
        | Validate Reservation Dates
        |--------------------------------------------------------------------------
        */

        if (
            empty($row['start_date']) ||
            empty($row['end_date'])
        ) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Renter Name
        |--------------------------------------------------------------------------
        */

        $renterName = trim($row['renter_name'] ?? '');

        if ($renterName === '') {
            $renterName = 'Unknown Renter';
        }


        /*
        |--------------------------------------------------------------------------
        | Equipment Name
        |--------------------------------------------------------------------------
        */

        $equipmentName = trim($row['equipment_name'] ?? '');

        if ($equipmentName === '') {
            $equipmentName = 'Unknown Equipment';
        }


        /*
        |--------------------------------------------------------------------------
        | Address
        |--------------------------------------------------------------------------
        */

        $address = trim($row['address'] ?? '');

        if ($address === '') {
            $address = 'Address not provided';
        }


        /*
        |--------------------------------------------------------------------------
        | FullCalendar End Date
        |--------------------------------------------------------------------------
        |
        | FullCalendar treats the end date as EXCLUSIVE.
        |
        | Example:
        |
        | Actual rental:
        | September 10 - September 12
        |
        | FullCalendar:
        | start = September 10
        | end   = September 13
        |
        */

        $calendarEndDate = date(
            'Y-m-d',
            strtotime($row['end_date'] . ' +1 day')
        );


        /*
        |--------------------------------------------------------------------------
        | Calendar Event Title
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        | The renter name is now the PRIMARY title.
        |
        | This is what FullCalendar will display inside the
        | blue highlighted event.
        |
        */

        $eventTitle = $renterName;


        /*
        |--------------------------------------------------------------------------
        | Create Calendar Event
        |--------------------------------------------------------------------------
        */

        $calendarEvents[] = [

            /*
            | Reservation ID
            */
            'id' => (string) $row['reservation_id'],


            /*
            | This is the text displayed on the blue calendar event.
            */
            'title' => $eventTitle,


            /*
            | Rental start
            */
            'start' => $row['start_date'],


            /*
            | Rental end + 1 day because FullCalendar end is exclusive
            */
            'end' => $calendarEndDate,


            /*
            |--------------------------------------------------------------------------
            | Additional Information
            |--------------------------------------------------------------------------
            */

            'extendedProps' => [

                'reservation_id' =>
                    (string) $row['reservation_id'],

                'renter' =>
                    $renterName,

                'renter_name' =>
                    $renterName,

                'equipment' =>
                    $equipmentName,

                'equipment_name' =>
                    $equipmentName,

                'address' =>
                    $address,

                'contact_no' =>
                    $row['contact_no'] ?? '',

                'email' =>
                    $row['email'] ?? '',

                'status' =>
                    $row['status'] ?? '',

                'start_date' =>
                    $row['start_date'],

                'end_date' =>
                    $row['end_date']
            ]
        ];
    }

} catch (PDOException $e) {

    /*
    |--------------------------------------------------------------------------
    | Database Error
    |--------------------------------------------------------------------------
    */

    error_log(
        "Equipment schedule database error: " .
        $e->getMessage()
    );

    $reservations = [];
    $calendarEvents = [];

} catch (Exception $e) {

    /*
    |--------------------------------------------------------------------------
    | General Error
    |--------------------------------------------------------------------------
    */

    error_log(
        "Equipment schedule error: " .
        $e->getMessage()
    );

    $reservations = [];
    $calendarEvents = [];
}

?>