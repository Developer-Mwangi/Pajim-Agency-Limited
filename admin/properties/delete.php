
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

// Verify CSRF token
if (!verifyCsrfToken()) {
    http_response_code(403);
    exit('Invalid security token. Please go back and try again.');
}

// Validate property ID
$propertyId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$propertyId || $propertyId < 1) {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

try {

    // Retrieve property information
    $propertyStmt = $pdo->prepare("
        SELECT id, title
        FROM properties
        WHERE id = :id
        LIMIT 1
    ");

    $propertyStmt->execute([
        'id' => $propertyId
    ]);

    $property = $propertyStmt->fetch();

    if (!$property) {
        header('Location: ' . url('admin/properties/index.php'));
        exit;
    }

    // Retrieve associated photographs before deleting the property
    $imageStmt = $pdo->prepare("
        SELECT image_path
        FROM property_images
        WHERE property_id = :property_id
    ");

    $imageStmt->execute([
        'property_id' => $propertyId
    ]);

    $images = $imageStmt->fetchAll();

    // Delete property and related database records
    $pdo->beginTransaction();

    $deleteStmt = $pdo->prepare("
        DELETE FROM properties
        WHERE id = :id
    ");

    $deleteStmt->execute([
        'id' => $propertyId
    ]);

    // Record activity
    $logStmt = $pdo->prepare("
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

    $logStmt->execute([
        'admin_id' => $_SESSION['admin_id'] ?? null,
        'action' => 'PROPERTY_DELETED',
        'description' => 'Deleted property listing: ' . $property['title']
    ]);

    $pdo->commit();

    // Delete physical image files after successful database deletion
    $uploadDirectory = realpath(__DIR__ . '/../../uploads/properties');

    if ($uploadDirectory !== false) {

        foreach ($images as $image) {

            $relativePath = $image['image_path'];

            // Only process files from the property uploads folder
            if (
                strpos($relativePath, 'uploads/properties/') !== 0 ||
                strpos($relativePath, '..') !== false
            ) {
                continue;
            }

            $filename = basename($relativePath);
            $filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

            if (is_file($filePath)) {
                unlink($filePath);
            }
        }
    }

    header('Location: ' . url('admin/properties/index.php?deleted=1'));
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to delete this property. Please try again.');
}
