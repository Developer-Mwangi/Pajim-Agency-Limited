```php
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();


// Statistics
$totalEnquiries = (int) $pdo->query("
    SELECT COUNT(*) FROM contact_enquiries
")->fetchColumn();

$newEnquiries = (int) $pdo->query("
    SELECT COUNT(*) FROM contact_enquiries
    WHERE status = 'NEW'
")->fetchColumn();

$readEnquiries = (int) $pdo->query("
    SELECT COUNT(*) FROM contact_enquiries
    WHERE status = 'READ'
")->fetchColumn();

$respondedEnquiries = (int) $pdo->query("
    SELECT COUNT(*) FROM contact_enquiries
    WHERE status = 'RESPONDED'
")->fetchColumn();


// Search and filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$allowedStatuses = ['NEW', 'READ', 'RESPONDED', 'CLOSED'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];

if ($search !== '') {

    $where[] = "(
        full_name LIKE :name
        OR email LIKE :email
        OR subject LIKE :subject
        OR phone LIKE :phone
    )";

    $term = '%' . $search . '%';

    $params['name'] = $term;
    $params['email'] = $term;
    $params['subject'] = $term;
    $params['phone'] = $term;
}

if ($status !== '') {
    $where[] = "status = :status";
    $params['status'] = $status;
}

$whereSql = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';


// Fetch enquiries
$stmt = $pdo->prepare("
    SELECT *
    FROM contact_enquiries
    {$whereSql}
    ORDER BY
        CASE status
            WHEN 'NEW' THEN 1
            WHEN 'READ' THEN 2
            WHEN 'RESPONDED' THEN 3
            WHEN 'CLOSED' THEN 4
        END,
        created_at DESC,
        id DESC
");

$stmt->execute($params);

$enquiries = $stmt->fetchAll();


// Status styling
function enquiryStatusClass($status)
{
    $classes = [
        'NEW' => 'new',
        'READ' => 'read',
        'RESPONDED' => 'responded',
        'CLOSED' => 'closed'
    ];

    return $classes[$status] ?? '';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Enquiries | Pajim Agency</title>

    <link rel="stylesheet" href="<?= e(asset('css/admin.css')); ?>">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="admin-dashboard-body">


<!-- SIDEBAR -->

<aside class="admin-sidebar">

    <div class="admin-sidebar-brand">

        <img src="<?= e(asset('images/pajim-logo.png')); ?>" alt="Pajim Agency">

        <div>
            <strong>PAJIM AGENCY</strong>
            <span>Administration</span>
        </div>

    </div>


    <div class="admin-sidebar-section">MAIN MENU</div>

    <nav class="admin-sidebar-nav">

        <a href="<?= e(url('admin/dashboard.php')); ?>">
            <i class="fa-solid fa-gauge-high"></i>
            Dashboard
        </a>

        <a href="<?= e(url('admin/properties/index.php')); ?>">
            <i class="fa-solid fa-building"></i>
            Properties
        </a>

        <a href="<?= e(url('admin/enquiries/index.php')); ?>" class="active">
            <i class="fa-solid fa-envelope"></i>
            Enquiries

            <?php if ($newEnquiries > 0): ?>
                <span class="enquiry-sidebar-count">
                    <?= number_format($newEnquiries); ?>
                </span>
            <?php endif; ?>

        </a>

    </nav>


    <div class="admin-sidebar-section">WEBSITE</div>

    <nav class="admin-sidebar-nav">

        <a href="<?= e(url('properties.php')); ?>" target="_blank">
            <i class="fa-solid fa-globe"></i>
            View Website
        </a>

        <a href="<?= e(url('index.php')); ?>" target="_blank">
            <i class="fa-solid fa-house"></i>
            Homepage
        </a>

    </nav>


    <div class="admin-sidebar-bottom">

        <div class="admin-user-info">

            <div class="admin-user-avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div>
                <strong><?= e($_SESSION['admin_name'] ?? 'Administrator'); ?></strong>
                <span>Administrator</span>
            </div>

        </div>

        <form action="<?= e(url('admin/logout.php')); ?>" method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrfToken()); ?>">

            <button type="submit" class="admin-logout-button">
                <i class="fa-solid fa-right-from-bracket"></i>
                Sign Out
            </button>

        </form>

    </div>

</aside>


<!-- MAIN CONTENT -->

<main class="admin-main">

    <header class="admin-topbar">

        <div>
            <span>COMMUNICATION MANAGEMENT</span>
            <h1>Enquiries</h1>
        </div>

        <div class="admin-topbar-user">
            <i class="fa-solid fa-circle-user"></i>
            <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
        </div>

    </header>


    <div class="admin-content">


        <!-- NOTIFICATIONS -->

        <?php if (isset($_GET['updated'])): ?>

            <div class="admin-success-alert">
                <i class="fa-solid fa-circle-check"></i>
                Enquiry status updated successfully.
            </div>

        <?php elseif (isset($_GET['deleted'])): ?>

            <div class="admin-success-alert">
                <i class="fa-solid fa-circle-check"></i>
                Enquiry deleted successfully.
            </div>

        <?php endif; ?>


        <!-- INTRODUCTION -->

        <div class="admin-welcome">

            <div>
                <h2>Manage Website Enquiries</h2>

                <p>
                    View, track and manage messages submitted
                    by visitors through your website.
                </p>
            </div>

        </div>


        <!-- STATISTICS -->

        <div class="admin-stats-grid">

            <div class="admin-stat-card">

                <div class="admin-stat-icon">
                    <i class="fa-solid fa-envelope"></i>
                </div>

                <span>Total Enquiries</span>

                <strong><?= number_format($totalEnquiries); ?></strong>

            </div>


            <div class="admin-stat-card">

                <div class="admin-stat-icon draft">
                    <i class="fa-solid fa-bell"></i>
                </div>

                <span>New Enquiries</span>

                <strong><?= number_format($newEnquiries); ?></strong>

            </div>


            <div class="admin-stat-card">

                <div class="admin-stat-icon published">
                    <i class="fa-solid fa-envelope-open"></i>
                </div>

                <span>Read</span>

                <strong><?= number_format($readEnquiries); ?></strong>

            </div>


            <div class="admin-stat-card">

                <div class="admin-stat-icon unpublished">
                    <i class="fa-solid fa-reply"></i>
                </div>

                <span>Responded</span>

                <strong><?= number_format($respondedEnquiries); ?></strong>

            </div>

        </div>


        <!-- ENQUIRY LIST -->

        <section class="admin-panel">

            <div class="admin-panel-heading">

                <div>
                    <h2>All Enquiries</h2>

                    <p>
                        Review messages received from website visitors.
                    </p>
                </div>

                <span class="property-results-count">
                    <?= number_format(count($enquiries)); ?>
                    <?= count($enquiries) === 1 ? 'enquiry' : 'enquiries'; ?>
                </span>

            </div>


            <!-- SEARCH AND FILTERS -->

            <form action="<?= e(url('admin/enquiries/index.php')); ?>"
                  method="GET"
                  class="property-filter-form">

                <div class="property-search-field">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        name="search"
                        placeholder="Search name, email, phone or subject..."
                        value="<?= e($search); ?>"
                    >

                </div>


                <select name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $option): ?>

                        <option
                            value="<?= e($option); ?>"
                            <?= $status === $option ? 'selected' : ''; ?>
                        >
                            <?= e(ucfirst(strtolower($option))); ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <button type="submit" class="admin-btn admin-btn-primary">

                    <i class="fa-solid fa-filter"></i>
                    Filter

                </button>


                <?php if ($search !== '' || $status !== ''): ?>

                    <a href="<?= e(url('admin/enquiries/index.php')); ?>"
                       class="admin-btn admin-btn-secondary">

                        <i class="fa-solid fa-rotate-left"></i>
                        Reset

                    </a>

                <?php endif; ?>

            </form>


            <!-- TABLE -->

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Sender</th>
                            <th>Subject</th>
                            <th>Phone</th>
                            <th>Date Received</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if (empty($enquiries)): ?>

                        <tr>

                            <td colspan="6" class="admin-empty-state">

                                <i class="fa-solid fa-inbox"></i>

                                <strong>No enquiries found.</strong>

                                <span>
                                    Website enquiries will appear here when visitors
                                    submit the contact form.
                                </span>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($enquiries as $enquiry): ?>

                            <tr>

                                <td>

                                    <div class="enquiry-sender-info">

                                        <strong>
                                            <?= e($enquiry['full_name']); ?>
                                        </strong>

                                        <small>
                                            <?= e($enquiry['email']); ?>
                                        </small>

                                    </div>

                                </td>


                                <td>
                                    <strong>
                                        <?= e($enquiry['subject']); ?>
                                    </strong>
                                </td>


                                <td>
                                    <?= e($enquiry['phone'] ?: '—'); ?>
                                </td>


                                <td>
                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime($enquiry['created_at'])
                                    )); ?>
                                </td>


                                <td>

                                    <span class="enquiry-status <?= e(enquiryStatusClass($enquiry['status'])); ?>">
                                        <?= e(ucfirst(strtolower($enquiry['status']))); ?>
                                    </span>

                                </td>


                                <td>

                                    <div class="property-action-buttons">

                                        <a
                                            href="<?= e(url('admin/enquiries/view.php?id=' . (int) $enquiry['id'])); ?>"
                                            class="property-action-edit"
                                            title="View enquiry"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </a>


                                        <form
                                            action="<?= e(url('admin/enquiries/delete.php')); ?>"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to permanently delete this enquiry?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $enquiry['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="property-action-delete"
                                                title="Delete enquiry"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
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


            <div class="admin-panel-footer">

                Showing <?= number_format(count($enquiries)); ?>
                <?= count($enquiries) === 1 ? 'enquiry' : 'enquiries'; ?>

            </div>

        </section>

    </div>

</main>

</body>
</html>
```