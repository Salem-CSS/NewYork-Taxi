<?php
declare(strict_types=1);

$pageTitle = 'Update Trip — NYC TaxiTrack';
$basePath = '';

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/helpers.php';

$zones = load_zone_options($pdo);
$payments = load_payment_types($pdo);
$rates = load_rate_codes($pdo);

function toDatetimeLocal(?string $ts): string
{
    if ($ts === null || $ts === '') {
        return '';
    }
    $t = strtotime($ts);
    if ($t === false) {
        return '';
    }
    return date('Y-m-d\TH:i', $t);
}

$errors = [];
$successMsg = null;
$notFound = false;
$loaded = null;

$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
    || ((string) ($_POST['_ajax'] ?? '') === '1');

// Find trip (GET or POST lookup)
$lookupId = isset($_REQUEST['lookup_trip_id']) ? (int) $_REQUEST['lookup_trip_id'] : 0;
if (isset($_GET['find']) && $lookupId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM trips WHERE trip_id = ?');
    $stmt->execute([$lookupId]);
    $loaded = $stmt->fetch() ?: null;
    if (!$loaded) {
        $notFound = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $tripId = isset($_POST['trip_id']) ? (int) $_POST['trip_id'] : 0;
    $vendorId = isset($_POST['vendor_id']) ? (int) $_POST['vendor_id'] : 0;
    $pickupRaw = trim((string) ($_POST['pickup_datetime'] ?? ''));
    $dropoffRaw = trim((string) ($_POST['dropoff_datetime'] ?? ''));
    $passengerCount = isset($_POST['passenger_count']) ? (int) $_POST['passenger_count'] : 0;
    $tripDistance = isset($_POST['trip_distance']) ? (float) $_POST['trip_distance'] : 0.0;
    $pu = isset($_POST['pu_location_id']) ? (int) $_POST['pu_location_id'] : 0;
    $do = isset($_POST['do_location_id']) ? (int) $_POST['do_location_id'] : 0;
    $rateId = isset($_POST['rate_code_id']) ? (int) $_POST['rate_code_id'] : 0;
    $payId = isset($_POST['payment_type_id']) ? (int) $_POST['payment_type_id'] : 0;
    $fare = isset($_POST['fare_amount']) ? (float) $_POST['fare_amount'] : -1.0;
    $tip = isset($_POST['tip_amount']) ? (float) $_POST['tip_amount'] : -1.0;
    $total = isset($_POST['total_amount']) ? (float) $_POST['total_amount'] : -1.0;

    if ($tripId <= 0) {
        $errors['trip_id'] = 'Invalid trip ID.';
    }

    if ($vendorId !== 1 && $vendorId !== 2) {
        $errors['vendor_id'] = 'Select vendor 1 or 2.';
    }
    $pickupTs = null;
    $dropoffTs = null;
    if ($pickupRaw === '') {
        $errors['pickup_datetime'] = 'Pickup date and time is required.';
    } else {
        $pt = strtotime(str_replace('T', ' ', $pickupRaw));
        if ($pt === false) {
            $errors['pickup_datetime'] = 'Invalid pickup datetime.';
        } else {
            $pickupTs = date('Y-m-d H:i:s', $pt);
        }
    }
    if ($dropoffRaw === '') {
        $errors['dropoff_datetime'] = 'Dropoff date and time is required.';
    } else {
        $dt = strtotime(str_replace('T', ' ', $dropoffRaw));
        if ($dt === false) {
            $errors['dropoff_datetime'] = 'Invalid dropoff datetime.';
        } else {
            $dropoffTs = date('Y-m-d H:i:s', $dt);
        }
    }
    if ($pickupTs && $dropoffTs && strtotime($pickupTs) >= strtotime($dropoffTs)) {
        $errors['dropoff_datetime'] = 'Dropoff must be after pickup.';
    }
    if ($passengerCount < 1 || $passengerCount > 6) {
        $errors['passenger_count'] = 'Passenger count must be between 1 and 6.';
    }
    if ($tripDistance <= 0) {
        $errors['trip_distance'] = 'Trip distance must be greater than 0.';
    }
    if ($pu <= 0) {
        $errors['pu_location_id'] = 'Pickup location is required.';
    }
    if ($do <= 0) {
        $errors['do_location_id'] = 'Dropoff location is required.';
    }
    if ($rateId <= 0) {
        $errors['rate_code_id'] = 'Rate code is required.';
    }
    if ($payId <= 0) {
        $errors['payment_type_id'] = 'Payment type is required.';
    }
    if ($fare < 0) {
        $errors['fare_amount'] = 'Fare must be zero or greater.';
    }
    if ($tip < 0) {
        $errors['tip_amount'] = 'Tip must be zero or greater.';
    }
    if ($total < 0) {
        $errors['total_amount'] = 'Total must be zero or greater.';
    }
    if ($fare >= 0 && $tip >= 0 && $total >= 0 && abs($total - ($fare + $tip)) > 0.02) {
        $errors['total_amount'] = 'Total amount must be at least fare + tip.';
    }

    if ($errors === [] && $tripId > 0) {
        $sql = 'UPDATE trips SET
            vendor_id = ?, pickup_datetime = ?, dropoff_datetime = ?, passenger_count = ?, trip_distance = ?,
            pu_location_id = ?, do_location_id = ?, rate_code_id = ?, payment_type_id = ?,
            fare_amount = ?, tip_amount = ?, total_amount = ?
            WHERE trip_id = ?';
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $vendorId, $pickupTs, $dropoffTs, $passengerCount, $tripDistance,
                $pu, $do, $rateId, $payId, $fare, $tip, $total, $tripId,
            ]);
            if ($stmt->rowCount() === 0) {
                $notFound = true;
            } else {
                $successMsg = 'Trip ' . $tripId . ' updated successfully.';
                $stmt2 = $pdo->prepare('SELECT * FROM trips WHERE trip_id = ?');
                $stmt2->execute([$tripId]);
                $loaded = $stmt2->fetch() ?: null;
                $lookupId = $tripId;
            }
        } catch (Throwable $e) {
            $errors['_db'] = $e->getMessage();
        }
    }
}

if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    header('Content-Type: application/json; charset=utf-8');
    if ($errors !== []) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'message' => 'Please fix the highlighted errors and try again.',
            'errors' => $errors,
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($notFound) {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'message' => 'No record found for that trip ID.',
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($successMsg) {
        echo json_encode([
            'ok' => true,
            'message' => $successMsg,
            'trip_id' => (int) ($_POST['trip_id'] ?? 0),
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => $errors['_db'] ?? 'Update failed.',
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

// Build form values from loaded row or POST on validation error
if ($loaded) {
    $fv = [
        'trip_id' => (string) $loaded['trip_id'],
        'vendor_id' => (string) $loaded['vendor_id'],
        'pickup_datetime' => toDatetimeLocal($loaded['pickup_datetime'] ? (string) $loaded['pickup_datetime'] : null),
        'dropoff_datetime' => toDatetimeLocal($loaded['dropoff_datetime'] ? (string) $loaded['dropoff_datetime'] : null),
        'passenger_count' => (string) $loaded['passenger_count'],
        'trip_distance' => (string) $loaded['trip_distance'],
        'pu_location_id' => (string) $loaded['pu_location_id'],
        'do_location_id' => (string) $loaded['do_location_id'],
        'rate_code_id' => (string) $loaded['rate_code_id'],
        'payment_type_id' => (string) $loaded['payment_type_id'],
        'fare_amount' => (string) $loaded['fare_amount'],
        'tip_amount' => (string) $loaded['tip_amount'],
        'total_amount' => (string) $loaded['total_amount'],
    ];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update' && $errors !== []) {
    $fv = [
        'trip_id' => $_POST['trip_id'] ?? '',
        'vendor_id' => $_POST['vendor_id'] ?? '',
        'pickup_datetime' => $_POST['pickup_datetime'] ?? '',
        'dropoff_datetime' => $_POST['dropoff_datetime'] ?? '',
        'passenger_count' => $_POST['passenger_count'] ?? '',
        'trip_distance' => $_POST['trip_distance'] ?? '',
        'pu_location_id' => $_POST['pu_location_id'] ?? '',
        'do_location_id' => $_POST['do_location_id'] ?? '',
        'rate_code_id' => $_POST['rate_code_id'] ?? '',
        'payment_type_id' => $_POST['payment_type_id'] ?? '',
        'fare_amount' => $_POST['fare_amount'] ?? '',
        'tip_amount' => $_POST['tip_amount'] ?? '',
        'total_amount' => $_POST['total_amount'] ?? '',
    ];
}

require __DIR__ . '/includes/header.php';
?>

<h2 class="h4 mb-3">Update a trip</h2>

<div id="updateResponse"></div>

<form method="get" action="update.php" class="card shadow-sm mb-4">
    <div class="card-body row g-3 align-items-end">
        <div class="col-md-6">
            <label class="form-label" for="lookup_trip_id">Trip ID</label>
            <input type="number" name="lookup_trip_id" id="lookup_trip_id" class="form-control" min="1" value="<?= $lookupId > 0 ? (int) $lookupId : '' ?>" required>
        </div>
        <div class="col-md-6">
            <input type="hidden" name="find" value="1">
            <button type="submit" class="btn btn-primary">Find trip</button>
        </div>
    </div>
</form>

<?php if ($notFound && !$successMsg): ?>
    <div class="alert alert-warning">No record found for that trip ID.</div>
<?php endif; ?>

<?php if ($successMsg): ?>
    <div class="alert alert-success"><?= h($successMsg) ?></div>
<?php endif; ?>

<?php if (!empty($errors['_db'])): ?>
    <div class="alert alert-danger"><?= h($errors['_db']) ?></div>
<?php endif; ?>

<?php if (isset($fv)): ?>
<form method="post" action="update.php" id="updateForm">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="trip_id" value="<?= h($fv['trip_id']) ?>">
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="trip_id_ro">Trip ID</label>
            <input type="text" id="trip_id_ro" class="form-control" value="<?= h($fv['trip_id']) ?>" readonly disabled>
            <input type="hidden" name="lookup_trip_id" value="<?= h($fv['trip_id']) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="vendor_id">Vendor ID <span class="text-danger">*</span></label>
            <select name="vendor_id" id="vendor_id" class="form-select<?= isset($errors['vendor_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Choose…</option>
                <option value="1" <?= (string) $fv['vendor_id'] === '1' ? 'selected' : '' ?>>1 — Creative Mobile</option>
                <option value="2" <?= (string) $fv['vendor_id'] === '2' ? 'selected' : '' ?>>2 — VeriFone</option>
            </select>
            <?php if (isset($errors['vendor_id'])): ?><div class="invalid-feedback d-block"><?= h($errors['vendor_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4"></div>
        <div class="col-md-4">
            <label class="form-label" for="pickup_datetime">Pickup date &amp; time <span class="text-danger">*</span></label>
            <input type="datetime-local" name="pickup_datetime" id="pickup_datetime" class="form-control<?= isset($errors['pickup_datetime']) ? ' is-invalid' : '' ?>" value="<?= h($fv['pickup_datetime']) ?>" required>
            <?php if (isset($errors['pickup_datetime'])): ?><div class="invalid-feedback d-block"><?= h($errors['pickup_datetime']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="dropoff_datetime">Dropoff date &amp; time <span class="text-danger">*</span></label>
            <input type="datetime-local" name="dropoff_datetime" id="dropoff_datetime" class="form-control<?= isset($errors['dropoff_datetime']) ? ' is-invalid' : '' ?>" value="<?= h($fv['dropoff_datetime']) ?>" required>
            <?php if (isset($errors['dropoff_datetime'])): ?><div class="invalid-feedback d-block"><?= h($errors['dropoff_datetime']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="passenger_count">Passenger count <span class="text-danger">*</span></label>
            <input type="number" name="passenger_count" id="passenger_count" class="form-control<?= isset($errors['passenger_count']) ? ' is-invalid' : '' ?>" min="1" max="6" step="1" value="<?= h($fv['passenger_count']) ?>" required>
            <?php if (isset($errors['passenger_count'])): ?><div class="invalid-feedback d-block"><?= h($errors['passenger_count']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="trip_distance">Trip distance (mi) <span class="text-danger">*</span></label>
            <input type="number" name="trip_distance" id="trip_distance" class="form-control<?= isset($errors['trip_distance']) ? ' is-invalid' : '' ?>" min="0.01" step="0.01" value="<?= h($fv['trip_distance']) ?>" required>
            <?php if (isset($errors['trip_distance'])): ?><div class="invalid-feedback d-block"><?= h($errors['trip_distance']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="pu_location_id">Pickup location <span class="text-danger">*</span></label>
            <select name="pu_location_id" id="pu_location_id" class="form-select<?= isset($errors['pu_location_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Choose…</option>
                <?php foreach ($zones as $z): ?>
                    <option value="<?= (int) $z['location_id'] ?>" <?= (string) $fv['pu_location_id'] === (string) $z['location_id'] ? 'selected' : '' ?>><?= h($z['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['pu_location_id'])): ?><div class="invalid-feedback d-block"><?= h($errors['pu_location_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="do_location_id">Dropoff location <span class="text-danger">*</span></label>
            <select name="do_location_id" id="do_location_id" class="form-select<?= isset($errors['do_location_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Choose…</option>
                <?php foreach ($zones as $z): ?>
                    <option value="<?= (int) $z['location_id'] ?>" <?= (string) $fv['do_location_id'] === (string) $z['location_id'] ? 'selected' : '' ?>><?= h($z['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['do_location_id'])): ?><div class="invalid-feedback d-block"><?= h($errors['do_location_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="rate_code_id">Rate code <span class="text-danger">*</span></label>
            <select name="rate_code_id" id="rate_code_id" class="form-select<?= isset($errors['rate_code_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Choose…</option>
                <?php foreach ($rates as $r): ?>
                    <option value="<?= (int) $r['rate_code_id'] ?>" <?= (string) $fv['rate_code_id'] === (string) $r['rate_code_id'] ? 'selected' : '' ?>><?= h($r['description']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['rate_code_id'])): ?><div class="invalid-feedback d-block"><?= h($errors['rate_code_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="payment_type_id">Payment type <span class="text-danger">*</span></label>
            <select name="payment_type_id" id="payment_type_id" class="form-select<?= isset($errors['payment_type_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Choose…</option>
                <?php foreach ($payments as $p): ?>
                    <option value="<?= (int) $p['payment_type_id'] ?>" <?= (string) $fv['payment_type_id'] === (string) $p['payment_type_id'] ? 'selected' : '' ?>><?= h($p['description']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['payment_type_id'])): ?><div class="invalid-feedback d-block"><?= h($errors['payment_type_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="fare_amount">Fare amount ($) <span class="text-danger">*</span></label>
            <input type="number" name="fare_amount" id="fare_amount" class="form-control<?= isset($errors['fare_amount']) ? ' is-invalid' : '' ?>" min="0" step="0.01" value="<?= h($fv['fare_amount']) ?>" required>
            <?php if (isset($errors['fare_amount'])): ?><div class="invalid-feedback d-block"><?= h($errors['fare_amount']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="tip_amount">Tip amount ($) <span class="text-danger">*</span></label>
            <input type="number" name="tip_amount" id="tip_amount" class="form-control<?= isset($errors['tip_amount']) ? ' is-invalid' : '' ?>" min="0" step="0.01" value="<?= h($fv['tip_amount']) ?>" required>
            <?php if (isset($errors['tip_amount'])): ?><div class="invalid-feedback d-block"><?= h($errors['tip_amount']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="total_amount">Total amount ($) <span class="text-danger">*</span></label>
            <input type="number" name="total_amount" id="total_amount" class="form-control<?= isset($errors['total_amount']) ? ' is-invalid' : '' ?>" min="0" step="0.01" value="<?= h($fv['total_amount']) ?>" required>
            <?php if (isset($errors['total_amount'])): ?><div class="invalid-feedback d-block"><?= h($errors['total_amount']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">Update</button>
        </div>
    </div>
</form>
<?php endif; ?>

<script>
(function () {
    const form = document.getElementById('updateForm');
    const resp = document.getElementById('updateResponse');
    if (!form || !resp) return;

    function show(type, message) {
        resp.innerHTML = '<div class="alert alert-' + type + '">' + message + '</div>';
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        resp.innerHTML = '';

        const fd = new FormData(form);
        fd.append('_ajax', '1');

        try {
            // Use getAttribute to avoid collision with hidden input name="action".
            const postUrl = form.getAttribute('action') || 'update.php';
            const r = await fetch(postUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await r.json().catch(() => null);
            if (!data) {
                show('danger', 'Unexpected server response.');
                return;
            }
            if (!r.ok || !data.ok) {
                show('warning', data.message || 'Please check your inputs.');
                return;
            }
            show('success', data.message);
        } catch (err) {
            show('danger', 'Network/server error. Please try again.');
        }
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
