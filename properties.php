
<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Available Properties | Pajim Agency Limited';
$pageDescription = 'Browse properties available for sale and rent through Pajim Agency Limited. Find houses, apartments, land and commercial properties in Kenya.';

$search = trim($_GET['search'] ?? '');
$listingType = strtoupper(trim($_GET['listing_type'] ?? ''));
$propertyType = strtoupper(trim($_GET['property_type'] ?? ''));
$county = trim($_GET['county'] ?? '');

$allowedListingTypes = ['SALE', 'RENT'];

$allowedPropertyTypes = [
    'APARTMENT',
    'HOUSE',
    'MAISONETTE',
    'TOWNHOUSE',
    'LAND',
    'COMMERCIAL',
    'OFFICE',
    'OTHER'
];

if (!in_array($listingType, $allowedListingTypes, true)) {
    $listingType = '';
}

if (!in_array($propertyType, $allowedPropertyTypes, true)) {
    $propertyType = '';
}

$properties = [];
$counties = [];
$totalProperties = 0;
$databaseError = false;

try {

    // Fetch counties containing published properties.
    $countyStmt = $pdo->query("
        SELECT DISTINCT county
        FROM properties
        WHERE status = 'PUBLISHED'
        AND county IS NOT NULL
        AND county != ''
        ORDER BY county ASC
    ");

    $counties = $countyStmt->fetchAll(PDO::FETCH_COLUMN);


    // Build property search query.
    $conditions = ["p.status = 'PUBLISHED'"];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(
            p.title LIKE :search_title
            OR p.location LIKE :search_location
            OR p.county LIKE :search_county
            OR p.description LIKE :search_description
        )";

        $searchTerm = '%' . $search . '%';

        $params['search_title'] = $searchTerm;
        $params['search_location'] = $searchTerm;
        $params['search_county'] = $searchTerm;
        $params['search_description'] = $searchTerm;
    }

    if ($listingType !== '') {
        $conditions[] = "p.listing_type = :listing_type";
        $params['listing_type'] = $listingType;
    }

    if ($propertyType !== '') {
        $conditions[] = "p.property_type = :property_type";
        $params['property_type'] = $propertyType;
    }

    if ($county !== '') {
        $conditions[] = "p.county = :county";
        $params['county'] = $county;
    }

    $whereClause = implode(' AND ', $conditions);


    // Count matching properties.
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM properties p
        WHERE {$whereClause}
    ");

    $countStmt->execute($params);
    $totalProperties = (int) $countStmt->fetchColumn();


    // Fetch matching properties and their cover photographs.
    $propertyStmt = $pdo->prepare("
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
        WHERE {$whereClause}
        ORDER BY
            p.featured DESC,
            p.created_at DESC
        LIMIT 60
    ");

    $propertyStmt->execute($params);
    $properties = $propertyStmt->fetchAll();

} catch (Throwable $e) {

    error_log('Public properties page error: ' . $e->getMessage());
    $databaseError = true;

}

require_once __DIR__ . '/includes/header.php';


/**
 * Format the displayed property price.
 */
function publicPropertyPrice(array $property): string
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
 * Convert property type into readable text.
 */
function publicPropertyType(string $type): string
{
    return ucwords(strtolower(str_replace('_', ' ', $type)));
}

?>

<section class="properties-page-hero">

    <div class="container">

        <span class="properties-eyebrow">
            FIND YOUR NEXT PROPERTY
        </span>

        <h1>Explore Our Properties</h1>

        <p>
            Discover quality properties for sale and rent.
            Let us help you find a place that feels like home
            or an investment worth making.
        </p>

    </div>

</section>


<section class="properties-listing-section">

    <div class="container">

        <div class="properties-page-heading">

            <div>
                <span class="section-eyebrow">OUR PROPERTY PORTFOLIO</span>
                <h2>Find a Property</h2>
                <p>
                    Browse our available properties and find
                    the right opportunity for your needs.
                </p>
            </div>

            <div class="properties-result-count">
                <strong><?= number_format($totalProperties) ?></strong>
                <span>
                    <?= $totalProperties === 1 ? 'Property Found' : 'Properties Found' ?>
                </span>
            </div>

        </div>


        <!-- PROPERTY SEARCH AND FILTERS -->

        <form method="GET"
              action="<?= e(url('properties.php')) ?>"
              class="property-search-form">

            <div class="property-search-field property-search-keyword">

                <label for="property-search">Search properties</label>

                <div class="property-input-wrapper">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        id="property-search"
                        name="search"
                        placeholder="Search by location or property name"
                        value="<?= e($search) ?>"
                    >

                </div>

            </div>


            <div class="property-search-field">

                <label for="listing-type">Looking to</label>

                <select id="listing-type" name="listing_type">

                    <option value="">Buy or Rent</option>

                    <option value="SALE"
                        <?= $listingType === 'SALE' ? 'selected' : '' ?>>
                        Buy
                    </option>

                    <option value="RENT"
                        <?= $listingType === 'RENT' ? 'selected' : '' ?>>
                        Rent
                    </option>

                </select>

            </div>


            <div class="property-search-field">

                <label for="property-type">Property type</label>

                <select id="property-type" name="property_type">

                    <option value="">All Property Types</option>

                    <?php foreach ($allowedPropertyTypes as $type): ?>

                        <option
                            value="<?= e($type) ?>"
                            <?= $propertyType === $type ? 'selected' : '' ?>
                        >
                            <?= e(publicPropertyType($type)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="property-search-field">

                <label for="county">County</label>

                <select id="county" name="county">

                    <option value="">All Counties</option>

                    <?php foreach ($counties as $countyName): ?>

                        <option
                            value="<?= e($countyName) ?>"
                            <?= $county === $countyName ? 'selected' : '' ?>
                        >
                            <?= e($countyName) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="property-search-actions">

                <button type="submit" class="property-search-button">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Search
                </button>

                <a href="<?= e(url('properties.php')) ?>"
                   class="property-reset-button">
                    Reset
                </a>

            </div>

        </form>


        <!-- PROPERTY RESULTS -->

        <?php if ($databaseError): ?>

            <div class="properties-empty-state">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <h3>Unable to load properties</h3>

                <p>
                    We are experiencing a temporary problem.
                    Please try again shortly.
                </p>

            </div>

        <?php elseif (empty($properties)): ?>

            <div class="properties-empty-state">

                <i class="fa-solid fa-house-circle-exclamation"></i>

                <h3>No Properties Found</h3>

                <p>
                    We couldn't find any properties matching your search.
                    Try changing your filters or search terms.
                </p>

                <a href="<?= e(url('properties.php')) ?>"
                   class="property-reset-button">
                    View All Properties
                </a>

            </div>

        <?php else: ?>

            <div class="public-properties-grid">

                <?php foreach ($properties as $property): ?>

                    <article class="public-property-card">

                        <a href="<?= e(url('property.php?slug=' . rawurlencode($property['slug']))) ?>"
                           class="public-property-image">

                            <?php if (!empty($property['cover_image'])): ?>

                                <img
                                    src="<?= e(url($property['cover_image'])) ?>"
                                    alt="<?= e($property['title']) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="property-image-placeholder">
                                    <i class="fa-solid fa-house"></i>
                                    <span>Image Coming Soon</span>
                                </div>

                            <?php endif; ?>

                            <span class="public-property-listing-type">
                                <?= $property['listing_type'] === 'SALE' ? 'For Sale' : 'For Rent' ?>
                            </span>

                            <?php if ((int) $property['featured'] === 1): ?>

                                <span class="public-property-featured">
                                    <i class="fa-solid fa-star"></i>
                                    Featured
                                </span>

                            <?php endif; ?>

                        </a>


                        <div class="public-property-content">

                            <div class="public-property-category">
                                <?= e(publicPropertyType($property['property_type'])) ?>
                            </div>

                            <h3>
                                <a href="<?= e(url('property.php?slug=' . rawurlencode($property['slug']))) ?>">
                                    <?= e($property['title']) ?>
                                </a>
                            </h3>

                            <p class="public-property-location">

                                <i class="fa-solid fa-location-dot"></i>

                                <?= e($property['location']) ?>,
                                <?= e($property['county']) ?>

                            </p>


                            <div class="public-property-price">
                                <?= e(publicPropertyPrice($property)) ?>
                            </div>


                            <div class="public-property-features">

                                <?php if ($property['property_type'] !== 'LAND'): ?>

                                    <span>
                                        <i class="fa-solid fa-bed"></i>
                                        <?= (int) $property['bedrooms'] ?> Beds
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-bath"></i>
                                        <?= (int) $property['bathrooms'] ?> Baths
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-car"></i>
                                        <?= (int) $property['parking_spaces'] ?> Parking
                                    </span>

                                <?php else: ?>

                                    <span>
                                        <i class="fa-solid fa-map"></i>
                                        Land
                                    </span>

                                    <?php if (!empty($property['land_size'])): ?>

                                        <span>
                                            <i class="fa-solid fa-ruler-combined"></i>
                                            <?= e($property['land_size']) ?>
                                        </span>

                                    <?php endif; ?>

                                <?php endif; ?>

                            </div>


                            <a href="<?= e(url('property.php?slug=' . rawurlencode($property['slug']))) ?>"
                               class="public-property-view-link">

                                View Property Details

                                <i class="fa-solid fa-arrow-right"></i>

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <?php if ($totalProperties > count($properties)): ?>

                <p class="properties-limit-note">
                    Showing the first <?= count($properties) ?> properties.
                    Refine your search to find more.
                </p>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</section>


<section class="properties-enquiry-cta">

    <div class="container properties-enquiry-content">

        <div>
            <span>NEED HELP FINDING A PROPERTY?</span>
            <h2>Let Us Help You Find the Right Property</h2>
            <p>
                Speak to our team for professional assistance
                with buying, selling or renting property.
            </p>
        </div>

        <a href="<?= e(url('contact.php')) ?>"
           class="properties-enquiry-button">

            Contact Us
            <i class="fa-solid fa-arrow-right"></i>

        </a>

    </div>

</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
