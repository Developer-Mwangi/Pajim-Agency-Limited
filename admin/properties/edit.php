
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$propertyId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$propertyId) {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $propertyId]);
$property = $stmt->fetch();

if (!$property) {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

$imageStmt = $pdo->prepare("
    SELECT *
    FROM property_images
    WHERE property_id = :property_id
    ORDER BY is_cover DESC, display_order ASC, id ASC
");

$imageStmt->execute(['property_id' => $propertyId]);
$images = $imageStmt->fetchAll();

$errors = [];

$old = [
    'title' => $property['title'],
    'property_type' => $property['property_type'],
    'listing_type' => $property['listing_type'],
    'county' => $property['county'],
    'location' => $property['location'],
    'address' => $property['address'] ?? '',
    'price' => $property['price'],
    'price_period' => $property['price_period'],
    'bedrooms' => $property['bedrooms'],
    'bathrooms' => $property['bathrooms'],
    'parking_spaces' => $property['parking_spaces'],
    'land_size' => $property['land_size'] ?? '',
    'property_size' => $property['property_size'] ?? '',
    'description' => $property['description'],
    'featured' => (int) $property['featured'],
    'status' => $property['status']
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

    foreach ($old as $field => $value) {
        if (isset($_POST[$field]) && !is_array($_POST[$field])) {
            $old[$field] = trim($_POST[$field]);
        }
    }

    $old['featured'] = isset($_POST['featured']) ? 1 : 0;

    if (!verifyCsrfToken()) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    // Validate required information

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
        $errors[] = 'Invalid property category.';
    }

    if (!in_array($old['listing_type'], $allowedListingTypes, true)) {
        $errors[] = 'Invalid listing type.';
    }

    if (!in_array($old['price_period'], $allowedPeriods, true)) {
        $errors[] = 'Invalid price period.';
    }

    if (!in_array($old['status'], $allowedStatuses, true)) {
        $errors[] = 'Invalid publication status.';
    }

    if (!is_numeric($old['price']) || (float) $old['price'] <= 0) {
        $errors[] = 'Enter a valid property price.';
    }

    if ($old['listing_type'] === 'SALE') {
        $old['price_period'] = 'ONCE';
    } elseif ($old['price_period'] === 'ONCE') {
        $errors[] = 'Rental properties must use monthly or yearly pricing.';
    }

    foreach (['bedrooms', 'bathrooms', 'parking_spaces'] as $field) {
        if (
            filter_var($old[$field], FILTER_VALIDATE_INT) === false ||
            (int) $old[$field] < 0
        ) {
            $errors[] = 'Bedrooms, bathrooms and parking spaces must be zero or greater.';
            break;
        }
    }

    // Determine existing images to remove

    $removeImageIds = $_POST['remove_images'] ?? [];

    if (!is_array($removeImageIds)) {
        $removeImageIds = [];
    }

    $removeImageIds = array_values(array_unique(array_filter(
        array_map('intval', $removeImageIds),
        fn($id) => $id > 0
    )));

    $existingImageIds = array_map(
        'intval',
        array_column($images, 'id')
    );

    $removeImageIds = array_values(array_intersect(
        $removeImageIds,
        $existingImageIds
    ));

    $remainingImages = array_values(array_filter(
        $images,
        fn($image) => !in_array((int) $image['id'], $removeImageIds, true)
    ));

    // Validate selected cover image

    $coverImageId = filter_input(INPUT_POST, 'cover_image_id', FILTER_VALIDATE_INT);

    if (
        !$coverImageId ||
        !in_array($coverImageId, array_map(
            fn($image) => (int) $image['id'],
            $remainingImages
        ), true)
    ) {
        $coverImageId = 0;
    }

    // Validate additional photographs

    $uploadedFiles = [];
    $uploadDirectory = __DIR__ . '/../../uploads/properties/';
    $relativeUploadDirectory = 'uploads/properties/';

    if (
        isset($_FILES['images']) &&
        is_array($_FILES['images']['name'])
    ) {

        $fileCount = count($_FILES['images']['name']);

        $currentImageCount = count($remainingImages);

        if ($currentImageCount + $fileCount > 20) {
            $errors[] = 'A property can have a maximum of 20 photographs.';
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

                $temporaryFile = $_FILES['images']['tmp_name'][$i];
                $fileSize = (int) $_FILES['images']['size'][$i];

                if ($fileSize > 5 * 1024 * 1024) {
                    $errors[] = 'Each photograph must be 5MB or smaller.';
                    continue;
                }

                $imageInfo = @getimagesize($temporaryFile);

                if ($imageInfo === false) {
                    $errors[] = 'An uploaded file is not a valid image.';
                    continue;
                }

                $mime = $imageInfo['mime'] ?? '';

                $allowedMimeTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedMimeTypes[$mime])) {
                    $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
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
        $filesToDelete = [];

        try {

            if (!is_dir($uploadDirectory)) {
                if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Unable to create the property image folder.');
                }
            }

            // Generate a unique slug, excluding the current property

            $baseSlug = createSlug($old['title']);

            if ($baseSlug === '') {
                $baseSlug = 'property';
            }

            $slug = $baseSlug;
            $counter = 1;

            $slugCheck = $pdo->prepare("
                SELECT COUNT(*)
                FROM properties
                WHERE slug = :slug
                AND id != :id
            ");

            while (true) {
                $slugCheck->execute([
                    'slug' => $slug,
                    'id' => $propertyId
                ]);

                if ((int) $slugCheck->fetchColumn() === 0) {
                    break;
                }

                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            $pdo->beginTransaction();

            // Update property details

            $update = $pdo->prepare("
                UPDATE properties SET
                    title = :title,
                    slug = :slug,
                    property_type = :property_type,
                    listing_type = :listing_type,
                    county = :county,
                    location = :location,
                    address = :address,
                    price = :price,
                    price_period = :price_period,
                    bedrooms = :bedrooms,
                    bathrooms = :bathrooms,
                    parking_spaces = :parking_spaces,
                    land_size = :land_size,
                    property_size = :property_size,
                    description = :description,
                    featured = :featured,
                    status = :status
                WHERE id = :id
            ");

            $update->execute([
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
                'featured' => $old['featured'],
                'status' => $old['status'],
                'id' => $propertyId
            ]);

            // Remove selected images from the database

            if (!empty($removeImageIds)) {

                $placeholders = implode(',', array_fill(0, count($removeImageIds), '?'));

                $deleteImages = $pdo->prepare("
                    DELETE FROM property_images
                    WHERE property_id = ?
                    AND id IN ($placeholders)
                ");

                $deleteImages->execute(array_merge(
                    [$propertyId],
                    $removeImageIds
                ));

                foreach ($images as $image) {
                    if (in_array((int) $image['id'], $removeImageIds, true)) {
                        $filesToDelete[] = __DIR__ . '/../../' . $image['image_path'];
                    }
                }
            }

            // Upload additional images

            $insertImage = $pdo->prepare("
                INSERT INTO property_images (
                    property_id,
                    image_path,
                    is_cover,
                    display_order
                ) VALUES (
                    :property_id,
                    :image_path,
                    0,
                    :display_order
                )
            ");

            $newImageIds = [];

            $nextOrder = count($remainingImages);

            foreach ($uploadedFiles as $index => $file) {

                $filename = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                $destination = $uploadDirectory . $filename;

                if (!move_uploaded_file($file['temporary'], $destination)) {
                    throw new RuntimeException('Unable to save an uploaded photograph.');
                }

                $movedFiles[] = $destination;

                $insertImage->execute([
                    'property_id' => $propertyId,
                    'image_path' => $relativeUploadDirectory . $filename,
                    'display_order' => $nextOrder + $index
                ]);

                $newImageIds[] = (int) $pdo->lastInsertId();
            }

            // Select the cover image

            $selectedCoverId = 0;

            if ($coverImageId > 0) {
                $selectedCoverId = $coverImageId;
            } elseif (!empty($remainingImages)) {

                foreach ($remainingImages as $image) {
                    if ((int) $image['is_cover'] === 1) {
                        $selectedCoverId = (int) $image['id'];
                        break;
                    }
                }

                if ($selectedCoverId === 0) {
                    $selectedCoverId = (int) $remainingImages[0]['id'];
                }

            } elseif (!empty($newImageIds)) {
                $selectedCoverId = $newImageIds[0];
            }

            // Reset all covers and assign the selected cover

            $pdo->prepare("
                UPDATE property_images
                SET is_cover = 0
                WHERE property_id = ?
            ")->execute([$propertyId]);

            if ($selectedCoverId > 0) {
                $pdo->prepare("
                    UPDATE property_images
                    SET is_cover = 1
                    WHERE id = ?
                    AND property_id = ?
                ")->execute([$selectedCoverId, $propertyId]);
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
                'action' => 'PROPERTY_UPDATED',
                'description' => 'Updated property listing: ' . $old['title']
            ]);

            $pdo->commit();

            // Delete removed image files after successful database update

            foreach ($filesToDelete as $filePath) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }

            header('Location: ' . url('admin/properties/index.php?updated=1'));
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

            $errors[] = 'Unable to update the property. Please check your information and try again.';
        }
    }

    // Refresh existing images after a failed submission

    $imageStmt->execute(['property_id' => $propertyId]);
    $images = $imageStmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Property | Pajim Agency</title>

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
                <h1>Edit Property</h1>
            </div>

            <div class="admin-topbar-user">
                <i class="fa-solid fa-circle-user"></i>
                <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
            </div>

        </header>


        <div class="admin-content">

            <div class="admin-welcome">

                <div>
                    <h2>Update Property Details</h2>
                    <p>Make changes to this property listing.</p>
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
                  action="<?= e(url('admin/properties/edit.php?id=' . $propertyId)); ?>"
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
                            <p>Update the main property details.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group full-width">
                            <label for="title">Property Title <span>*</span></label>

                            <input type="text"
                                   id="title"
                                   name="title"
                                   value="<?= e($old['title']); ?>"
                                   required>
                        </div>


                        <div class="form-group">
                            <label for="property_type">Property Category <span>*</span></label>

                            <select id="property_type" name="property_type" required>

                                <?php foreach ($allowedTypes as $type): ?>
                                    <option value="<?= e($type); ?>"
                                        <?= $old['property_type'] === $type ? 'selected' : ''; ?>>
                                        <?= e(ucwords(strtolower(str_replace('_', ' ', $type)))); ?>
                                    </option>
                                <?php endforeach; ?>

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

                            <textarea id="description"
                                      name="description"
                                      rows="6"
                                      required><?= e($old['description']); ?></textarea>
                        </div>

                    </div>

                </section>


                <!-- Location -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-location-dot"></i> Location Details</h2>
                            <p>Update the property's location.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="county">County <span>*</span></label>

                            <input type="text"
                                   id="county"
                                   name="county"
                                   value="<?= e($old['county']); ?>"
                                   required>
                        </div>


                        <div class="form-group">
                            <label for="location">Location / Area <span>*</span></label>

                            <input type="text"
                                   id="location"
                                   name="location"
                                   value="<?= e($old['location']); ?>"
                                   required>
                        </div>


                        <div class="form-group full-width">
                            <label for="address">Street Address / Additional Details</label>

                            <input type="text"
                                   id="address"
                                   name="address"
                                   value="<?= e($old['address']); ?>">
                        </div>

                    </div>

                </section>


                <!-- Pricing -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-money-bill-wave"></i> Pricing</h2>
                            <p>Update the asking price or rental amount.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="price">Price (KES) <span>*</span></label>

                            <input type="number"
                                   id="price"
                                   name="price"
                                   min="1"
                                   step="0.01"
                                   value="<?= e($old['price']); ?>"
                                   required>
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


                <!-- Features -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-list-check"></i> Property Features</h2>
                            <p>Update accommodation and size information.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="bedrooms">Bedrooms</label>
                            <input type="number" id="bedrooms" name="bedrooms" min="0" value="<?= e($old['bedrooms']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="bathrooms">Bathrooms</label>
                            <input type="number" id="bathrooms" name="bathrooms" min="0" value="<?= e($old['bathrooms']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="parking_spaces">Parking Spaces</label>
                            <input type="number" id="parking_spaces" name="parking_spaces" min="0" value="<?= e($old['parking_spaces']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="land_size">Land Size</label>
                            <input type="text" id="land_size" name="land_size" value="<?= e($old['land_size']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="property_size">Property Size</label>
                            <input type="text" id="property_size" name="property_size" value="<?= e($old['property_size']); ?>">
                        </div>

                    </div>

                </section>


                <!-- Existing photographs -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-images"></i> Existing Photographs</h2>
                            <p>Select a cover photograph or remove images you no longer need.</p>
                        </div>
                    </div>


                    <?php if (empty($images)): ?>

                        <p class="property-no-images">No photographs have been uploaded for this property.</p>

                    <?php else: ?>

                        <div class="property-image-grid">

                            <?php foreach ($images as $image): ?>

                                <div class="property-image-card">

                                    <img src="<?= e(url($image['image_path'])); ?>"
                                         alt="Property photograph">

                                    <div class="property-image-options">

                                        <label>
                                            <input type="radio"
                                                   name="cover_image_id"
                                                   value="<?= (int) $image['id']; ?>"
                                                   <?= (int) $image['is_cover'] === 1 ? 'checked' : ''; ?>>

                                            Set as cover
                                        </label>

                                        <?php if ((int) $image['is_cover'] === 1): ?>
                                            <span class="cover-image-label">Current Cover</span>
                                        <?php endif; ?>

                                        <label class="remove-image-label">
                                            <input type="checkbox"
                                                   name="remove_images[]"
                                                   value="<?= (int) $image['id']; ?>">

                                            Remove image
                                        </label>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>


                <!-- Add more photographs -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-cloud-arrow-up"></i> Add More Photographs</h2>
                            <p>You can upload additional images without removing the existing ones.</p>
                        </div>
                    </div>

                    <div class="form-group">

                        <label for="images">Upload Additional Images</label>

                        <input type="file"
                               id="images"
                               name="images[]"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               multiple>

                        <small>
                            JPG, PNG and WEBP formats only. Maximum 5MB per image.
                            A maximum of 20 photographs is allowed per property.
                        </small>

                    </div>

                </section>


                <!-- Publishing -->

                <section class="admin-panel property-form-section">

                    <div class="property-form-heading">
                        <div>
                            <h2><i class="fa-solid fa-sliders"></i> Publishing Settings</h2>
                            <p>Manage the visibility of this property.</p>
                        </div>
                    </div>

                    <div class="property-form-grid">

                        <div class="form-group">
                            <label for="status">Publication Status</label>

                            <select id="status" name="status">

                                <option value="DRAFT" <?= $old['status'] === 'DRAFT' ? 'selected' : ''; ?>>Draft</option>
                                <option value="PUBLISHED" <?= $old['status'] === 'PUBLISHED' ? 'selected' : ''; ?>>Published</option>
                                <option value="UNPUBLISHED" <?= $old['status'] === 'UNPUBLISHED' ? 'selected' : ''; ?>>Unpublished</option>

                            </select>
                        </div>


                        <div class="form-group property-featured-option">

                            <label>Featured Property</label>

                            <label class="property-checkbox-label">

                                <input type="checkbox"
                                       name="featured"
                                       value="1"
                                       <?= $old['featured'] ? 'checked' : ''; ?>>

                                <span>Display this property as a featured listing.</span>

                            </label>

                        </div>

                    </div>

                </section>


                <!-- Actions -->

                <div class="property-form-actions">

                    <a href="<?= e(url('admin/properties/index.php')); ?>"
                       class="admin-btn admin-btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="admin-btn admin-btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Update Property
                    </button>

                </div>

            </form>

        </div>

    </main>

</body>
</html>
