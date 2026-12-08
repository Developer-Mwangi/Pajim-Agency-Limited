
<?php

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Pajim Agency Limited | Real Estate Solutions';

$pageDescription = $pageDescription ??
    'Pajim Agency Limited provides professional real estate, property management, sales and letting services in Kenya.';

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <meta name="description" content="<?= e($pageDescription) ?>">

    <meta name="theme-color" content="#102B50">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet"
          href="<?= e(asset('css/style.css')) ?>">

</head>

<body>

<a href="#main-content" class="skip-link">
    Skip to content
</a>

<header class="site-header">

    <div class="container header-container">

        <!-- COMPANY LOGO -->

        <a href="<?= e(url()) ?>"
           class="brand"
           aria-label="Pajim Agency Limited homepage">

            <img
                src="<?= e(asset('images/pajim-logo.png')) ?>"
                alt="Pajim Agency Limited - A Real Estate Company With A Purpose"
                class="brand-logo-image"
            >

        </a>

        <!-- MOBILE MENU BUTTON -->

        <button
            type="button"
            class="mobile-menu-toggle"
            id="mobileMenuToggle"
            aria-label="Open navigation menu"
            aria-expanded="false"
            aria-controls="mainNavigation">

            <i class="fa-solid fa-bars"></i>

        </button>

        <!-- MAIN NAVIGATION -->

        <nav class="main-navigation" id="mainNavigation">

            <a href="<?= e(url()) ?>"
               class="<?= e(isActive('index.php')) ?>"
               <?= currentPage() === 'index.php' ? 'aria-current="page"' : '' ?>>
                Home
            </a>

            <a href="<?= e(url('about.php')) ?>"
               class="<?= e(isActive('about.php')) ?>">
                About Us
            </a>

            <a href="<?= e(url('properties.php')) ?>"
               class="<?= e(isActive('properties.php')) ?>">
                Properties
            </a>

            <a href="<?= e(url('property-management.php')) ?>"
               class="<?= e(isActive('property-management.php')) ?>">
                Property Management
            </a>

            <a href="<?= e(url('property-sales.php')) ?>"
               class="<?= e(isActive('property-sales.php')) ?>">
                Sales
            </a>

            <a href="<?= e(url('property-letting.php')) ?>"
               class="<?= e(isActive('property-letting.php')) ?>">
                Letting
            </a>

            <a href="<?= e(url('contact.php')) ?>"
               class="nav-contact">
                Contact Us
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </nav>

    </div>

</header>

<main id="main-content">
