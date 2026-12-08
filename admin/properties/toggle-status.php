
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

if (!verifyCsrfToken()) {
    http_response_code(403);
    exit('Invalid security token. Please refresh the page and try again.');
}

$propertyId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$propertyId || $propertyId < 1) {
    header('Location: ' . url('admin/properties/index.php'));
    exit;
}

try {

    $pdo->beginTransaction();

    // Get the current property status
    $stmt = $pdo->prepare("
        SELECT id, title, status
        FROM properties
        WHERE id = :id
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute(['id' => $propertyId]);

    $property = $stmt->fetch();

    if (!$property) {
        $pdo->rollBack();

        header('Location: ' . url('admin/properties/index.php'));
        exit;
    }

    // Published becomes Unpublished.
    // Draft and Unpublished become Published.
    $newStatus = $property['status'] === 'PUBLISHED'
        ? 'UNPUBLISHED'
        : 'PUBLISHED';

    $update = $pdo->prepare("
        UPDATE properties
        SET status = :status
        WHERE id = :id
    ");

    $update->execute([
        'status' => $newStatus,
        'id' => $propertyId
    ]);

    // Record the activity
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
        'action' => $newStatus === 'PUBLISHED'
            ? 'PROPERTY_PUBLISHED'
            : 'PROPERTY_UNPUBLISHED',
        'description' => $newStatus === 'PUBLISHED'
            ? 'Published property: ' . $property['title']
            : 'Unpublished property: ' . $property['title']
    ]);

    $pdo->commit();

    $message = $newStatus === 'PUBLISHED'
        ? 'published=1'
        : 'unpublished=1';

    header('Location: ' . url('admin/properties/index.php?' . $message));
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to update the property status. Please try again.');
}
