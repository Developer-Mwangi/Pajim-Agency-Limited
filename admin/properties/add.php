
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pageTitle = 'Add Property';

$errors = [];
$success = '';

$old = [
    'title' => '',
    'property_type' => 'APARTMENT',
    'listing_type' => 'SALE',
    'county' => '',
    'location' => '',
    'address' => '',
    'price' => '',
    'price_period' => 'ONCE',
    'bedrooms' => '0',
    'bathrooms' => '0',
    'parking_spaces' => '0',
    'land_size' => '',
    'property_size' => '',
    'description' => '',
    'featured' => '0',
    'status' => 'DRAFT'
];

$allowedTypes = [
    'APARTMENT',
    'HOUSE',
    'MAISONETTE',
    'TOWNHOUSE',
    'LAND',
    'COMMERCIAL',
    'OFFICE',
    'OTHER'
];

$allowedListingTypes = ['SALE', 'RENT'];
$allowedPeriods = ['MONTHLY', 'YEARLY', 'ONCE'];
$allowedStatuses = ['DRAFT', 'PUBLISHED', 'UNPUBLISHED'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($old as $field => $default) {
        if (isset($_POST[$field]) && !is_array($_POST[$field])) {
            $old[$field] = trim($_POST[$field]);
        }
    }

    if (!verifyCsrfToken()) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    // Validate required fields
    if ($old['title'] === '') {
        $errors[] = 'Property title is required.';
    }

    if ($old['county'] === '') {
        $errors[] = 'County is required.';
    }

    if ($old['location'] === '') {
        $errors[] = 'Property location is required.';
    }

    if ($old['description'] === '') {
        $errors[] = 'Property description is required.';
    }

    if (!in_array($old['property_type'], $allowedTypes, true)) {
        $errors[] = 'Please select a valid property category.';
    }

    if (!in_array($old['listing_type'], $allowedListingTypes, true)) {
        $errors[] = 'Please select a valid listing type.';
    }

    if (!in_array($old['price_period'], $allowedPeriods, true)) {
        $errors[] = 'Please select a valid price period.';
    }

    if (!in_array($old['status'], $allowedStatuses, true)) {
        $errors[] = 'Please select a valid publication status.';
    }

    if (!is_numeric($old['price']) || (float) $old['price'] <= 0) {
        $errors[] = 'Enter a valid property price greater than zero.';
    }

    if ($old['listing_type'] === 'SALE') {
        $old['price_period'] = 'ONCE';
    } elseif ($old['price_period'] === 'ONCE') {
        $errors[] = 'For rental properties, select monthly or yearly pricing.';
    }

    foreach (['bedrooms', 'bathrooms', 'parking_spaces'] as $numberField) {
        if (
            filter_var($old[$numberField], FILTER_VALIDATE_INT) === false ||
            (int) $old[$numberField] < 0
        ) {
            $errors[] = 'Bedrooms, bathrooms and parking spaces must be zero or greater.';
            break;
        }
    }

    // Validate uploaded photographs
    $uploadedFiles = [];
    $uploadDirectory = __DIR__ . '/../../uploads/properties/';
    $relativeUploadDirectory = 'uploads/properties/';

    if (
        isset($_FILES['images']) &&
        is_array($_FILES['images']['name'])
    ) {
        $fileCount = count($_FILES['images']['name']);

        if ($fileCount > 20) {
            $errors[] = 'You can upload a maximum of 20 photographs per property.';
        } else {
            for ($i = 0; $i < $fileCount; $i++) {

                $fileError = $_FILES['images']['error'][$i];

                if ($fileError === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($fileError !== UPLOAD_ERR_OK) {
                    $errors[] = 'One or more photographs could not be uploaded.';
                    continue;
                }

                $fileSize = (int) $_FILES['images']['size'][$i];
                $temporaryFile = $_FILES['images']['tmp_name'][$i];

                if ($fileSize > 5 * 1024 * 1024) {
                    $errors[] = 'Each photograph must be 5MB or smaller.';
                    continue;
                }

                $imageInfo = @getimagesize($temporaryFile);

                if ($imageInfo === false) {
                    $errors[] = 'One of the uploaded files is not a valid image.';
                    continue;
                }

                $mime = $imageInfo['mime'] ?? '';

                $allowedMimeTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedMimeTypes[$mime])) {
                    $errors[] = 'Only JPG, PNG and WEBP photographs are allowed.';
                    continue;
                }

                $uploadedFiles[] = [
                    'temporary' => $temporaryFile,
                    'extension' => $allowedMimeTypes[$mime]
                ];
            }
        }
    }

    if (empty($errors)) {

        $movedFiles = [];

        try {

            if (!is_dir($uploadDirectory)) {
                if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Unable to create the property image folder.');
                }
            }

            // Generate a unique slug
            $baseSlug = createSlug($old['title']);

            if ($baseSlug === '') {
                $baseSlug = 'property';
            }

            $slug = $baseSlug;
            $counter = 1;

            $slugCheck = $pdo->prepare("
                SELECT COUNT(*) FROM properties WHERE slug = :slug
            ");

            while (true) {
                $slugCheck->execute(['slug' => $slug]);

                if ((int) $slugCheck->fetchColumn() === 0) {
                    break;
                }

                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            $pdo->beginTransaction();

            // Insert property
            $insertProperty = $pdo->prepare("
                INSERT INTO properties (
                    title,
                    slug,
                    property_type,
                    listing_type,
                    county,
                    location,
                    address,
                    price,
                    price_period,
                    bedrooms,
                    bathrooms,
                    parking_spaces,
                    land_size,
                    property_size,
                    description,
                    featured,
                    status
                ) VALUES (
                    :title,
                    :slug,
                    :property_type,
                    :listing_type,
                    :county,
                    :location,
                    :address,
                    :price,
                    :price_period,
                    :bedrooms,
                    :bathrooms,
                    :parking_spaces,
                    :land_size,
                    :property_size,
                    :description,
                    :featured,
                    :status
                )
            ");

            $insertProperty->execute([
                'title' => $old['title'],
                'slug' => $slug,
                'property_type' => $old['property_type'],
                'listing_type' => $old['listing_type'],
                'county' => $old['county'],
                'location' => $old['location'],
                'address' => $old['address'] !== '' ? $old['address'] : null,
                'price' => $old['price'],
                'price_period' => $old['price_period'],
                'bedrooms' => (int) $old['bedrooms'],
                'bathrooms' => (int) $old['bathrooms'],
                'parking_spaces' => (int) $old['parking_spaces'],
                'land_size' => $old['land_size'] !== '' ? $old['land_size'] : null,
                'property_size' => $old['property_size'] !== '' ? $old['property_size'] : null,
                'description' => $old['description'],
                'featured' => $old['featured'] === '1' ? 1 : 0,
                'status' => $old['status']
            ]);

            $propertyId = (int) $pdo->lastInsertId();

            // Save photographs
            $insertImage = $pdo->prepare("
                INSERT INTO property_images (
                    property_id,
                    image_path,
                    is_cover,
                    display_order
                ) VALUES (
                    :property_id,
                    :image_path,
                    :is_cover,
                    :display_order
                )
            ");

            foreach ($uploadedFiles as $index => $file) {

                $filename = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                $destination = $uploadDirectory . $filename;

                if (!move_uploaded_file($file['temporary'], $destination)) {
                    throw new RuntimeException('Unable to save one of the property photographs.');
                }

                $movedFiles[] = $destination;

                $insertImage->execute([
                    'property_id' => $propertyId,
                    'image_path' => $relativeUploadDirectory . $filename,
                    'is_cover' => $index === 0 ? 1 : 0,
                    'display_order' => $index
                ]);
            }

            // Record activity
            $log = $pdo->prepare("
                INSERT INTO admin_activity_logs (
                    admin_id,
                    action,
                    description
                ) VALUES (
                    :admin_id,
                    :action,
                    :description
                )
            ");

            $log->execute([
                'admin_id' => $_SESSION['admin_id'] ?? null,
                'action' => 'PROPERTY_CREATED',
                'description' => 'Created property listing: ' . $old['title']
            ]);

            $pdo->commit();

            header('Location: ' . url('admin/properties/index.php?created=1'));
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($movedFiles as $filePath) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }

            error_log($e->getMessage());

            $errors[] = 'The property could not be saved. Please check your information and try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Property | Pajim Agency</title>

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

            <a href="<?= e(url('admin/dashboard.php')); ?>">
                <i class="fa-solid fa-gauge-high"></i>
                Dashboard
            </a>

            <a href="<?= e(url('admin/properties/index.php')); ?>" class="active">
                <i class="fa-solid fa-building"></i>
                Properties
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
                <span>PROPERTY MANAGEMENT</span>
                <h1>Add Property</h1>
            </div>

            <div class="admin-topbar-user">
                <i class="fa-solid fa-circle-user"></i>
                <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
            </div>

        </header>


        <div class="admin-content">

            <div class="admin-welcome">

                <div>
                    <h2>Register New Property</h2>
                    <p>Enter the property details below to create a listing.</p>
                </div>

                <a href="<?= e(url('admin/properties/index.php')); ?>"
                   class="admin-btn admin-btn-secondary">

                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Properties

                </a>

            </div>


            <?php if (!empty($errors)): ?>

                <div class="admin-form-alert error">

                    <strong>Please correct the following:</strong>

                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>

                </div>

            <?php endif; ?>


            <form method="POST"
                  action="<?= e(url('admin/properties/add.php')); ?>"
                  enctype="multipart/form-data"
                  class="property-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()); ?>">


                <!-- Basic information -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-circle-info"></i> Basic Information</h2>
                            <p>Provide the main details of the property.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group full-width">
                            <label for="title">Property Title <span>*</span></label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                value="<?= e($old['title']); ?>"
                                placeholder="e.g. Spacious 3 Bedroom Apartment in Ruiru"
                                required
                            >
                        </div>


                        <div class="form-group">
                            <label for="property_type">Property Category <span>*</span></label>

                            <select id="property_type" name="property_type" required>

                                <option value="APARTMENT" <?= $old['property_type'] === 'APARTMENT' ? 'selected' : ''; ?>>Apartment</option>
                                <option value="HOUSE" <?= $old['property_type'] === 'HOUSE' ? 'selected' : ''; ?>>House</option>
                                <option value="MAISONETTE" <?= $old['property_type'] === 'MAISONETTE' ? 'selected' : ''; ?>>Maisonette</option>
                                <option value="TOWNHOUSE" <?= $old['property_type'] === 'TOWNHOUSE' ? 'selected' : ''; ?>>Townhouse</option>
                                <option value="LAND" <?= $old['property_type'] === 'LAND' ? 'selected' : ''; ?>>Land</option>
                                <option value="COMMERCIAL" <?= $old['property_type'] === 'COMMERCIAL' ? 'selected' : ''; ?>>Commercial Property</option>
                                <option value="OFFICE" <?= $old['property_type'] === 'OFFICE' ? 'selected' : ''; ?>>Office</option>
                                <option value="OTHER" <?= $old['property_type'] === 'OTHER' ? 'selected' : ''; ?>>Other</option>

                            </select>
                        </div>


                        <div class="form-group">
                            <label for="listing_type">Listing Type <span>*</span></label>

                            <select id="listing_type" name="listing_type" required>

                                <option value="SALE" <?= $old['listing_type'] === 'SALE' ? 'selected' : ''; ?>>For Sale</option>
                                <option value="RENT" <?= $old['listing_type'] === 'RENT' ? 'selected' : ''; ?>>For Rent</option>

                            </select>
                        </div>


                        <div class="form-group full-width">
                            <label for="description">Property Description <span>*</span></label>

                            <textarea
                                id="description"
                                name="description"
                                rows="6"
                                placeholder="Describe the property, its features and nearby amenities..."
                                required
                            ><?= e($old['description']); ?></textarea>
                        </div>

                    </div>

                </section>


                <!-- Location -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-location-dot"></i> Location Details</h2>
                            <p>Specify where the property is situated.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="county">County <span>*</span></label>

                            <input
                                type="text"
                                id="county"
                                name="county"
                                value="<?= e($old['county']); ?>"
                                placeholder="e.g. Kiambu"
                                required
                            >
                        </div>


                        <div class="form-group">
                            <label for="location">Location / Area <span>*</span></label>

                            <input
                                type="text"
                                id="location"
                                name="location"
                                value="<?= e($old['location']); ?>"
                                placeholder="e.g. Ruiru, Membley"
                                required
                            >
                        </div>


                        <div class="form-group full-width">
                            <label for="address">Street Address / Additional Location Details</label>

                            <input
                                type="text"
                                id="address"
                                name="address"
                                value="<?= e($old['address']); ?>"
                                placeholder="Enter street, estate or landmark details"
                            >
                        </div>

                    </div>

                </section>


                <!-- Pricing -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-money-bill-wave"></i> Pricing</h2>
                            <p>Set the asking price or rental amount.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="price">Price (KES) <span>*</span></label>

                            <input
                                type="number"
                                id="price"
                                name="price"
                                min="1"
                                step="0.01"
                                value="<?= e($old['price']); ?>"
                                placeholder="e.g. 25000"
                                required
                            >
                        </div>


                        <div class="form-group">
                            <label for="price_period">Price Period</label>

                            <select id="price_period" name="price_period">

                                <option value="ONCE" <?= $old['price_period'] === 'ONCE' ? 'selected' : ''; ?>>One-time payment</option>
                                <option value="MONTHLY" <?= $old['price_period'] === 'MONTHLY' ? 'selected' : ''; ?>>Monthly</option>
                                <option value="YEARLY" <?= $old['price_period'] === 'YEARLY' ? 'selected' : ''; ?>>Yearly</option>

                            </select>
                        </div>

                    </div>

                </section>


                <!-- Property features -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-list-check"></i> Property Features</h2>
                            <p>Enter the property's accommodation and size details.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="bedrooms">Bedrooms</label>

                            <input
                                type="number"
                                id="bedrooms"
                                name="bedrooms"
                                min="0"
                                value="<?= e($old['bedrooms']); ?>"
                            >
                        </div>


                        <div class="form-group">
                            <label for="bathrooms">Bathrooms</label>

                            <input
                                type="number"
                                id="bathrooms"
                                name="bathrooms"
                                min="0"
                                value="<?= e($old['bathrooms']); ?>"
                            >
                        </div>


                        <div class="form-group">
                            <label for="parking_spaces">Parking Spaces</label>

                            <input
                                type="number"
                                id="parking_spaces"
                                name="parking_spaces"
                                min="0"
                                value="<?= e($old['parking_spaces']); ?>"
                            >
                        </div>


                        <div class="form-group">
                            <label for="land_size">Land Size</label>

                            <input
                                type="text"
                                id="land_size"
                                name="land_size"
                                value="<?= e($old['land_size']); ?>"
                                placeholder="e.g. 50 x 100 ft, 1/8 acre"
                            >
                        </div>


                        <div class="form-group">
                            <label for="property_size">Property Size</label>

                            <input
                                type="text"
                                id="property_size"
                                name="property_size"
                                value="<?= e($old['property_size']); ?>"
                                placeholder="e.g. 120 sqm"
                            >
                        </div>

                    </div>

                </section>


                <!-- Photographs -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-images"></i> Property Photographs</h2>
                            <p>Upload clear photographs of the property.</p>
                        </div>
                    </div>

                    <div class="form-group">

                        <label for="images">Upload Images</label>

                        <input
                            type="file"
                            id="images"
                            name="images[]"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            multiple
                        >

                        <small>
                            Accepted formats: JPG, PNG and WEBP.
                            Maximum 5MB per image and 20 images per property.
                            The first uploaded image will be the cover photo.
                        </small>

                    </div>

                </section>


                <!-- Publishing settings -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-sliders"></i> Publishing Settings</h2>
                            <p>Control how this property appears on your website.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="status">Publication Status</label>

                            <select id="status" name="status">

                                <option value="DRAFT" <?= $old['status'] === 'DRAFT' ? 'selected' : ''; ?>>Save as Draft</option>
                                <option value="PUBLISHED" <?= $old['status'] === 'PUBLISHED' ? 'selected' : ''; ?>>Publish Property</option>
                                <option value="UNPUBLISHED" <?= $old['status'] === 'UNPUBLISHED' ? 'selected' : ''; ?>>Unpublished</option>

                            </select>
                        </div>


                        <div class="form-group property-featured-option">

                            <label for="featured">Featured Property</label>

                            <label class="property-checkbox-label">

                                <input
                                    type="checkbox"
                                    id="featured"
                                    name="featured"
                                    value="1"
                                    <?= $old['featured'] === '1' ? 'checked' : ''; ?>
                                >

                                <span>Display this property as a featured listing.</span>

                            </label>

                        </div>

                    </div>

                </section>


                <!-- Form actions -->

                <div class="property-form-actions">

                    <a href="<?= e(url('admin/properties/index.php')); ?>"
                       class="admin-btn admin-btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="admin-btn admin-btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Property
                    </button>

                </div>

            </form>

        </div>

    </main>

</body>
</html>
