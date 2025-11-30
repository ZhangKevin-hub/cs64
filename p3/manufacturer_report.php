<?php

include('lib/common.php');
// written by Team 65

// No login required - direct access

// Check if we're viewing manufacturer details (drill-down)
$viewDetails = false;
$selectedManufacturerID = null;
$manufacturerDetails = null;
$products = array();

if (isset($_GET['manufacturerID']) && !empty($_GET['manufacturerID'])) {
    $selectedManufacturerID = mysqli_real_escape_string($db, $_GET['manufacturerID']);

    // Validate that manufacturerID is a valid integer
    if (!is_numeric($selectedManufacturerID) || $selectedManufacturerID != intval($selectedManufacturerID)) {
        array_push($error_msg, "Invalid manufacturer selection");
    } else {
        $viewDetails = true;

        // Query for manufacturer details and products
        $query = "SELECT
            m.manufacturerID,
            m.manufacturer_name AS manufacturer_name,
            m.max_discount_percent,
            p.productID,
            p.product_name,
            ROUND(p.retail_price, 2) AS retail_price,
            GROUP_CONCAT(DISTINCT c.category_name
                ORDER BY c.category_name SEPARATOR '/') AS categories
        FROM `Manufacturer` AS m
        JOIN `Product` AS p
            ON m.manufacturerID = p.manufacturerID
        LEFT JOIN `Categorize` AS cat
            ON p.productID = cat.productID
        LEFT JOIN `ProductCategory` AS c
            ON cat.category_name = c.category_name
        WHERE m.manufacturerID = '$selectedManufacturerID'
        GROUP BY
            m.manufacturerID, m.manufacturer_name, m.max_discount_percent,
            p.productID, p.product_name, p.retail_price
        ORDER BY retail_price DESC, p.productID ASC";

        $result = mysqli_query($db, $query);
        include('lib/show_queries.php');

        if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
            // Get manufacturer details from first row
            $firstRow = mysqli_fetch_array($result, MYSQLI_ASSOC);
            $manufacturerDetails = array(
                'manufacturerID' => $firstRow['manufacturerID'],
                'manufacturer_name' => $firstRow['manufacturer_name'],
                'max_discount_percent' => $firstRow['max_discount_percent']
            );

            // Store first product
            $products[] = array(
                'productID' => $firstRow['productID'],
                'product_name' => $firstRow['product_name'],
                'retail_price' => $firstRow['retail_price'],
                'categories' => $firstRow['categories']
            );

            // Get remaining products
            while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
                $products[] = array(
                    'productID' => $row['productID'],
                    'product_name' => $row['product_name'],
                    'retail_price' => $row['retail_price'],
                    'categories' => $row['categories']
                );
            }
        } else {
            array_push($error_msg, "Manufacturer not found");
            $viewDetails = false;
        }
    }
}

// If not viewing details, run main manufacturer report query
$manufacturers = array();
if (!$viewDetails) {
    $query = "SELECT
        m.manufacturerID,
        m.manufacturer_name AS manufacturer_name,
        COUNT(p.productID) AS product_count,
        ROUND(AVG(p.retail_price), 2) AS avg_price,
        ROUND(MIN(p.retail_price), 2) AS min_price,
        ROUND(MAX(p.retail_price), 2) AS max_price,
        ROUND(MAX(p.retail_price) - MIN(p.retail_price), 2) AS price_range
    FROM `Manufacturer` AS m
    JOIN `Product` AS p
        ON m.manufacturerID = p.manufacturerID
    GROUP BY
        m.manufacturerID, m.manufacturer_name
    ORDER BY avg_price DESC
    LIMIT 100";

    $result = mysqli_query($db, $query);
    include('lib/show_queries.php');

    if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $manufacturers[] = $row;
        }
    } else {
        array_push($error_msg, "No manufacturers found");
    }
}

?>

<?php include("lib/header.php"); ?>
<title>Manufacturer Report</title>
</head>

<body>
	<div id="main_container">
    <?php include("lib/menu.php"); ?>

    <div class="center_content">
        <div class="center_left">

            <?php if ($viewDetails && $manufacturerDetails): ?>
                <!-- Manufacturer Details View (Drill-down) -->
                <div class="title_name">Manufacturer Details</div>

                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Manufacturer Information</div>
                        <table>
                            <tr>
                                <td class="item_label">Manufacturer ID</td>
                                <td><?php print $manufacturerDetails['manufacturerID']; ?></td>
                            </tr>
                            <tr>
                                <td class="item_label">Manufacturer Name</td>
                                <td><?php print $manufacturerDetails['manufacturer_name']; ?></td>
                            </tr>
                            <tr>
                                <td class="item_label">Max Discount Percent</td>
                                <td><?php print $manufacturerDetails['max_discount_percent']; ?>%</td>
                            </tr>
                        </table>
                    </div>

                    <div class="profile_section">
                        <div class="subtitle">Products</div>
                        <table class="data_table">
                            <tr>
                                <th>Product ID</th>
                                <th>Product Name</th>
                                <th>Retail Price</th>
                                <th>Categories</th>
                            </tr>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?php print $product['productID']; ?></td>
                                <td><?php print $product['product_name']; ?></td>
                                <td>$<?php print number_format($product['retail_price'], 2); ?></td>
                                <td><?php print $product['categories'] ? $product['categories'] : 'N/A'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <div class="profile_section">
                        <form action="manufacturer_report.php" method="get">
                            <input type="submit" value="Back to Report" class="button"/>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <!-- Main Manufacturer Report View -->
                <div class="title_name">Manufacturer Report</div>

                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Manufacturer Product Statistics (Top 100 by Avg Price)</div>

                        <?php if (count($manufacturers) > 0): ?>
                        <table class="data_table">
                            <tr>
                                <th>Manufacturer ID</th>
                                <th>Manufacturer Name</th>
                                <th>Product Count</th>
                                <th>Avg Price</th>
                                <th>Min Price</th>
                                <th>Max Price</th>
                                <th>Price Range</th>
                                <th>Action</th>
                            </tr>
                            <?php foreach ($manufacturers as $manufacturer): ?>
                            <tr>
                                <td><?php print $manufacturer['manufacturerID']; ?></td>
                                <td><?php print $manufacturer['manufacturer_name']; ?></td>
                                <td><?php print $manufacturer['product_count']; ?></td>
                                <td>$<?php print number_format($manufacturer['avg_price'], 2); ?></td>
                                <td>$<?php print number_format($manufacturer['min_price'], 2); ?></td>
                                <td>$<?php print number_format($manufacturer['max_price'], 2); ?></td>
                                <td>$<?php print number_format($manufacturer['price_range'], 2); ?></td>
                                <td>
                                    <form action="manufacturer_report.php" method="get" style="display:inline;">
                                        <input type="hidden" name="manufacturerID" value="<?php print $manufacturer['manufacturerID']; ?>"/>
                                        <input type="submit" value="View Details" class="button"/>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                        <?php endif; ?>
                    </div>

                    <div class="profile_section">
                        <form action="dashboard.php" method="get">
                            <input type="submit" value="Back to Dashboard" class="button"/>
                        </form>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <?php include("lib/error.php"); ?>

        <div class="clear"></div>
    </div>

    <?php include("lib/footer.php"); ?>

    </div>
</body>
</html>
