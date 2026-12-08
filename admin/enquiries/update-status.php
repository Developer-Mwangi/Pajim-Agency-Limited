
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('admin/enquiries/index.php'));
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    exit('Invalid security token. Please go back and try again.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$status = $_POST['status'] ?? '';

$allowedStatuses = ['NEW', 'READ', 'RESPONDED', 'CLOSED'];

if (!$id || $id < 1 || !in_array($status, $allowedStatuses, true)) {
    header('Location: ' . url('admin/enquiries/index.php'));
    exit;
}

$stmt = $pdo->prepare("
    UPDATE contact_enquiries
    SET status = :status
    WHERE id = :id
");

$stmt->execute([
    'status' => $status,
    'id' => $id
]);

header('Location: ' . url('admin/enquiries/view.php?id=' . $id . '&updated=1'));
exit;
