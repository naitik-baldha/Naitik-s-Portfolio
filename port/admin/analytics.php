<?php
/**
 * Visitor Analytics Dashboard - Naitik S. Baldha Personal Portfolio
 * Aggregates logs and draws graphs using Chart.js.
 */

require_once 'includes/header.php';

$filter = $_GET['filter'] ?? '30_days';

// Map intervals for MySQL query filters
$interval = '30 DAY';
$trendGroup = '%Y-%m-%d';
if ($filter === 'today') {
    $interval = '1 DAY';
    $trendGroup = '%H:00';
} elseif ($filter === '7_days') {
    $interval = '7 DAY';
    $trendGroup = '%Y-%m-%d';
} elseif ($filter === '12_months') {
    $interval = '12 MONTH';
    $trendGroup = '%Y-%m';
} elseif ($filter === 'all_time') {
    $interval = '10 YEAR';
    $trendGroup = '%Y-%m';
}

try {
    // 1. Fetch Overview Statistics
    $whereClause = ($filter === 'all_time') ? "1=1" : "first_visit >= NOW() - INTERVAL $interval";
    $viewWhereClause = ($filter === 'all_time') ? "1=1" : "viewed_at >= NOW() - INTERVAL $interval";
    $dwnWhereClause = ($filter === 'all_time') ? "1=1" : "downloaded_at >= NOW() - INTERVAL $interval";

    $uniques = $pdo->query("SELECT COUNT(*) FROM visitors WHERE $whereClause")->fetchColumn();
    $pageviews = $pdo->query("SELECT COUNT(*) FROM analytics WHERE $viewWhereClause")->fetchColumn();
    $downloads = $pdo->query("SELECT COUNT(*) FROM downloads WHERE $dwnWhereClause")->fetchColumn();
    
    // 2. Fetch Device Distribution
    $deviceQuery = $pdo->query("SELECT device_type, COUNT(*) as count FROM visitors WHERE $whereClause GROUP BY device_type");
    $devicesData = ['Desktop' => 0, 'Laptop' => 0, 'Mobile' => 0, 'Tablet' => 0, 'Smart TV' => 0, 'Other' => 0];
    while ($r = $deviceQuery->fetch()) {
        $devicesData[$r['device_type']] = (int)$r['count'];
    }
    
    // 3. Fetch Browser Distribution
    $browserQuery = $pdo->query("SELECT browser, COUNT(*) as count FROM visitors WHERE $whereClause GROUP BY browser");
    $browsersData = ['Chrome' => 0, 'Edge' => 0, 'Firefox' => 0, 'Safari' => 0, 'Opera' => 0, 'Other' => 0];
    while ($r = $browserQuery->fetch()) {
        $browsersData[$r['browser']] = (int)$r['count'];
    }
    
    // 4. Fetch Operating System Distribution
    $osQuery = $pdo->query("SELECT os, COUNT(*) as count FROM visitors WHERE $whereClause GROUP BY os");
    $osData = ['Windows' => 0, 'Linux' => 0, 'Android' => 0, 'iOS' => 0, 'macOS' => 0, 'Other' => 0];
    while ($r = $osQuery->fetch()) {
        $osData[$r['os']] = (int)$r['count'];
    }
    
    // 5. Fetch Trends Data (Visitor Timeline)
    $trendLabels = [];
    $trendViews = [];
    $trendUniques = [];
    
    // Uniques Trend
    $uTrend = $pdo->query("SELECT DATE_FORMAT(first_visit, '$trendGroup') as label, COUNT(*) as count FROM visitors WHERE $whereClause GROUP BY label ORDER BY label ASC LIMIT 30")->fetchAll();
    // Views Trend
    $vTrend = $pdo->query("SELECT DATE_FORMAT(viewed_at, '$trendGroup') as label, COUNT(*) as count FROM analytics WHERE $viewWhereClause GROUP BY label ORDER BY label ASC LIMIT 30")->fetchAll();
    
    // Format trend data mapping
    $mappedViews = [];
    foreach ($vTrend as $vt) {
        $mappedViews[$vt['label']] = (int)$vt['count'];
    }
    
    foreach ($uTrend as $ut) {
        $lbl = $ut['label'];
        $trendLabels[] = $lbl;
        $trendUniques[] = (int)$ut['count'];
        $trendViews[] = $mappedViews[$lbl] ?? 0;
    }
    
    // 6. Fetch Downloads Trend
    $dLabels = [];
    $dCounts = [];
    $dTrend = $pdo->query("SELECT DATE_FORMAT(downloaded_at, '$trendGroup') as label, COUNT(*) as count FROM downloads WHERE $dwnWhereClause GROUP BY label ORDER BY label ASC LIMIT 30")->fetchAll();
    foreach ($dTrend as $dt) {
        $dLabels[] = $dt['label'];
        $dCounts[] = (int)$dt['count'];
    }

} catch (PDOException $e) {
    die("Database Query Error: " . $e->getMessage());
}
?>

<!-- Import Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="fw-bold mb-1" style="color: #1e293b;">Visitor Analytics</h2>
        <p class="text-muted">Track device configurations, visitor trends, browser, and download rates.</p>
    </div>
    <!-- Filters selector -->
    <div class="col-md-6 text-md-end">
        <div class="btn-group rounded-pill overflow-hidden shadow-sm" role="group">
            <a href="analytics.php?filter=today" class="btn btn-sm btn-white border <?php echo $filter === 'today' ? 'bg-primary text-white' : 'bg-white'; ?> px-3 py-2">Today</a>
            <a href="analytics.php?filter=7_days" class="btn btn-sm btn-white border <?php echo $filter === '7_days' ? 'bg-primary text-white' : 'bg-white'; ?> px-3 py-2">7 Days</a>
            <a href="analytics.php?filter=30_days" class="btn btn-sm btn-white border <?php echo $filter === '30_days' ? 'bg-primary text-white' : 'bg-white'; ?> px-3 py-2">30 Days</a>
            <a href="analytics.php?filter=12_months" class="btn btn-sm btn-white border <?php echo $filter === '12_months' ? 'bg-primary text-white' : 'bg-white'; ?> px-3 py-2">12 Mos</a>
            <a href="analytics.php?filter=all_time" class="btn btn-sm btn-white border <?php echo $filter === 'all_time' ? 'bg-primary text-white' : 'bg-white'; ?> px-3 py-2">All Time</a>
        </div>
    </div>
</div>

<!-- Key Stat Cards -->
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="admin-card p-4 text-center">
            <h5 class="text-muted small fw-bold text-uppercase mb-2">Total Page Views</h5>
            <h1 class="fw-extrabold text-primary mb-0"><?php echo $pageviews; ?></h1>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-card p-4 text-center">
            <h5 class="text-muted small fw-bold text-uppercase mb-2">Unique Visitors</h5>
            <h1 class="fw-extrabold text-success mb-0"><?php echo $uniques; ?></h1>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-card p-4 text-center">
            <h5 class="text-muted small fw-bold text-uppercase mb-2">File Downloads</h5>
            <h1 class="fw-extrabold text-warning mb-0"><?php echo $downloads; ?></h1>
        </div>
    </div>
</div>

<!-- Charts Grid -->
<div class="row g-4">
    <!-- Visitor trends -->
    <div class="col-lg-8">
        <div class="admin-card" style="height: 400px;">
            <h5 class="fw-bold mb-4">Visitor Trends</h5>
            <div style="height: 300px; position: relative;">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Devices Distribution -->
    <div class="col-lg-4">
        <div class="admin-card" style="height: 400px;">
            <h5 class="fw-bold mb-4">Device Usage</h5>
            <div style="height: 280px; position: relative;">
                <canvas id="deviceChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Browser distributions -->
    <div class="col-lg-6">
        <div class="admin-card" style="height: 400px;">
            <h5 class="fw-bold mb-4">Browsers Used</h5>
            <div style="height: 300px; position: relative;">
                <canvas id="browserChart"></canvas>
            </div>
        </div>
    </div>

    <!-- OS distribution -->
    <div class="col-lg-6">
        <div class="admin-card" style="height: 400px;">
            <h5 class="fw-bold mb-4">Operating Systems</h5>
            <div style="height: 280px; position: relative;">
                <canvas id="osChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Downloads timeline -->
    <div class="col-12">
        <div class="admin-card" style="height: 380px;">
            <h5 class="fw-bold mb-4">Downloads Over Time</h5>
            <div style="height: 280px; position: relative;">
                <canvas id="downloadChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Inject DB variables to JS for Chart initialization -->
<script>
window.analyticsData = {
    devices: <?php echo json_encode($devicesData); ?>,
    browsers: <?php echo json_encode($browsersData); ?>,
    os: <?php echo json_encode($osData); ?>,
    trends: {
        labels: <?php echo json_encode($trendLabels); ?>,
        views: <?php echo json_encode($trendViews); ?>,
        uniques: <?php echo json_encode($trendUniques); ?>
    },
    downloadsTrend: {
        labels: <?php echo json_encode($dLabels); ?>,
        counts: <?php echo json_encode($dCounts); ?>
    }
};
</script>

<?php
require_once 'includes/footer.php';
?>
