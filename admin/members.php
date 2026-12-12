<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin access
if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/db_connect.php';

const MEMBERS_PER_PAGE = 10;

// The "Back to Dashboard" button call
$dashboardRoute = 'dashboard';


function fetchMemberPage(mysqli $conn, string $search, int $page, int $perPage = MEMBERS_PER_PAGE): array
{
    $where = '';
    $types = '';
    $params = [];

    if ($search !== '') {
        // Escape LIKE wildcards typed by the user
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $where = 'WHERE registered_member.CUSTOMER_ID LIKE ? OR registered_member.CUSTOMER_NAME LIKE ? OR registered_member.CUSTOMER_EMAIL LIKE ?';
        $types = 'sss';
        $params = [$like, $like, $like];
    }

    // Total rows (for the page count)
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM registered_member $where");
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = (int) $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $pages  = max(1, (int) ceil($total / $perPage));
    $page   = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;

    // Rows for this page
    $stmt = $conn->prepare("
        SELECT 
        registered_member.CUSTOMER_ID,
        registered_member.CUSTOMER_NAME,
        registered_member.CUSTOMER_PHONE,
        registered_member.CUSTOMER_ADDRESS,
        registered_member.CUSTOMER_EMAIL,
        registered_member.CUSTOMER_GENDER,
        registered_member.CUSTOMER_DOB,
        mpi.FILE_PATH AS PROFILE_PHOTO
        FROM registered_member
        LEFT JOIN member_profile_image AS mpi
            ON mpi.CUSTOMER_ID = registered_member.CUSTOMER_ID
        $where
        ORDER BY registered_member.CUSTOMER_ID ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param($types . 'ii', ...array_merge($params, [$perPage, $offset]));
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return [
        'rows'    => $rows,
        'total'   => $total,
        'pages'   => $pages,
        'page'    => $page,
        'perPage' => $perPage,
    ];
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Optional fields (address, gender, DOB) is nullable
function orDash($value): string
{
    $value = trim((string) ($value ?? ''));
    return $value === '' ? '-' : e($value);
}

function membersUrl(string $search, int $page): string
{
    $query = ['page' => 'members'];
    if ($search !== '') {
        $query['search'] = $search;
    }
    if ($page > 1) {
        $query['p'] = $page;
    }
    return 'index.php?' . http_build_query($query);
}

// ---------------------
// Request handling
// ---------------------
$search = trim((string) ($_GET['search'] ?? ''));
$result = fetchMemberPage($conn, $search, (int) ($_GET['p'] ?? 1));

$members = $result['rows'];
$total   = $result['total'];
$pages   = $result['pages'];
$page    = $result['page'];

$from = $total === 0 ? 0 : (($page - 1) * $result['perPage']) + 1;
$to   = $from === 0 ? 0 : $from + count($members) - 1;

// Show at most 5 page numbers around the current page
$firstNumber = max(1, $page - 2);
$lastNumber  = min($pages, $page + 2);
?>

<style>

    .mem-wrap {
        width: 100%;
        padding-bottom: 48px;
    }

    /* Search */
    .mem-search .form-control {
        max-width: 560px;
        border: 1px solid var(--secondary-color);
        border-radius: 10px;
        padding: 10px 14px;
        color: var(--text-color);
    }

    .mem-search .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(2, 132, 199, 0.2);
    }

    /* Reuse the site's rounded button; flex containers handle the spacing */
    .mem-search .btn-secondary-rounded,
    .mem-pager .btn-secondary-rounded {
        margin: 0;
        padding: 10px 20px;
    }

    .mem-pager .btn-secondary-rounded {
        padding: 8px 16px;
        min-width: 44px;
        text-align: center;
    }

    .mem-pager .btn-secondary-rounded.is-current {
        background-color: var(--primary-color);
        color: var(--white);
    }

    .mem-pager .btn-secondary-rounded.disabled {
        color: #6c757d;
        background-color: #e9ecef;
        border: 1px solid #adb5bd;
        cursor: not-allowed;
        box-shadow: none;
        pointer-events: none;
    }

    /* Table: full width, tall rows, light-blue header */
    .mem-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: collapse;
        background-color: var(--white);
        color: var(--text-color);
        text-align: center;
        vertical-align: middle;
    }

    .mem-table thead {
        --bs-table-bg: var(--light-blue);
    }

    .mem-table tbody {
        --bs-table-bg: var(--white);
    }

    .mem-table th,
    .mem-table td {
        border: 1px solid #BAE6FD;
        vertical-align: middle;
    }

    .mem-table thead th {
        background-color: var(--light-blue);
        color: var(--dark-blue);
        font-weight: 700;
        padding: 14px 10px;
    }

    .mem-table tbody td {
        height: 80px;
        padding: 10px 12px;
        background-color: var(--white);
    }

    .mem-table tbody tr:hover td {
        background-color: var(--background-color);
    }

    .mem-table .mem-left {
        text-align: left;
        word-break: break-word;
    }

    .mem-table .mem-address {
        max-width: 260px;
    }

    .mem-table .member-profile-picture {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid #BAE6FD;
    }
</style>

<div class="mem-wrap">

    <div class="center-justification mb-4">
        <h2 class="fw-bold">Members Management</h2>
        <p class="text-muted mb-0">View registered member accounts</p>
    </div>

    <!-- Search -->
    <form method="GET" action="index.php" class="mem-search d-flex gap-3 justify-content-center mb-4">
        <input type="hidden" name="page" value="members">
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Search by member name or email"
            value="<?= e($search) ?>"
        >
        <button type="submit" class="btn-secondary-rounded">Search</button>
        <?php if ($search !== ''): ?>
            <a href="index.php?page=members" class="btn-secondary-rounded">Clear</a>
        <?php endif; ?>
    </form>

    <p class="text-muted small mb-2">
        Showing <?= $from ?>&ndash;<?= $to ?> of <?= $total ?> member(s)<?= $search !== '' ? ' for "' . e($search) . '"' : '' ?>
    </p>

    <!-- Members table -->
    <div class="table-responsive">
        <table class="table mem-table">
            <thead>
                <tr>
                    <th>Member ID</th>
                    <th>Profile Picture</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Email</th>
                    <th>Gender</th>
                    <th>Date of Birth</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="8" class="text-muted">No members found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                        <?php
                        $profilePhoto = ltrim((string)($m['PROFILE_PHOTO'] ?? ''), '/');
                        $profilePhotoFile = dirname(__DIR__)
                            . DIRECTORY_SEPARATOR
                            . str_replace('/', DIRECTORY_SEPARATOR, $profilePhoto);
                        $hasProfilePhoto = $profilePhoto !== ''
                            && strpos($profilePhoto, 'uploads/profile/') === 0
                            && is_file($profilePhotoFile);
                        ?>
                        <tr>
                            <td><?= e($m['CUSTOMER_ID']) ?></td>
                            <td>
                                <?php if ($hasProfilePhoto): ?>
                                    <img
                                        class="member-profile-picture"
                                        src="<?= e($profilePhoto) ?>"
                                        alt="Profile picture of <?= e($m['CUSTOMER_NAME'] ?? 'member') ?>"
                                        loading="lazy">
                                <?php else: ?>
                                    <span class="text-muted">No photo</span>
                                <?php endif; ?>
                            </td>
                            <td class="mem-left"><?= orDash($m['CUSTOMER_NAME']) ?></td>
                            <td><?= orDash($m['CUSTOMER_PHONE']) ?></td>
                            <td class="mem-left mem-address"><?= orDash($m['CUSTOMER_ADDRESS']) ?></td>
                            <td class="mem-left"><?= orDash($m['CUSTOMER_EMAIL']) ?></td>
                            <td><?= orDash($m['CUSTOMER_GENDER']) ?></td>
                            <td>
                                <?= !empty($m['CUSTOMER_DOB'])
                                    ? e(date('d-m-Y', strtotime($m['CUSTOMER_DOB'])))
                                    : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mem-pager d-flex justify-content-center gap-2 mt-4">
        <a href="<?= e(membersUrl($search, $page - 1)) ?>"
           class="btn-secondary-rounded <?= $page <= 1 ? 'disabled' : '' ?>"
           <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Previous</a>

        <?php for ($i = $firstNumber; $i <= $lastNumber; $i++): ?>
            <a href="<?= e(membersUrl($search, $i)) ?>"
               class="btn-secondary-rounded <?= $i === $page ? 'is-current' : '' ?>"
               <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>

        <a href="<?= e(membersUrl($search, $page + 1)) ?>"
           class="btn-secondary-rounded <?= $page >= $pages ? 'disabled' : '' ?>"
           <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Next</a>
    </div>

    <!-- Back to dashboard -->
    <div class="mt-4">
        <a href="index.php?page=<?= e($dashboardRoute) ?>" class="btn-secondary-rounded">Back to Dashboard</a>
    </div>

</div>
