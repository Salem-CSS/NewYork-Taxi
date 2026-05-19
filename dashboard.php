<?php
declare(strict_types=1);

$pageTitle = 'Dashboard — NYC TaxiTrack';
$basePath = '';

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/helpers.php';

$dateStart = isset($_GET['date_start']) && $_GET['date_start'] !== '' ? $_GET['date_start'] : null;
$dateEnd = isset($_GET['date_end']) && $_GET['date_end'] !== '' ? $_GET['date_end'] : null;

$where = '1=1';
$params = [];
if ($dateStart !== null) {
    $where .= ' AND t.pickup_datetime >= ?';
    $params[] = $dateStart . ' 00:00:00';
}
if ($dateEnd !== null) {
    $where .= ' AND t.pickup_datetime < ?';
    $params[] = date('Y-m-d', strtotime($dateEnd . ' +1 day')) . ' 00:00:00';
}

$totalTrips = 0;
$avgFare = 0.0;
$topPu = [];
$topDo = [];
$byPayment = [];
$byRate = [];
$byBorough = [];
$daily = [];
$dashError = null;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(AVG(t.fare_amount), 0) AS af FROM trips t WHERE $where");
    $stmt->execute($params);
    $row = $stmt->fetch();
    $totalTrips = (int) ($row['c'] ?? 0);
    $avgFare = (float) ($row['af'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT t.pu_location_id AS lid, tz.zone AS label, COUNT(*) AS cnt
        FROM trips t
        LEFT JOIN taxi_zones tz ON t.pu_location_id = tz.location_id
        WHERE $where
        GROUP BY t.pu_location_id, tz.zone
        ORDER BY cnt DESC
        LIMIT 10
    ");
    $stmt->execute($params);
    $topPu = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT t.do_location_id AS lid, tz.zone AS label, COUNT(*) AS cnt
        FROM trips t
        LEFT JOIN taxi_zones tz ON t.do_location_id = tz.location_id
        WHERE $where
        GROUP BY t.do_location_id, tz.zone
        ORDER BY cnt DESC
        LIMIT 10
    ");
    $stmt->execute($params);
    $topDo = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT pt.description AS label, COUNT(*) AS cnt
        FROM trips t
        JOIN payment_types pt ON t.payment_type_id = pt.payment_type_id
        WHERE $where
        GROUP BY pt.payment_type_id, pt.description
        ORDER BY cnt DESC
    ");
    $stmt->execute($params);
    $byPayment = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT rc.description AS label, COUNT(*) AS cnt
        FROM trips t
        JOIN rate_codes rc ON t.rate_code_id = rc.rate_code_id
        WHERE $where
        GROUP BY rc.rate_code_id, rc.description
        ORDER BY cnt DESC
    ");
    $stmt->execute($params);
    $byRate = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT COALESCE(tz.borough, 'Unknown') AS borough, AVG(t.trip_distance) AS avg_dist
        FROM trips t
        LEFT JOIN taxi_zones tz ON t.pu_location_id = tz.location_id
        WHERE $where
        GROUP BY tz.borough
        ORDER BY borough
    ");
    $stmt->execute($params);
    $byBorough = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT (t.pickup_datetime::date) AS d, COUNT(*) AS cnt
        FROM trips t
        WHERE $where AND t.pickup_datetime IS NOT NULL
        GROUP BY (t.pickup_datetime::date)
        ORDER BY d
    ");
    $stmt->execute($params);
    $daily = $stmt->fetchAll();
} catch (Throwable $e) {
    $dashError = $e->getMessage();
}

require __DIR__ . '/includes/header.php';
?>

<h2 class="h4 mb-3">Dashboard</h2>
<p class="text-muted">Summary statistics for trips in the database. Optionally limit by pickup date range.</p>

<form method="get" action="dashboard.php" class="row g-3 mb-4 align-items-end">
    <div class="col-md-3">
        <label class="form-label" for="date_start">Start date</label>
        <input type="date" name="date_start" id="date_start" class="form-control" value="<?= h($dateStart ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="date_end">End date</label>
        <input type="date" name="date_end" id="date_end" class="form-control" value="<?= h($dateEnd ?? '') ?>">
    </div>
    <div class="col-md-6">
        <button type="submit" class="btn btn-primary">Apply range</button>
        <a href="dashboard.php" class="btn btn-outline-secondary">Clear</a>
    </div>
</form>

<?php if ($dashError): ?>
    <div class="alert alert-danger"><?= h($dashError) ?></div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h6 text-muted">Total trips</h3>
                    <p class="display-6 mb-0"><?= number_format($totalTrips) ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h6 text-muted">Average fare amount</h3>
                    <p class="display-6 mb-0">$<?= number_format($avgFare, 2) ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <h3 class="h6">Top 10 pickup zones</h3>
            <canvas id="chartTopPu" height="220"></canvas>
        </div>
        <div class="col-lg-6">
            <h3 class="h6">Top 10 dropoff zones</h3>
            <canvas id="chartTopDo" height="220"></canvas>
        </div>
        <div class="col-lg-6">
            <h3 class="h6">Trips by payment type</h3>
            <canvas id="chartPayment" height="240"></canvas>
        </div>
        <div class="col-lg-6">
            <h3 class="h6">Trips by rate code</h3>
            <canvas id="chartRate" height="240"></canvas>
        </div>
        <div class="col-lg-6">
            <h3 class="h6">Average trip distance by borough (pickup)</h3>
            <canvas id="chartBorough" height="260"></canvas>
        </div>
        <div class="col-lg-6">
            <h3 class="h6">Daily trip volume</h3>
            <canvas id="chartDaily" height="260"></canvas>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
    <script>
    (function () {
        const topPu = <?= json_encode(array_map(static function ($r) {
            return ['label' => ($r['label'] ?? 'ID ' . $r['lid']), 'cnt' => (int) $r['cnt']];
        }, $topPu), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const topDo = <?= json_encode(array_map(static function ($r) {
            return ['label' => ($r['label'] ?? 'ID ' . $r['lid']), 'cnt' => (int) $r['cnt']];
        }, $topDo), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const pay = <?= json_encode(array_map(static function ($r) {
            return ['label' => $r['label'], 'cnt' => (int) $r['cnt']];
        }, $byPayment), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const rate = <?= json_encode(array_map(static function ($r) {
            return ['label' => $r['label'], 'cnt' => (int) $r['cnt']];
        }, $byRate), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const borough = <?= json_encode(array_map(static function ($r) {
            return ['label' => $r['borough'], 'avg' => round((float) $r['avg_dist'], 2)];
        }, $byBorough), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const daily = <?= json_encode(array_map(static function ($r) {
            return ['d' => $r['d'], 'cnt' => (int) $r['cnt']];
        }, $daily), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        const barOpts = { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } } };

        new Chart(document.getElementById('chartTopPu'), {
            type: 'bar',
            data: {
                labels: topPu.map(function (x) { return String(x.label).substring(0, 24); }),
                datasets: [{ label: 'Trips', data: topPu.map(function (x) { return x.cnt; }), backgroundColor: 'rgba(13, 110, 253, 0.7)' }]
            },
            options: barOpts
        });
        new Chart(document.getElementById('chartTopDo'), {
            type: 'bar',
            data: {
                labels: topDo.map(function (x) { return String(x.label).substring(0, 24); }),
                datasets: [{ label: 'Trips', data: topDo.map(function (x) { return x.cnt; }), backgroundColor: 'rgba(25, 135, 84, 0.7)' }]
            },
            options: barOpts
        });
        new Chart(document.getElementById('chartPayment'), {
            type: 'pie',
            data: {
                labels: pay.map(function (x) { return x.label; }),
                datasets: [{ data: pay.map(function (x) { return x.cnt; }) }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
        new Chart(document.getElementById('chartRate'), {
            type: 'bar',
            data: {
                labels: rate.map(function (x) { return x.label; }),
                datasets: [{ label: 'Trips', data: rate.map(function (x) { return x.cnt; }), backgroundColor: 'rgba(111, 66, 193, 0.7)' }]
            },
            options: { ...barOpts, scales: { x: { ticks: { maxRotation: 45, minRotation: 0 } } } }
        });
        new Chart(document.getElementById('chartBorough'), {
            type: 'bar',
            data: {
                labels: borough.map(function (x) { return x.label; }),
                datasets: [{ label: 'Avg mi', data: borough.map(function (x) { return x.avg; }), backgroundColor: 'rgba(220, 53, 69, 0.7)' }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
        new Chart(document.getElementById('chartDaily'), {
            type: 'line',
            data: {
                labels: daily.map(function (x) { return x.d; }),
                datasets: [{ label: 'Trips', data: daily.map(function (x) { return x.cnt; }), borderColor: 'rgb(13, 110, 253)', fill: false, tension: 0.1 }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });
    })();
    </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
