<?php

// Initialize the admin session before checking access and processing form tokens.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/db_connect.php';
$dashboardRoute= 'dashboard';

if (empty($_SESSION['service_management_csrf'])) {
    // Reuse this token across the add, update, and delete forms.
    $_SESSION['service_management_csrf'] = bin2hex(random_bytes(32));
}

$serviceTypeTableName = static function ($serviceType) {
    $normalizedType = strtolower((string)$serviceType);
    $slug = trim(preg_replace('/[^a-z0-9]+/', '_', $normalizedType), '_');

    return 'custom_service_' . substr($slug, 0, 30) . '_'
        . substr(hash('sha256', $normalizedType), 0, 10);
};

?>

<!-- Page heading -->
<div class="center-justification">
    <h2 class="fw-bold">Service Management</h2>
    <p class="text-muted">
        Add, view, update and delete cleaning services.
    </p>
</div>

<?php

$message = '';
$messageType = 'danger';

// Add a new service type, its detail table, and the service records.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['action'] ?? '') === 'add_service'
) {
    $serviceId = filter_var(
        $_POST['service_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $serviceType = trim((string)($_POST['service_type'] ?? ''));
    $priceInput = trim((string)($_POST['service_price'] ?? ''));
    $description = trim((string)($_POST['service_description'] ?? ''));
    $columnName = trim((string)($_POST['extra_column_name'] ?? ''));
    $columnType = (string)($_POST['extra_column_type'] ?? '');
    $extraValue = trim((string)($_POST['extra_value'] ?? ''));
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    $servicePrice = filter_var($priceInput, FILTER_VALIDATE_FLOAT);
    $allowedColumnTypes = [
        'TEXT' => 'TEXT',
        'VARCHAR(255)' => 'VARCHAR(255)',
        'INT' => 'INT',
        'DECIMAL(10,2)' => 'DECIMAL(10,2)'
    ];

    if (!hash_equals($_SESSION['service_management_csrf'], $submittedToken)) {
        $message = 'The request could not be verified. Please try again.';
    } elseif ($serviceId === false || $serviceId < 1 || $serviceId > 2147483647) {
        $message = 'Enter a service ID between 1 and 2147483647.';
    } elseif (!preg_match('/^[A-Za-z][A-Za-z0-9 &-]{1,49}$/', $serviceType)) {
        $message = 'Enter a service type using letters, numbers, spaces, & or hyphens.';
    } elseif (in_array(strtoupper($serviceType), ['R', 'D', 'M'], true)) {
        $message = 'Enter a new service type name, not an existing type code.';
    } elseif (
        !preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/', $columnName)
        || strcasecmp($columnName, 'SERVICE_ID') === 0
    ) {
        $message = 'Enter a valid extra column name, such as WINDOW_COUNT.';
    } elseif (!isset($allowedColumnTypes[$columnType])) {
        $message = 'Select a supported data type for the extra column.';
    } elseif (
        $priceInput === ''
        || $servicePrice === false
        || !is_finite((float)$servicePrice)
        || (float)$servicePrice <= 0
        || (float)$servicePrice > 3.402823466e38
    ) {
        $message = 'Enter a valid price greater than zero.';
    } elseif ($description === '') {
        $message = 'Enter a service description.';
    } elseif (strlen($description) > 65535) {
        $message = 'The service description is too long.';
    } elseif ($extraValue === '') {
        $message = 'Enter a value for the extra column.';
    } elseif ($columnType === 'TEXT' && strlen($extraValue) > 65535) {
        $message = 'The extra value is too long for a TEXT column.';
    } elseif (
        $columnType === 'VARCHAR(255)'
        && (function_exists('mb_strlen') ? mb_strlen($extraValue, 'UTF-8') : strlen($extraValue)) > 255
    ) {
        $message = 'The extra value must be 255 characters or fewer.';
    } elseif (
        $columnType === 'INT'
        && (
            filter_var($extraValue, FILTER_VALIDATE_INT) === false
            || (float)$extraValue < -2147483648
            || (float)$extraValue > 2147483647
        )
    ) {
        $message = 'Enter a valid whole number for the extra value.';
    } elseif (
        $columnType === 'DECIMAL(10,2)'
        && !preg_match('/^-?\d{1,8}(?:\.\d{1,2})?$/', $extraValue)
    ) {
        $message = 'Enter a valid decimal with up to 8 whole and 2 decimal places.';
    } else {
        $servicePrice = (float)$servicePrice;
        $columnType = $allowedColumnTypes[$columnType];
        $tableName = $serviceTypeTableName($serviceType);
        $transactionStarted = false;
        $enumAltered = false;
        $tableCreated = false;
        $enumValues = [];

        try {
            $existingService = $conn->prepare(
                'SELECT SERVICE_ID FROM cleaning_service WHERE SERVICE_ID = ?'
            );
            $existingService->bind_param('i', $serviceId);
            $existingService->execute();
            $existingService->store_result();
            $serviceIdExists = $existingService->num_rows > 0;
            $existingService->close();

            if ($serviceIdExists) {
                $message = 'That service ID is already in use.';
            } else {
                $enumResult = $conn->query(
                    "SHOW COLUMNS FROM cleaning_service LIKE 'SERVICE_TYPE'"
                );
                $enumColumn = $enumResult->fetch_assoc();
                $enumResult->free();
                if (
                    !$enumColumn
                    || preg_match_all("/'([^']*)'/", $enumColumn['Type'], $enumMatches) === false
                ) {
                    throw new RuntimeException('Unable to read SERVICE_TYPE enum values.');
                }

                $enumValues = $enumMatches[1];
                $typeAlreadyInEnum = false;
                foreach ($enumValues as $enumValue) {
                    if (strcasecmp($enumValue, $serviceType) === 0) {
                        $serviceType = $enumValue;
                        $typeAlreadyInEnum = true;
                        break;
                    }
                }

                $tableCheck = $conn->prepare(
                    'SELECT TABLE_NAME
                     FROM INFORMATION_SCHEMA.TABLES
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
                );
                $tableCheck->bind_param('s', $tableName);
                $tableCheck->execute();
                $tableCheck->store_result();
                $tableExists = $tableCheck->num_rows > 0;
                $tableCheck->close();

                $tableMatches = false;
                if ($tableExists) {
                    $columnCheck = $conn->prepare(
                        'SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH,
                                NUMERIC_PRECISION, NUMERIC_SCALE
                         FROM INFORMATION_SCHEMA.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                         ORDER BY ORDINAL_POSITION'
                    );
                    $columnCheck->bind_param('s', $tableName);
                    $columnCheck->execute();
                    $existingColumnName = null;
                    $existingDataType = null;
                    $existingCharacterLength = null;
                    $existingPrecision = null;
                    $existingScale = null;
                    $columnCheck->bind_result(
                        $existingColumnName,
                        $existingDataType,
                        $existingCharacterLength,
                        $existingPrecision,
                        $existingScale
                    );
                    $existingColumns = [];

                    while ($columnCheck->fetch()) {
                        $existingColumns[] = [
                            'name' => (string)$existingColumnName,
                            'data_type' => strtolower((string)$existingDataType),
                            'character_length' => $existingCharacterLength,
                            'precision' => $existingPrecision,
                            'scale' => $existingScale
                        ];
                    }

                    $columnCheck->close();

                    $hasServiceIdColumn = false;
                    $hasMatchingDetailColumn = false;
                    foreach ($existingColumns as $existingColumn) {
                        if (
                            strcasecmp($existingColumn['name'], 'SERVICE_ID') === 0
                            && $existingColumn['data_type'] === 'int'
                        ) {
                            $hasServiceIdColumn = true;
                        } elseif (
                            strcasecmp($existingColumn['name'], $columnName) === 0
                        ) {
                            $hasMatchingDetailColumn = match ($columnType) {
                                'TEXT' => $existingColumn['data_type'] === 'text',
                                'VARCHAR(255)' => $existingColumn['data_type'] === 'varchar'
                                    && (int)$existingColumn['character_length'] === 255,
                                'INT' => $existingColumn['data_type'] === 'int',
                                'DECIMAL(10,2)' => $existingColumn['data_type'] === 'decimal'
                                    && (int)$existingColumn['precision'] === 10
                                    && (int)$existingColumn['scale'] === 2,
                                default => false
                            };
                        }
                    }

                    $tableMatches = count($existingColumns) === 2
                        && $hasServiceIdColumn
                        && $hasMatchingDetailColumn;

                    if (!$tableMatches) {
                        $message = 'This service type already has a different detail column or data type.';
                    }
                }

                if ($message === '') {
                    if (!$typeAlreadyInEnum) {
                        $enumSqlValues = array_map(
                            static function ($value) use ($conn) {
                                return "'" . $conn->real_escape_string($value) . "'";
                            },
                            $enumValues
                        );
                        $enumSqlValues[] = "'" . $conn->real_escape_string($serviceType) . "'";

                        // ALTER changes the enum schema; identifiers and data types above are validated first.
                        $conn->query(
                            'ALTER TABLE cleaning_service MODIFY SERVICE_TYPE ENUM('
                                . implode(', ', $enumSqlValues)
                                . ') DEFAULT NULL'
                        );
                        $enumAltered = true;
                    }

                    if (!$tableExists) {
                        $constraintName = 'fk_' . substr(hash('sha256', $tableName), 0, 20);
                        $conn->query(
                            "CREATE TABLE `{$tableName}` (
                                `SERVICE_ID` INT(11) NOT NULL,
                                `{$columnName}` {$columnType} NOT NULL,
                                PRIMARY KEY (`SERVICE_ID`),
                                CONSTRAINT `{$constraintName}`
                                    FOREIGN KEY (`SERVICE_ID`)
                                    REFERENCES cleaning_service (`SERVICE_ID`)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                        );
                        $tableCreated = true;
                    }

                    // Keep the main service and its custom detail row consistent.
                    $conn->begin_transaction();
                    $transactionStarted = true;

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

                    $insertDetails = $conn->prepare(
                        "INSERT INTO `{$tableName}` (`SERVICE_ID`, `{$columnName}`)
                         VALUES (?, ?)"
                    );
                    $insertDetails->bind_param('is', $serviceId, $extraValue);
                    $insertDetails->execute();
                    $insertDetails->close();
                    $conn->commit();
                    $transactionStarted = false;

                    $message = 'Service and new service type added successfully.';
                    $messageType = 'success';
                }
            }
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }

            if ($tableCreated) {
                try {
                    $conn->query("DROP TABLE IF EXISTS `{$tableName}`");
                } catch (mysqli_sql_exception $cleanupException) {
                    error_log('Service detail table cleanup failed: ' . $cleanupException->getMessage());
                }
            }

            if ($enumAltered) {
                try {
                    $previousEnumSqlValues = array_map(
                        static function ($value) use ($conn) {
                            return "'" . $conn->real_escape_string($value) . "'";
                        },
                        $enumValues
                    );
                    $conn->query(
                        'ALTER TABLE cleaning_service MODIFY SERVICE_TYPE ENUM('
                            . implode(', ', $previousEnumSqlValues)
                            . ') DEFAULT NULL'
                    );
                } catch (mysqli_sql_exception $cleanupException) {
                    error_log('Service type cleanup failed: ' . $cleanupException->getMessage());
                }
            }

            error_log('Service creation failed: ' . $exception->getMessage());
            $message = 'The service type or service could not be added. Please check the values and try again.';
        } catch (RuntimeException $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }

            error_log('Service type setup failed: ' . $exception->getMessage());
            $message = 'The service type could not be prepared. Please try again.';
        }
    }
}

// Update only the selected service's price.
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

// Delete services only when no bookings depend on them.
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

            // Lock the service while checking references so bookings cannot be lost.
            $serviceStatement = $conn->prepare(
                'SELECT SERVICE_TYPE FROM cleaning_service WHERE SERVICE_ID = ? FOR UPDATE'
            );
            $serviceStatement->bind_param('i', $serviceId);
            $serviceStatement->execute();
            $lockedServiceType = null;
            $serviceStatement->bind_result($lockedServiceType);
            $serviceExists = $serviceStatement->fetch();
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
                    // Keep the service when bookings depend on it.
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

                    if (!in_array($lockedServiceType, ['R', 'D', 'M'], true)) {
                        $customTableName = $serviceTypeTableName($lockedServiceType);
                        $customDetailStatement = $conn->prepare(
                            "DELETE FROM `{$customTableName}` WHERE SERVICE_ID = ?"
                        );
                        $customDetailStatement->bind_param('i', $serviceId);
                        $customDetailStatement->execute();
                        $customDetailStatement->close();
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

// Load service records together with their type-specific details for the table and View modal.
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
    // These labels correspond to the SERVICE_TYPE enum values.
    'R' => 'Regular Cleaning',
    'D' => 'Deep Cleaning',
    'M' => 'Move-in/Move-out Cleaning'
];

// Translate each enum code into the service name and detail shown in the UI.
$services = [];
while ($row = $result->fetch_assoc()) {
    $row['SERVICE_NAME'] = $serviceNames[$row['SERVICE_TYPE']] ?? $row['SERVICE_TYPE'];

    switch ($row['SERVICE_TYPE']) {
        case 'R':
            $row['DETAIL_LABEL'] = 'Special Request';
            $row['DETAIL_VALUE'] = $row['SPECIAL_REQUEST'] === null
                ? ''
                : (string)$row['SPECIAL_REQUEST'];
            break;
        case 'D':
            $row['DETAIL_LABEL'] = 'Intensity Level';
            $row['DETAIL_VALUE'] = $row['INTENSITY_LEVEL'] === null
                ? ''
                : (string)$row['INTENSITY_LEVEL'];
            break;
        case 'M':
            $row['DETAIL_LABEL'] = 'Number of Workers';
            $row['DETAIL_VALUE'] = $row['WORKER_NUMBER'] === null
                ? ''
                : (string)$row['WORKER_NUMBER'];
            break;
        default:
            $row['DETAIL_LABEL'] = '';
            $row['DETAIL_VALUE'] = '';

            $customTableName = $serviceTypeTableName($row['SERVICE_TYPE']);
            $customColumnLookup = $conn->prepare(
                "SELECT COLUMN_NAME
                 FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME <> 'SERVICE_ID'
                 LIMIT 1"
            );
            $customColumnLookup->bind_param('s', $customTableName);
            $customColumnLookup->execute();
            $customColumnName = null;
            $customColumnLookup->bind_result($customColumnName);

            if (
                $customColumnLookup->fetch()
                && preg_match(
                    '/^[A-Za-z][A-Za-z0-9_]{0,62}$/',
                    (string)$customColumnName
                )
            ) {
                $customColumnLookup->close();
                $customColumnName = (string)$customColumnName;

                $customDetailStatement = $conn->prepare(
                    "SELECT `{$customColumnName}`
                     FROM `{$customTableName}`
                     WHERE SERVICE_ID = ?"
                );
                $customDetailStatement->bind_param('i', $row['SERVICE_ID']);
                $customDetailStatement->execute();
                $customDetailValue = null;
                $customDetailStatement->bind_result($customDetailValue);

                if ($customDetailStatement->fetch()) {
                    $row['DETAIL_LABEL'] = ucwords(
                        str_replace('_', ' ', $customColumnName)
                    );
                    $row['DETAIL_VALUE'] = $customDetailValue === null
                        ? ''
                        : (string)$customDetailValue;
                }

                $customDetailStatement->close();
            } else {
                $customColumnLookup->close();
            }
    }

    $services[] = $row;
}

$result->free();
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

?>

<!-- Show form feedback above the service list. -->
<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo $escapeHtml($messageType); ?>" role="alert">
        <?php echo $escapeHtml($message); ?>
    </div>
<?php endif; ?>

<!-- Main services table and row actions -->
<div class="table-responsive">
    <table class="table table-bordered align-middle service-management-table">
        <thead>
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
    <!-- Back to dashboard -->
    <div class="mt-4">
        <a href="index.php?page=<?= $escapeHtml($dashboardRoute) ?>" class="btn-secondary-rounded">Back to Dashboard</a>
    </div>
</div>

<!-- One details modal and one price-update modal per service. -->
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
                    <?php if ($service['DETAIL_LABEL'] !== '' && $service['DETAIL_VALUE'] !== ''): ?>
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

<!-- Floating action button for adding a service -->
<button
    type="button"
    class="floating-btn"
    aria-label="Add a service"
    data-bs-toggle="modal"
    data-bs-target="#addServiceModal">
    <img src="assets/images/add-icon.png" alt="">
</button>

<!-- New service form -->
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
                        <label class="form-label" for="newServiceType">New Service Type</label>
                        <input
                            type="text"
                            class="form-control"
                            id="newServiceType"
                            name="service_type"
                            maxlength="50"
                            pattern="[A-Za-z][A-Za-z0-9 &amp;-]{1,49}"
                            title="Use 2-50 characters: letters, numbers, spaces, ampersands, or hyphens."
                            placeholder="For example, Window Cleaning"
                            required>
                        <div class="form-text">
                            New types are added to the SERVICE_TYPE enum. Existing custom types
                            can be reused with the same detail column and data type.
                        </div>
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

                    <div class="mb-3">
                        <label class="form-label" for="newExtraColumnName">
                            Extra Detail Column Name
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="newExtraColumnName"
                            name="extra_column_name"
                            maxlength="63"
                            pattern="[A-Za-z][A-Za-z0-9_]{0,62}"
                            title="Start with a letter; use only letters, numbers, and underscores."
                            placeholder="For example, WINDOW_COUNT"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="newExtraColumnType">
                            Extra Detail Data Type
                        </label>
                        <select
                            class="form-select"
                            id="newExtraColumnType"
                            name="extra_column_type"
                            required>
                            <option value="TEXT">TEXT</option>
                            <option value="VARCHAR(255)">VARCHAR(255)</option>
                            <option value="INT">INT</option>
                            <option value="DECIMAL(10,2)">DECIMAL(10,2)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="newExtraValue">Extra Detail Value</label>
                        <input
                            type="text"
                            class="form-control"
                            id="newExtraValue"
                            name="extra_value"
                            required>
                    </div>

                    <div class="form-text">
                        The table name is generated from the service type. Its detail column
                        uses the name and data type selected above.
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
    (function() {
        const columnType = document.getElementById('newExtraColumnType');
        const extraValue = document.getElementById('newExtraValue');

        function updateExtraValueInput() {
            if (columnType.value === 'INT') {
                extraValue.type = 'number';
                extraValue.step = '1';
                extraValue.removeAttribute('maxlength');
            } else if (columnType.value === 'DECIMAL(10,2)') {
                extraValue.type = 'number';
                extraValue.step = '0.01';
                extraValue.removeAttribute('maxlength');
            } else {
                extraValue.type = 'text';
                extraValue.removeAttribute('step');
                extraValue.maxLength = columnType.value === 'VARCHAR(255)' ? 255 : 65535;
            }
        }

        columnType.addEventListener('change', updateExtraValueInput);
        updateExtraValueInput();
    })();
</script>