<?php

require_once __DIR__ . '/../includes/functions.php';

if (adminLoggedIn()) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {

        $error = 'Your session has expired. Please refresh the page.';

    } else {

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {

            $error = 'Please enter your email and password.';

        } else {

            $stmt = $pdo->prepare("
                SELECT id, full_name, email, password, status
                FROM admin_users
                WHERE email = :email
                LIMIT 1
            ");

            $stmt->execute(['email' => $email]);

            $admin = $stmt->fetch();

            if (
                $admin &&
                $admin['status'] === 'ACTIVE' &&
                password_verify($password, $admin['password'])
            ) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_email'] = $admin['email'];

                $log = $pdo->prepare("
                    INSERT INTO admin_activity_logs
                        (admin_id, action, description)
                    VALUES
                        (:admin_id, 'LOGIN', 'Administrator logged in')
                ");

                $log->execute([
                    'admin_id' => $admin['id']
                ]);

                header('Location: ' . url('admin/dashboard.php'));
                exit;

            } else {

                $error = 'Invalid login details or inactive account.';

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Pajim Agency</title>

    <link rel="stylesheet" href="<?= e(asset('css/admin.css')); ?>">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="admin-auth-body">

    <div class="admin-auth-container">

        <div class="admin-auth-brand">

            <img src="<?= e(asset('images/pajim-logo.png')); ?>"
                 alt="Pajim Agency Logo">

            <h1>PAJIM <span>AGENCY</span></h1>

            <p>Property Administration</p>

        </div>


        <div class="admin-auth-card">

            <div class="admin-auth-heading">

                <span>ADMINISTRATION PORTAL</span>

                <h2>Welcome Back</h2>

                <p>Sign in to manage your property listings.</p>

            </div>


            <?php if ($error !== ''): ?>

                <div class="admin-alert admin-alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($error); ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()); ?>">

                <div class="admin-form-group">

                    <label for="email">Email Address</label>

                    <div class="admin-input-icon">

                        <i class="fa-solid fa-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e($_POST['email'] ?? ''); ?>"
                            placeholder="Enter your email"
                            autocomplete="username"
                            required
                        >

                    </div>

                </div>


                <div class="admin-form-group">

                    <label for="password">Password</label>

                    <div class="admin-input-icon">

                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                </div>


                <button type="submit"
                        class="admin-btn admin-btn-primary admin-btn-full">

                    Sign In

                    <i class="fa-solid fa-arrow-right"></i>

                </button>

            </form>

            <div class="admin-auth-back">
                <a href="<?= e(url('index.php')); ?>">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Website
                </a>
            </div>

        </div>


        <p class="admin-auth-footer">
            &copy; <?= date('Y'); ?> Pajim Agency Limited.
            All rights reserved.
        </p>

    </div>

</body>
</html>
