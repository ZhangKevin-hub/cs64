<?php
include('lib/common.php');

$user_name = "Guest User";

global $query_msg, $error_msg;
if (!isset($query_msg) || !is_array($query_msg)) {
    $query_msg = [];
}
if (!isset($error_msg) || !is_array($error_msg)) {
    $error_msg = [];
}

$currentYear = (int)date('Y');
$SelectedYear = '';
$SelectedMonth = '';
$availableYears = [];
$reportData = [];
$reportGenerated = false;
$monthResult = null; 
$dataNotFoundMessage = '';

// 1. Fetch Dropdown Data
$yearQuery = "SELECT DISTINCT YEAR(date) AS Year FROM `Date` ORDER BY Year DESC";
$yearResult = mysqli_query($db, $yearQuery);
array_push($query_msg, $yearQuery); 

if ($yearResult) {
    while ($row = mysqli_fetch_assoc($yearResult)) {
        $availableYears[] = (int)$row['Year'];
    }
} else {
    array_push($error_msg, "Error fetching years: " . mysqli_error($db));
}

if (!in_array($currentYear, $availableYears)) {
    $availableYears[] = $currentYear;
}
rsort($availableYears);

$monthQuery = "SELECT DISTINCT MONTH(date) AS Month FROM `Date` ORDER BY Month ASC";
$monthResult = mysqli_query($db, $monthQuery);
array_push($query_msg, $monthQuery); 

if (!$monthResult) {
    array_push($error_msg, "Error fetching months: " . mysqli_error($db));
}

// 2. Handle Report Submission
if (isset($_POST['generate_report'])) {
    $reportGenerated = true;
    $SelectedYear = mysqli_real_escape_string($db, $_POST['year']);
    $SelectedMonth = mysqli_real_escape_string($db, $_POST['month']);

    if (empty($SelectedYear) || empty($SelectedMonth)) {
        array_push($error_msg, "Please select both a Year and a Month.");
        $reportGenerated = false;
    }

    if ($reportGenerated) {
        $reportQuery = "
            SELECT StateVolume.category_name, StateVolume.state, StateVolume.Total_Units_Sold
            FROM (
                SELECT Categorize.category_name, Store.state, SUM(Sold.quantity) AS Total_Units_Sold
                FROM Sold
                INNER JOIN Categorize ON Sold.productID = Categorize.productID
                INNER JOIN Store ON Sold.storeID = Store.storeID
                WHERE YEAR(Sold.date) = '$SelectedYear' AND MONTH(Sold.date) = '$SelectedMonth'
                GROUP BY Categorize.category_name, Store.state
            ) AS StateVolume
            INNER JOIN (
                SELECT AllAggregates.category_name, MAX(AllAggregates.Total_Units_Sold) AS Max_Units_Sold
                FROM (
                    SELECT Categorize.category_name, Store.state, SUM(Sold.quantity) AS Total_Units_Sold
                    FROM Sold
                    INNER JOIN Categorize ON Sold.productID = Categorize.productID
                    INNER JOIN Store ON Sold.storeID = Store.storeID
                    WHERE YEAR(Sold.date) = '$SelectedYear' AND MONTH(Sold.date) = '$SelectedMonth'
                    GROUP BY Categorize.category_name, Store.state
                ) AS AllAggregates
                GROUP BY AllAggregates.category_name
            ) AS MaxVolume
            ON StateVolume.category_name = MaxVolume.category_name
            AND StateVolume.Total_Units_Sold = MaxVolume.Max_Units_Sold
            ORDER BY StateVolume.category_name ASC;
        ";

        $reportResult = mysqli_query($db, $reportQuery);
        array_push($query_msg, $reportQuery);

        if (!$reportResult) {
            array_push($error_msg, "Query ERROR: Failed to generate report: " . mysqli_error($db));
            $reportGenerated = false;
        } else {
            while ($row = mysqli_fetch_assoc($reportResult)) {
                $reportData[] = $row;
            }
            
            if (empty($reportData)) {
                $dataNotFoundMessage = "No compatible data was found for the selected month and year: " . htmlspecialchars($SelectedMonth) . "/" . htmlspecialchars($SelectedYear) . ".";
                $reportGenerated = false; 
            }
        }
    }
}
?>

<?php include("lib/header.php"); ?>
<title>Top State Volume Report (R6)</title>
<style>
    .no-data-alert {
        margin-top: 15px;
        padding: 10px; 
        border: 1px solid #c00; 
        border-radius: 4px;
        background-color: #fee;
        color: #c00;
        font-weight: bold;
    }
</style>
</head>

<body>
    <div id="main_container">
        <?php include("lib/menu.php"); ?>

        <div class="center_content">
            <div class="center_left">
                <div class="title_name"><?php print $user_name; ?></div>

                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Top State Volume by Category</div>

                        <h3>Year/Month Selection</h3>
                        <form method="post" action="">
                            <div class="form_row">
                                <label for="year">Year:</label>
                                <select name="year" id="year" required>
                                    <option value="">--Select Year--</option>
                                    <?php
                                    foreach ($availableYears as $year) {
                                        $selected = ($year == $SelectedYear) ? 'selected' : '';
                                        echo "<option value='{$year}' {$selected}>{$year}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form_row">
                                <label for="month">Month:</label>
                                <select name="month" id="month" required>
                                    <option value="">--Select Month--</option>
                                    <?php
                                    if ($monthResult) {
                                        mysqli_data_seek($monthResult, 0);
                                        while ($monthRow = mysqli_fetch_assoc($monthResult)) {
                                            $month    = $monthRow['Month'];
                                            $selected = ($month == $SelectedMonth) ? 'selected' : '';
                                            echo "<option value='{$month}' {$selected}>{$month}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form_row">
                                <button type="submit" name="generate_report">Generate Report</button>
                            </div>
                        </form>
                        
                        <?php if (!empty($dataNotFoundMessage)): ?>
                            <div class="no-data-alert">
                                <?php echo $dataNotFoundMessage; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($reportGenerated && !empty($reportData) && empty($error_msg)): ?>
                            <br/>
                            <h3>State Volume Report for Month <?php echo htmlspecialchars($SelectedMonth); ?>, <?php echo htmlspecialchars($SelectedYear); ?></h3>
                            <table>
                                <tr>
                                    <td class="heading">Category</td>
                                    <td class="heading">Top State(s)</td>
                                    <td class="heading">Total Units Sold</td>
                                </tr>
                                <?php foreach ($reportData as $row) : ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['state']); ?></td>
                                        <td><?php echo number_format($row['Total_Units_Sold']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php endif; ?>

                        <br/>
                        <form action="dashboard.php" method="get">
                            <input type="submit" value="Back to Dashboard" class="button"/>
                        </form>
                    </div>
                </div>
            </div>

            <?php include("lib/error.php"); ?>
            <div class="clear"></div>
        </div>

        <?php include("lib/footer.php"); ?>
    </div>
</body>
</html>