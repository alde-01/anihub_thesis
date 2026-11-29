<?php

session_start();

require_once __DIR__ . '/../php/admin/rentals.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <link
        rel="stylesheet"
        href="../styles/fontawesome/css/all.min.css"
    >

    <title>AniHub - Admin - Reports</title>


    <style>

        /* =========================================================
           RESET
        ========================================================= */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }


        /* =========================================================
           BODY
        ========================================================= */

        body {
            display: flex;
            min-height: 100vh;
            background: #b7f2b7;
        }


        /* =========================================================
           SIDEBAR
        ========================================================= */

        .sidebar {
            width: 220px;
            min-height: 100vh;
            background: #ccffcc;
            color: #fff;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
            flex-shrink: 0;
        }


        .sidebar .logo {
            text-align: center;
            margin-bottom: 20px;
        }


        .sidebar .logo img {
            height: 120px;
            max-width: 180px;
            object-fit: contain;
        }


        .sidebar nav a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #2e7d32;
            text-decoration: none;
            margin-bottom: 5px;
            border-radius: 6px;
            transition: 0.3s;
        }


        .sidebar nav a.active,
        .sidebar nav a:hover {
            background: #256628;
            margin: 10px;
            color: #fff;
        }


        .sidebar nav a i {
            margin-right: 10px;
        }


        /* =========================================================
           LOGOUT
        ========================================================= */

        .logout-btn {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            background: #e53935 !important;
            color: #fff !important;
            text-decoration: none;
            margin: 5px 10px;
            border-radius: 6px;
            transition: 0.3s ease;
        }

        .logout-btn i {
            margin-right: 10px;
        }

        .logout-btn:hover {
            background: #c62828 !important;
            color: #fff !important;
        }


        /* =========================================================
           MAIN
        ========================================================= */

        .main {
            flex: 1;
            padding: 40px;
            min-width: 0;
        }


        /* =========================================================
           CARD
        ========================================================= */

        .card {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #1b5e20;
            border-radius: 12px;
            padding: 25px;
            box-shadow:
                0 6px 20px rgba(0, 0, 0, 0.1);
        }


        /* =========================================================
           HEADER
        ========================================================= */

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }


        .header h1 {
            color: #2e7d32;
            font-size: 26px;
        }


        .report-description {
            color: #777;
            font-size: 14px;
            margin-bottom: 25px;
        }


        /* =========================================================
           REPORT TABLE
        ========================================================= */

        .report-control-wrapper {
            width: 100%;
            overflow-x: auto;
        }


        .report-control-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
            background: #abe8b3;
            border-radius: 10px;
            overflow: hidden;
        }


        .report-control-table th {
            background: #2e7d32;
            color: white;
            padding: 14px;
            text-align: center;
        }


        .report-control-table td {
            padding: 15px;
            text-align: center;
            vertical-align: middle;
        }


        /* =========================================================
           SELECT
        ========================================================= */

        .table-select {
            width: 100%;
            max-width: 280px;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #c8e6c9;
            background: #fff;
            font-size: 13px;
            color: #2e7d32;
            font-weight: 500;
            outline: none;
            cursor: pointer;
            transition: 0.25s;
        }


        .table-select:hover {
            border-color: #2e7d32;
            box-shadow:
                0 4px 10px rgba(
                    46,
                    125,
                    50,
                    0.15
                );
        }


        .table-select:focus {
            border-color: #1b5e20;
            box-shadow:
                0 0 8px rgba(
                    27,
                    94,
                    32,
                    0.3
                );
        }


        /* =========================================================
           ACTION CELL
        ========================================================= */

        .action-cell {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }


        /* =========================================================
           BUTTON
        ========================================================= */

        .btn {
            padding: 9px 13px;
            border: none;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.25s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: white;
            text-decoration: none;
            box-shadow:
                0 2px 6px rgba(
                    0,
                    0,
                    0,
                    0.1
                );
        }


        /* PREVIEW */

        .btn-preview {
            background: #2e7d32;
        }


        .btn-preview:hover {
            background: #1b5e20;
        }


        /* CSV */

        .btn-csv {
            background: #1565c0;
        }


        .btn-csv:hover {
            background: #0d47a1;
        }


        /* PDF */

        .btn-pdf {
            background: #c62828;
        }


        .btn-pdf:hover {
            background: #8e0000;
        }


        /* =========================================================
           REPORT INFORMATION
        ========================================================= */

        .report-info {
            display: grid;
            grid-template-columns:
                repeat(4, 1fr);
            gap: 15px;
            margin-top: 25px;
        }


        .report-info-item {
            background: #f1f8f2;
            border: 1px solid #d8ead9;
            border-radius: 10px;
            padding: 15px;
        }


        .report-info-item i {
            color: #2e7d32;
            font-size: 18px;
            margin-bottom: 8px;
        }


        .report-info-item h4 {
            color: #2e7d32;
            font-size: 14px;
            margin-bottom: 5px;
        }


        .report-info-item p {
            color: #777;
            font-size: 12px;
            line-height: 1.5;
        }


        /* =========================================================
           PREVIEW
        ========================================================= */

        #previewContainer {
            margin-top: 25px;
            background: white;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #c8e6c9;
            box-shadow:
                0 4px 10px rgba(
                    0,
                    0,
                    0,
                    0.08
                );
            display: none;
            overflow-x: auto;
        }


        /* =========================================================
           LOADING
        ========================================================= */

        .loading {
            text-align: center;
            padding: 30px;
            color: #2e7d32;
            font-size: 16px;
        }


        .loading i {
            margin-right: 8px;
        }


        /* =========================================================
           RESPONSIVE
        ========================================================= */

        @media (max-width: 1000px) {

            .report-info {
                grid-template-columns:
                    repeat(2, 1fr);
            }

        }


        @media (max-width: 900px) {

            .sidebar {
                width: 190px;
            }


            .main {
                padding: 20px;
            }

        }


        @media (max-width: 700px) {

            body {
                flex-direction: column;
            }


            .sidebar {
                width: 100%;
                min-height: auto;
                padding-bottom: 10px;
            }


            .sidebar nav {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }


            .sidebar nav a {
                margin: 3px;
                padding: 9px 12px;
            }


            .logout-btn {
                margin-top: 10px;
            }


            .main {
                padding: 15px;
            }


            .card {
                padding: 15px;
            }


            .header h1 {
                font-size: 21px;
            }


            .report-info {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


    <!-- =====================================================
         SIDEBAR
    ===================================================== -->

    <div class="sidebar">

    <div class="logo">
        <img src="../uploads/logo-wobg.png" alt="AniHub Logo">
    </div>

    <nav>
        <a href="admin_dashboard.php" class="active">
            <i class="fa-solid fa-gauge-high"></i>
            Dashboard
        </a>

        <a href="userlist.php">
            <i class="fa-solid fa-user"></i>
            Manage Users
        </a>

        <a href="equipmentlist.php">
            <i class="fa-solid fa-tractor"></i>
            Equipment
        </a>

        <a href="rentals.php">
            <i class="fa-solid fa-calendar-check"></i>
            Rentals
        </a>

        <a href="reports.php">
            <i class="fa-solid fa-chart-line"></i>
            Reports
        </a>

        <!-- LOGOUT DIRECTLY BELOW REPORTS -->
        <a href="../php/admin/logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </nav>

</div>


    <!-- =====================================================
         MAIN
    ===================================================== -->

    <div class="main">

        <div class="card">


            <div class="header">

                <h1>

                    <i class="fa-solid fa-chart-line"></i>

                    Report Analytics

                </h1>

            </div>


            <p class="report-description">

                Generate reports based on AniHub rental
                transactions, equipment activity, location,
                and payment records.

            </p>


            <!-- =================================================
                 REPORT CONTROLS
            ================================================= -->

            <div class="report-control-wrapper">

                <table class="report-control-table">

                    <thead>

                        <tr>

                            <th>
                                Report Type
                            </th>

                            <th>
                                Period
                            </th>

                            <th>
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <tr>

                            <!-- REPORT TYPE -->

                            <td>

                                <select
                                    id="reportType"
                                    class="table-select"
                                >

                                    <option
                                        value="rental_transactions"
                                    >
                                        Rental Transaction Report
                                    </option>

                                    <option
                                        value="equipment_rental"
                                    >
                                        Equipment Rental Report
                                    </option>

                                    <option
                                        value="barangay_rental"
                                    >
                                        Rental by Barangay
                                    </option>

                                    <option
                                        value="payment_revenue"
                                    >
                                        Payment &amp; Revenue Report
                                    </option>

                                </select>

                            </td>


                            <!-- PERIOD -->

                            <td>

                                <select
                                    id="period"
                                    class="table-select"
                                >

                                    <option value="daily">
                                        Daily
                                    </option>

                                    <option value="weekly">
                                        Weekly
                                    </option>

                                    <option value="monthly" selected>
                                        Monthly
                                    </option>

                                    <option value="annually">
                                        Annually
                                    </option>

                                </select>

                            </td>


                            <!-- ACTIONS -->

                            <td class="action-cell">

                                <button
                                    type="button"
                                    id="previewBtn"
                                    class="btn btn-preview"
                                >

                                    <i class="fa-solid fa-eye"></i>

                                    Preview

                                </button>


                                <a
                                    id="csvBtn"
                                    href="#"
                                    class="btn btn-csv"
                                >

                                    <i class="fa-solid fa-file-csv"></i>

                                    CSV

                                </a>


                                <a
                                    id="pdfBtn"
                                    href="#"
                                    class="btn btn-pdf"
                                >

                                    <i class="fa-solid fa-file-pdf"></i>

                                    PDF

                                </a>

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>


            <!-- =================================================
                 REPORT TYPES INFORMATION
            ================================================= -->

            <div class="report-info">

                <div class="report-info-item">

                    <i class="fa-solid fa-calendar-check"></i>

                    <h4>
                        Rental Transactions
                    </h4>

                    <p>
                        Shows reservation and rental activity,
                        including rental status, quantity,
                        dates, and equipment.
                    </p>

                </div>


                <div class="report-info-item">

                    <i class="fa-solid fa-tractor"></i>

                    <h4>
                        Equipment Rental
                    </h4>

                    <p>
                        Shows which equipment is being rented,
                        rental quantity, category, provider,
                        and rental activity.
                    </p>

                </div>


                <div class="report-info-item">

                    <i class="fa-solid fa-location-dot"></i>

                    <h4>
                        Rental by Barangay
                    </h4>

                    <p>
                        Shows rental activity based on the
                        barangay, municipality, and province
                        recorded in AniHub.
                    </p>

                </div>


                <div class="report-info-item">

                    <i class="fa-solid fa-money-bill-wave"></i>

                    <h4>
                        Payment &amp; Revenue
                    </h4>

                    <p>
                        Shows payment records, payment method,
                        payment date, and rental amounts.
                    </p>

                </div>

            </div>


            <!-- =================================================
                 PREVIEW CONTAINER
            ================================================= -->

            <div id="previewContainer"></div>


        </div>

    </div>


<script>

document.addEventListener("DOMContentLoaded", function () {


    /* =========================================================
       ELEMENTS
    ========================================================= */

    const reportType =
        document.getElementById("reportType");

    const period =
        document.getElementById("period");

    const previewBtn =
        document.getElementById("previewBtn");

    const csvBtn =
        document.getElementById("csvBtn");

    const pdfBtn =
        document.getElementById("pdfBtn");

    const previewContainer =
        document.getElementById("previewContainer");


    /* =========================================================
       UPDATE DOWNLOAD LINKS
    ========================================================= */

    function updateReportLinks() {

        const report =
            encodeURIComponent(
                reportType.value
            );

        const selectedPeriod =
            encodeURIComponent(
                period.value
            );


        const baseURL =
            "../php/admin/generate_report.php";


        csvBtn.href =
            baseURL +
            "?type=csv" +
            "&report_type=" +
            report +
            "&period=" +
            selectedPeriod;


        pdfBtn.href =
            baseURL +
            "?type=pdf" +
            "&report_type=" +
            report +
            "&period=" +
            selectedPeriod;

    }


    /* =========================================================
       UPDATE WHEN SELECTION CHANGES
    ========================================================= */

    reportType.addEventListener(
        "change",
        updateReportLinks
    );


    period.addEventListener(
        "change",
        updateReportLinks
    );


    /* =========================================================
       INITIAL LINKS
    ========================================================= */

    updateReportLinks();


    /* =========================================================
       PREVIEW
    ========================================================= */

    previewBtn.addEventListener(
        "click",
        function () {


            /* -------------------------------------------------
               HIDE PREVIEW
            ------------------------------------------------- */

            if (
                previewContainer.style.display ===
                "block"
            ) {

                previewContainer.innerHTML = "";

                previewContainer.style.display =
                    "none";

                previewBtn.innerHTML =
                    '<i class="fa-solid fa-eye"></i> Preview';

                return;
            }


            /* -------------------------------------------------
               VALUES
            ------------------------------------------------- */

            const report =
                encodeURIComponent(
                    reportType.value
                );

            const selectedPeriod =
                encodeURIComponent(
                    period.value
                );


            /* -------------------------------------------------
               SHOW LOADING
            ------------------------------------------------- */

            previewContainer.style.display =
                "block";


            previewContainer.innerHTML = `
                <div class="loading">

                    <i class="fa-solid fa-spinner fa-spin"></i>

                    Loading report...

                </div>
            `;


            previewBtn.innerHTML =
                '<i class="fa-solid fa-eye-slash"></i> Hide Preview';


            /* -------------------------------------------------
               REQUEST
            ------------------------------------------------- */

            const url =
                "../php/admin/generate_report.php" +
                "?type=preview" +
                "&report_type=" +
                report +
                "&period=" +
                selectedPeriod;


            fetch(url)

                .then(response => {

                    if (!response.ok) {

                        throw new Error(
                            "Server returned " +
                            response.status
                        );
                    }

                    return response.text();

                })


                .then(data => {

                    previewContainer.innerHTML =
                        data;


                    setTimeout(
                        function () {

                            previewContainer.scrollIntoView({
                                behavior: "smooth",
                                block: "start"
                            });

                        },
                        100
                    );

                })


                .catch(error => {

                    console.error(
                        "Report Error:",
                        error
                    );


                    previewContainer.innerHTML = `

                        <div style="
                            padding:20px;
                            background:#ffebee;
                            border:1px solid #ef9a9a;
                            color:#c62828;
                            border-radius:10px;
                        ">

                            <strong>
                                Failed to load report.
                            </strong>

                            <br><br>

                            ${error.message}

                        </div>

                    `;

                });

        }
    );

});

</script>


</body>

</html>