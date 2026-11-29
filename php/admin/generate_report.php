<?php

require_once __DIR__ . '/../db_connect.php';

/*
|--------------------------------------------------------------------------
| AniHub Report Generator
|--------------------------------------------------------------------------
|
| Supported Reports:
|
|   - rental_transactions
|   - equipment_rental
|   - barangay_rental
|   - payment_revenue
|
| Output:
|
|   - preview
|   - csv
|   - pdf
|
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| INPUT
|--------------------------------------------------------------------------
*/

$type = $_GET['type'] ?? 'preview';

$reportType = $_GET['report_type'] ?? 'rental_transactions';

$period = $_GET['period'] ?? 'monthly';


/*
|--------------------------------------------------------------------------
| VALIDATE INPUT
|--------------------------------------------------------------------------
*/

$allowedTypes = [
    'preview',
    'csv',
    'pdf'
];

$allowedReports = [
    'rental_transactions',
    'equipment_rental',
    'barangay_rental',
    'payment_revenue'
];

$allowedPeriods = [
    'daily',
    'weekly',
    'monthly',
    'annually'
];


if (!in_array($type, $allowedTypes, true)) {

    $type = 'preview';

}


if (!in_array($reportType, $allowedReports, true)) {

    $reportType = 'rental_transactions';

}


if (!in_array($period, $allowedPeriods, true)) {

    $period = 'monthly';

}


/*
|--------------------------------------------------------------------------
| VARIABLES
|--------------------------------------------------------------------------
*/

$sql = '';

$params = [];

$reportTitle = 'AniHub Report';


/*
|--------------------------------------------------------------------------
| RENTAL TRANSACTION REPORT
|--------------------------------------------------------------------------
|
| Uses:
|
| reservation
| user
| user_equipment
| equipment
|
|--------------------------------------------------------------------------
*/

if ($reportType === 'rental_transactions') {

    $reportTitle = 'Rental Transaction Report';


    $sql = "

        SELECT

            r.reservation_id AS reservation_id,

            CONCAT_WS(
                ' ',
                NULLIF(TRIM(renter.firstname), ''),
                NULLIF(TRIM(renter.middlename), ''),
                NULLIF(TRIM(renter.lastname), ''),
                NULLIF(TRIM(renter.suffix), '')
            ) AS renter_name,

            e.equipment_name AS equipment_name,

            CONCAT_WS(
                ' ',
                NULLIF(TRIM(provider.firstname), ''),
                NULLIF(TRIM(provider.middlename), ''),
                NULLIF(TRIM(provider.lastname), ''),
                NULLIF(TRIM(provider.suffix), '')
            ) AS provider_name,

            ue.rentalrate_type AS rental_rate_type,

            r.quantity AS quantity,

            r.number_of_hectares AS hectares,

            r.total_price AS total_price,

            r.start_date AS start_date,

            r.end_date AS end_date,

            r.status AS status,

            r.payment_status AS payment_status,

            r.return_status AS return_status

        FROM reservation r

        INNER JOIN user renter
            ON r.user_id = renter.user_id

        INNER JOIN user_equipment ue
            ON r.user_equipment_id =
               ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id =
               e.equipment_id

        LEFT JOIN user provider
            ON ue.user_id =
               provider.user_id

        WHERE 1 = 1

    ";


    /*
    |--------------------------------------------------------------------------
    | PERIOD
    |--------------------------------------------------------------------------
    |
    | Reservation reports use start_date because reservation
    | does not contain created_at.
    |
    |--------------------------------------------------------------------------
    */

    if ($period === 'daily') {

        $sql .= "

            AND DATE(r.start_date) = CURDATE()

        ";

    }

    elseif ($period === 'weekly') {

        $sql .= "

            AND YEARWEEK(r.start_date, 1)
                = YEARWEEK(CURDATE(), 1)

        ";

    }

    elseif ($period === 'monthly') {

        $sql .= "

            AND MONTH(r.start_date) = MONTH(CURDATE())

            AND YEAR(r.start_date) = YEAR(CURDATE())

        ";

    }

    elseif ($period === 'annually') {

        $sql .= "

            AND YEAR(r.start_date) = YEAR(CURDATE())

        ";

    }


    /*
    |--------------------------------------------------------------------------
    | ORDER
    |--------------------------------------------------------------------------
    */

    $sql .= "

        ORDER BY r.start_date DESC

    ";

}


/*
|--------------------------------------------------------------------------
| EQUIPMENT RENTAL REPORT
|--------------------------------------------------------------------------
|
| Shows how many times each equipment was rented.
|
|--------------------------------------------------------------------------
*/

elseif ($reportType === 'equipment_rental') {

    $reportTitle = 'Equipment Rental Report';


    $sql = "

        SELECT

            e.equipment_name AS equipment_name,

            e.category AS category,

            e.model AS model,

            e.brand AS brand,

            COUNT(r.reservation_id) AS rental_count,

            COALESCE(
                SUM(r.quantity),
                0
            ) AS total_quantity_rented,

            COALESCE(
                SUM(r.total_price),
                0
            ) AS total_revenue

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id =
               ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id =
               e.equipment_id

        WHERE r.status IN (
            'Approved',
            'Ongoing'
        )

    ";


    /*
    |--------------------------------------------------------------------------
    | PERIOD
    |--------------------------------------------------------------------------
    */

    if ($period === 'daily') {

        $sql .= "

            AND DATE(r.start_date) = CURDATE()

        ";

    }

    elseif ($period === 'weekly') {

        $sql .= "

            AND YEARWEEK(r.start_date, 1)
                = YEARWEEK(CURDATE(), 1)

        ";

    }

    elseif ($period === 'monthly') {

        $sql .= "

            AND MONTH(r.start_date) = MONTH(CURDATE())

            AND YEAR(r.start_date) = YEAR(CURDATE())

        ";

    }

    elseif ($period === 'annually') {

        $sql .= "

            AND YEAR(r.start_date) = YEAR(CURDATE())

        ";

    }


    $sql .= "

        GROUP BY

            e.equipment_id,

            e.equipment_name,

            e.category,

            e.model,

            e.brand

        ORDER BY

            total_quantity_rented DESC,

            rental_count DESC

    ";

}


/*
|--------------------------------------------------------------------------
| RENTAL BY BARANGAY
|--------------------------------------------------------------------------
|
| Uses the renter's barangay because the report measures
| where rental demand comes from.
|
|--------------------------------------------------------------------------
*/

elseif ($reportType === 'barangay_rental') {

    $reportTitle = 'Rental by Barangay';


    $sql = "

        SELECT

            renter.barangay AS barangay,

            renter.municipality AS municipality,

            renter.province AS province,

            COUNT(r.reservation_id) AS rental_count,

            COALESCE(
                SUM(r.quantity),
                0
            ) AS total_quantity_rented,

            COALESCE(
                SUM(r.total_price),
                0
            ) AS total_revenue

        FROM reservation r

        INNER JOIN user renter
            ON r.user_id =
               renter.user_id

        INNER JOIN user_equipment ue
            ON r.user_equipment_id =
               ue.user_equipment_id

        WHERE r.status IN (
            'Approved',
            'Ongoing'
        )

    ";


    /*
    |--------------------------------------------------------------------------
    | PERIOD
    |--------------------------------------------------------------------------
    */

    if ($period === 'daily') {

        $sql .= "

            AND DATE(r.start_date) = CURDATE()

        ";

    }

    elseif ($period === 'weekly') {

        $sql .= "

            AND YEARWEEK(r.start_date, 1)
                = YEARWEEK(CURDATE(), 1)

        ";

    }

    elseif ($period === 'monthly') {

        $sql .= "

            AND MONTH(r.start_date) = MONTH(CURDATE())

            AND YEAR(r.start_date) = YEAR(CURDATE())

        ";

    }

    elseif ($period === 'annually') {

        $sql .= "

            AND YEAR(r.start_date) = YEAR(CURDATE())

        ";

    }


    $sql .= "

        GROUP BY

            renter.barangay,

            renter.municipality,

            renter.province

        ORDER BY

            total_quantity_rented DESC,

            rental_count DESC

    ";

}


/*
|--------------------------------------------------------------------------
| PAYMENT AND REVENUE REPORT
|--------------------------------------------------------------------------
|
| Uses:
|
| payment
| reservation
| user
| user_equipment
| equipment
|
|--------------------------------------------------------------------------
*/

elseif ($reportType === 'payment_revenue') {

    $reportTitle = 'Payment & Revenue Report';


    $sql = "

        SELECT

            p.payment_id AS payment_id,

            p.reservation_id AS reservation_id,

            CONCAT_WS(
                ' ',
                NULLIF(TRIM(u.firstname), ''),
                NULLIF(TRIM(u.middlename), ''),
                NULLIF(TRIM(u.lastname), ''),
                NULLIF(TRIM(u.suffix), '')
            ) AS renter_name,

            e.equipment_name AS equipment_name,

            p.payment_method AS payment_method,

            p.payment_date AS payment_date,

            p.amount AS amount,

            p.payment_confirmation AS payment_confirmation,

            r.payment_status AS rental_payment_status,

            r.status AS rental_status

        FROM payment p

        INNER JOIN reservation r
            ON p.reservation_id =
               r.reservation_id

        INNER JOIN user u
            ON r.user_id =
               u.user_id

        INNER JOIN user_equipment ue
            ON r.user_equipment_id =
               ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id =
               e.equipment_id

        WHERE 1 = 1

    ";


    /*
    |--------------------------------------------------------------------------
    | PERIOD
    |--------------------------------------------------------------------------
    |
    | Payment reports use payment_date.
    |
    |--------------------------------------------------------------------------
    */

    if ($period === 'daily') {

        $sql .= "

            AND DATE(p.payment_date) = CURDATE()

        ";

    }

    elseif ($period === 'weekly') {

        $sql .= "

            AND YEARWEEK(p.payment_date, 1)
                = YEARWEEK(CURDATE(), 1)

        ";

    }

    elseif ($period === 'monthly') {

        $sql .= "

            AND MONTH(p.payment_date) = MONTH(CURDATE())

            AND YEAR(p.payment_date) = YEAR(CURDATE())

        ";

    }

    elseif ($period === 'annually') {

        $sql .= "

            AND YEAR(p.payment_date) = YEAR(CURDATE())

        ";

    }


    $sql .= "

        ORDER BY p.payment_date DESC

    ";

}


/*
|--------------------------------------------------------------------------
| EXECUTE QUERY
|--------------------------------------------------------------------------
*/

$data = [];


try {

    if (!empty($sql)) {

        $stmt = $pdo->prepare($sql);

        $stmt->execute($params);

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

}

catch (PDOException $e) {

    http_response_code(500);

    echo "

        <div style='
            padding:20px;
            background:#ffebee;
            border:1px solid #ef9a9a;
            border-radius:10px;
            color:#c62828;
            font-family:Arial,sans-serif;
        '>

            <strong>
                Database Query Error
            </strong>

            <br><br>

            " .
            htmlspecialchars(
                $e->getMessage()
            )
            . "

        </div>

    ";

    exit;

}


/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/

function formatColumnName($column)
{

    return ucwords(
        str_replace(
            '_',
            ' ',
            $column
        )
    );

}


/*
|--------------------------------------------------------------------------
| PREVIEW
|--------------------------------------------------------------------------
*/

if ($type === 'preview') {

    ?>

    <div class="report-preview-wrapper">

        <div class="report-preview-header">

            <div>

                <h2>
                    <?= htmlspecialchars($reportTitle) ?>
                </h2>

                <p>
                    Period:
                    <strong>
                        <?= htmlspecialchars(
                            ucfirst($period)
                        ) ?>
                    </strong>
                </p>

            </div>

            <div class="report-record-count">

                <?= count($data) ?> record(s)

            </div>

        </div>


        <?php if (!empty($data)): ?>

            <div class="report-table-wrapper">

                <table class="generated-report-table">

                    <thead>

                        <tr>

                            <?php foreach (
                                array_keys($data[0])
                                as $column
                            ): ?>

                                <th>

                                    <?= htmlspecialchars(
                                        formatColumnName($column)
                                    ) ?>

                                </th>

                            <?php endforeach; ?>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($data as $row): ?>

                            <tr>

                                <?php foreach (
                                    $row
                                    as $column => $value
                                ): ?>

                                    <td>

                                        <?php

                                        /*
                                        |--------------------------------------------------------------------------
                                        | MONEY
                                        |--------------------------------------------------------------------------
                                        */

                                        if (
                                            in_array(
                                                $column,
                                                [
                                                    'total_price',
                                                    'total_revenue',
                                                    'amount'
                                                ],
                                                true
                                            )
                                        ) {

                                            echo '₱' .
                                                number_format(
                                                    (float)$value,
                                                    2
                                                );

                                        }

                                        /*
                                        |--------------------------------------------------------------------------
                                        | NULL
                                        |--------------------------------------------------------------------------
                                        */

                                        elseif (
                                            $value === null ||
                                            $value === ''
                                        ) {

                                            echo '-';

                                        }

                                        /*
                                        |--------------------------------------------------------------------------
                                        | NORMAL VALUE
                                        |--------------------------------------------------------------------------
                                        */

                                        else {

                                            echo htmlspecialchars(
                                                $value
                                            );

                                        }

                                        ?>

                                    </td>

                                <?php endforeach; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


        <?php else: ?>

            <div class="no-data">

                <i class="fa-solid fa-circle-info"></i>

                No data found for the selected period.

            </div>

        <?php endif; ?>

    </div>


    <style>

        .report-preview-wrapper {
            width: 100%;
        }


        .report-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
        }


        .report-preview-header h2 {
            color: #2e7d32;
            margin-bottom: 6px;
        }


        .report-preview-header p {
            color: #666;
            font-size: 14px;
        }


        .report-record-count {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }


        .report-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }


        .generated-report-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
            background: #fff;
        }


        .generated-report-table th {
            background: #2e7d32;
            color: #fff;
            padding: 12px;
            text-align: center;
            white-space: nowrap;
            font-size: 13px;
        }


        .generated-report-table td {
            padding: 11px;
            border: 1px solid #ddd;
            text-align: center;
            white-space: nowrap;
            font-size: 13px;
        }


        .generated-report-table tbody tr:hover {
            background: #f1f8f1;
        }


        .no-data {
            padding: 25px;
            background: #f5f5f5;
            border-radius: 10px;
            color: #666;
            text-align: center;
        }


        .no-data i {
            color: #2e7d32;
            margin-right: 6px;
        }


        @media (max-width: 700px) {

            .report-preview-header {
                align-items: flex-start;
                flex-direction: column;
            }

        }

    </style>

    <?php

    exit;

}


/*
|--------------------------------------------------------------------------
| CSV
|--------------------------------------------------------------------------
*/

if ($type === 'csv') {

    header(
        'Content-Type: text/csv; charset=utf-8'
    );


    header(
        'Content-Disposition: attachment; filename=AniHub_' .
        $reportType .
        '_' .
        $period .
        '.csv'
    );


    $output = fopen(
        'php://output',
        'w'
    );


    /*
    |--------------------------------------------------------------------------
    | UTF-8 BOM
    |--------------------------------------------------------------------------
    */

    fprintf(
        $output,
        chr(0xEF) .
        chr(0xBB) .
        chr(0xBF)
    );


    /*
    |--------------------------------------------------------------------------
    | REPORT TITLE
    |--------------------------------------------------------------------------
    */

    fputcsv(
        $output,
        [$reportTitle]
    );


    fputcsv(
        $output,
        ['Period', ucfirst($period)]
    );


    fputcsv(
        $output,
        []
    );


    /*
    |--------------------------------------------------------------------------
    | DATA
    |--------------------------------------------------------------------------
    */

    if (!empty($data)) {

        fputcsv(
            $output,
            array_keys($data[0])
        );


        foreach ($data as $row) {

            fputcsv(
                $output,
                $row
            );

        }

    }

    else {

        fputcsv(
            $output,
            ['No data found for the selected period.']
        );

    }


    fclose($output);

    exit;

}


/*
|--------------------------------------------------------------------------
| PDF
|--------------------------------------------------------------------------
*/

if ($type === 'pdf') {


    /*
    |--------------------------------------------------------------------------
    | DOMPDF CHECK
    |--------------------------------------------------------------------------
    */

    $autoloadPath =
        __DIR__ .
        '/../vendor/autoload.php';


    if (!file_exists($autoloadPath)) {

        http_response_code(500);

        echo "

            <div style='
                padding:20px;
                background:#fff3cd;
                border:1px solid #ffeeba;
                border-radius:10px;
                color:#856404;
                font-family:Arial,sans-serif;
            '>

                <strong>
                    PDF generation is not available.
                </strong>

                <br><br>

                Dompdf is not installed in the AniHub project.

            </div>

        ";

        exit;

    }


    require_once $autoloadPath;


    /*
    |--------------------------------------------------------------------------
    | DOMPDF
    |--------------------------------------------------------------------------
    */

    $options =
        new \Dompdf\Options();


    $options->set(
        'defaultFont',
        'Arial'
    );


    $options->set(
        'isRemoteEnabled',
        true
    );


    $dompdf =
        new \Dompdf\Dompdf(
            $options
        );


    /*
    |--------------------------------------------------------------------------
    | BUILD HTML
    |--------------------------------------------------------------------------
    */

    $html = '

        <!DOCTYPE html>

        <html>

        <head>

            <meta charset="UTF-8">

            <style>

                body {
                    font-family: Arial, sans-serif;
                    font-size: 9px;
                    color: #333;
                }

                h1 {
                    text-align: center;
                    color: #2e7d32;
                    margin-bottom: 5px;
                }

                .period {
                    text-align: center;
                    color: #666;
                    margin-bottom: 15px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                }

                th {
                    background-color: #2e7d32;
                    color: white;
                    padding: 7px;
                    border: 1px solid #1b5e20;
                }

                td {
                    padding: 6px;
                    border: 1px solid #ccc;
                    text-align: center;
                }

                tr:nth-child(even) {
                    background-color: #f4f8f4;
                }

                .no-data {
                    text-align: center;
                    padding: 20px;
                }

            </style>

        </head>

        <body>

            <h1>
                AniHub - ' .
                htmlspecialchars(
                    $reportTitle
                ) .
            '</h1>

            <div class="period">

                Period: ' .
                htmlspecialchars(
                    ucfirst($period)
                ) .
            '</div>

    ';


    /*
    |--------------------------------------------------------------------------
    | TABLE
    |--------------------------------------------------------------------------
    */

    if (!empty($data)) {

        $html .= '<table>';


        /*
        |--------------------------------------------------------------------------
        | HEADERS
        |--------------------------------------------------------------------------
        */

        $html .= '<tr>';


        foreach (
            array_keys($data[0])
            as $column
        ) {

            $html .= '<th>';

            $html .= htmlspecialchars(
                formatColumnName(
                    $column
                )
            );

            $html .= '</th>';

        }


        $html .= '</tr>';


        /*
        |--------------------------------------------------------------------------
        | ROWS
        |--------------------------------------------------------------------------
        */

        foreach ($data as $row) {

            $html .= '<tr>';


            foreach (
                $row
                as $column => $value
            ) {

                $html .= '<td>';


                if (
                    in_array(
                        $column,
                        [
                            'total_price',
                            'total_revenue',
                            'amount'
                        ],
                        true
                    )
                ) {

                    $html .= '₱' .
                        number_format(
                            (float)$value,
                            2
                        );

                }

                elseif (
                    $value === null ||
                    $value === ''
                ) {

                    $html .= '-';

                }

                else {

                    $html .= htmlspecialchars(
                        $value
                    );

                }


                $html .= '</td>';

            }


            $html .= '</tr>';

        }


        $html .= '</table>';

    }

    else {

        $html .= '

            <div class="no-data">

                No data found for the selected period.

            </div>

        ';

    }


    $html .= '

        </body>

        </html>

    ';


    /*
    |--------------------------------------------------------------------------
    | RENDER
    |--------------------------------------------------------------------------
    */

    $dompdf->loadHtml(
        $html
    );


    $dompdf->setPaper(
        'A4',
        'landscape'
    );


    $dompdf->render();


    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD
    |--------------------------------------------------------------------------
    */

    $dompdf->stream(

        'AniHub_' .
        $reportType .
        '_' .
        $period .
        '.pdf',

        [
            'Attachment' => true
        ]

    );


    exit;

}

?>