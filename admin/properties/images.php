
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$propertyId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$propertyId || $propertyId < 1) {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

$propertyStmt = $pdo->prepare("
    SELECT id, title, location, county
    FROM properties
    WHERE id = :id
    LIMIT 1
");

$propertyStmt->execute(['id' => $propertyId]);
$property = $propertyStmt->fetch();

if (!$property) {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

$uploadDirectory = __DIR__ . '/../../uploads/properties/';
$errors = [];
$success = '';

/*
|--------------------------------------------------------------------------
| Load property photographs
|--------------------------------------------------------------------------
*/

function getPropertyImages($pdo, $propertyId)
{
    $stmt = $pdo->prepare("
        SELECT id, image_path, is_cover, display_order
        FROM property_images
        WHERE property_id = :property_id
        ORDER BY display_order ASC, id ASC
    ");

    $stmt->execute(['property_id' => $propertyId]);

    return $stmt->fetchAll();
}

$images = getPropertyImages($pdo, $propertyId);


/*
|--------------------------------------------------------------------------
| Save gallery changes
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        $errors[] = 'Your session has expired. Refresh the page and try again.';
    }

    $removeIds = $_POST['remove_images'] ?? [];
    $orders = $_POST['display_order'] ?? [];

    if (!is_array($removeIds)) {
        $removeIds = [];
    }

    if (!is_array($orders)) {
        $orders = [];
    }

    $removeIds = array_values(array_unique(array_filter(
        array_map('intval', $removeIds),
        fn($id) => $id > 0
    )));

    $existingIds = array_map('intval', array_column($images, 'id'));

    foreach ($removeIds as $removeId) {
        if (!in_array($removeId, $existingIds, true)) {
            $errors[] = 'An invalid photograph was selected for removal.';
            break;
        }
    }

    $remainingIds = array_values(array_diff($existingIds, $removeIds));

    $coverImageId = filter_input(INPUT_POST, 'cover_image_id', FILTER_VALIDATE_INT);
    $coverImageId = $coverImageId ?: 0;

    if ($coverImageId && !in_array($coverImageId, $remainingIds, true)) {
        $errors[] = 'Please select a valid cover photograph.';
    }

    // Validate display order values
    $validatedOrders = [];

    foreach ($orders as $imageId => $order) {

        $imageId = (int) $imageId;

        if (!in_array($imageId, $remainingIds, true)) {
            continue;
        }

        if (
            filter_var($order, FILTER_VALIDATE_INT) === false ||
            (int) $order < 0
        ) {
            $errors[] = 'Display order must be a whole number equal to or greater than zero.';
            break;
        }

        $validatedOrders[$imageId] = (int) $order;
    }

    // Validate new uploads
    $newUploads = [];

    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {

        $fileCount = count($_FILES['images']['name']);

        if (count($remainingIds) + $fileCount > 20) {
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

                $newUploads[] = [
                    'temporary' => $temporaryFile,
                    'extension' => $allowedMimeTypes[$mime]
                ];
            }
        }
    }

    if (empty($errors)) {

        $movedFiles = [];
        $deletedFilePaths = [];

        try {

            if (!is_dir($uploadDirectory)) {
                if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    throw new RuntimeException('Unable to create the image upload directory.');
                }
            }

            // Keep track of existing image records
            $imageById = [];

            foreach ($images as $image) {
                $imageById[(int) $image['id']] = $image;
            }

            $currentCoverId = 0;

            foreach ($images as $image) {
                if ((int) $image['is_cover'] === 1) {
                    $currentCoverId = (int) $image['id'];
                    break;
                }
            }

            // Preserve the existing cover unless it is removed
            if (!$coverImageId && in_array($currentCoverId, $remainingIds, true)) {
                $coverImageId = $currentCoverId;
            }

            // If no existing image remains, the first new upload becomes the cover
            if (!$coverImageId && empty($remainingIds) && !empty($newUploads)) {
                $coverImageId = 0;
            }

            $pdo->beginTransaction();

            // Update display order
            foreach ($validatedOrders as $imageId => $order) {

                $orderStmt = $pdo->prepare("
                    UPDATE property_images
                    SET display_order = :display_order
                    WHERE id = :id
                    AND property_id = :property_id
                ");

                $orderStmt->execute([
                    'display_order' => $order,
                    'id' => $imageId,
                    'property_id' => $propertyId
                ]);
            }

            // Delete selected image records
            foreach ($removeIds as $removeId) {

                if (!isset($imageById[$removeId])) {
                    continue;
                }

                $deletedFilePaths[] = $imageById[$removeId]['image_path'];

                $deleteStmt = $pdo->prepare("
                    DELETE FROM property_images
                    WHERE id = :id
                    AND property_id = :property_id
                ");

                $deleteStmt->execute([
                    'id' => $removeId,
                    'property_id' => $propertyId
                ]);
            }

            // Determine next display order
            $maxOrderStmt = $pdo->prepare("
                SELECT COALESCE(MAX(display_order), -1)
                FROM property_images
                WHERE property_id = :property_id
            ");

            $maxOrderStmt->execute(['property_id' => $propertyId]);

            $nextOrder = (int) $maxOrderStmt->fetchColumn() + 1;

            // Upload new photographs
            $newImageIds = [];

            foreach ($newUploads as $upload) {

                $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];

                $destination = $uploadDirectory . $filename;

                if (!move_uploaded_file($upload['temporary'], $destination)) {
                    throw new RuntimeException('A photograph could not be saved.');
                }

                $movedFiles[] = $destination;

                $relativePath = 'uploads/properties/' . $filename;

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

                $insertImage->execute([
                    'property_id' => $propertyId,
                    'image_path' => $relativePath,
                    'display_order' => $nextOrder
                ]);

                $newImageIds[] = (int) $pdo->lastInsertId();

                $nextOrder++;
            }

            // Determine the final cover image
            if (!$coverImageId) {

                if (!empty($newImageIds)) {
                    $coverImageId = $newImageIds[0];
                } elseif (!empty($remainingIds)) {
                    $coverImageId = $remainingIds[0];
                }
            }

            // Reset all cover flags
            $resetCover = $pdo->prepare("
                UPDATE property_images
                SET is_cover = 0
                WHERE property_id = :property_id
            ");

            $resetCover->execute(['property_id' => $propertyId]);

            // Set the selected cover
            if ($coverImageId) {

                $setCover = $pdo->prepare("
                    UPDATE property_images
                    SET is_cover = 1
                    WHERE id = :id
                    AND property_id = :property_id
                ");

                $setCover->execute([
                    'id' => $coverImageId,
                    'property_id' => $propertyId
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
                'action' => 'PROPERTY_IMAGES_UPDATED',
                'description' => 'Updated photographs for property: ' . $property['title']
            ]);

            $pdo->commit();

            // Remove physical files only after database commit
            $realUploadDirectory = realpath($uploadDirectory);

            if ($realUploadDirectory !== false) {

                foreach ($deletedFilePaths as $relativePath) {

                    if (
                        strpos($relativePath, 'uploads/properties/') !== 0 ||
                        strpos($relativePath, '..') !== false
                    ) {
                        continue;
                    }

                    $filename = basename($relativePath);

                    $filePath = $realUploadDirectory . DIRECTORY_SEPARATOR . $filename;

                    if (is_file($filePath)) {
                        unlink($filePath);
                    }
                }
            }

            header('Location: ' . url('admin/properties/images.php?id=' . $propertyId . '&saved=1'));
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($movedFiles as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }

            error_log($e->getMessage());

            $errors[] = 'Unable to save the photograph changes. Please try again.';
        }
    }
}

$images = getPropertyImages($pdo, $propertyId);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Property Photographs | Pajim Agency</title>

    <link rel="stylesheet" href="<?= e(asset('css/admin.css')); ?>">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="admin-dashboard-body">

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


<main class="admin-main">

    <header class="admin-topbar">

        <div>
            <span>PROPERTY MANAGEMENT</span>
            <h1>Photograph Manager</h1>
        </div>

        <div class="admin-topbar-user">
            <i class="fa-solid fa-circle-user"></i>
            <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
        </div>

    </header>


    <div class="admin-content">

        <div class="property-images-page-heading">

            <div>
                <a href="<?= e(url('admin/properties/index.php')); ?>"
                   class="property-back-link">

                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Properties

                </a>

                <h2><?= e($property['title']); ?></h2>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    <?= e($property['location']); ?>, <?= e($property['county']); ?>
                </p>
            </div>

        </div>


        <?php if (isset($_GET['saved'])): ?>

            <div class="admin-success-alert">
                <i class="fa-solid fa-circle-check"></i>
                Property photographs updated successfully.
            </div>

        <?php endif; ?>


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


        <form action="<?= e(url('admin/properties/images.php?id=' . $propertyId)); ?>"
              method="POST"
              enctype="multipart/form-data"
              class="property-images-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrfToken()); ?>">


            <section class="admin-panel property-images-panel">

                <div class="admin-panel-heading">

                    <div>
                        <h2>Property Gallery</h2>
                        <p>
                            Select a cover photograph, arrange the display order
                            or remove unwanted images.
                        </p>
                    </div>

                    <span class="property-results-count">
                        <?= count($images); ?> / 20 photographs
                    </span>

                </div>


                <?php if (empty($images)): ?>

                    <div class="property-images-empty">
                        <i class="fa-solid fa-images"></i>
                        <strong>No photographs uploaded yet.</strong>
                        <span>Upload photographs below to create this property's gallery.</span>
                    </div>

                <?php else: ?>

                    <div class="property-image-grid">

                        <?php foreach ($images as $image): ?>

                            <div class="property-image-card">

                                <div class="property-image-preview">

                                    <img
                                        src="<?= e(asset($image['image_path'])); ?>"
                                        alt="<?= e($property['title']); ?>"
                                    >

                                    <?php if ((int) $image['is_cover'] === 1): ?>

                                        <span class="property-cover-badge">
                                            <i class="fa-solid fa-star"></i>
                                            Cover Image
                                        </span>

                                    <?php endif; ?>

                                </div>


                                <div class="property-image-controls">

                                    <label class="property-cover-choice">

                                        <input
                                            type="radio"
                                            name="cover_image_id"
                                            value="<?= (int) $image['id']; ?>"
                                            <?= (int) $image['is_cover'] === 1 ? 'checked' : ''; ?>
                                        >

                                        Set as cover

                                    </label>


                                    <label class="property-order-label">

                                        Display order

                                        <input
                                            type="number"
                                            name="display_order[<?= (int) $image['id']; ?>]"
                                            min="0"
                                            value="<?= (int) $image['display_order']; ?>"
                                        >

                                    </label>


                                    <label class="property-remove-choice">

                                        <input
                                            type="checkbox"
                                            name="remove_images[]"
                                            value="<?= (int) $image['id']; ?>"
                                        >

                                        Remove photograph

                                    </label>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>


            <section class="admin-panel property-upload-panel">

                <div class="admin-panel-heading">

                    <div>
                        <h2>Upload More Photographs</h2>
                        <p>
                            Add additional property photographs to the gallery.
                        </p>
                    </div>

                </div>


                <div class="property-image-upload-area">

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                    <label for="property-images-upload">
                        Choose Photographs
                    </label>

                    <input
                        type="file"
                        name="images[]"
                        id="property-images-upload"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                    >

                    <small>
                        JPG, PNG and WEBP formats. Maximum 5MB per image.
                        Maximum 20 photographs per property.
                    </small>

                    <div id="property-image-file-list"></div>

                </div>

            </section>


            <div class="property-form-actions">

                <a href="<?= e(url('admin/properties/index.php')); ?>"
                   class="admin-btn admin-btn-secondary">

                    Cancel

                </a>

                <button type="submit" class="admin-btn admin-btn-primary">

                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Gallery Changes

                </button>

            </div>

        </form>

    </div>

</main>


<script>
const imageInput = document.getElementById('property-images-upload');
const fileList = document.getElementById('property-image-file-list');

imageInput.addEventListener('change', function () {

    fileList.innerHTML = '';

    if (this.files.length === 0) {
        return;
    }

    const heading = document.createElement('strong');
    heading.textContent = this.files.length + ' photograph(s) selected';
    fileList.appendChild(heading);

    Array.from(this.files).forEach(function (file) {

        const item = document.createElement('div');
        item.textContent = file.name;
        fileList.appendChild(item);

    });

});
</script>

</body>
</html>
