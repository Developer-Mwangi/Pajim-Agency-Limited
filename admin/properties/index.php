
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

/*
|--------------------------------------------------------------------------
| Dashboard statistics
|--------------------------------------------------------------------------
*/

$totalProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties
")->fetchColumn();

$publishedProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties WHERE status = 'PUBLISHED'
")->fetchColumn();

$draftProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties WHERE status = 'DRAFT'
")->fetchColumn();

$unpublishedProperties = (int) $pdo->query("
    SELECT COUNT(*) FROM properties WHERE status = 'UNPUBLISHED'
")->fetchColumn();


/*
|--------------------------------------------------------------------------
| Search and filters
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$listingType = $_GET['listing_type'] ?? '';
$status = $_GET['status'] ?? '';

if (!in_array($listingType, ['SALE', 'RENT'], true)) {
    $listingType = '';
}

if (!in_array($status, ['DRAFT', 'PUBLISHED', 'UNPUBLISHED'], true)) {
    $status = '';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(
        p.title LIKE :title
        OR p.location LIKE :location
        OR p.county LIKE :county
    )";

    $term = '%' . $search . '%';

    $params['title'] = $term;
    $params['location'] = $term;
    $params['county'] = $term;
}

if ($listingType !== '') {
    $where[] = "p.listing_type = :listing_type";
    $params['listing_type'] = $listingType;
}

if ($status !== '') {
    $where[] = "p.status = :status";
    $params['status'] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';


/*
|--------------------------------------------------------------------------
| Retrieve properties and cover photographs
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.id,
        p.title,
        p.property_type,
        p.listing_type,
        p.location,
        p.county,
        p.price,
        p.price_period,
        p.featured,
        p.status,
        p.created_at,

        (
            SELECT pi.image_path
            FROM property_images pi
            WHERE pi.property_id = p.id
            ORDER BY pi.is_cover DESC, pi.display_order ASC, pi.id ASC
            LIMIT 1
        ) AS cover_image,

        (
            SELECT COUNT(*)
            FROM property_images pi
            WHERE pi.property_id = p.id
        ) AS image_count

    FROM properties p

    {$whereSql}

    ORDER BY p.created_at DESC, p.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Helper functions
|--------------------------------------------------------------------------
*/

function propertyStatusClass($status)
{
    $classes = [
        'PUBLISHED' => 'published',
        'DRAFT' => 'draft',
        'UNPUBLISHED' => 'unpublished'
    ];

    return $classes[$status] ?? '';
}

function propertyListingPrice($property)
{
    $price = formatPrice($property['price']);

    if ($property['listing_type'] === 'RENT') {
        if ($property['price_period'] === 'MONTHLY') {
            return $price . ' / month';
        }

        if ($property['price_period'] === 'YEARLY') {
            return $price . ' / year';
        }
    }

    return $price;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Properties | Pajim Agency</title>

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

        <a href="<?= e(url('admin/properties/index.php')); ?>" class="active">
            <i class="fa-solid fa-building"></i>
            Properties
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
            <span>PROPERTY MANAGEMENT</span>
            <h1>Properties</h1>
        </div>

        <div class="admin-topbar-user">
            <i class="fa-solid fa-circle-user"></i>
            <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
        </div>

    </header>


    <div class="admin-content">


        <!-- SUCCESS NOTIFICATIONS -->

        <?php
        $notifications = [
            'created' => 'Property added successfully.',
            'updated' => 'Property details updated successfully.',
            'deleted' => 'Property deleted successfully.',
            'published' => 'Property published successfully and is now available on your website.',
            'unpublished' => 'Property unpublished successfully and is no longer visible on your website.'
        ];

        $notificationDisplayed = false;

        foreach ($notifications as $key => $message):

            if (isset($_GET[$key]) && !$notificationDisplayed):

                $notificationDisplayed = true;
        ?>

                <div class="admin-success-alert">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= e($message); ?>
                </div>

        <?php
            endif;

        endforeach;
        ?>


        <!-- PAGE INTRODUCTION -->

        <div class="admin-welcome property-page-welcome">

            <div>
                <h2>Manage Property Listings</h2>

                <p>
                    Add, update, publish and manage all properties listed
                    by Pajim Agency.
                </p>
            </div>

            <a href="<?= e(url('admin/properties/add.php')); ?>"
               class="admin-btn admin-btn-primary">

                <i class="fa-solid fa-plus"></i>
                Add New Property

            </a>

        </div>


        <!-- STATISTICS -->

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


        <!-- PROPERTY LISTINGS -->

        <section class="admin-panel">

            <div class="admin-panel-heading">

                <div>
                    <h2>All Properties</h2>
                    <p>Manage your property inventory and website listings.</p>
                </div>

                <span class="property-results-count">
                    <?= number_format(count($properties)); ?>
                    <?= count($properties) === 1 ? 'property' : 'properties'; ?>
                </span>

            </div>


            <!-- SEARCH AND FILTERS -->

            <form action="<?= e(url('admin/properties/index.php')); ?>"
                  method="GET"
                  class="property-filter-form">

                <div class="property-search-field">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        name="search"
                        placeholder="Search by title, location or county..."
                        value="<?= e($search); ?>"
                    >

                </div>


                <select name="listing_type">

                    <option value="">All Listing Types</option>

                    <option value="SALE"
                        <?= $listingType === 'SALE' ? 'selected' : ''; ?>>
                        For Sale
                    </option>

                    <option value="RENT"
                        <?= $listingType === 'RENT' ? 'selected' : ''; ?>>
                        For Rent
                    </option>

                </select>


                <select name="status">

                    <option value="">All Statuses</option>

                    <option value="PUBLISHED"
                        <?= $status === 'PUBLISHED' ? 'selected' : ''; ?>>
                        Published
                    </option>

                    <option value="DRAFT"
                        <?= $status === 'DRAFT' ? 'selected' : ''; ?>>
                        Draft
                    </option>

                    <option value="UNPUBLISHED"
                        <?= $status === 'UNPUBLISHED' ? 'selected' : ''; ?>>
                        Unpublished
                    </option>

                </select>


                <button type="submit" class="admin-btn admin-btn-primary">
                    <i class="fa-solid fa-filter"></i>
                    Filter
                </button>


                <?php if ($search !== '' || $listingType !== '' || $status !== ''): ?>

                    <a href="<?= e(url('admin/properties/index.php')); ?>"
                       class="admin-btn admin-btn-secondary">

                        <i class="fa-solid fa-rotate-left"></i>
                        Reset

                    </a>

                <?php endif; ?>

            </form>


            <!-- PROPERTY TABLE -->

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Property</th>
                            <th>Category</th>
                            <th>Listing</th>
                            <th>Price</th>
                            <th>Photographs</th>
                            <th>Featured</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if (empty($properties)): ?>

                        <tr>

                            <td colspan="8" class="admin-empty-state">

                                <i class="fa-solid fa-building-circle-exclamation"></i>

                                <strong>No properties found.</strong>

                                <span>
                                    Try adjusting your search or add a new property.
                                </span>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($properties as $property): ?>

                            <tr>


                                <!-- PROPERTY -->

                                <td>

                                    <div class="property-listing-info">

                                        <?php if (!empty($property['cover_image'])): ?>

                                            <img
                                                src="<?= e(asset($property['cover_image'])); ?>"
                                                alt="<?= e($property['title']); ?>"
                                            >

                                        <?php else: ?>

                                            <div class="property-listing-placeholder">
                                                <i class="fa-solid fa-image"></i>
                                            </div>

                                        <?php endif; ?>


                                        <div>

                                            <strong><?= e($property['title']); ?></strong>

                                            <small>
                                                <i class="fa-solid fa-location-dot"></i>
                                                <?= e($property['location']); ?>,
                                                <?= e($property['county']); ?>
                                            </small>

                                        </div>

                                    </div>

                                </td>


                                <!-- CATEGORY -->

                                <td>
                                    <?= e(ucwords(strtolower(str_replace('_', ' ', $property['property_type'])))); ?>
                                </td>


                                <!-- LISTING TYPE -->

                                <td>

                                    <span class="property-listing-type <?= strtolower(e($property['listing_type'])); ?>">

                                        <?= $property['listing_type'] === 'SALE'
                                            ? 'For Sale'
                                            : 'For Rent'; ?>

                                    </span>

                                </td>


                                <!-- PRICE -->

                                <td>
                                    <strong>
                                        <?= e(propertyListingPrice($property)); ?>
                                    </strong>
                                </td>


                                <!-- PHOTOGRAPHS -->

                                <td>

                                    <a
                                        href="<?= e(url('admin/properties/images.php?id=' . (int) $property['id'])); ?>"
                                        class="property-image-count"
                                        title="Manage property photographs"
                                    >

                                        <i class="fa-solid fa-images"></i>

                                        <?= (int) $property['image_count']; ?>

                                    </a>

                                </td>


                                <!-- FEATURED -->

                                <td>

                                    <?php if ((int) $property['featured'] === 1): ?>

                                        <span class="property-featured">
                                            <i class="fa-solid fa-star"></i>
                                            Featured
                                        </span>

                                    <?php else: ?>

                                        <span class="property-not-featured">—</span>

                                    <?php endif; ?>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span class="admin-status <?= e(propertyStatusClass($property['status'])); ?>">

                                        <?= e(ucfirst(strtolower($property['status']))); ?>

                                    </span>

                                </td>


                                <!-- ACTIONS -->

                                <td>

                                    <div class="property-action-buttons">


                                        <!-- EDIT -->

                                        <a
                                            href="<?= e(url('admin/properties/edit.php?id=' . (int) $property['id'])); ?>"
                                            class="property-action-edit"
                                            title="Edit property"
                                        >

                                            <i class="fa-solid fa-pen-to-square"></i>

                                        </a>


                                        <!-- PHOTOGRAPH MANAGER -->

                                        <a
                                            href="<?= e(url('admin/properties/images.php?id=' . (int) $property['id'])); ?>"
                                            class="property-action-images"
                                            title="Manage photographs"
                                        >

                                            <i class="fa-solid fa-images"></i>

                                        </a>


                                        <!-- PUBLISH / UNPUBLISH -->

                                        <form
                                            action="<?= e(url('admin/properties/toggle-status.php')); ?>"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to change this property publication status?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $property['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="property-action-toggle"
                                                title="<?= $property['status'] === 'PUBLISHED' ? 'Unpublish property' : 'Publish property'; ?>"
                                            >

                                                <i class="fa-solid <?= $property['status'] === 'PUBLISHED' ? 'fa-eye-slash' : 'fa-globe'; ?>"></i>

                                            </button>

                                        </form>


                                        <!-- DELETE -->

                                        <form
                                            action="<?= e(url('admin/properties/delete.php')); ?>"
                                            method="POST"
                                            onsubmit="return confirm('Permanently delete this property and its photographs? This action cannot be undone.');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $property['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="property-action-delete"
                                                title="Delete property"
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

                Showing <?= number_format(count($properties)); ?>
                <?= count($properties) === 1 ? 'property' : 'properties'; ?>

            </div>

        </section>

    </div>

</main>

</body>
</html>
