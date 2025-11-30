<?php
include('lib/common.php');

// No login required - direct access

$selectedState = isset($_GET['state']) ? $_GET['state'] : '';
$selectedCity = isset($_GET['city']) ? $_GET['city'] : '';
$population = '';
$message = '';

if ($selectedState && $selectedCity) {
    $state_esc = mysqli_real_escape_string($db, $selectedState);
    $city_esc = mysqli_real_escape_string($db, $selectedCity);
    $pop_query = "SELECT population FROM City WHERE city_name = '$city_esc' AND state = '$state_esc';";
    $pop_result = mysqli_query($db, $pop_query);
    if ($pop_result && mysqli_num_rows($pop_result) > 0) {
        $pop_row = mysqli_fetch_assoc($pop_result);
        $population = $pop_row['population'];
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_population'])) {
    $selectedState = $_POST['state'];
    $selectedCity = $_POST['city'];
    $newPopulation = trim($_POST['population']);
    if (ctype_digit($newPopulation) && intval($newPopulation) > 0) {
        $state_esc = mysqli_real_escape_string($db, $selectedState);
        $city_esc = mysqli_real_escape_string($db, $selectedCity);
        $pop_esc = mysqli_real_escape_string($db, $newPopulation);
        $update_query = "UPDATE City SET population = '$pop_esc' WHERE city_name = '$city_esc' AND state = '$state_esc'";
        $update_result = mysqli_query($db, $update_query);
        if ($update_result && mysqli_affected_rows($db) > 0) {
            $message = "Population for $selectedCity, $selectedState updated to $newPopulation.";
            $population = $newPopulation;
        } else {
            $message = "Failed to update population. Please try again.";
        }
    } else {
        $message = "Invalid population value. Please enter a positive integer.";
    }
}

include("lib/header.php");
?>
    <title>GTOnline Update City Population</title>
</head>
<body>
    <div id="main_container">
        <?php include("lib/menu.php"); ?>
        <div class="center_content">
            <div class="center_left">
                <div class="title_name">Update City Population</div>
                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Edit City Population</div>
                        <?php if ($selectedState && $selectedCity && $population !== ''): ?>
                            <form method="POST" action="update_city_population.php?state=<?php echo urlencode($selectedState); ?>&city=<?php echo urlencode($selectedCity); ?>">
                                <input type="hidden" name="state" value="<?php echo htmlspecialchars($selectedState); ?>">
                                <input type="hidden" name="city" value="<?php echo htmlspecialchars($selectedCity); ?>">
                                <table>
                                    <tr>
                                        <td class="item_label">State</td>
                                        <td><?php echo htmlspecialchars($selectedState); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="item_label">City</td>
                                        <td><?php echo htmlspecialchars($selectedCity); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="item_label">Population</td>
                                        <td>
                                            <input type="number" name="population" value="<?php echo htmlspecialchars($population); ?>" min="0">
                                        </td>
                                    </tr>
                                </table>
                                <input type="submit" name="save_population" value="Save" class="fancy_button">
                            </form>
                            <?php if (!empty($message)) echo '<div class="success">' . htmlspecialchars($message) . '</div>'; ?>
                        <?php else: ?>
                            <div>Please select a city from the menu to update its population.</div>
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