<?php

require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json');

try {

    /*
    ============================================================
    HIGH-DEMAND EQUIPMENT
    ============================================================

    Demand is based on actual rental transactions.

    Included:
        - Approved
        - Ongoing

    Excluded:
        - Pending
        - Cancelled
        - Declined

    Measurements:
        - rental_count = number of rental transactions
        - total_quantity_rented = total quantity rented
        - latest_rental_date = latest rental start date

    ============================================================
    */

    $sql = "

        SELECT

            e.equipment_id,
            e.equipment_name,
            e.category,
            e.model,
            e.brand,
            e.equipment_img,

            CONCAT(
                u.firstname,

                CASE
                    WHEN u.middlename IS NOT NULL
                         AND u.middlename != ''
                    THEN CONCAT(' ', u.middlename)
                    ELSE ''
                END,

                CASE
                    WHEN u.lastname IS NOT NULL
                         AND u.lastname != ''
                    THEN CONCAT(' ', u.lastname)
                    ELSE ''
                END,

                CASE
                    WHEN u.suffix IS NOT NULL
                         AND u.suffix != ''
                    THEN CONCAT(' ', u.suffix)
                    ELSE ''
                END

            ) AS provider_name,

            u.barangay,
            u.municipality,
            u.province,

            /*
            ====================================================
            COMBINED PROVIDER ADDRESS
            ====================================================
            */

            CONCAT_WS(
                ', ',
                NULLIF(TRIM(u.barangay), ''),
                NULLIF(TRIM(u.municipality), ''),
                NULLIF(TRIM(u.province), '')
            ) AS address,

            COUNT(r.reservation_id) AS rental_count,

            COALESCE(
                SUM(r.quantity),
                0
            ) AS total_quantity_rented,

            MAX(r.start_date) AS latest_rental_date

        FROM equipment e

        INNER JOIN user_equipment ue
            ON e.equipment_id = ue.equipment_id

        INNER JOIN user u
            ON ue.user_id = u.user_id

        INNER JOIN reservation r
            ON ue.user_equipment_id = r.user_equipment_id

        WHERE r.status IN ('Approved', 'Ongoing', 'Completed')

        GROUP BY

            e.equipment_id,
            e.equipment_name,
            e.category,
            e.model,
            e.brand,
            e.equipment_img,

            u.user_id,
            u.firstname,
            u.middlename,
            u.lastname,
            u.suffix,

            u.barangay,
            u.municipality,
            u.province

        ORDER BY

            rental_count DESC,
            total_quantity_rented DESC

        LIMIT 5
    ";


    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    ============================================================
    GET TOTAL RENTAL TRANSACTIONS
    ============================================================
    */

    $totalRentalStmt = $pdo->query("

        SELECT COUNT(*) AS total

        FROM reservation

        WHERE status IN ('Approved', 'Ongoing')

    ");

    $totalRentals =
        (int) $totalRentalStmt
            ->fetch(PDO::FETCH_ASSOC)['total'];


    /*
    ============================================================
    CALCULATE DEMAND LEVEL
    ============================================================
    */

    foreach ($equipment as &$item) {

        $rentalCount =
            (int) $item['rental_count'];


        if ($rentalCount >= 10) {

            $item['demand_level'] = 'Very High';

        } elseif ($rentalCount >= 6) {

            $item['demand_level'] = 'High';

        } elseif ($rentalCount >= 3) {

            $item['demand_level'] = 'Moderate';

        } else {

            $item['demand_level'] = 'Low';
        }


        /*
        ========================================================
        PERCENTAGE OF TOTAL RENTAL TRANSACTIONS
        ========================================================
        */

        if ($totalRentals > 0) {

            $item['demand_percentage'] = round(

                (
                    (int) $item['rental_count']
                    / $totalRentals
                ) * 100,

                1

            );

        } else {

            $item['demand_percentage'] = 0;
        }
    }

    unset($item);


    /*
    ============================================================
    RETURN JSON RESPONSE
    ============================================================
    */

    echo json_encode([

        'success' => true,

        'total_rentals' => $totalRentals,

        'equipment' => $equipment

    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([

        'success' => false,

        'message' => 'Database error',

        'error' => $e->getMessage()

    ]);
}

?>