<?php

require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');

$property = null;
$images = [];
$relatedProperties = [];
$databaseError = false;

if ($slug !== '') {

    try {

        // Fetch the published property.
        $stmt = $pdo->prepare("
            SELECT *
            FROM properties
            WHERE slug = :slug
            AND status = 'PUBLISHED'
            LIMIT 1
        ");

        $stmt->execute([
            'slug' => $slug
        ]);

        $property = $stmt->fetch();


        if ($property) {

            // Fetch all property photographs.
            $imageStmt = $pdo->prepare("
                SELECT *
                FROM property_images
                WHERE property_id = :property_id
                ORDER BY
                    is_cover DESC,
                    display_order ASC,
                    id ASC
            ");

            $imageStmt->execute([
                'property_id' => $property['id']
            ]);

            $images = $imageStmt->fetchAll();


            // Fetch related published properties.
            // Prioritise the same county and listing type.
            try {

                $relatedStmt = $pdo->prepare("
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
                        ) AS cover_image

                    FROM properties p

                    WHERE p.status = 'PUBLISHED'
                    AND p.id != :current_property_id

                    ORDER BY

                        CASE

                            WHEN p.county = :county_one
                            AND p.listing_type = :listing_one
                            THEN 0

                            WHEN p.county = :county_two
                            THEN 1

                            WHEN p.listing_type = :listing_two
                            THEN 2

                            ELSE 3

                        END,

                        p.created_at DESC

                    LIMIT 3
                ");

                $relatedStmt->execute([
                    'current_property_id' => $property['id'],
                    'county_one' => $property['county'],
                    'listing_one' => $property['listing_type'],
                    'county_two' => $property['county'],
                    'listing_two' => $property['listing_type']
                ]);

                $relatedProperties = $relatedStmt->fetchAll();

            } catch (Throwable $e) {

                error_log('Related properties error: ' . $e->getMessage());

                $relatedProperties = [];

            }

        }

    } catch (Throwable $e) {

        error_log('Property details error: ' . $e->getMessage());

        $databaseError = true;

    }

}


// Page information.
if ($property) {

    $pageTitle = $property['title'] . ' | Pajim Agency Limited';

    $pageDescription = substr(
        trim(strip_tags($property['description'])),
        0,
        155
    );

} else {

    $pageTitle = 'Property Details | Pajim Agency Limited';

    $pageDescription = 'Explore property opportunities with Pajim Agency Limited.';

}


require_once __DIR__ . '/includes/header.php';


/**
 * Format property price.
 */
function detailPropertyPrice(array $property): string
{
    $price = formatPrice($property['price']);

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
function detailPropertyType(string $type): string
{
    return ucwords(
        strtolower(
            str_replace('_', ' ', $type)
        )
    );
}


/**
 * Format image URL.
 */
function detailPropertyImage(string $path): string
{
    return url($path);
}


// WhatsApp enquiry number.
$whatsappNumber = '254707609717';

$whatsappMessage = $property
    ? 'Hello Pajim Agency Limited, I am interested in '
        . $property['title']
        . ' located in '
        . $property['location']
        . '. Please share more details.'
    : '';

$whatsappLink = 'https://wa.me/' . $whatsappNumber
    . '?text=' . rawurlencode($whatsappMessage);

?>

<?php if ($databaseError): ?>

    <section class="property-details-message">

        <div class="container">

            <i class="fa-solid fa-triangle-exclamation"></i>

            <h1>Unable to Load Property</h1>

            <p>
                We are experiencing a temporary problem.
                Please try again shortly.
            </p>

            <a href="<?= e(url('properties.php')) ?>">
                Browse Properties
            </a>

        </div>

    </section>

<?php elseif (!$property): ?>

    <section class="property-details-message">

        <div class="container">

            <i class="fa-solid fa-house-circle-exclamation"></i>

            <h1>Property Not Found</h1>

            <p>
                Sorry, this property may have been removed,
                unpublished or is no longer available.
            </p>

            <a href="<?= e(url('properties.php')) ?>">
                Browse Available Properties
            </a>

        </div>

    </section>

<?php else: ?>

    <?php
    http_response_code(200);

    $coverImage = !empty($images)
        ? $images[0]['image_path']
        : '';
    ?>


    <!-- BREADCRUMB -->

    <section class="property-details-breadcrumb">

        <div class="container">

            <a href="<?= e(url()) ?>">Home</a>

            <i class="fa-solid fa-chevron-right"></i>

            <a href="<?= e(url('properties.php')) ?>">
                Properties
            </a>

            <i class="fa-solid fa-chevron-right"></i>

            <span><?= e($property['title']) ?></span>

        </div>

    </section>


    <!-- PROPERTY DETAILS -->

    <section class="property-details-section">

        <div class="container">

            <div class="property-details-heading">

                <div>

                    <span class="property-details-category">
                        <?= e(detailPropertyType($property['property_type'])) ?>
                    </span>

                    <h1><?= e($property['title']) ?></h1>

                    <p>
                        <i class="fa-solid fa-location-dot"></i>

                        <?= e($property['location']) ?>,
                        <?= e($property['county']) ?>
                    </p>

                </div>

                <div class="property-details-price">

                    <span>
                        <?= $property['listing_type'] === 'SALE' ? 'Asking Price' : 'Rental Price' ?>
                    </span>

                    <strong>
                        <?= e(detailPropertyPrice($property)) ?>
                    </strong>

                </div>

            </div>


            <!-- PHOTOGRAPH GALLERY -->

            <div class="property-details-gallery">

                <div class="property-main-image">

                    <?php if ($coverImage): ?>

                        <img
                            src="<?= e(detailPropertyImage($coverImage)) ?>"
                            alt="<?= e($property['title']) ?>"
                            id="propertyMainImage"
                        >

                    <?php else: ?>

                        <div class="property-details-image-placeholder">

                            <i class="fa-solid fa-house"></i>

                            <span>No Property Photograph Available</span>

                        </div>

                    <?php endif; ?>

                </div>


                <?php if (count($images) > 1): ?>

                    <div class="property-thumbnail-gallery">

                        <?php foreach ($images as $index => $image): ?>

                            <button
                                type="button"
                                class="property-thumbnail <?= $index === 0 ? 'active' : '' ?>"
                                data-image="<?= e(detailPropertyImage($image['image_path'])) ?>"
                                aria-label="View property photograph <?= $index + 1 ?>"
                            >

                                <img
                                    src="<?= e(detailPropertyImage($image['image_path'])) ?>"
                                    alt="<?= e($property['title']) ?> photograph <?= $index + 1 ?>"
                                    loading="lazy"
                                >

                            </button>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <div class="property-details-layout">


                <!-- MAIN PROPERTY INFORMATION -->

                <div class="property-details-main">

                    <div class="property-information-panel">

                        <div class="property-panel-heading">

                            <h2>Property Overview</h2>

                            <span class="property-listing-badge">
                                <?= $property['listing_type'] === 'SALE' ? 'For Sale' : 'For Rent' ?>
                            </span>

                        </div>


                        <div class="property-specifications">

                            <?php if ($property['property_type'] !== 'LAND'): ?>

                                <div class="property-specification">

                                    <i class="fa-solid fa-bed"></i>

                                    <div>
                                        <strong><?= (int) $property['bedrooms'] ?></strong>
                                        <span>Bedrooms</span>
                                    </div>

                                </div>


                                <div class="property-specification">

                                    <i class="fa-solid fa-bath"></i>

                                    <div>
                                        <strong><?= (int) $property['bathrooms'] ?></strong>
                                        <span>Bathrooms</span>
                                    </div>

                                </div>


                                <div class="property-specification">

                                    <i class="fa-solid fa-car"></i>

                                    <div>
                                        <strong><?= (int) $property['parking_spaces'] ?></strong>
                                        <span>Parking Spaces</span>
                                    </div>

                                </div>

                            <?php endif; ?>


                            <?php if (!empty($property['land_size'])): ?>

                                <div class="property-specification">

                                    <i class="fa-solid fa-map"></i>

                                    <div>
                                        <strong><?= e($property['land_size']) ?></strong>
                                        <span>Land Size</span>
                                    </div>

                                </div>

                            <?php endif; ?>


                            <?php if (!empty($property['property_size'])): ?>

                                <div class="property-specification">

                                    <i class="fa-solid fa-ruler-combined"></i>

                                    <div>
                                        <strong><?= e($property['property_size']) ?></strong>
                                        <span>Property Size</span>
                                    </div>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- DESCRIPTION -->

                    <div class="property-information-panel">

                        <h2>Property Description</h2>

                        <div class="property-description">

                            <?= nl2br(e($property['description'])) ?>

                        </div>

                    </div>


                    <!-- ADDITIONAL INFORMATION -->

                    <div class="property-information-panel">

                        <h2>Property Information</h2>

                        <div class="property-information-list">

                            <div>
                                <span>Property Type</span>
                                <strong>
                                    <?= e(detailPropertyType($property['property_type'])) ?>
                                </strong>
                            </div>

                            <div>
                                <span>Listing Type</span>
                                <strong>
                                    <?= $property['listing_type'] === 'SALE' ? 'For Sale' : 'For Rent' ?>
                                </strong>
                            </div>

                            <div>
                                <span>County</span>
                                <strong><?= e($property['county']) ?></strong>
                            </div>

                            <div>
                                <span>Location</span>
                                <strong><?= e($property['location']) ?></strong>
                            </div>

                            <?php if (!empty($property['address'])): ?>

                                <div>
                                    <span>Address</span>
                                    <strong><?= e($property['address']) ?></strong>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- ENQUIRY SIDEBAR -->

                <aside class="property-enquiry-sidebar">

                    <div class="property-enquiry-card">

                        <span class="property-enquiry-eyebrow">
                            INTERESTED IN THIS PROPERTY?
                        </span>

                        <h2>Make An Enquiry</h2>

                        <p>
                            Contact our team today for more information,
                            viewing arrangements or assistance with this property.
                        </p>


                        <div class="property-enquiry-price">

                            <?= e(detailPropertyPrice($property)) ?>

                        </div>


                        <a
                            href="<?= e($whatsappLink) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="property-whatsapp-button"
                        >

                            <i class="fa-brands fa-whatsapp"></i>

                            Enquire on WhatsApp

                        </a>


                        <a
                            href="tel:+254707609717"
                            class="property-call-button"
                        >

                            <i class="fa-solid fa-phone"></i>

                            Call Our Team

                        </a>


                        <div class="property-enquiry-contact">

                            <p>
                                <i class="fa-solid fa-phone"></i>
                                +254 707 609717
                            </p>

                            <p>
                                <i class="fa-solid fa-envelope"></i>
                                info@pajimagency.com
                            </p>

                        </div>

                    </div>


                    <div class="property-enquiry-note">

                        <i class="fa-solid fa-shield-halved"></i>

                        <p>
                            Speak directly with our team for professional
                            property assistance.
                        </p>

                    </div>

                </aside>

            </div>

        </div>

    </section>


    <!-- RELATED PROPERTIES -->

    <?php if (!empty($relatedProperties)): ?>

        <section class="related-properties-section">

            <div class="container">

                <div class="related-properties-heading">

                    <div>

                        <span>EXPLORE MORE</span>

                        <h2>Related Properties</h2>

                        <p>
                            You may also be interested in these properties.
                        </p>

                    </div>

                    <a href="<?= e(url('properties.php')) ?>">
                        View All Properties
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>


                <div class="related-properties-grid">

                    <?php foreach ($relatedProperties as $related): ?>

                        <article class="related-property-card">

                            <a
                                href="<?= e(url('property.php?slug=' . urlencode($related['slug']))) ?>"
                                class="related-property-image"
                            >

                                <?php if (!empty($related['cover_image'])): ?>

                                    <img
                                        src="<?= e(detailPropertyImage($related['cover_image'])) ?>"
                                        alt="<?= e($related['title']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <div class="related-property-placeholder">
                                        <i class="fa-solid fa-house"></i>
                                    </div>

                                <?php endif; ?>


                                <span class="related-property-badge">
                                    <?= $related['listing_type'] === 'SALE' ? 'For Sale' : 'For Rent' ?>
                                </span>

                            </a>


                            <div class="related-property-content">

                                <span class="related-property-type">
                                    <?= e(detailPropertyType($related['property_type'])) ?>
                                </span>

                                <h3>

                                    <a href="<?= e(url('property.php?slug=' . urlencode($related['slug']))) ?>">
                                        <?= e($related['title']) ?>
                                    </a>

                                </h3>


                                <p class="related-property-location">

                                    <i class="fa-solid fa-location-dot"></i>

                                    <?= e($related['location']) ?>,
                                    <?= e($related['county']) ?>

                                </p>


                                <div class="related-property-specifications">

                                    <?php if ($related['property_type'] !== 'LAND'): ?>

                                        <span>
                                            <i class="fa-solid fa-bed"></i>
                                            <?= (int) $related['bedrooms'] ?> Beds
                                        </span>

                                        <span>
                                            <i class="fa-solid fa-bath"></i>
                                            <?= (int) $related['bathrooms'] ?> Baths
                                        </span>

                                    <?php elseif (!empty($related['land_size'])): ?>

                                        <span>
                                            <i class="fa-solid fa-map"></i>
                                            <?= e($related['land_size']) ?>
                                        </span>

                                    <?php endif; ?>

                                </div>


                                <div class="related-property-footer">

                                    <strong>
                                        <?= e(detailPropertyPrice($related)) ?>
                                    </strong>

                                    <a
                                        href="<?= e(url('property.php?slug=' . urlencode($related['slug']))) ?>"
                                        aria-label="View <?= e($related['title']) ?>"
                                    >
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </a>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- BACK TO LISTINGS -->

    <section class="property-back-section">

        <div class="container">

            <a href="<?= e(url('properties.php')) ?>">

                <i class="fa-solid fa-arrow-left"></i>

                Back to All Properties

            </a>

        </div>

    </section>


<?php endif; ?>


<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script src="<?= e(asset('js/property-details.js')) ?>" defer></script>