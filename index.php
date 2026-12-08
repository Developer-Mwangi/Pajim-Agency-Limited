<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Pajim Agency Limited';

$pageDescription = 'Property Management, Property Marketing, Appraisals, Buying and Selling of Land, and Real Estate Consultancy.';

$featuredProperties = [];
$latestProperties = [];

try {

    // =========================================
    // FEATURED PUBLISHED PROPERTIES
    // =========================================

    $featuredStmt = $pdo->prepare("
        SELECT
            p.*,

            (
                SELECT pi.image_path
                FROM property_images pi
                WHERE pi.property_id = p.id
                ORDER BY
                    pi.is_cover DESC,
                    pi.display_order ASC,
                    pi.id ASC
                LIMIT 1
            ) AS primary_image

        FROM properties p

        WHERE p.status = 'PUBLISHED'
        AND p.featured = 1

        ORDER BY p.created_at DESC

        LIMIT 6
    ");

    $featuredStmt->execute();

    $featuredProperties = $featuredStmt->fetchAll();


    // =========================================
    // LATEST PUBLISHED PROPERTIES
    // Excludes featured properties to avoid
    // repeating the same listings.
    // =========================================

    $latestStmt = $pdo->prepare("
        SELECT
            p.*,

            (
                SELECT pi.image_path
                FROM property_images pi
                WHERE pi.property_id = p.id
                ORDER BY
                    pi.is_cover DESC,
                    pi.display_order ASC,
                    pi.id ASC
                LIMIT 1
            ) AS primary_image

        FROM properties p

        WHERE p.status = 'PUBLISHED'
        AND p.featured = 0

        ORDER BY p.created_at DESC

        LIMIT 3
    ");

    $latestStmt->execute();

    $latestProperties = $latestStmt->fetchAll();


} catch (Throwable $e) {

    error_log('Homepage property loading error: ' . $e->getMessage());

}


require_once __DIR__ . '/includes/header.php';


/**
 * Format property listing price.
 */
function homepagePropertyPrice(array $property): string
{
    $price = money($property['price']);

    if ($property['listing_type'] === 'RENT') {

        if ($property['price_period'] === 'YEARLY') {
            return $price . ' / year';
        }

        return $price . ' / month';
    }

    return $price;
}


/**
 * Format property type.
 */
function homepagePropertyType(string $type): string
{
    return ucwords(
        strtolower(
            str_replace('_', ' ', $type)
        )
    );
}


/**
 * Render a property card.
 */
function homepagePropertyCard(array $property): void
{
    ?>

    <article class="property-card">

        <a
            href="<?= e(url('property.php?slug=' . urlencode($property['slug']))) ?>"
            class="homepage-property-image"
        >

            <?php if (!empty($property['primary_image'])): ?>

                <img
                    src="<?= e(url($property['primary_image'])) ?>"
                    alt="<?= e($property['title']) ?>"
                    loading="lazy"
                >

            <?php else: ?>

                <div class="property-placeholder">
                    <i class="fa-solid fa-house"></i>
                </div>

            <?php endif; ?>


            <span class="homepage-property-badge">
                <?= $property['listing_type'] === 'SALE' ? 'For Sale' : 'For Rent' ?>
            </span>

        </a>


        <div class="property-content">

            <span class="property-type">
                <?= e(homepagePropertyType($property['property_type'])) ?>
            </span>

            <h3>
                <a href="<?= e(url('property.php?slug=' . urlencode($property['slug']))) ?>">
                    <?= e($property['title']) ?>
                </a>
            </h3>

            <p>
                <i class="fa-solid fa-location-dot"></i>
                <?= e($property['location']) ?>,
                <?= e($property['county']) ?>
            </p>

            <strong>
                <?= e(homepagePropertyPrice($property)) ?>
            </strong>

            <a
                href="<?= e(url('property.php?slug=' . urlencode($property['slug']))) ?>"
                class="btn btn-primary"
            >
                View Property
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </article>

    <?php
}

?>


<!-- =========================================
     HERO SECTION
========================================= -->

<section class="hero">

    <div class="container hero-content">

        <span class="hero-eyebrow">
            PAJIM AGENCY LIMITED
        </span>

        <h1>
            Real Estate Company
            <span>With A Purpose.</span>
        </h1>

        <p>
            Property Management, Property Marketing,
            Appraisals, Buying and Selling of Land,
            and Real Estate Consultancy.
        </p>

        <div class="hero-actions">

            <a
                href="<?= e(url('properties.php')) ?>"
                class="btn btn-primary"
            >
                Explore Properties
                <i class="fa-solid fa-arrow-right"></i>
            </a>

            <a
                href="<?= e(url('contact.php')) ?>"
                class="btn btn-outline"
            >
                Contact Our Team
            </a>

        </div>

    </div>

</section>


<!-- =========================================
     OUR SERVICES
========================================= -->

<section class="section">

    <div class="container">

        <div class="section-heading">

            <span class="eyebrow">
                What We Do
            </span>

            <h2>
                Complete Real Estate Solutions
            </h2>

            <p>
                Professional services designed to simplify
                property ownership, investment and occupation.
            </p>

        </div>


        <div class="services-grid">


            <!-- PROPERTY MANAGEMENT -->

            <div class="service-card">

                <i class="fa-solid fa-building"></i>

                <h3>Property Management</h3>

                <p>
                    Professional property management solutions
                    designed to protect your investment.
                </p>

                <a href="<?= e(url('property-management.php')) ?>">
                    Learn More
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <!-- PROPERTY MARKETING AND SALES -->

            <div class="service-card">

                <i class="fa-solid fa-house"></i>

                <h3>Property Marketing & Sales</h3>

                <p>
                    Effective property marketing strategies
                    that drive successful sales.
                </p>

                <a href="<?= e(url('property-sales.php')) ?>">
                    Learn More
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <!-- REAL ESTATE CONSULTANCY -->

            <div class="service-card">

                <i class="fa-solid fa-handshake"></i>

                <h3>Real Estate Consultancy</h3>

                <p>
                    Professional guidance to help you make
                    informed real estate investment decisions.
                </p>

                <a href="<?= e(url('property-letting.php')) ?>">
                    Learn More
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <!-- LAND SALES -->

            <div class="service-card">

                <i class="fa-solid fa-map-location-dot"></i>

                <h3>Buying & Selling of Land</h3>

                <p>
                    Seamless and secure land buying and
                    selling services.
                </p>

                <a href="<?= e(url('property-letting.php')) ?>">
                    Learn More
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <!-- PROPERTY APPRAISALS -->

            <div class="service-card">

                <i class="fa-solid fa-chart-line"></i>

                <h3>Property Appraisals</h3>

                <p>
                    Professional property valuation services
                    for informed investment decisions.
                </p>

                <a href="<?= e(url('property-letting.php')) ?>">
                    Learn More
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


        </div>

    </div>

</section>


<!-- =========================================
     FEATURED PROPERTIES
========================================= -->

<section class="section featured-section">

    <div class="container">

        <div class="section-heading">

            <span class="eyebrow">
                Property Portfolio
            </span>

            <h2>Featured Properties</h2>

            <p>
                Explore selected properties available
                through Pajim Agency Limited.
            </p>

        </div>


        <div class="featured-grid">

            <?php if (!empty($featuredProperties)): ?>

                <?php foreach ($featuredProperties as $property): ?>

                    <?php homepagePropertyCard($property); ?>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-properties">

                    <i class="fa-solid fa-house-circle-check"></i>

                    <h3>Featured Properties Coming Soon</h3>

                    <p>
                        Our selected property listings will be
                        available here. Please contact our team
                        for assistance.
                    </p>

                </div>

            <?php endif; ?>

        </div>


        <div class="center-button">

            <a
                href="<?= e(url('properties.php')) ?>"
                class="btn btn-outline"
            >
                View All Properties
            </a>

        </div>

    </div>

</section>


<!-- =========================================
     LATEST PROPERTIES
========================================= -->

<?php if (!empty($latestProperties)): ?>

    <section class="section latest-properties-section">

        <div class="container">

            <div class="section-heading">

                <span class="eyebrow">
                    Recently Added
                </span>

                <h2>Latest Properties</h2>

                <p>
                    Discover some of our latest property listings.
                </p>

            </div>


            <div class="featured-grid">

                <?php foreach ($latestProperties as $property): ?>

                    <?php homepagePropertyCard($property); ?>

                <?php endforeach; ?>

            </div>


            <div class="center-button">

                <a
                    href="<?= e(url('properties.php')) ?>"
                    class="btn btn-outline"
                >
                    Explore More Properties
                </a>

            </div>

        </div>

    </section>

<?php endif; ?>


<!-- =========================================
     CALL TO ACTION
========================================= -->

<section class="cta-section">

    <div class="container cta-content">

        <div>

            <span>PROPERTY OWNERS</span>

            <h2>
                Looking for a Reliable Property Management Partner?
            </h2>

            <p>
                Let us help you manage and maximise
                the value of your property investment.
            </p>

        </div>

        <a
            href="<?= e(url('contact.php')) ?>"
            class="btn btn-light"
        >
            Talk to Our Team
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </div>

</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>