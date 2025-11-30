<?php
include('lib/common.php');

$user_name = "Guest User";
$reportData = [];
$SelectedState = '';

// Initialize global logging arrays if lib/common.php hasn't already done so
global $query_msg, $error_msg;
if (!isset($query_msg) || !is_array($query_msg)) {
    $query_msg = [];
}
if (!isset($error_msg) || !is_array($error_msg)) {
    $error_msg = [];
}

// 1. Get all distinct states for dropdown
$stateQuery = "SELECT DISTINCT c.state FROM City c ORDER BY c.state";
$stateResult = mysqli_query($db, $stateQuery);
array_push($query_msg, $stateQuery);

if (!$stateResult) {
    array_push($error_msg, "Error fetching states: " . mysqli_error($db));
}

// 2. Handle form submission
if (isset($_POST['generate_report'])) {
    $SelectedState = mysqli_real_escape_string($db, $_POST['state']);

    $reportQuery = "
        SELECT
            s.storeID,
            s.street_address,
            s.zip_code,
            c.city_name,
            YEAR(sa.date) AS SalesYear,
            SUM(
                (CASE WHEN os.discount IS NULL
                    THEN p.retail_price
                    ELSE p.retail_price * (1 - os.discount/100)
                 END) * sa.quantity
            ) AS TotalRevenue,
            SUM(
                CASE WHEN os.discount IS NULL
                     THEN p.retail_price * sa.quantity
                     ELSE 0
                END
            ) AS RetailRevenue,
            SUM(
                CASE WHEN os.discount IS NOT NULL
                     THEN p.retail_price * (1 - os.discount/100) * sa.quantity
                     ELSE 0
                END
            ) AS DiscountRevenue
        FROM Store s
        INNER JOIN City c ON c.city_name = s.city_name AND c.state = s.state
        INNER JOIN Sold sa ON sa.storeID = s.storeID
        INNER JOIN Product p ON p.productID = sa.productID
        LEFT JOIN OnSale os ON os.productID = sa.productID AND os.date = sa.date
        WHERE c.state = '$SelectedState'
        GROUP BY s.storeID, s.street_address, s.zip_code, c.city_name, c.state, YEAR(sa.date)
        ORDER BY SalesYear DESC, TotalRevenue DESC
    ";

    $reportResult = mysqli_query($db, $reportQuery);
    array_push($query_msg, $reportQuery);

    if (!$reportResult) {
        array_push($error_msg, "Error generating report: " . mysqli_error($db));
    } else {
        while ($row = mysqli_fetch_assoc($reportResult)) {
            $reportData[] = $row;
        }
    }
}
?>

<?php include("lib/header.php"); ?>
<title>Store Revenue by State</title>
</head>

<body>
<div id="main_container">
    <?php include("lib/menu.php"); ?>

    <div class="center_content">
        <div class="center_left">
            <div class="title_name"><?php print $user_name; ?></div>
            <div class="features">
                <div class="profile_section">
                    <div class="subtitle">Store Revenue by State</div>

                    <form method="post" action="">
                        <div class="form_row">
                            <label for="state">Select State:</label>
                            <select name="state" id="state" required>
                                <option value="">--Select--</option>
                                <?php 
                                if ($stateResult) {
                                    while ($stateRow = mysqli_fetch_assoc($stateResult)) {
                                        $state = $stateRow['state'];
                                        $selected = ($state == $SelectedState) ? 'selected' : '';
                                        echo "<option value='" . htmlspecialchars($state) . "' $selected>" . htmlspecialchars($state) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form_row">
                            <button type="submit" name="generate_report">Generate Report</button>
                        </div>
                    </form>

                    <?php if (isset($_POST['generate_report'])): ?>
                        <?php if (!empty($reportData)): ?>
                            <br/>
                            <h3>Store Revenue Details for State: <?php echo htmlspecialchars($SelectedState); ?></h3>
                            <table>
                                <tr>
                                    <td class="heading">Store ID</td>
                                    <td class="heading">Address</td>
                                    <td class="heading">City</td>
                                    <td class="heading">Zip</td>
                                    <td class="heading">Year</td>
                                    <td class="heading">Total Revenue ($)</td>
                                    <td class="heading">Retail Revenue ($)</td>
                                    <td class="heading">Discount Revenue ($)</td>
                                </tr>
                                <?php foreach ($reportData as $row): ?>
                                    <tr>
                                        <td><?php echo $row['storeID']; ?></td>
                                        <td><?php echo htmlspecialchars($row['street_address']); ?></td>
                                        <td><?php echo htmlspecialchars($row['city_name']); ?></td>
                                        <td><?php echo $row['zip_code']; ?></td>
                                        <td><?php echo $row['SalesYear']; ?></td>
                                        <td><?php echo number_format($row['TotalRevenue'], 2); ?></td>
                                        <td><?php echo number_format($row['RetailRevenue'], 2); ?></td>
                                        <td><?php echo number_format($row['DiscountRevenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php else: ?>
                            <br/>No sales data found for the selected state: <?php echo htmlspecialchars($SelectedState); ?>!
                        <?php endif; ?>
                    <?php else: ?>
                        <br/>Select a state and click 'Generate Report' to view store revenue.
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