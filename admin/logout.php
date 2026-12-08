<?php

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    http_response_code(403);
    exit('Invalid request.');
}

if (adminLoggedIn()) {

    $stmt = $pdo->prepare("
        INSERT INTO admin_activity_logs
            (admin_id, action, description)
        VALUES
            (:admin_id, 'LOGOUT', 'Administrator logged out')
    ");

    $stmt->execute([
        'admin_id' => $_SESSION['admin_id']
    ]);
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: ' . url('admin/login.php'));
exit;
