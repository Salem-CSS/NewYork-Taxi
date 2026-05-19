<?php
declare(strict_types=1);

$pageTitle = 'Delete Trip — NYC TaxiTrack';
$basePath = '';

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/helpers.php';

$zones = load_zone_options($pdo);

$previewRows = [];
$searchError = null;
$deleteMessage = null;
$deleteError = null;
$criteriaError = null;

$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
    || ((string) ($_POST['_ajax'] ?? '') === '1');

// POST: execute delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $ids = isset($_POST['trip_ids']) && is_array($_POST['trip_ids'])
        ? array_values(array_filter(array_map('intval', $_POST['trip_ids']), static fn ($n) => $n > 0))
        : [];
    if ($ids === []) {
        $deleteError = 'No trips selected.';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(422);
            echo json_encode([
                'ok' => false,
                'message' => $deleteError,
            ], JSON_UNESCAPED_SLASHES);
            exit;
        }
    } else {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        try {
            $stmt = $pdo->prepare("DELETE FROM trips WHERE trip_id IN ($placeholders)");
            $stmt->execute($ids);
            $deleted = $stmt->rowCount();
            $deleteMessage = "Successfully deleted {$deleted} record(s).";
            $previewRows = [];
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'message' => $deleteMessage,
                    'deleted' => (int) $deleted,
                    'trip_ids' => $ids,
                ], JSON_UNESCAPED_SLASHES);
                exit;
            }
        } catch (Throwable $e) {
            $deleteError = $e->getMessage();
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(500);
                echo json_encode([
                    'ok' => false,
                    'message' => $deleteError,
                ], JSON_UNESCAPED_SLASHES);
                exit;
            }
        }
    }
}

// GET: search preview
$tripId = isset($_GET['trip_id']) && $_GET['trip_id'] !== '' ? (int) $_GET['trip_id'] : 0;
$dateStart = isset($_GET['date_start']) && $_GET['date_start'] !== '' ? $_GET['date_start'] : null;
$dateEnd = isset($_GET['date_end']) && $_GET['date_end'] !== '' ? $_GET['date_end'] : null;
$pu = isset($_GET['pu_location_id']) && $_GET['pu_location_id'] !== '' ? (int) $_GET['pu_location_id'] : 0;
$do = isset($_GET['do_location_id']) && $_GET['do_location_id'] !== '' ? (int) $_GET['do_location_id'] : 0;
$didSearch = isset($_GET['search']);

if ($didSearch) {
    $hasCriteria = $tripId > 0
        || $dateStart !== null
        || $dateEnd !== null
        || $pu > 0
        || $do > 0;
    if (!$hasCriteria) {
        $criteriaError = 'Enter a trip ID or at least one filter (date range and/or locations). Mass deletion without criteria is not allowed.';
    } else {
        $where = ['1=1'];
        $params = [];
        if ($tripId > 0) {
            $where[] = 't.trip_id = ?';
            $params[] = $tripId;
        }
        if ($dateStart !== null) {
            $where[] = 't.pickup_datetime >= ?';
            $params[] = $dateStart . ' 00:00:00';
        }
        if ($dateEnd !== null) {
            $where[] = 't.pickup_datetime < ?';
            $params[] = date('Y-m-d', strtotime($dateEnd . ' +1 day')) . ' 00:00:00';
        }
        if ($pu > 0) {
            $where[] = 't.pu_location_id = ?';
            $params[] = $pu;
        }
        if ($do > 0) {
            $where[] = 't.do_location_id = ?';
            $params[] = $do;
        }
        $sqlWhere = implode(' AND ', $where);
        $sql = "
            SELECT t.trip_id, t.pickup_datetime, t.dropoff_datetime, t.fare_amount, t.total_amount,
                   pu.zone AS pu_zone, dropoff_z.zone AS do_zone
            FROM trips t
            LEFT JOIN taxi_zones pu ON t.pu_location_id = pu.location_id
            LEFT JOIN taxi_zones dropoff_z ON t.do_location_id = dropoff_z.location_id
            WHERE $sqlWhere
            ORDER BY t.trip_id
            LIMIT 500
        ";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $previewRows = $stmt->fetchAll();
        } catch (Throwable $e) {
            $searchError = $e->getMessage();
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h2 class="h4 mb-3">Delete trip(s)</h2>
<p class="text-muted">Search by trip ID and/or filters, preview matches, select rows, then confirm deletion.</p>

<div id="deleteResponse"></div>

<?php if ($deleteMessage): ?>
    <div class="alert alert-success"><?= h($deleteMessage) ?></div>
<?php endif; ?>
<?php if ($deleteError): ?>
    <div class="alert alert-danger"><?= h($deleteError) ?></div>
<?php endif; ?>
<?php if ($criteriaError): ?>
    <div class="alert alert-warning"><?= h($criteriaError) ?></div>
<?php endif; ?>
<?php if ($searchError): ?>
    <div class="alert alert-danger"><?= h($searchError) ?></div>
<?php endif; ?>

<form method="get" action="delete.php" class="card shadow-sm mb-4">
    <div class="card-body row g-3">
        <div class="col-md-3">
            <label class="form-label" for="trip_id">Trip ID</label>
            <input type="number" name="trip_id" id="trip_id" class="form-control" min="1" value="<?= $tripId > 0 ? (int) $tripId : '' ?>" placeholder="Optional">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="date_start">Pickup from</label>
            <input type="date" class="form-control" name="date_start" id="date_start" value="<?= h($dateStart ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="date_end">Pickup to</label>
            <input type="date" class="form-control" name="date_end" id="date_end" value="<?= h($dateEnd ?? '') ?>">
        </div>
        <div class="col-md-3">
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
        <div class="col-12">
            <input type="hidden" name="search" value="1">
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
    </div>
</form>

<?php if ($didSearch && !$criteriaError && !$searchError): ?>
    <?php if ($previewRows === [] && !$deleteMessage): ?>
        <p class="text-muted">No matching trips.</p>
    <?php elseif ($previewRows !== []): ?>
        <form method="post" action="delete.php" id="deleteForm">
            <input type="hidden" name="action" value="delete">
            <div class="table-responsive mb-2">
                <table class="table table-sm table-striped">
                    <thead class="table-light">
                        <tr>
                            <th><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                            <th>Trip ID</th>
                            <th>Pickup</th>
                            <th>Dropoff</th>
                            <th>Fare</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($previewRows as $r): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="trip_ids[]" value="<?= (int) $r['trip_id'] ?>" class="row-check">
                                </td>
                                <td><?= (int) $r['trip_id'] ?></td>
                                <td><?= h(substr((string) $r['pickup_datetime'], 0, 16)) ?> <span class="text-muted small"><?= h((string) ($r['pu_zone'] ?? '')) ?></span></td>
                                <td><?= h(substr((string) $r['dropoff_datetime'], 0, 16)) ?> <span class="text-muted small"><?= h((string) ($r['do_zone'] ?? '')) ?></span></td>
                                <td><?= h((string) ($r['fare_amount'] ?? '')) ?></td>
                                <td><?= h((string) ($r['total_amount'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="small text-muted">Showing up to 500 matches. Select rows to delete.</p>
            <button type="button" class="btn btn-danger" id="openDeleteModal" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal" disabled>Delete selected</button>
        </form>

        <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmDeleteModalLabel">Confirm deletion</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>You are about to delete <strong id="deleteCount">0</strong> trip(s).</p>
                        <p class="small text-break" id="deleteIdsList"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Confirm delete</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
        (function () {
            const form = document.getElementById('deleteForm');
            const checkAll = document.getElementById('checkAll');
            const rows = document.querySelectorAll('.row-check');
            const openBtn = document.getElementById('openDeleteModal');
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            const deleteCount = document.getElementById('deleteCount');
            const deleteIdsList = document.getElementById('deleteIdsList');
            const resp = document.getElementById('deleteResponse');

            function show(type, message) {
                if (!resp) return;
                resp.innerHTML = '<div class="alert alert-' + type + '">' + message + '</div>';
            }

            function sync() {
                const checked = form.querySelectorAll('.row-check:checked');
                openBtn.disabled = checked.length === 0;
                if (checkAll) {
                    checkAll.checked = checked.length === rows.length && rows.length > 0;
                    checkAll.indeterminate = checked.length > 0 && checked.length < rows.length;
                }
            }
            checkAll?.addEventListener('change', function () {
                rows.forEach(function (cb) { cb.checked = checkAll.checked; });
                sync();
            });
            rows.forEach(function (cb) { cb.addEventListener('change', sync); });
            sync();

            document.getElementById('openDeleteModal')?.addEventListener('click', function () {
                const ids = Array.from(form.querySelectorAll('.row-check:checked')).map(function (cb) { return cb.value; });
                deleteCount.textContent = String(ids.length);
                deleteIdsList.textContent = 'Trip IDs: ' + ids.join(', ');
            });
            confirmBtn?.addEventListener('click', function () {
                // AJAX delete (teacher requirement). Falls back to normal submit if fetch isn't available.
                if (!window.fetch) {
                    form.submit();
                    return;
                }
                const fd = new FormData(form);
                fd.append('_ajax', '1');
                // Use getAttribute instead of form.action because a field named "action"
                // shadows the native form.action property in the DOM.
                const postUrl = form.getAttribute('action') || 'delete.php';
                fetch(postUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                })
                .then(function (r) { return r.json().then(function (d) { return { r: r, d: d }; }); })
                .then(function (x) {
                    if (!x.r.ok || !x.d || !x.d.ok) {
                        show('danger', (x.d && x.d.message) ? x.d.message : 'Delete failed.');
                        return;
                    }
                    show('success', x.d.message || 'Deleted.');
                    // Remove deleted rows from the preview table
                    const idSet = new Set((x.d.trip_ids || []).map(String));
                    Array.from(form.querySelectorAll('.row-check')).forEach(function (cb) {
                        if (idSet.has(String(cb.value))) {
                            const tr = cb.closest('tr');
                            if (tr) tr.remove();
                        }
                    });
                    sync();
                })
                .catch(function () {
                    show('danger', 'Network/server error. Please try again.');
                });
            });
        })();
        </script>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
