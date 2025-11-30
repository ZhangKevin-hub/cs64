
			<div id="header">
                <div class="logo"><img src="img/gtonline_logo.png" style="opacity:0.6;background-color:E9E5E2;" border="0" alt="" title="GT Online Logo"/></div>
			</div>
			
			<div class="nav_bar">
				<ul>
                              <li><a href="dashboard.php" <?php if($current_filename=='dashboard.php') echo "class='active'"; ?>>Dashboard</a></li>
                    <li><a href="manufacturer_report.php" <?php if($current_filename=='manufacturer_report.php') echo "class='active'"; ?>>Manufacturer Report</a></li>
                    <li><a href="category_report.php" <?php if($current_filename=='category_report.php') echo "class='active'"; ?>>Category Report</a></li>
                    <li><a href="Calculate_Speaker_Revenue.php" <?php if($current_filename=='Calculate_Speaker_Revenue.php') echo "class='active'"; ?>>Speaker Revenue</a></li>
                    <li><a href="revenueperstate.php" <?php if($current_filename=='revenueperstate.php') echo "class='active'"; ?>>Revenue per State</a></li>
                    <li><a href="report_groundhog.php" <?php if($current_filename=='report_groundhog.php') echo "class='active'"; ?>>Groundhog Day Report</a></li>
                    <li><a href="topstatevolume.php" <?php if($current_filename=='topstatevolume.php') echo "class='active'"; ?>>Top State Volume</a></li>
                    <li><a href="revenuebypop.php" <?php if($current_filename=='revenuebypop.php') echo "class='active'"; ?>>Revenue by Population</a></li>
                    <li><a href="membership_trends.php" <?php if($current_filename=='membership_trends.php') echo "class='active'"; ?>>Membership Trends</a></li>
                    <li><a href="view_holidays.php" <?php if($current_filename=='view_holidays.php') echo "class='active'"; ?>>View Holidays</a></li>

                    <?php
   
                    $stateCities = array();
                    $state_query = "SELECT DISTINCT state FROM City ORDER BY state ASC;";
                    $state_result = mysqli_query($db, $state_query);
                    if ($state_result) {
                        while ($state_row = mysqli_fetch_assoc($state_result)) {
                            $state = $state_row['state'];
                            $city_query = "SELECT DISTINCT city_name FROM City WHERE state='" . mysqli_real_escape_string($db, $state) . "' ORDER BY city_name ASC;";
                            $city_result = mysqli_query($db, $city_query);
                            $cities = array();
                            if ($city_result) {
                                while ($city_row = mysqli_fetch_assoc($city_result)) {
                                    $cities[] = $city_row['city_name'];
                                }
                            }
                            $stateCities[$state] = $cities;
                        }
                    }
                    ?>

                                        <li class="dropdown" style="position:relative;">
                                            <a href="#" class="dropdown-toggle">Update City Population ▼</a>
                                            <ul class="dropdown-menu" style="display:none; position:absolute; left:0; top:100%; background:#333; color:#fff; border:1px solid #ccc; width:220px; z-index:1000; max-height:200px; overflow-y:auto; overflow-x:hidden; margin:0; padding:0;">
                                                <?php
                                                foreach (array_keys($stateCities) as $state) {
                                                    echo '<li class="dropdown-state" data-state="' . htmlspecialchars($state) . '"><a href="#">' . htmlspecialchars($state) . '</a></li>';
                                                }
                                                ?>
                                            </ul>
                                            <ul class="dropdown-cities" style="display:none; position:absolute; left:0; top:100%; background:#333; color:#fff; border:1px solid #ccc; width:220px; z-index:1001; max-height:200px; overflow-y:auto; overflow-x:hidden; margin:0; padding:0;"></ul>
                                        </li>
                                        <script>
                                        const stateCities = <?php echo json_encode($stateCities, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

                                        document.addEventListener('DOMContentLoaded', function() {
                                            var dropdown = document.querySelector('.dropdown');
                                            var menu = dropdown.querySelector('.dropdown-menu');
                                            var citiesMenu = dropdown.querySelector('.dropdown-cities');
                                            var hideTimeout;
                                            function showMenu() {
                                                menu.style.display = 'block';
                                                citiesMenu.style.display = 'none';
                                            }
                                            function showCities() {
                                                menu.style.display = 'none';
                                                citiesMenu.style.display = 'block';
                                            }
                                            function hideMenus() {
                                                menu.style.display = 'none';
                                                citiesMenu.style.display = 'none';
                                            }
                                            dropdown.addEventListener('mouseenter', function() {
                                                clearTimeout(hideTimeout);
                                                if (menu.style.display === 'none' && citiesMenu.style.display === 'none') showMenu();
                                            });
                                            dropdown.addEventListener('mouseleave', function() {
                                                hideTimeout = setTimeout(hideMenus, 200);
                                            });
                                            menu.addEventListener('mouseenter', function() {
                                                clearTimeout(hideTimeout);
                                            });
                                            menu.addEventListener('mouseleave', function() {
                                                hideTimeout = setTimeout(hideMenus, 200);
                                            });
                                            citiesMenu.addEventListener('mouseenter', function() {
                                                clearTimeout(hideTimeout);
                                            });
                                            citiesMenu.addEventListener('mouseleave', function() {
                                                hideTimeout = setTimeout(hideMenus, 200);
                                            });
                                            menu.querySelectorAll('.dropdown-state').forEach(function(stateItem) {
                                                stateItem.addEventListener('click', function(e) {
                                                    e.preventDefault();
                                                    var state = stateItem.getAttribute('data-state');
                                                    var cities = stateCities[state] || [];
                                                    citiesMenu.innerHTML = '<li><a href="#" class="back-to-states" style="display:block; width:100%; padding:8px 16px; color:#fff; background:#333;">&larr; Back to States</a></li>' +
                                                        cities.map(function(city) {
                                                            var url = 'update_city_population.php?state=' + encodeURIComponent(state) + '&city=' + encodeURIComponent(city);
                                                            return '<li style="display:block; width:100%;"><a href="' + url + '" style="display:block; width:100%; padding:8px 16px; color:#fff; background:#333;">'+city+'</a></li>';
                                                        }).join('');
                                                    showCities();
                                                   
                                                    var backBtn = citiesMenu.querySelector('.back-to-states');
                                                    if (backBtn) {
                                                        backBtn.addEventListener('click', function(ev) {
                                                            ev.preventDefault();
                                                            showMenu();
                                                        });
                                                    }
                                                });
                                            });
                                         
                                            menu.querySelectorAll('.dropdown-state').forEach(function(stateItem) {
                                                stateItem.style.display = 'block';
                                                stateItem.style.width = '100%';
                                                var a = stateItem.querySelector('a');
                                                if (a) {
                                                    a.style.display = 'block';
                                                    a.style.width = '100%';
                                                    a.style.padding = '8px 16px';
                                                    a.style.color = '#fff';
                                                    a.style.background = '#333';
                                                }
                                            });
                                        });
                                        </script>
          
				</ul>
			</div>