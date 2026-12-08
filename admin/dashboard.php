<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$totalProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties
")->fetchColumn();

$publishedProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties
    WHERE status = 'PUBLISHED'
")->fetchColumn();

$draftProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties
    WHERE status = 'DRAFT'
")->fetchColumn();

$unpublishedProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties
    WHERE status = 'UNPUBLISHED'
")->fetchColumn();

$recentProperties = $pdo->query("
    SELECT id, title, property_type, listing_type, price, status, created_at
    FROM properties
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Pajim Agency</title>

    <link rel="stylesheet" href="<?= e(asset('css/admin.css')); ?>">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="admin-dashboard-body">

    <aside class="admin-sidebar">

        <div class="admin-sidebar-brand">

            <img src="<?= e(asset('images/pajim-logo.png')); ?>"
                 alt="Pajim Agency">

            <div>
                <strong>PAJIM AGENCY</strong>
                <span>Administration</span>
            </div>

        </div>


        <div class="admin-sidebar-section">
            MAIN MENU
        </div>

        <nav class="admin-sidebar-nav">

            <a href="<?= e(url('admin/dashboard.php')); ?>"
               class="active">
                <i class="fa-solid fa-gauge-high"></i>
                Dashboard
            </a>

            <a href="<?= e(url('admin/properties/index.php')); ?>">
                <i class="fa-solid fa-building"></i>
                Properties
            </a>
            <a href="<?= e(url('admin/enquiries/index.php')); ?>">
                <i class="fa-solid fa-envelope"></i>
                Enquiries
            </a>

        </nav>


        <div class="admin-sidebar-section">
            WEBSITE
        </div>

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


    <main class="admin-main">

        <header class="admin-topbar">

            <div>
                <span>ADMINISTRATION</span>
                <h1>Dashboard</h1>
            </div>

            <div class="admin-topbar-user">
                <i class="fa-solid fa-circle-user"></i>
                <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
            </div>

        </header>


        <div class="admin-content">

            <div class="admin-welcome">
                <h2>Welcome back, <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>!</h2>

                <p>
                    Manage your property listings and keep your website updated.
                </p>
            </div>


            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <div class="admin-stat-icon">
                        <i class="fa-solid fa-building"></i>
                    </div>

                    <span>Total Properties</span>
                    <strong><?= number_format($totalProperties); ?></strong>
                </div>


                <div class="admin-stat-card">
                    <div class="admin-stat-icon published">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <span>Published</span>
                    <strong><?= number_format($publishedProperties); ?></strong>
                </div>


                <div class="admin-stat-card">
                    <div class="admin-stat-icon draft">
                        <i class="fa-solid fa-file-pen"></i>
                    </div>

                    <span>Drafts</span>
                    <strong><?= number_format($draftProperties); ?></strong>
                </div>


                <div class="admin-stat-card">
                    <div class="admin-stat-icon unpublished">
                        <i class="fa-solid fa-eye-slash"></i>
                    </div>

                    <span>Unpublished</span>
                    <strong><?= number_format($unpublishedProperties); ?></strong>
                </div>

            </div>


            <section class="admin-panel">

                <div class="admin-panel-heading">

                    <div>
                        <h2>Recent Properties</h2>
                        <p>Your latest property listings.</p>
                    </div>

                    <a href="<?= e(url('admin/properties/index.php')); ?>"
                       class="admin-btn admin-btn-primary">
                        Manage Properties
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>


                <div class="admin-table-wrapper">

                    <table class="admin-table">

                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Category</th>
                                <th>Listing</th>
                                <th>Price</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($recentProperties)): ?>

                                <tr>
                                    <td colspan="5" class="admin-empty-state">
                                        No properties have been added yet.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($recentProperties as $property): ?>

                                    <tr>

                                        <td>
                                            <strong><?= e($property['title']); ?></strong>
                                        </td>

                                        <td><?= e($property['property_type']); ?></td>

                                        <td><?= e($property['listing_type']); ?></td>

                                        <td><?= e(formatPrice($property['price'])); ?></td>

                                        <td>
                                            <span class="admin-status <?= strtolower(e($property['status'])); ?>">
                                                <?= e($property['status']); ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

    </main>

</body>
</html>
