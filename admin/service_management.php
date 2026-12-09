<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/db_connect.php';

if (empty($_SESSION['service_management_csrf'])) {
    $_SESSION['service_management_csrf'] = bin2hex(random_bytes(32));
}

?>

<div class="center-justification">
    <h2 class="fw-bold">Service Management</h2>
    <p class="text-muted">
        Add, view, update and delete cleaning services.
    </p>
</div>

<?php

$message = '';
$messageType = 'danger';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['action'] ?? '') === 'add_service'
) {
    $serviceId = filter_var(
        $_POST['service_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $serviceType = (string)($_POST['service_type'] ?? '');
    $priceInput = trim((string)($_POST['service_price'] ?? ''));
    $description = trim((string)($_POST['service_description'] ?? ''));
    $specialRequest = trim((string)($_POST['special_request'] ?? ''));
    $intensityLevel = (string)($_POST['intensity_level'] ?? '');
    $workerNumber = filter_var(
        $_POST['worker_number'] ?? null,
        FILTER_VALIDATE_INT
    );
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    $servicePrice = filter_var($priceInput, FILTER_VALIDATE_FLOAT);

    if (!hash_equals($_SESSION['service_management_csrf'], $submittedToken)) {
        $message = 'The request could not be verified. Please try again.';
    } elseif ($serviceId === false || $serviceId < 1) {
        $message = 'Enter a valid service ID.';
    } elseif (!in_array($serviceType, ['R', 'D', 'M'], true)) {
        $message = 'Select a valid service type.';
    } elseif (
        $priceInput === ''
        || $servicePrice === false
        || !is_finite((float)$servicePrice)
        || (float)$servicePrice <= 0
    ) {
        $message = 'Enter a valid price greater than zero.';
    } elseif ($description === '') {
        $message = 'Enter a service description.';
    } elseif (
        $serviceType === 'D'
        && !in_array($intensityLevel, ['Standard', 'Heavy'], true)
    ) {
        $message = 'Select an intensity level for deep cleaning.';
    } elseif (
        $serviceType === 'M'
        && ($workerNumber === false || $workerNumber < 1 || $workerNumber > 99)
    ) {
        $message = 'Enter a worker number between 1 and 99.';
    } else {
        $servicePrice = (float)$servicePrice;

        try {
            $conn->begin_transaction();

            $insertService = $conn->prepare(
                'INSERT INTO cleaning_service
                    (SERVICE_ID, SERVICE_PRICE, SERVICE_TYPE, SERVICE_DESCRIPTION)
                 VALUES (?, ?, ?, ?)'
            );
            $insertService->bind_param(
                'idss',
                $serviceId,
                $servicePrice,
                $serviceType,
                $description
            );
            $insertService->execute();
            $insertService->close();

            if ($serviceType === 'R') {
                $insertDetails = $conn->prepare(
                    'INSERT INTO regular_cleaning (SERVICE_ID, SPECIAL_REQUEST)
                     VALUES (?, ?)'
                );
                $insertDetails->bind_param('is', $serviceId, $specialRequest);
            } elseif ($serviceType === 'D') {
                $insertDetails = $conn->prepare(
                    'INSERT INTO deep_cleaning (SERVICE_ID, INTENSITY_LEVEL)
                     VALUES (?, ?)'
                );
                $insertDetails->bind_param('is', $serviceId, $intensityLevel);
            } else {
                $insertDetails = $conn->prepare(
                    'INSERT INTO move_in_out_cleaning (SERVICE_ID, WORKER_NUMBER)
                     VALUES (?, ?)'
                );
                $insertDetails->bind_param('ii', $serviceId, $workerNumber);
            }

            $insertDetails->execute();
            $insertDetails->close();
            $conn->commit();

            $message = 'Service added successfully.';
            $messageType = 'success';
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();

            if ((int)$exception->getCode() === 1062) {
                $message = 'That service ID is already in use.';
            } else {
                error_log('Service creation failed: ' . $exception->getMessage());
                $message = 'The service could not be added. Please try again.';
            }
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['action'] ?? '') === 'update_service_price'
) {
    $serviceId = filter_var(
        $_POST['service_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    $priceInput = trim((string)($_POST['service_price'] ?? ''));
    $servicePrice = null;

    if (!hash_equals($_SESSION['service_management_csrf'], $submittedToken)) {
        $message = 'The request could not be verified. Please try again.';
    } elseif ($serviceId === false || $serviceId < 1) {
        $message = 'Select a valid service to update.';
    } elseif ($priceInput === '') {
        $message = 'Enter a service price.';
    } else {
        $validatedPrice = filter_var($priceInput, FILTER_VALIDATE_FLOAT);

        if (
            $validatedPrice === false
            || !is_finite((float)$validatedPrice)
            || (float)$validatedPrice <= 0
        ) {
            $message = 'Enter a valid price greater than zero.';
        } else {
            $servicePrice = (float)$validatedPrice;
        }
    }

    if ($message === '') {
        try {
            $updateStatement = $conn->prepare(
                'UPDATE cleaning_service SET SERVICE_PRICE = ? WHERE SERVICE_ID = ?'
            );
            $updateStatement->bind_param('di', $servicePrice, $serviceId);

            $updateStatement->execute();
            $priceChanged = $updateStatement->affected_rows > 0;
            $updateStatement->close();

            if (!$priceChanged) {
                $existsStatement = $conn->prepare(
                    'SELECT SERVICE_ID FROM cleaning_service WHERE SERVICE_ID = ?'
                );
                $existsStatement->bind_param('i', $serviceId);
                $existsStatement->execute();
                $existsStatement->store_result();
                $serviceExists = $existsStatement->num_rows > 0;
                $existsStatement->close();

                if (!$serviceExists) {
                    $message = 'That service no longer exists.';
                } else {
                    $message = 'The service price is unchanged.';
                    $messageType = 'success';
                }
            } else {
                $message = 'Service price updated successfully.';
                $messageType = 'success';
            }
        } catch (mysqli_sql_exception $exception) {
            error_log('Service price update failed: ' . $exception->getMessage());
            $message = 'The service price could not be updated. Please try again.';
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['action'] ?? '') === 'delete_service'
) {
    $serviceId = filter_var(
        $_POST['service_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $submittedToken = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['service_management_csrf'], $submittedToken)) {
        $message = 'The request could not be verified. Please try again.';
    } elseif ($serviceId === false || $serviceId < 1) {
        $message = 'Select a valid service to delete.';
    } else {
        try {
            $conn->begin_transaction();

            $serviceStatement = $conn->prepare(
                'SELECT SERVICE_ID FROM cleaning_service WHERE SERVICE_ID = ? FOR UPDATE'
            );
            $serviceStatement->bind_param('i', $serviceId);
            $serviceStatement->execute();
            $serviceStatement->store_result();
            $serviceExists = $serviceStatement->num_rows > 0;
            $serviceStatement->close();

            if (!$serviceExists) {
                $conn->rollback();
                $message = 'That service no longer exists.';
            } else {
                $bookingStatement = $conn->prepare(
                    'SELECT BOOKING_ID FROM booking WHERE SERVICE_ID = ? LIMIT 1'
                );
                $bookingStatement->bind_param('i', $serviceId);
                $bookingStatement->execute();
                $bookingStatement->store_result();
                $hasBookings = $bookingStatement->num_rows > 0;
                $bookingStatement->close();

                if ($hasBookings) {
                    $conn->rollback();
                    $message = 'This service has bookings and cannot be deleted.';
                } else {
                    foreach (
                        [
                            'regular_cleaning',
                            'deep_cleaning',
                            'move_in_out_cleaning'
                        ] as $table
                    ) {
                        $detailStatement = $conn->prepare(
                            "DELETE FROM {$table} WHERE SERVICE_ID = ?"
                        );
                        $detailStatement->bind_param('i', $serviceId);
                        $detailStatement->execute();
                        $detailStatement->close();
                    }

                    $deleteStatement = $conn->prepare(
                        'DELETE FROM cleaning_service WHERE SERVICE_ID = ?'
                    );
                    $deleteStatement->bind_param('i', $serviceId);
                    $deleteStatement->execute();
                    $deleteStatement->close();
                    $conn->commit();

                    $message = 'Service deleted successfully.';
                    $messageType = 'success';
                }
            }
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            error_log('Service deletion failed: ' . $exception->getMessage());
            $message = 'The service could not be deleted. Please try again.';
        }
    }
}

$sql = "
    SELECT
        cs.SERVICE_ID,
        cs.SERVICE_PRICE,
        cs.SERVICE_TYPE,
        cs.SERVICE_DESCRIPTION,
        rc.SPECIAL_REQUEST,
        dc.INTENSITY_LEVEL,
        mc.WORKER_NUMBER
    FROM cleaning_service AS cs
    LEFT JOIN regular_cleaning AS rc
        ON cs.SERVICE_ID = rc.SERVICE_ID
    LEFT JOIN deep_cleaning AS dc
        ON cs.SERVICE_ID = dc.SERVICE_ID
    LEFT JOIN move_in_out_cleaning AS mc
        ON cs.SERVICE_ID = mc.SERVICE_ID
    ORDER BY cs.SERVICE_ID ASC
";

$result = $conn->query($sql);

if (!$result) {
    error_log('Service management query failed: ' . $conn->error);
    die('Unable to load services right now.');
}

$serviceNames = [
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in/Move-out Cleaning'
];

$services = [];
while ($row = $result->fetch_assoc()) {
    $row['SERVICE_NAME'] = $serviceNames[$row['SERVICE_TYPE']] ?? 'Housekeeping Service';

    switch ($row['SERVICE_TYPE']) {
        case 'R':
            $row['DETAIL_LABEL'] = 'Special Request';
            $row['DETAIL_VALUE'] = $row['SPECIAL_REQUEST'];
            break;
        case 'D':
            $row['DETAIL_LABEL'] = 'Intensity Level';
            $row['DETAIL_VALUE'] = $row['INTENSITY_LEVEL'];
            break;
        case 'M':
            $row['DETAIL_LABEL'] = 'Number of Workers';
            $row['DETAIL_VALUE'] = $row['WORKER_NUMBER'];
            break;
        default:
            $row['DETAIL_LABEL'] = '';
            $row['DETAIL_VALUE'] = '';
    }

    $services[] = $row;
}

$result->free();
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

?>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo $escapeHtml($messageType); ?>" role="alert">
        <?php echo $escapeHtml($message); ?>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered align-middle service-management-table">
        <thead class="table-light">
            <tr class="text-center">
                <th scope="col">Service ID</th>
                <th scope="col">Service</th>
                <th scope="col">Type</th>
                <th scope="col">Price</th>
                <th scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($services)): ?>
                <tr>
                    <td colspan="5" class="text-center">No services found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <?php $modalId = 'serviceDetails' . (int)$service['SERVICE_ID']; ?>
                    <tr>
                        <td class="text-center">
                            <?php echo $escapeHtml($service['SERVICE_ID']); ?>
                        </td>
                        <td><?php echo $escapeHtml($service['SERVICE_NAME']); ?></td>
                        <td class="text-center">
                            <?php echo $escapeHtml($service['SERVICE_TYPE']); ?>
                        </td>
                        <td class="text-center">
                            <?php if ($service['SERVICE_PRICE'] === null): ?>
                                Custom
                            <?php else: ?>
                                RM<?php echo $escapeHtml(number_format((float)$service['SERVICE_PRICE'], 2)); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <button
                                    type="button"
                                    class="btn-secondary-rounded"
                                    data-bs-toggle="modal"
                                    data-bs-target="#<?php echo $escapeHtml($modalId); ?>">
                                    View
                                </button>
                                <button
                                    type="button"
                                    class="btn-secondary-rounded"
                                    data-bs-toggle="modal"
                                    data-bs-target="#updateService<?php echo (int)$service['SERVICE_ID']; ?>">
                                    Update
                                </button>
                                <form
                                    method="post"
                                    onsubmit="return confirm('Delete this service? This cannot be undone.');">
                                    <input type="hidden" name="action" value="delete_service">
                                    <input
                                        type="hidden"
                                        name="service_id"
                                        value="<?php echo $escapeHtml($service['SERVICE_ID']); ?>">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo $escapeHtml($_SESSION['service_management_csrf']); ?>">
                                    <button type="submit" class="btn-secondary-rounded">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php foreach ($services as $service): ?>
    <?php $modalId = 'serviceDetails' . (int)$service['SERVICE_ID']; ?>
    <div
        class="modal fade"
        id="<?php echo $escapeHtml($modalId); ?>"
        tabindex="-1"
        aria-labelledby="<?php echo $escapeHtml($modalId); ?>Label"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5
                        class="modal-title"
                        id="<?php echo $escapeHtml($modalId); ?>Label">
                        <?php echo $escapeHtml($service['SERVICE_NAME']); ?>
                    </h5>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>
                        <strong>Service ID:</strong>
                        <?php echo $escapeHtml($service['SERVICE_ID']); ?>
                    </p>
                    <p>
                        <strong>Type:</strong>
                        <?php echo $escapeHtml($service['SERVICE_TYPE']); ?>
                    </p>
                    <p>
                        <strong>Price:</strong>
                        <?php if ($service['SERVICE_PRICE'] === null): ?>
                            Custom
                        <?php else: ?>
                            RM<?php echo $escapeHtml(number_format((float)$service['SERVICE_PRICE'], 2)); ?>
                        <?php endif; ?>
                    </p>
                    <p>
                        <strong>Description:</strong><br>
                        <?php echo nl2br($escapeHtml($service['SERVICE_DESCRIPTION'])); ?>
                    </p>
                    <?php if ($service['DETAIL_LABEL'] !== '' && $service['DETAIL_VALUE'] !== null): ?>
                        <p>
                            <strong><?php echo $escapeHtml($service['DETAIL_LABEL']); ?>:</strong><br>
                            <?php echo nl2br($escapeHtml($service['DETAIL_VALUE'])); ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div
        class="modal fade"
        id="updateService<?php echo (int)$service['SERVICE_ID']; ?>"
        tabindex="-1"
        aria-labelledby="updateService<?php echo (int)$service['SERVICE_ID']; ?>Label"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5
                            class="modal-title"
                            id="updateService<?php echo (int)$service['SERVICE_ID']; ?>Label">
                            Update Service Price
                        </h5>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>
                            <?php echo $escapeHtml($service['SERVICE_NAME']); ?>
                            (ID: <?php echo $escapeHtml($service['SERVICE_ID']); ?>)
                        </p>
                        <label
                            class="form-label"
                            for="servicePrice<?php echo (int)$service['SERVICE_ID']; ?>">
                            Price (RM)
                        </label>
                        <input type="hidden" name="action" value="update_service_price">
                        <input
                            type="hidden"
                            name="service_id"
                            value="<?php echo $escapeHtml($service['SERVICE_ID']); ?>">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo $escapeHtml($_SESSION['service_management_csrf']); ?>">
                        <input
                            type="number"
                            class="form-control"
                            id="servicePrice<?php echo (int)$service['SERVICE_ID']; ?>"
                            name="service_price"
                            required
                            min="0.01"
                            step="0.01"
                            value="<?php echo $service['SERVICE_PRICE'] === null ? '' : $escapeHtml($service['SERVICE_PRICE']); ?>">
                        <div class="form-text">Enter a price greater than zero.</div>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn-secondary-rounded">
                            Save Price
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<button
    type="button"
    class="floating-btn"
    aria-label="Add a service"
    data-bs-toggle="modal"
    data-bs-target="#addServiceModal">
    <img src="assets/images/add-icon.png" alt="">
</button>

<div
    class="modal fade"
    id="addServiceModal"
    tabindex="-1"
    aria-labelledby="addServiceModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="addServiceModalLabel">Add Service</h5>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_service">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo $escapeHtml($_SESSION['service_management_csrf']); ?>">

                    <div class="mb-3">
                        <label class="form-label" for="newServiceId">Service ID</label>
                        <input
                            type="number"
                            class="form-control"
                            id="newServiceId"
                            name="service_id"
                            min="1"
                            required>
                        <div class="form-text">Enter a unique service ID.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="newServiceType">Service Type</label>
                        <select
                            class="form-select"
                            id="newServiceType"
                            name="service_type"
                            required>
                            <option value="">Select a service type</option>
                            <option value="R">Regular Cleaning</option>
                            <option value="D">Deep Cleaning</option>
                            <option value="M">Move-in/Move-out Cleaning</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="newServicePrice">Price (RM)</label>
                        <input
                            type="number"
                            class="form-control"
                            id="newServicePrice"
                            name="service_price"
                            min="0.01"
                            step="0.01"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="newServiceDescription">Description</label>
                        <textarea
                            class="form-control"
                            id="newServiceDescription"
                            name="service_description"
                            rows="3"
                            required></textarea>
                    </div>

                    <div class="service-type-fields d-none" data-service-type-fields="R">
                        <label class="form-label" for="newSpecialRequest">Special Request</label>
                        <textarea
                            class="form-control"
                            id="newSpecialRequest"
                            name="special_request"
                            rows="2"></textarea>
                    </div>

                    <div class="service-type-fields d-none mb-3" data-service-type-fields="D">
                        <label class="form-label" for="newIntensityLevel">Intensity Level</label>
                        <select
                            class="form-select"
                            id="newIntensityLevel"
                            name="intensity_level"
                            data-required="true">
                            <option value="">Select an intensity level</option>
                            <option value="Standard">Standard</option>
                            <option value="Heavy">Heavy</option>
                        </select>
                    </div>

                    <div class="service-type-fields d-none mb-3" data-service-type-fields="M">
                        <label class="form-label" for="newWorkerNumber">Number of Workers</label>
                        <input
                            type="number"
                            class="form-control"
                            id="newWorkerNumber"
                            name="worker_number"
                            min="1"
                            max="99"
                            data-required="true">
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn-secondary-rounded">
                        Add Service
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const serviceType = document.getElementById('newServiceType');
        const detailSections = document.querySelectorAll('.service-type-fields');

        function updateServiceDetails() {
            detailSections.forEach(function (section) {
                const isSelectedType = section.dataset.serviceTypeFields === serviceType.value;
                section.classList.toggle('d-none', !isSelectedType);

                section.querySelectorAll('[data-required="true"]').forEach(function (field) {
                    field.required = isSelectedType;
                });
            });
        }

        serviceType.addEventListener('change', updateServiceDetails);
        updateServiceDetails();
    })();
</script>