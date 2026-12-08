<?php

require_once __DIR__ . '/../includes/functions.php';

$errors = [];
$success = false;

$adminCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM admin_users"
)->fetchColumn();

if ($adminCount > 0) {
    http_response_code(403);
    exit('Administrator setup is already complete. Please use the login page.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '') {
        $errors[] = 'Please enter the administrator name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 10) {
        $errors[] = 'Your password must contain at least 10 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'The passwords do not match.';
    }

    $adminCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM admin_users"
    )->fetchColumn();

    if ($adminCount > 0) {
        $errors[] = 'Administrator setup has already been completed.';
    }

    if (empty($errors)) {

        try {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                INSERT INTO admin_users
                    (full_name, email, password, status)
                VALUES
                    (:full_name, :email, :password, 'ACTIVE')
            ");

            $stmt->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password' => $hashedPassword
            ]);

            $success = true;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = 'Unable to create the administrator account. Please try again.';

        }

    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Administrator | Pajim Agency</title>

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

            <?php if ($success): ?>

                <div class="admin-auth-icon success-icon">
                    <i class="fa-solid fa-check"></i>
                </div>

                <h2>Account Created</h2>

                <p class="admin-auth-description">
                    Your administrator account has been created successfully.
                    You can now sign in to manage property listings.
                </p>

                <a href="<?= e(url('admin/login.php')); ?>"
                   class="admin-btn admin-btn-primary admin-btn-full">
                    Proceed to Login
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            <?php else: ?>

                <div class="admin-auth-heading">
                    <span>INITIAL SETUP</span>
                    <h2>Create Administrator</h2>
                    <p>Set up your first Pajim administrator account.</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="admin-alert admin-alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p>
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <?= e($error); ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrfToken()); ?>">

                    <div class="admin-form-group">
                        <label for="full_name">Full Name</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            value="<?= e($_POST['full_name'] ?? ''); ?>"
                            placeholder="Enter your full name"
                            required
                        >
                    </div>

                    <div class="admin-form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e($_POST['email'] ?? ''); ?>"
                            placeholder="Enter your email address"
                            required
                        >
                    </div>

                    <div class="admin-form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimum 10 characters"
                            minlength="10"
                            required
                        >
                    </div>

                    <div class="admin-form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Repeat your password"
                            minlength="10"
                            required
                        >
                    </div>

                    <button type="submit"
                            class="admin-btn admin-btn-primary admin-btn-full">
                        Create Administrator
                        <i class="fa-solid fa-user-shield"></i>
                    </button>

                </form>

            <?php endif; ?>

        </div>

        <p class="admin-auth-footer">
            &copy; <?= date('Y'); ?> Pajim Agency Limited.
            All rights reserved.
        </p>

    </div>

</body>
</html>
