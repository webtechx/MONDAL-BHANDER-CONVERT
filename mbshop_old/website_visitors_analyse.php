<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// === Real Data ===
$total_visits    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM website_visiting_user_response"))[0];
$unique_visitors = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(DISTINCT user_ip_address) FROM website_visiting_user_response"))[0];
$today_visitors  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM website_visiting_user_response WHERE DATE(response_date_time) = CURDATE()"))[0];
$total_countries = mysqli_num_rows(mysqli_query($conn, "SELECT DISTINCT user_country FROM website_visiting_user_response WHERE user_country != '' AND user_country != 'Unknown'"));

$top_countries = mysqli_query($conn, "SELECT user_country, COUNT(*) as visits FROM website_visiting_user_response WHERE user_country != '' AND user_country != 'Unknown' GROUP BY user_country ORDER BY visits DESC LIMIT 10");

$devices_q = mysqli_query($conn, "SELECT user_device, COUNT(*) as cnt FROM website_visiting_user_response WHERE user_device != '' AND user_device != 'Unknown' GROUP BY user_device");
$browsers_q = mysqli_query($conn, "SELECT user_browser, COUNT(*) as cnt FROM website_visiting_user_response WHERE user_browser != '' AND user_browser != 'Unknown' GROUP BY user_browser");

// Real locations for GoogleⅬ
$locations = mysqli_query($conn, "SELECT user_lat, user_lon, user_city, user_country, user_ip_address 
                                  FROM website_visiting_user_response 
                                  WHERE user_lat != 'Unknown' AND user_lat != 0 AND user_lon != 0 
                                  ORDER BY response_date_time DESC LIMIT 1000");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Visitors Analyse</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />

    <style>
        #googleMap { height: 480px; width: 100%; border-radius: 8px; margin-bottom: 20px; }
        .info-window { font-size: 13px; padding: 8px; }
    </style>
</head>

<body class="fixed-navbar">
    <div class="page-wrapper">
         <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html">
                    <span class="brand">Mondal Bhander</span>
                    <span class="brand-mini">M</span>
                </a>
            </div>
            <div class="flexbox flex-1">
                <!-- START TOP-LEFT TOOLBAR-->
                <ul class="nav navbar-toolbar">
                    <li>
                        <a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a>
                    </li>
                    <li class="header-name">
                        <h5><b>View All Invoices</b></h5>
                    </li>
                </ul>
                <!-- END TOP-LEFT TOOLBAR-->
                <!-- START TOP-RIGHT TOOLBAR-->
                <ul class="nav navbar-toolbar">
                    <li class="dropdown dropdown-user">
                        <a class="nav-link dropdown-toggle link" data-toggle="dropdown">
                            <img src="dashboard-source/assets/img/admin-avatar.png" />
                            <span>Admin</span>
                            <i class="fa fa-angle-down m-l-5"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="logout"><i class="fa fa-power-off"></i>Logout</a>
                        </ul>
                    </li>
                </ul>
                <!-- END TOP-RIGHT TOOLBAR-->
            </div>
        </header>
        <?php include 'dashboard_header.php'; ?>

        <div class="content-wrapper">
            <div class="page-content fade-in-up">

                <!-- Stats Cards -->
                <div class="row">
                    <div class="col-lg-3 col-md-6">
                        <div class="ibox bg-success color-white widget-stat">
                            <div class="ibox-body">
                                <h2 class="m-b-5 font-strong"><?php echo number_format($total_visits); ?></h2>
                                <div class="m-b-5">TOTAL VISITORS</div>
                                <i class="ti-world widget-stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="ibox bg-info color-white widget-stat">
                            <div class="ibox-body">
                                <h2 class="m-b-5 font-strong"><?php echo number_format($unique_visitors); ?></h2>
                                <div class="m-b-5">UNIQUE VISITORS</div>
                                <i class="ti-bar-chart widget-stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="ibox bg-purple color-white widget-stat">
                            <div class="ibox-body">
                                <h2 class="m-b-5 font-strong"><?php echo number_format($today_visitors); ?></h2>
                                <div class="m-b-5">TODAY'S VISITORS</div>
                                <i class="ti-timer widget-stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="ibox bg-warning color-white widget-stat">
                            <div class="ibox-body">
                                <h2 class="m-b-5 font-strong"><?php echo $total_countries; ?></h2>
                                <div class="m-b-5">COUNTRIES</div>
                                <i class="ti-flag widget-stat-icon"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Google Map + Country Table -->
                <div class="row mt-5">
                    <div class="col-lg-8">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Live Visitor Locations (Google Maps)</div>
                            </div>
                            <div class="ibox-body">
                                <div id="googleMap"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Top Countries</div>
                            </div>
                            <div class="ibox-body">
                                <table class="table table-striped">
                                    <thead><tr><th>Country</th><th>Visits</th></tr></thead>
                                    <tbody>
                                        <?php while($c = mysqli_fetch_assoc($top_countries)): 
                                            $code = ($c['user_country']=='United States') ? 'us' : strtolower(substr($c['user_country'],0,2));
                                        ?>
                                        <tr>
                                            <td><img src="https://flagcdn.com/16x12/<?php echo $code; ?>.png" class="m-r-5"> <?php echo htmlspecialchars($c['user_country']); ?></td>
                                            <td><strong><?php echo number_format($c['visits']); ?></strong></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div class="row mt-5">
                    <div class="col-lg-6">
                        <div class="ibox">
                            <div class="ibox-head"><div class="ibox-title">Device Usage</div></div>
                            <div class="ibox-body">
                                <canvas id="deviceChart" height="280"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="ibox">
                            <div class="ibox-head"><div class="ibox-title">Browser Share</div></div>
                            <div class="ibox-body">
                                <canvas id="browserChart" height="280"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <?php include 'dashboard_footer.php'; ?>
        </div>
    </div>

    <!-- All Required Scripts -->
    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js"></script>
    <script src="dashboard-source/assets/js/app.min.js"></script>

    <!-- Google Maps with your key -->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCRlDz2k3apXPr8B0J24G8ka6gbvq6InAU&callback=initMap" async defer></script>

    <!-- FINAL WORKING SCRIPT -->
    <script>
    function initMap() {
        const map = new google.maps.Map(document.getElementById("googleMap"), {
            zoom: 2,
            center: { lat: 20, lng: 0 },
            mapTypeId: "terrain"
        });

        const markers = <?php
            $data = [];
            mysqli_data_seek($locations, 0);
            while ($loc = mysqli_fetch_assoc($locations)) {
                if (!empty($loc['user_lat']) && !empty($loc['user_lon'])) {
                    $data[] = [
                        'lat' => floatval($loc['user_lat']),
                        'lng' => floatval($loc['user_lon']),
                        'city' => $loc['user_city'] ?: 'Unknown City',
                        'country' => $loc['user_country'] ?? 'Unknown',
                        'ip' => $loc['user_ip_address'] ?? 'N/A'
                    ];
                }
            }
            echo json_encode($data, JSON_UNESCAPED_UNICODE) ?: '[]';
        ?>;

        if (markers.length === 0) return;

        const bounds = new google.maps.LatLngBounds();
        markers.forEach(p => {
            const marker = new google.maps.Marker({
                position: { lat: p.lat, lng: p.lng },
                map: map,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 8.5,
                    fillColor: "#e91e63",
                    fillOpacity: 0.9,
                    strokeColor: "#fff",
                    strokeWeight: 2.5
                }
            });

            const info = `<div class="info-window">
                <strong>${p.city}</strong><br>${p.country}<br>
                <small style="color:#666">IP: ${p.ip}</small>
            </div>`;
            const infowindow = new google.maps.InfoWindow({ content: info });
            marker.addListener("click", () => infowindow.open(map, marker));
            bounds.extend({ lat: p.lat, lng: p.lng });
        });

        map.fitBounds(bounds);
        if (markers.length > 1 && map.getZoom() > 10) map.setZoom(10);
    }

    // Charts – NOW WORKING PERFECTLY
    $(document).ready(function() {
        // Device Chart
        new Chart(document.getElementById('deviceChart'), {
            type: 'doughnut',
            data: {
                labels: [<?php mysqli_data_seek($devices_q,0); while($d=mysqli_fetch_assoc($devices_q)) { echo "'".addslashes($d['user_device'])."',"; } ?>],
                datasets: [{
                    data: [<?php mysqli_data_seek($devices_q,0); while($d=mysqli_fetch_assoc($devices_q)) { echo $d['cnt'].','; } ?>],
                    backgroundColor: ['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF','#FF9F40','#C9CBCF']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // Browser Chart
        new Chart(document.getElementById('browserChart'), {
            type: 'doughnut',
            data: {
                labels: [<?php mysqli_data_seek($browsers_q,0); while($b=mysqli_fetch_assoc($browsers_q)) { echo "'".addslashes($b['user_browser'])."',"; } ?>],
                datasets: [{
                    data: [<?php mysqli_data_seek($browsers_q,0); while($b=mysqli_fetch_assoc($browsers_q)) { echo $b['cnt'].','; } ?>],
                    backgroundColor: ['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    });
    </script>
</body>
</html>