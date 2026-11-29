<?php

require_once '../php/admin/adashboard.php';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AniHub Admin Dashboard</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">

    <!-- Chart.js remains in use for the barangay chart -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.5.0/chart.umd.min.js"></script>

    <!-- Morris.js monthly rental chart -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/morris.js/0.5.1/morris.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/raphael/2.3.0/raphael.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/morris.js/0.5.1/morris.min.js"></script>

    <style>

        /* =========================================================
           RESET & BASE
        ========================================================= */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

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
            min-width: 220px;
            background: #ccffcc;
            color: #fff;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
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
            margin: 5px 10px;
            border-radius: 6px;
            transition: 0.3s ease;
        }

        .sidebar nav a.active,
        .sidebar nav a:hover {
            background: #256628;
            color: #fff;
        }

        .sidebar nav a i {
            margin-right: 10px;
            width: 18px;
            text-align: center;
        }


        /* =========================================================
           MAIN CONTENT
        ========================================================= */

        .main-content {
            flex: 1;
            min-width: 0;
            padding: 30px;
            overflow-x: hidden;
        }


        /* =========================================================
           HEADER
        ========================================================= */

        .header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 24px;
            color: #2e7d32;
            font-weight: 600;
        }


        /* =========================================================
           SUMMARY CARDS
        ========================================================= */

        .cards {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .card {
            min-height: 105px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px;
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(29, 157, 11, 0.25);
            transition: 0.3s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.12);
        }

        .card-icon {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
            color: #fff;
            background: #2e7d32;
        }

        .card-content {
            min-width: 0;
        }

        .card-content h3 {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }

        .card-content p {
            font-size: 24px;
            font-weight: bold;
            color: #2e7d32;
        }


        /* =========================================================
           ANALYTICS ROW
        ========================================================= */

        .analytics-row {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
            gap: 20px;
            margin-bottom: 20px;
            align-items: stretch;
        }

        .bottom-row {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        }


        /* =========================================================
           ANALYTICS CARD
        ========================================================= */

        .analytics-card {
            background: #ffffff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            min-width: 0;
        }


        /* =========================================================
           ANALYTICS HEADER
        ========================================================= */

        .analytics-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .analytics-header h3 {
            margin: 0;
            font-size: 18px;
            color: #2e7d32;
            font-weight: 700;
        }

        .analytics-header h3 i {
            margin-right: 6px;
        }

        .analytics-header span {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            color: #777;
        }


        /* =========================================================
           CHART CONTAINER
        ========================================================= */

        .chart-container {
            position: relative;
            width: 100%;
            height: 350px;
        }

        .chart-container canvas {
            width: 100% !important;
            height: 100% !important;
        }

        .forecast-filters {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 14px;
        }

        .forecast-filters label {
            color: #355b38;
            font-size: 13px;
            font-weight: 700;
        }

        .forecast-filters select {
            min-width: 125px;
            max-width: 100%;
            padding: 9px 10px;
            border: 1px solid #c8dfc8;
            border-radius: 8px;
            background: #fff;
            color: #263b29;
            font-size: 13px;
        }

        #forecastEquipmentFilter { flex: 1 1 180px; }

        .morris-chart {
            width: 100%;
            height: 300px;
        }

        .forecast-chart-note {
            margin-top: 8px;
            color: #777;
            font-size: 12px;
        }


        /* =========================================================
           MONTHLY FORECAST
        ========================================================= */

        .monthly-demand-card {
            min-height: 430px;
        }

        .monthly-forecast-container {
            width: 100%;
            min-width: 0;
        }

        .monthly-trend-content {
            max-height: 335px;
            overflow-y: auto;
            padding-right: 4px;
        }


        /* =========================================================
           FORECAST SUMMARY
        ========================================================= */

        .monthly-forecast-summary {
            width: 100%;
        }

        .forecast-summary-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }


        /* =========================================================
           MONTHLY FORECAST ITEM
        ========================================================= */

        .forecast-month-item {
            display: grid;
            grid-template-columns: 58px minmax(0, 1fr) auto;
            align-items: center;
            gap: 8px;
            padding: 10px;
            background: #f4fff4;
            border: 1px solid #d9efd9;
            border-radius: 9px;
            min-width: 0;
            transition: 0.2s ease;
        }

        .forecast-month-item:hover {
            background: #ecffec;
            border-color: #b7dfb7;
        }


        /* =========================================================
           MONTH
        ========================================================= */

        .forecast-month-name {
            margin: 0;
            font-size: 11px;
            font-weight: 700;
            color: #777;
            white-space: nowrap;
        }


        /* =========================================================
           EQUIPMENT
        ========================================================= */

        .forecast-equipment {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
            color: #256428;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .forecast-equipment i {
            flex-shrink: 0;
            font-size: 12px;
        }


        /* =========================================================
           RENTAL COUNT
        ========================================================= */

        .forecast-rental-count {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: #333;
            white-space: nowrap;
        }

        .forecast-rental-count span {
            font-size: 10px;
            font-weight: 400;
            color: #777;
        }


        /* =========================================================
           HIGH-DEMAND EQUIPMENT
        ========================================================= */

        .high-demand-card {
            min-height: 400px;
        }

        .analytics-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .analytics-card-header h3 {
            margin: 0;
            font-size: 19px;
            font-weight: 700;
            color: #256428;
        }

        .analytics-card-header h3 i {
            margin-right: 7px;
        }

        .analytics-card-header p {
            margin: 5px 0 0;
            font-size: 13px;
            color: #777;
        }

        .demand-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #e8f5e9;
            color: #256428;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
            flex-shrink: 0;
        }


        /* =========================================================
           HIGH-DEMAND ITEM
        ========================================================= */

        .high-demand-item {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px;
            background: #f4fff4;
            border-bottom: 1px solid #d9efd9;
            margin-bottom: 7px;
            border-radius: 8px;
        }

        .high-demand-item:last-child {
            border-bottom: none;
        }

        .demand-rank {
            width: 28px;
            height: 28px;
            min-width: 28px;
            border-radius: 50%;
            background: #256428;
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 13px;
            font-weight: bold;
        }

        .demand-image {
            width: 55px;
            height: 55px;
            min-width: 55px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #ddd;
        }

        .demand-info {
            flex: 1;
            min-width: 0;
        }

        .demand-equipment-name {
            font-weight: 700;
            color: #333;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .demand-category {
            font-size: 12px;
            color: #888;
        }

        .demand-address {
            font-size: 11px;
            color: #777;
            margin-top: 3px;
        }

        .demand-address i {
            color: #2e7d32;
            margin-right: 3px;
        }

        .demand-stats {
            text-align: right;
        }

        .rental-count {
            font-size: 15px;
            font-weight: 700;
            color: #256428;
        }

        .rental-label {
            font-size: 11px;
            color: #888;
        }


        /* =========================================================
           DEMAND BADGES
        ========================================================= */

        .demand-badge {
            display: inline-block;
            margin-top: 4px;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .demand-badge.very-high {
            background: #ffebee;
            color: #c62828;
        }

        .demand-badge.high {
            background: #fff3e0;
            color: #ef6c00;
        }

        .demand-badge.moderate {
            background: #fffde7;
            color: #827717;
        }

        .demand-badge.low {
            background: #e8f5e9;
            color: #2e7d32;
        }


        /* =========================================================
           LOADING / EMPTY / ERROR
        ========================================================= */

        .loading-demand,
        .no-demand,
        .demand-error {
            text-align: center;
            padding: 45px 10px;
            color: #888;
        }

        .loading-demand i,
        .no-demand i,
        .demand-error i {
            display: block;
            margin-bottom: 10px;
        }

        .demand-error {
            color: #c62828;
        }


        /* =========================================================
           SCROLLBAR
        ========================================================= */

        .monthly-trend-content::-webkit-scrollbar {
            width: 5px;
        }

        .monthly-trend-content::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .monthly-trend-content::-webkit-scrollbar-thumb {
            background: #b7dcb7;
            border-radius: 10px;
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
           RESPONSIVE - 1100px
        ========================================================= */

        @media (max-width: 1100px) {

            .cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .analytics-row,
            .bottom-row {
                grid-template-columns: 1fr;
            }

            .monthly-demand-card {
                min-height: auto;
            }

            .monthly-trend-content {
                max-height: 400px;
            }
        }


        /* =========================================================
           RESPONSIVE - 768px
        ========================================================= */

        @media (max-width: 768px) {

            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-width: 100%;
                flex-direction: row;
                overflow-x: auto;
                padding-top: 10px;
            }

            .sidebar .logo {
                display: none;
            }

            .sidebar nav {
                display: flex;
                width: 100%;
            }

            .sidebar nav a {
                flex: 1;
                justify-content: center;
                white-space: nowrap;
            }

            .sidebar nav a i {
                margin-right: 5px;
            }

            .main-content {
                padding: 15px;
            }

            .cards {
                grid-template-columns: 1fr 1fr;
            }

            .forecast-month-item {
                grid-template-columns: 65px minmax(0, 1fr) auto;
            }

            .high-demand-item {
                gap: 9px;
            }
        }


        /* =========================================================
           RESPONSIVE - 500px
        ========================================================= */

        @media (max-width: 500px) {

            .cards {
                grid-template-columns: 1fr;
            }

            .main-content {
                padding: 12px;
            }

            .analytics-card {
                padding: 15px;
            }

            .chart-container {
                height: 300px;
            }

            .forecast-month-item {
                grid-template-columns: 55px minmax(0, 1fr);
            }

            .forecast-rental-count {
                grid-column: 2;
                margin-top: 2px;
            }

            .demand-image {
                width: 45px;
                height: 45px;
                min-width: 45px;
            }

            .demand-stats {
                display: none;
            }
        }

    </style>
</head>

<body>

    <!-- =========================================================
         SIDEBAR
    ========================================================= -->

    <!-- Sidebar -->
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


    <!-- =========================================================
         MAIN CONTENT
    ========================================================= -->

    <div class="main-content">

        <!-- HEADER -->
        <div class="header">
            <h1>Welcome, Admin!</h1>
        </div>


        <!-- =====================================================
             SUMMARY CARDS
        ====================================================== -->

        <div class="cards">

            <div class="card">

                <div class="card-icon farmers">
                    <i class="fa-solid fa-tractor"></i>
                </div>

                <div class="card-content">

                    <h3>Total Renters</h3>

                    <p>
                        <?= htmlspecialchars($totalFarmers ?? 0) ?>
                    </p>

                </div>

            </div>


            <div class="card">

                <div class="card-icon providers">
                    <i class="fa-solid fa-user-gear"></i>
                </div>

                <div class="card-content">

                    <h3>Total Providers</h3>

                    <p>
                        <?= htmlspecialchars($totalProviders ?? 0) ?>
                    </p>

                </div>

            </div>


            <div class="card">

                <div class="card-icon equipment">
                    <i class="fa-solid fa-gears"></i>
                </div>

                <div class="card-content">

                    <h3>Active Equipment</h3>

                    <p>
                        <?= htmlspecialchars($activeEquipment ?? 0) ?>
                    </p>

                </div>

            </div>


            <div class="card">

                <div class="card-icon transactions">
                    <i class="fa-solid fa-receipt"></i>
                </div>

                <div class="card-content">

                    <h3>Total Transactions</h3>

                    <p>
                        <?= htmlspecialchars($totalTransactions ?? 0) ?>
                    </p>

                </div>

            </div>

        </div>


        <!-- =========================================================
             ANALYTICS ROW 1
        ========================================================= -->

        <div class="analytics-row">


            <!-- =====================================================
                 ANNUAL DEMAND TREND
            ====================================================== -->

            <div class="analytics-card annual-forecast-card">

                <div class="analytics-header">

                    <div>

                        <h3>
                            <i class="fas fa-chart-line"></i>
                            Monthly Rentals per Equipment
                        </h3>

                        <span>
                            Select equipment to compare monthly rentals across 2024–2027
                        </span>

                    </div>

                </div>

                <div class="forecast-filters">
                    <label for="forecastEquipmentFilter">Equipment</label>
                    <select id="forecastEquipmentFilter">
                        <option value="">Loading equipment...</option>
                    </select>

                </div>

                <div id="annualForecastChart" class="morris-chart" role="img" aria-label="Monthly rentals for selected equipment compared across 2024, 2025, 2026, and 2027"></div>
                <p id="forecastChartNote" class="forecast-chart-note">Loading rental data...</p>

            </div>


            <!-- =====================================================
                 2027 MONTHLY DEMAND TREND
            ====================================================== -->

            <div class="analytics-card monthly-demand-card">

                <div class="analytics-header">

                    <div>

                        <h3>
                            <i class="fas fa-calendar-alt"></i>
                            2027 Monthly Demand Trend
                        </h3>

                        <span>
                            Predicted equipment demand for each month
                        </span>

                    </div>

                </div>


                <!-- IMPORTANT:
                     This is now .monthly-trend-content
                     because the JavaScript uses this selector.
                -->

                <div
                    id="monthlyForecastContainer"
                    class="monthly-trend-content"
                >

                    <div class="loading-demand">

                        <i class="fas fa-spinner fa-spin"></i>

                        <p>
                            Loading monthly forecast...
                        </p>

                    </div>

                </div>

            </div>

        </div>


        <!-- =========================================================
             ANALYTICS ROW 2
        ========================================================= -->

        <div class="analytics-row bottom-row">


            <!-- =====================================================
                 MOST RENTED EQUIPMENT BY BARANGAY
            ====================================================== -->

            <div class="analytics-card">

                <div class="analytics-header">

                    <div>

                        <h3>
                            <i class="fas fa-chart-bar"></i>
                            Most Rented Equipment by Barangay
                        </h3>

                        <span>
                            Rental quantity
                        </span>

                    </div>

                </div>

                <div class="chart-container">

                    <canvas id="barangayEquipmentChart"></canvas>

                </div>

            </div>


            <!-- =====================================================
                 HIGH-DEMAND EQUIPMENT
            ====================================================== -->

            <div class="analytics-card high-demand-card">

                <div class="analytics-card-header">

                    <div>

                        <h3>
                            <i class="fas fa-fire"></i>
                            High-Demand Equipment
                        </h3>

                        <p>
                            Equipment with the highest rental activity
                        </p>

                    </div>

                    <div class="demand-icon">

                        <i class="fas fa-chart-line"></i>

                    </div>

                </div>


                <div id="highDemandEquipment">

                    <div class="loading-demand">

                        <i
                            class="fas fa-spinner fa-spin"
                            style="font-size:28px;"
                        ></i>

                        <p>
                            Loading rental patterns...
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- =========================================================
         JAVASCRIPT
    ========================================================= -->

    <script>

        document.addEventListener("DOMContentLoaded", function () {

            /* =====================================================
               GLOBAL CHART REFERENCES
            ===================================================== */

            let annualForecastChart = null;
            let barangayEquipmentChart = null;


            /* =====================================================
               HTML ESCAPE
            ===================================================== */

            function escapeHtml(value) {

                const div = document.createElement("div");

                div.textContent = value ?? "";

                return div.innerHTML;
            }


            /* =====================================================
               CREATE BARANGAY EQUIPMENT CHART
            ===================================================== */

            function createBarangayChart(barangayData) {

                const canvas = document.getElementById("barangayEquipmentChart");
                if (!canvas || typeof Chart === "undefined") {
                    console.error("Barangay chart canvas or Chart.js is unavailable.");
                    return;
                }

                const rows = Array.isArray(barangayData) ? barangayData : [];

                if (barangayEquipmentChart) {
                    barangayEquipmentChart.destroy();
                    barangayEquipmentChart = null;
                }

                if (rows.length === 0) {
                    const parent = canvas.parentElement;
                    if (parent) {
                        parent.innerHTML = '<div class="no-demand">No barangay rental data available.</div>';
                    }
                    return;
                }

                barangayEquipmentChart = new Chart(canvas, {
                    type: "bar",
                    data: {
                        labels: rows.map(row => row.barangay || "Unknown"),
                        datasets: [{
                            label: "Rental transactions",
                            data: rows.map(row => itemValue(row.total_rented)),
                            backgroundColor: "rgba(46, 125, 50, 0.75)",
                            borderColor: "#1b5e20",
                            borderWidth: 1,
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: "x",
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: function(items) {
                                        const row = rows[items[0].dataIndex];
                                        return row.barangay || "Unknown barangay";
                                    },
                                    afterLabel: function(context) {
                                        const row = rows[context.dataIndex];
                                        return "Most rented: " + (row.equipment_name || "Unknown equipment");
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                title: { display: true, text: "Barangay" },
                                ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 },
                                title: { display: true, text: "Rental transactions" }
                            }
                        }
                    }
                });
            }


            /* =====================================================
               GET HISTORICAL RENTALS
            ===================================================== */

            function getHistoricalValue(equipment, year, month) {

                const historical = Array.isArray(equipment.historical)
                    ? equipment.historical
                    : [];

                const row = historical.find(item =>
                    Number(item.year) === Number(year) &&
                    Number(item.month) === Number(month)
                );

                return row
                    ? Number(row.rentals || 0)
                    : 0;
            }


            /* =====================================================
               GET 2027 FORECAST
            ===================================================== */

            function getForecastValue(equipment, month) {

                const predictions = Array.isArray(equipment.predictions)
                    ? equipment.predictions
                    : [];

                const row = predictions.find(item =>
                    Number(item.year) === 2027 &&
                    Number(item.month) === Number(month)
                );

                return row
                    ? Number(itemValue(row.predicted_rentals))
                    : 0;
            }


            /* =====================================================
               SAFE NUMBER
            ===================================================== */

            function itemValue(value) {

                const number = Number(value);

                return Number.isFinite(number)
                    ? number
                    : 0;
            }


            /* =====================================================
               BUILD YEAR DATA
            ===================================================== */

            function buildYearData(equipmentForecasts, year) {

                const result = [];

                for (let month = 1; month <= 12; month++) {

                    let total = 0;

                    equipmentForecasts.forEach(equipment => {

                        if (Number(year) === 2027) {

                            total += getForecastValue(
                                equipment,
                                month
                            );

                        } else {

                            total += getHistoricalValue(
                                equipment,
                                year,
                                month
                            );

                        }

                    });

                    result.push(total);
                }

                return result;
            }


            /* =====================================================
               MONTH LABELS
            ===================================================== */

            function createMonthLabels() {

                const labels = [];

                const formatter = new Intl.DateTimeFormat(
                    "en-US",
                    {
                        month: "short"
                    }
                );

                for (let month = 1; month <= 12; month++) {

                    const date = new Date(
                        2027,
                        month - 1,
                        1
                    );

                    labels.push(
                        formatter.format(date)
                    );
                }

                return labels;
            }


            /* =====================================================
               CREATE ANNUAL FORECAST CHART
            ===================================================== */

            let forecastEquipmentData = [];
            let monthlyMorrisChart = null;

            function createAnnualForecastChart(equipmentForecasts) {
                const equipmentSelect = document.getElementById("forecastEquipmentFilter");
                const chartContainer = document.getElementById("annualForecastChart");
                const note = document.getElementById("forecastChartNote");

                if (!equipmentSelect || !chartContainer || !note) return;

                forecastEquipmentData = Array.isArray(equipmentForecasts) ? equipmentForecasts : [];

                if (forecastEquipmentData.length === 0) {
                    chartContainer.innerHTML = '<div class="no-demand">No rental forecast data available.</div>';
                    note.textContent = "There are no equipment records to display.";
                    return;
                }

                const previousEquipment = equipmentSelect.value;
                equipmentSelect.innerHTML = forecastEquipmentData
                    .slice()
                    .sort((a, b) => String(a.equipment_name).localeCompare(String(b.equipment_name)))
                    .map(item => `<option value="${escapeHtml(item.equipment_name)}">${escapeHtml(item.equipment_name)}${item.category ? ` (${escapeHtml(item.category)})` : ""}</option>`)
                    .join("");

                if (previousEquipment && forecastEquipmentData.some(item => String(item.equipment_name) === previousEquipment)) {
                    equipmentSelect.value = previousEquipment;
                }

                equipmentSelect.onchange = renderSelectedEquipmentYears;
                renderSelectedEquipmentYears();
            }

            function renderSelectedEquipmentYears() {
                const equipmentSelect = document.getElementById("forecastEquipmentFilter");
                const chartContainer = document.getElementById("annualForecastChart");
                const note = document.getElementById("forecastChartNote");
                if (!equipmentSelect || !chartContainer || !note) return;

                const equipment = forecastEquipmentData.find(item => String(item.equipment_name) === equipmentSelect.value);
                if (!equipment) return;

                const rows = [];
                const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                const historical = Array.isArray(equipment.historical) ? equipment.historical : [];
                const predictions = Array.isArray(equipment.predictions) ? equipment.predictions : [];

                for (let month = 1; month <= 12; month++) {
                    const row = { month: monthNames[month - 1] };
                    [2024, 2025, 2026].forEach(year => {
                        const record = historical.find(item => Number(item.year) === year && Number(item.month) === month);
                        row[`y${year}`] = Number(record?.rentals || 0);
                    });
                    const forecastRecord = predictions.find(item => Number(item.year) === 2027 && Number(item.month) === month);
                    row.y2027 = Number(forecastRecord?.predicted_rentals || 0);
                    rows.push(row);
                }

                chartContainer.innerHTML = "";
                monthlyMorrisChart = new Morris.Line({
                    element: "annualForecastChart",
                    data: rows,
                    xkey: "month",
                    ykeys: ["y2024", "y2025", "y2026", "y2027"],
                    labels: ["2024 Actual", "2025 Actual", "2026 Actual", "2027 Forecast"],
                    parseTime: false,
                    resize: true,
                    hideHover: "auto",
                    // Use clearly distinct colors so each year is easy to compare.
                    lineColors: ["#2563eb", "#16a34a", "#9333ea", "#ea580c"],
                    pointFillColors: ["#2563eb", "#16a34a", "#9333ea", "#ea580c"],
                    pointStrokeColors: ["#2563eb", "#16a34a", "#9333ea", "#ea580c"],
                    lineWidth: 3,
                    pointSize: 4,
                    smooth: false,
                    yLabelFormat: value => Math.round(value).toString(),
                    xLabelAngle: 0,
                    goals: [0],
                    goalLineColors: ["#c8d9c8"],
                    goalStrokeWidth: 1
                });

                const totals = rows.reduce((result, row) => {
                    [2024, 2025, 2026, 2027].forEach(year => result[year] += row[`y${year}`]);
                    return result;
                }, { 2024: 0, 2025: 0, 2026: 0, 2027: 0 });
                note.textContent = `${equipment.equipment_name} • Yearly totals — 2024: ${totals[2024]} actual, 2025: ${totals[2025]} actual, 2026: ${totals[2026]} actual, 2027: ${totals[2027]} forecast. Each line compares monthly rental transactions.`;
            }

            /* =====================================================
               DISPLAY 2027 MONTHLY TOP EQUIPMENT
            ===================================================== */

            function displayMonthlyForecast(
                forecastMonthlyTop
            ) {

                const container =
                    document.getElementById(
                        "monthlyForecastContainer"
                    );

                if (!container) {
                    return;
                }


                if (
                    !Array.isArray(forecastMonthlyTop) ||
                    forecastMonthlyTop.length === 0
                ) {

                    container.innerHTML = `

                        <div class="no-demand">

                            <i
                                class="fas fa-chart-line"
                                style="font-size:32px;"
                            ></i>

                            <p>
                                No 2027 forecast data available.
                            </p>

                        </div>

                    `;

                    return;
                }


                let summaryHTML = `

                    <div class="monthly-forecast-summary">

                        <div class="forecast-summary-grid">

                `;


                forecastMonthlyTop.forEach(item => {

                    const monthNumber =
                        Number(item.month || 0);


                    if (
                        monthNumber < 1 ||
                        monthNumber > 12
                    ) {
                        return;
                    }


                    const date =
                        new Date(
                            2027,
                            monthNumber - 1,
                            1
                        );


                    const monthName =
                        date.toLocaleDateString(
                            "en-US",
                            {
                                month: "short"
                            }
                        );


                    const equipmentName =
                        item.equipment_name ||
                        "No equipment";


                    const predicted =
                        Math.round(
                            Number(
                                item.predicted_rentals || 0
                            )
                        );


                    summaryHTML += `

                        <div class="forecast-month-item">

                            <div class="forecast-month-name">

                                ${escapeHtml(monthName)}

                            </div>


                            <div
                                class="forecast-equipment"
                                title="${escapeHtml(equipmentName)}"
                            >

                                <i class="fas fa-tractor"></i>

                                ${escapeHtml(equipmentName)}

                            </div>


                            <div class="forecast-rental-count">

                                ${predicted}

                                <span>
                                    rentals
                                </span>

                            </div>

                        </div>

                    `;

                });


                summaryHTML += `

                        </div>

                    </div>

                `;


                container.innerHTML =
                    summaryHTML;
            }


            /* =====================================================
               LOAD HIGH-DEMAND EQUIPMENT
               
               This function is independent from the forecast
               request.
            ===================================================== */

            function loadHighDemandEquipment() {

                const container =
                    document.getElementById(
                        "highDemandEquipment"
                    );

                if (!container) {
                    return;
                }


                container.innerHTML = `

                    <div class="loading-demand">

                        <i
                            class="fas fa-spinner fa-spin"
                            style="font-size:28px;"
                        ></i>

                        <p>
                            Loading rental patterns...
                        </p>

                    </div>

                `;


                fetch(
                    "../php/admin/high_demand_equipment.php",
                    {
                        method: "GET",
                        headers: {
                            "Accept": "application/json"
                        },
                        cache: "no-store"
                    }
                )

                .then(response => {

                    if (!response.ok) {

                        throw new Error(
                            "HTTP error: " +
                            response.status
                        );

                    }

                    return response.json();

                })


                .then(data => {

                    if (!data || !data.success) {

                        throw new Error(
                            data?.message ||
                            "Unable to load demand data."
                        );

                    }


                    const equipment =
                        Array.isArray(data.equipment)
                            ? data.equipment
                            : [];


                    if (equipment.length === 0) {

                        container.innerHTML = `

                            <div class="no-demand">

                                <i
                                    class="fas fa-chart-bar"
                                    style="font-size:32px;"
                                ></i>

                                <p>
                                    No rental data available yet.
                                </p>

                            </div>

                        `;

                        return;
                    }


                    let html = "";


                    equipment.forEach(
                        (item, index) => {

                            const rank =
                                index + 1;


                            /* IMAGE */

                            let image =
                                item.equipment_img || "";


                            image =
                                String(image).trim();


                            if (!image) {

                                image =
                                    "default.png";

                            }


                            if (
                                !image.startsWith("../") &&
                                !image.startsWith("/") &&
                                !image.startsWith("http")
                            ) {

                                image =
                                    "../uploads/equipments/" +
                                    image;

                            }


                            /* DEMAND LEVEL */

                            const demandLevel =
                                item.demand_level ||
                                "Low";


                            const demandClass =
                                String(demandLevel)
                                    .toLowerCase()
                                    .replace(
                                        /\s+/g,
                                        "-"
                                    );


                            /* RENTAL COUNT */

                            const rentalCount =
                                Number(
                                    item.rental_count || 0
                                );


                            /* HTML */

                            html += `

                                <div class="high-demand-item">


                                    <div class="demand-rank">

                                        ${rank}

                                    </div>


                                    <img

                                        src="${escapeHtml(image)}"

                                        class="demand-image"

                                        alt="${escapeHtml(
                                            item.equipment_name ||
                                            "Equipment"
                                        )}"

                                        onerror="
                                            this.onerror=null;
                                            this.src='../uploads/equipments/default.png';
                                        "

                                    >


                                    <div class="demand-info">


                                        <div
                                            class="demand-equipment-name"
                                        >

                                            ${escapeHtml(
                                                item.equipment_name ||
                                                "Unknown Equipment"
                                            )}

                                        </div>


                                        <div
                                            class="demand-category"
                                        >

                                            ${escapeHtml(
                                                item.category ||
                                                "Equipment"
                                            )}

                                        </div>


                                        <div
                                            class="demand-address"
                                        >

                                            <i
                                                class="fas fa-map-marker-alt"
                                            ></i>

                                            ${escapeHtml(
                                                item.address ||
                                                "No address"
                                            )}

                                        </div>


                                        <span
                                            class="
                                                demand-badge
                                                ${escapeHtml(
                                                    demandClass
                                                )}
                                            "
                                        >

                                            ${escapeHtml(
                                                demandLevel
                                            )}

                                            Demand

                                        </span>


                                    </div>


                                    <div class="demand-stats">

                                        <div class="rental-count">

                                            ${rentalCount}

                                        </div>

                                        <div class="rental-label">

                                            Rentals

                                        </div>

                                    </div>


                                </div>

                            `;

                        }
                    );


                    container.innerHTML =
                        html;

                })


                .catch(error => {

                    console.error(
                        "High-demand equipment error:",
                        error
                    );


                    container.innerHTML = `

                        <div class="demand-error">

                            <i
                                class="fas fa-exclamation-triangle"
                                style="font-size:30px;"
                            ></i>

                            <p>
                                Unable to load demand data.
                            </p>

                        </div>

                    `;

                });

            }


            /* =====================================================
               LOAD RENTAL ANALYTICS
            ===================================================== */

            function loadRentalAnalytics() {

                const monthlyContainer =
                    document.getElementById(
                        "monthlyForecastContainer"
                    );


                if (monthlyContainer) {

                    monthlyContainer.innerHTML = `

                        <div class="loading-demand">

                            <i class="fas fa-spinner fa-spin"></i>

                            <p>
                                Loading monthly forecast...
                            </p>

                        </div>

                    `;

                }


                fetch(
                    "../php/admin/rental_analytics.php",
                    {
                        method: "GET",
                        headers: {
                            "Accept": "application/json"
                        },
                        cache: "no-store"
                    }
                )


                .then(response => {

                    if (!response.ok) {

                        throw new Error(
                            "HTTP error: " +
                            response.status
                        );

                    }

                    return response.json();

                })


                .then(data => {

                    console.log(
                        "Rental Analytics Response:",
                        data
                    );


                    if (!data || !data.success) {

                        throw new Error(
                            data?.message ||
                            "Unable to load rental analytics."
                        );

                    }


                    /* =================================================
                       MOST RENTED EQUIPMENT BY BARANGAY
                    ================================================= */

                    const barangayData =
                        Array.isArray(
                            data.barangay_equipment
                        )
                            ? data.barangay_equipment
                            : [];


                    createBarangayChart(
                        barangayData
                    );


                    /* =================================================
                       EQUIPMENT FORECAST
                    ================================================= */

                    const equipmentForecasts =
                        Array.isArray(
                            data.equipment_forecasts
                        )
                            ? data.equipment_forecasts
                            : [];


                    console.log(
                        "Equipment Forecasts:",
                        equipmentForecasts
                    );


                    /* =================================================
                       ANNUAL FORECAST
                    ================================================= */

                    createAnnualForecastChart(
                        equipmentForecasts
                    );


                    /* =================================================
                       2027 MONTHLY TOP EQUIPMENT
                    ================================================= */

                    const forecastMonthlyTop =
                        Array.isArray(
                            data.monthly_forecast_top
                        )
                            ? data.monthly_forecast_top
                            : [];


                    console.log(
                        "2027 Monthly Top Equipment:",
                        forecastMonthlyTop
                    );


                    displayMonthlyForecast(
                        forecastMonthlyTop
                    );

                })


                .catch(error => {

                    console.error(
                        "Rental analytics error:",
                        error
                    );


                    /* ---------------------------------------------
                       Monthly forecast error
                    --------------------------------------------- */

                    const monthlyContainer =
                        document.getElementById(
                            "monthlyForecastContainer"
                        );


                    if (monthlyContainer) {

                        monthlyContainer.innerHTML = `

                            <div class="demand-error">

                                <i
                                    class="fas fa-exclamation-triangle"
                                    style="font-size:28px;"
                                ></i>

                                <p>
                                    Unable to load forecast data.
                                </p>

                                <small>
                                    ${escapeHtml(
                                        error.message ||
                                        "Unknown error"
                                    )}
                                </small>

                            </div>

                        `;

                    }


                    /* ---------------------------------------------
                       Annual chart error
                    --------------------------------------------- */

                    const annualCanvas =
                        document.getElementById(
                            "annualForecastChart"
                        );


                    if (annualCanvas) {

                        annualCanvas.innerHTML = `

                            <div class="demand-error">

                                <i
                                    class="fas fa-exclamation-triangle"
                                    style="font-size:30px;"
                                ></i>

                                <p>
                                    Unable to load forecast chart.
                                </p>

                            </div>

                        `;

                    }


                    /* ---------------------------------------------
                       Barangay chart error
                    --------------------------------------------- */

                    const barangayCanvas =
                        document.getElementById(
                            "barangayEquipmentChart"
                        );


                    if (barangayCanvas) {

                        const parent =
                            barangayCanvas.parentElement;


                        parent.innerHTML = `

                            <div class="demand-error">

                                <i
                                    class="fas fa-exclamation-triangle"
                                    style="font-size:30px;"
                                ></i>

                                <p>
                                    Unable to load barangay data.
                                </p>

                            </div>

                        `;

                    }

                });

            }


            /* =====================================================
               START DASHBOARD
               
               IMPORTANT:
               These are loaded separately so if the forecast
               endpoint has an error, High-Demand Equipment
               can still load.
            ===================================================== */

            loadRentalAnalytics();

            loadHighDemandEquipment();

        });

    </script>

</body>

</html>