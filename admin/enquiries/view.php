```php
<?php

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: ' . url('admin/enquiries/index.php'));
    exit;
}


// Fetch enquiry.
$stmt = $pdo->prepare("
    SELECT *
    FROM contact_enquiries
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);

$enquiry = $stmt->fetch();

if (!$enquiry) {
    header('Location: ' . url('admin/enquiries/index.php'));
    exit;
}


// Automatically mark new enquiries as read when opened.
if ($enquiry['status'] === 'NEW') {

    $update = $pdo->prepare("
        UPDATE contact_enquiries
        SET status = 'READ'
        WHERE id = :id
        AND status = 'NEW'
    ");

    $update->execute(['id' => $id]);

    $enquiry['status'] = 'READ';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Enquiry | Pajim Agency</title>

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

        <a href="<?= e(url('admin/properties/index.php')); ?>">
            <i class="fa-solid fa-building"></i>
            Properties
        </a>

        <a href="<?= e(url('admin/enquiries/index.php')); ?>" class="active">
            <i class="fa-solid fa-envelope"></i>
            Enquiries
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
            <span>COMMUNICATION MANAGEMENT</span>
            <h1>View Enquiry</h1>
        </div>

        <div class="admin-topbar-user">
            <i class="fa-solid fa-circle-user"></i>
            <?= e($_SESSION['admin_name'] ?? 'Administrator'); ?>
        </div>

    </header>


    <div class="admin-content">

        <div class="admin-welcome">

            <div>
                <h2>Enquiry Details</h2>

                <p>
                    Review the visitor's message and update its status.
                </p>
            </div>

            <a href="<?= e(url('admin/enquiries/index.php')); ?>"
               class="admin-btn admin-btn-secondary">

                <i class="fa-solid fa-arrow-left"></i>
                Back to Enquiries

            </a>

        </div>


        <section class="admin-panel enquiry-detail-panel">

            <div class="admin-panel-heading">

                <div>
                    <h2><?= e($enquiry['subject']); ?></h2>

                    <p>
                        Received on
                        <?= e(date(
                            'd M Y, h:i A',
                            strtotime($enquiry['created_at'])
                        )); ?>
                    </p>
                </div>

                <span class="enquiry-status <?= e(strtolower($enquiry['status'])); ?>">
                    <?= e(ucfirst(strtolower($enquiry['status']))); ?>
                </span>

            </div>


            <div class="enquiry-detail-grid">

                <div class="enquiry-detail-item">
                    <span>Full Name</span>
                    <strong><?= e($enquiry['full_name']); ?></strong>
                </div>

                <div class="enquiry-detail-item">
                    <span>Email Address</span>
                    <strong>
                        <a href="mailto:<?= e($enquiry['email']); ?>">
                            <?= e($enquiry['email']); ?>
                        </a>
                    </strong>
                </div>

                <div class="enquiry-detail-item">
                    <span>Phone Number</span>

                    <strong>
                        <?php if (!empty($enquiry['phone'])): ?>

                            <a href="tel:<?= e($enquiry['phone']); ?>">
                                <?= e($enquiry['phone']); ?>
                            </a>

                        <?php else: ?>

                            Not provided

                        <?php endif; ?>
                    </strong>
                </div>

                <div class="enquiry-detail-item">
                    <span>Enquiry Subject</span>
                    <strong><?= e($enquiry['subject']); ?></strong>
                </div>

            </div>


            <div class="enquiry-message-box">

                <h3>
                    <i class="fa-solid fa-message"></i>
                    Message
                </h3>

                <div>
                    <?= nl2br(e($enquiry['message'])); ?>
                </div>

            </div>


            <div class="enquiry-management-actions">

                <form
                    action="<?= e(url('admin/enquiries/update-status.php')); ?>"
                    method="POST"
                    class="enquiry-status-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()); ?>"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $enquiry['id']; ?>"
                    >

                    <label for="status">Update Enquiry Status</label>

                    <select name="status" id="status" required>

                        <?php foreach (['NEW', 'READ', 'RESPONDED', 'CLOSED'] as $option): ?>

                            <option
                                value="<?= e($option); ?>"
                                <?= $enquiry['status'] === $option ? 'selected' : ''; ?>
                            >
                                <?= e(ucfirst(strtolower($option))); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button type="submit" class="admin-btn admin-btn-primary">

                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Status

                    </button>

                </form>


                <div class="enquiry-response-actions">

                    <a
                        href="mailto:<?= e($enquiry['email']); ?>?subject=<?= rawurlencode('Re: ' . $enquiry['subject']); ?>"
                        class="admin-btn admin-btn-primary"
                    >
                        <i class="fa-solid fa-envelope"></i>
                        Reply by Email
                    </a>


                    <?php if (!empty($enquiry['phone'])): ?>

                        <a
                            href="https://wa.me/<?= e(preg_replace('/\D+/', '', $enquiry['phone'])); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="admin-btn admin-btn-secondary"
                        >
                            <i class="fa-brands fa-whatsapp"></i>
                            Contact on WhatsApp
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </div>

</main>

</body>
</html>
```