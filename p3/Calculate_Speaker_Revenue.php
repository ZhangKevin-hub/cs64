<?php
// Calculate_Speaker_Revenue.php
// Report 3 – Actual versus Predicted Revenue for Speaker units

include('lib/common.php');

// No login required - direct access

/*
 * SQL 说明：
 *  - 只取 Speaker 类别的产品
 *  - Sold 记录所有销售；OnSale 记录折扣信息（productID, date, discount）
 *  - ActualRevenue: 折扣日用折后价，其它日期用零售价
 *  - PredictedRevenue: 假设从不打折，折扣日销量乘 0.75，价格都用零售价
 *  - Difference = ActualRevenue - PredictedRevenue
 */

// 主查询
$query = "
SELECT
    p.productID,
    p.product_name,
    p.retail_price,
    SUM(s.quantity) AS total_units_sold,
    SUM(CASE WHEN os.discount IS NOT NULL THEN s.quantity ELSE 0 END) AS units_sold_at_discount,
    SUM(CASE WHEN os.discount IS NULL THEN s.quantity ELSE 0 END) AS units_sold_at_retail,
    -- Actual Revenue: 真正卖出去的钱（折扣日按折后价）
    SUM(
        (
            CASE
                WHEN os.discount IS NULL
                    THEN p.retail_price
                ELSE p.retail_price * (1 - os.discount / 100.0)
            END
        ) * s.quantity
    ) AS actual_revenue,
    -- Predicted Revenue: 假如从来不打折，折扣日销量只有原来的 75%，但价格都是零售价
    SUM(
        p.retail_price *
        (
            CASE
                WHEN os.discount IS NOT NULL
                    THEN s.quantity * 0.75
                ELSE s.quantity
            END
        )
    ) AS predicted_revenue,
    -- Difference = Actual - Predicted
    SUM(
        (
            CASE
                WHEN os.discount IS NULL
                    THEN p.retail_price
                ELSE p.retail_price * (1 - os.discount / 100.0)
            END
        ) * s.quantity
    ) -
    SUM(
        p.retail_price *
        (
            CASE
                WHEN os.discount IS NOT NULL
                    THEN s.quantity * 0.75
                ELSE s.quantity
            END
        )
    ) AS difference
FROM Product p
JOIN Categorize c
    ON c.productID = p.productID
JOIN Sold s
    ON s.productID = p.productID
LEFT JOIN OnSale os
    ON os.productID = s.productID
   AND os.date = s.date
WHERE c.category_name = 'Speaker'
GROUP BY p.productID, p.product_name, p.retail_price
HAVING ABS(difference) > 5000
ORDER BY difference DESC
";

$result = mysqli_query($db, $query);
include('lib/show_queries.php');

$rows = [];

if ($result === false) {
    array_push(
        $error_msg,
        "SQL ERROR: Speaker Revenue Report query failed. <br>" .
        __FILE__ . " line:" . __LINE__ . "<br>" .
        mysqli_error($db)
    );
} else {
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $rows[] = $row;
        }
    } else {
        array_push(
            $error_msg,
            "No Speaker products found with |difference| > 5000.<br>" .
            "Check that the 'Speaker' category exists in Categorize and that there are sales records."
        );
    }
    mysqli_free_result($result);
}
?>

<?php include("lib/header.php"); ?>
    <title>Speaker Revenue Report</title>
</head>

<body>
<div id="main_container">
    <?php include("lib/menu.php"); ?>

    <div class="center_content">
        <div class="center_left">
            <div class="title_name">Speaker Revenue Report</div>

            <div class="features">
                <div class="profile_section">
                    <div class="subtitle">
                        Actual vs. Predicted Revenue (Speaker Category Only)
                    </div>

                    <?php if (count($rows) == 0) { ?>
                        <p>No qualifying Speaker products found for this report.</p>
                    <?php } else { ?>
                        <table>
                            <tr>
                                <td class="heading">Product ID</td>
                                <td class="heading">Product Name</td>
                                <td class="heading">Retail Price</td>
                                <td class="heading">Total Units Sold</td>
                                <td class="heading">Units Sold at Discount</td>
                                <td class="heading">Units Sold at Retail</td>
                                <td class="heading">Actual Revenue</td>
                                <td class="heading">Predicted Revenue</td>
                                <td class="heading">Difference (Actual - Predicted)</td>
                            </tr>

                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['productID']); ?></td>
                                    <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                    <td><?php echo '$' . number_format((float)$row['retail_price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($row['total_units_sold']); ?></td>
                                    <td><?php echo htmlspecialchars($row['units_sold_at_discount']); ?></td>
                                    <td><?php echo htmlspecialchars($row['units_sold_at_retail']); ?></td>
                                    <td><?php echo '$' . number_format((float)$row['actual_revenue'], 2); ?></td>
                                    <td><?php echo '$' . number_format((float)$row['predicted_revenue'], 2); ?></td>
                                    <td><?php echo '$' . number_format((float)$row['difference'], 2); ?></td>
                                </tr>
                            <?php } ?>
                        </table>
                    <?php } ?>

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
