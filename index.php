<?php
declare(strict_types=1);

$pageTitle = 'NYC TaxiTrack — Search Trips';
$basePath = '';

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/helpers.php';

const PER_PAGE = 25;

// Summary stats
$stats = ['total' => 0, 'min_date' => null, 'max_date' => null];
try {
    $row = $pdo->query(
        'SELECT COUNT(*) AS c, MIN(pickup_datetime) AS mn, MAX(pickup_datetime) AS mx FROM trips'
    )->fetch();
    if ($row) {
        $stats['total'] = (int) $row['c'];
        $stats['min_date'] = $row['mn'];
        $stats['max_date'] = $row['mx'];
    }
} catch (Throwable $e) {
    $statsError = $e->getMessage();
}

$zones = load_zone_options($pdo);
$payments = load_payment_types($pdo);
$rates = load_rate_codes($pdo);

// Search params (GET)
$pu = isset($_GET['pu_location_id']) && $_GET['pu_location_id'] !== '' ? (int) $_GET['pu_location_id'] : null;
$do = isset($_GET['do_location_id']) && $_GET['do_location_id'] !== '' ? (int) $_GET['do_location_id'] : null;
$dateStart = isset($_GET['date_start']) && $_GET['date_start'] !== '' ? $_GET['date_start'] : null;
$dateEnd = isset($_GET['date_end']) && $_GET['date_end'] !== '' ? $_GET['date_end'] : null;
$payId = isset($_GET['payment_type_id']) && $_GET['payment_type_id'] !== '' ? (int) $_GET['payment_type_id'] : null;
$rateId = isset($_GET['rate_code_id']) && $_GET['rate_code_id'] !== '' ? (int) $_GET['rate_code_id'] : null;
$fareMin = isset($_GET['fare_min']) && $_GET['fare_min'] !== '' ? (float) $_GET['fare_min'] : null;
$fareMax = isset($_GET['fare_max']) && $_GET['fare_max'] !== '' ? (float) $_GET['fare_max'] : null;
$page = max(1, (int) ($_GET['page'] ?? 1));
$doSearch = isset($_GET['search']) || isset($_GET['page']);

$rows = [];
$totalMatches = 0;
$searchError = null;

if ($doSearch) {
    $where = ['1=1'];
    $params = [];

    if ($pu !== null && $pu > 0) {
        $where[] = 't.pu_location_id = ?';
        $params[] = $pu;
    }
    if ($do !== null && $do > 0) {
        $where[] = 't.do_location_id = ?';
        $params[] = $do;
    }
    if ($dateStart !== null) {
        $where[] = 't.pickup_datetime >= ?';
        $params[] = $dateStart . ' 00:00:00';
    }
    if ($dateEnd !== null) {
        $where[] = 't.pickup_datetime < ?';
        $params[] = date('Y-m-d', strtotime($dateEnd . ' +1 day')) . ' 00:00:00';
    }
    if ($payId !== null && $payId > 0) {
        $where[] = 't.payment_type_id = ?';
        $params[] = $payId;
    }
    if ($rateId !== null && $rateId > 0) {
        $where[] = 't.rate_code_id = ?';
        $params[] = $rateId;
    }
    if ($fareMin !== null) {
        $where[] = 't.fare_amount >= ?';
        $params[] = $fareMin;
    }
    if ($fareMax !== null) {
        $where[] = 't.fare_amount <= ?';
        $params[] = $fareMax;
    }

    $sqlWhere = implode(' AND ', $where);
    $countSql = "SELECT COUNT(*) FROM trips t WHERE $sqlWhere";

    $selectSql = "
        SELECT t.trip_id, t.vendor_id, t.pickup_datetime, t.dropoff_datetime, t.passenger_count, t.trip_distance,
               t.pu_location_id, t.do_location_id, t.rate_code_id, t.payment_type_id,
               t.fare_amount, t.tip_amount, t.total_amount,
               pu.zone AS pu_zone, pu.borough AS pu_borough,
               dropoff_z.zone AS do_zone, dropoff_z.borough AS do_borough,
               pt.description AS payment_desc, rc.description AS rate_desc
        FROM trips t
        LEFT JOIN taxi_zones pu ON t.pu_location_id = pu.location_id
        LEFT JOIN taxi_zones dropoff_z ON t.do_location_id = dropoff_z.location_id
        LEFT JOIN payment_types pt ON t.payment_type_id = pt.payment_type_id
        LEFT JOIN rate_codes rc ON t.rate_code_id = rc.rate_code_id
        WHERE $sqlWhere
        ORDER BY t.pickup_datetime DESC NULLS LAST, t.trip_id DESC
        LIMIT " . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE);

    try {
        // #region agent log
        @file_put_contents(__DIR__ . '/debug-27d0db.log', json_encode(['sessionId' => '27d0db', 'hypothesisId' => 'H1', 'location' => 'index.php:search', 'message' => 'pre_execute_sql_check', 'data' => ['reserved_do_alias_in_sql' => str_contains($selectSql, 'taxi_zones do ')]], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND);
        // #endregion
        $cstmt = $pdo->prepare($countSql);
        $cstmt->execute($params);
        $totalMatches = (int) $cstmt->fetchColumn();

        $stmt = $pdo->prepare($selectSql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        // #region agent log
        @file_put_contents(__DIR__ . '/debug-27d0db.log', json_encode(['sessionId' => '27d0db', 'runId' => 'post-fix', 'hypothesisId' => 'H1', 'location' => 'index.php:search', 'message' => 'search_execute_ok', 'data' => ['rowCount' => count($rows), 'totalMatches' => $totalMatches]], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND);
        // #endregion
    } catch (Throwable $e) {
        // #region agent log
        @file_put_contents(__DIR__ . '/debug-27d0db.log', json_encode(['sessionId' => '27d0db', 'hypothesisId' => 'H1', 'location' => 'index.php:search', 'message' => 'search_execute_error', 'data' => ['error' => substr($e->getMessage(), 0, 200)]], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND);
        // #endregion
        $searchError = $e->getMessage();
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card intro-card shadow-sm">
            <div class="card-body">
                <h2 class="h4 card-title">Welcome</h2>
                <p class="card-text mb-2">
                    NYC TaxiTrack lets you search, add, update, and delete Yellow Taxi trip records stored in PostgreSQL.
                    Data comes from the <a href="https://www.nyc.gov/site/tlc/about/tlc-trip-record-data.page" target="_blank" rel="noopener">NYC TLC Trip Record Data</a> program.
                </p>
                <ul class="small mb-0">
                    <li><a href="https://www.nyc.gov/assets/tlc/downloads/pdf/data_dictionary_trip_records_yellow.pdf" target="_blank" rel="noopener">Yellow taxi data dictionary (PDF)</a></li>
                    <li><a href="https://data.cityofnewyork.us/Transportation/2023-Yellow-Taxi-Trip-Data/4b4i-vvec" target="_blank" rel="noopener">NYC Open Data — sample 2023 trips</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mt-3 mt-lg-0">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body">
                <h3 class="h6 text-muted">Summary</h3>
                <?php if (!empty($statsError)): ?>
                    <p class="text-danger small mb-0"><?= h($statsError) ?></p>
                <?php else: ?>
                    <p class="mb-1"><strong><?= number_format($stats['total']) ?></strong> trips loaded</p>
                    <p class="small text-muted mb-0">
                        <?php if ($stats['min_date'] && $stats['max_date']): ?>
                            Date range (pickup): <?= h(substr((string) $stats['min_date'], 0, 10)) ?> — <?= h(substr((string) $stats['max_date'], 0, 10)) ?>
                        <?php else: ?>
                            No trip dates yet
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<h2 class="h4 mb-3">Search &amp; filter trips</h2>
<form method="get" action="index.php" class="card shadow-sm mb-4">
    <div class="card-body row g-3">
        <div class="col-md-6">
            <label class="form-label" for="pu_location_id">Pickup location</label>
            <select name="pu_location_id" id="pu_location_id" class="form-select">
                <option value="">Any</option>
                <?php foreach ($zones as $z): ?>
                    <option value="<?= (int) $z['location_id'] ?>" <?= $pu === $z['location_id'] ? ' selected' : '' ?>><?= h($z['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="do_location_id">Dropoff location</label>
            <select name="do_location_id" id="do_location_id" class="form-select">
                <option value="">Any</option>
                <?php foreach ($zones as $z): ?>
                    <option value="<?= (int) $z['location_id'] ?>" <?= $do === $z['location_id'] ? ' selected' : '' ?>><?= h($z['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="date_start">Start date</label>
            <input type="date" class="form-control" name="date_start" id="date_start" value="<?= h($dateStart ?? '') ?>">
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="date_end">End date</label>
            <input type="date" class="form-control" name="date_end" id="date_end" value="<?= h($dateEnd ?? '') ?>">
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="payment_type_id">Payment type</label>
            <select name="payment_type_id" id="payment_type_id" class="form-select">
                <option value="">Any</option>
                <?php foreach ($payments as $p): ?>
                    <option value="<?= (int) $p['payment_type_id'] ?>" <?= $payId === $p['payment_type_id'] ? ' selected' : '' ?>><?= h($p['description']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="rate_code_id">Rate code</label>
            <select name="rate_code_id" id="rate_code_id" class="form-select">
                <option value="">Any</option>
                <?php foreach ($rates as $r): ?>
                    <option value="<?= (int) $r['rate_code_id'] ?>" <?= $rateId === $r['rate_code_id'] ? ' selected' : '' ?>><?= h($r['description']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="fare_min">Min fare ($)</label>
            <input type="number" step="0.01" min="0" class="form-control" name="fare_min" id="fare_min" value="<?= $fareMin !== null ? h((string) $fareMin) : '' ?>">
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="fare_max">Max fare ($)</label>
            <input type="number" step="0.01" min="0" class="form-control" name="fare_max" id="fare_max" value="<?= $fareMax !== null ? h((string) $fareMax) : '' ?>">
        </div>
        <div class="col-12">
            <input type="hidden" name="search" value="1">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="index.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<?php if ($searchError): ?>
    <div class="alert alert-danger"><?= h($searchError) ?></div>
<?php elseif ($doSearch): ?>
    <p class="text-muted small"><?= number_format($totalMatches) ?> matching trip(s). Page <?= (int) $page ?> of <?= max(1, (int) ceil($totalMatches / PER_PAGE)) ?>.</p>
    <?php if ($totalMatches === 0): ?>
        <p class="text-muted">No trips match your filters.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover table-results">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Pickup</th>
                        <th>Dropoff</th>
                        <th>Passengers</th>
                        <th>Mi</th>
                        <th>Fare</th>
                        <th>Tip</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $t): ?>
                        <tr>
                            <td><?= (int) $t['trip_id'] ?></td>
                            <td><?= h(substr((string) $t['pickup_datetime'], 0, 16)) ?><br><span class="text-muted small"><?= h((string) ($t['pu_zone'] ?? '')) ?></span></td>
                            <td><?= h(substr((string) $t['dropoff_datetime'], 0, 16)) ?><br><span class="text-muted small"><?= h((string) ($t['do_zone'] ?? '')) ?></span></td>
                            <td><?= h((string) ($t['passenger_count'] ?? '')) ?></td>
                            <td><?= h((string) ($t['trip_distance'] ?? '')) ?></td>
                            <td><?= h((string) ($t['fare_amount'] ?? '')) ?></td>
                            <td><?= h((string) ($t['tip_amount'] ?? '')) ?></td>
                            <td><?= h((string) ($t['total_amount'] ?? '')) ?></td>
                            <td><?= h((string) ($t['payment_desc'] ?? '')) ?></td>
                            <td><?= h((string) ($t['rate_desc'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $totalPages = max(1, (int) ceil($totalMatches / PER_PAGE));
        if ($totalPages > 1):
            $qs = $_GET;
            ?>
            <nav aria-label="Results pagination">
                <ul class="pagination">
                    <?php for ($p = 1; $p <= $totalPages; $p++):
                        $qs['page'] = (string) $p;
                        $href = 'index.php?' . http_build_query($qs);
                        ?>
                        <li class="page-item<?= $p === $page ? ' active' : '' ?>">
                            <a class="page-link" href="<?= h($href) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
