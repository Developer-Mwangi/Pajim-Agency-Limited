
<?php

require_once __DIR__ . '/../includes/functions.php';

if (adminLoggedIn()) {
    header('Location: ' . url('admin/dashboard.php'));
} else {
    header('Location: ' . url('admin/login.php'));
}

exit;
