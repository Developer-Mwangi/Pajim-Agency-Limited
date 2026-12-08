
<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About Us';
$pageDescription = 'Learn about Pajim Agency Limited, our vision, mission and commitment to professional real estate services.';

include __DIR__ . '/includes/header.php';

?>

<!-- ABOUT HERO -->
<section class="about-hero">
    <div class="about-hero-content">

        <span class="about-eyebrow">
            WELCOME TO PAJIM AGENCY
        </span>

        <h1>
            A Real Estate Company
            <span>With A Purpose.</span>
        </h1>

        <p>
            Creating meaningful property opportunities through
            professional service, trusted relationships and lasting value.
        </p>

        <a href="<?= e(url('contact.php')); ?>" class="btn btn-primary">
            Get In Touch
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </div>
</section>


<!-- COMPANY INTRODUCTION -->
<section class="section about-introduction">

    <div class="about-introduction-grid">

        <div class="about-introduction-image">

            <img
                src="<?= e(asset('images/about-property.jpg')); ?>"
                alt="Property managed by Pajim Agency"
                loading="lazy"
            >

            <div class="about-image-overlay">
                <span>PAJIM AGENCY LIMITED</span>
                <p>A Real Estate Company With A Purpose</p>
            </div>

        </div>


        <div class="about-introduction-content">

            <span class="section-eyebrow">
                WHO WE ARE
            </span>

            <h2>
                A Real Estate Company With A Purpose
            </h2>

            <p>
                PAJIM AGENCY LTD. Is a multi-faceted property and facilities
                management, agency and consulting firm. PAJIM AGENCY LTD.
                has over 8 years of experience in adding value to a wide
                variety of real estate investments, both residential
                properties markets; single-family homes, multi-family
                apartment communities, and commercial properties markets.
            </p>

            <p>
                PAJIM AGENCY LTD. has been in business since 2016.
                We are comprised of dedicated and qualified real estate
                professionals. Our “hands-on” style of management and
                agency emphasizes transparency and accountability,
                expense containment, high tenancy occupancy rate and
                maximizing long-term value.
            </p>

            <p>
                PAJIM AGENCY LTD. has a goal of consistently providing
                our clients with outstanding property performance,
                thereby maximizing property values, cost-effective
                operations, and timely reporting. We are dedicated to
                exceptional performance in all areas of management,
                to continually expanding the variety of services
                available to our customers, and to effectively achieving
                the individual goals of current and future clients.
            </p>

            <a href="<?= e(url('contact.php')); ?>" class="about-text-link">
                Discover how we can help
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>


<!-- VISION AND MISSION -->
<section class="about-identity">

    <div class="about-section-heading">

        <span class="section-eyebrow">
            OUR DIRECTION
        </span>

        <h2>What Drives Us Forward</h2>

        <p>
            Our vision and mission define our purpose and guide
            the way we serve our clients.
        </p>

    </div>


    <div class="about-identity-grid">

        <!-- VISION -->
        <article class="about-identity-card vision-card">

            <div class="about-identity-icon">
                <i class="fa-solid fa-eye"></i>
            </div>

            <span class="about-card-label">
                OUR VISION
            </span>

            <h3>Where We Aspire to Be</h3>

            <p>
                To be a recognized leader in the real estate Industry
                in Kenya and beyond, while maintaining our authentic
                level of service underpinned by our core values.
            </p>

            <div class="about-card-decoration">
                <i class="fa-solid fa-eye"></i>
            </div>

        </article>


        <!-- MISSION -->
        <article class="about-identity-card mission-card">

            <div class="about-identity-icon">
                <i class="fa-solid fa-bullseye"></i>
            </div>

            <span class="about-card-label">
                OUR MISSION
            </span>

            <h3>What We Strive to Do</h3>

            <p>
                To offer professional and excellent real estate
                solutions that maximize utility and incomes for
                Real estate investors.
            </p>

            <div class="about-card-decoration">
                <i class="fa-solid fa-bullseye"></i>
            </div>

        </article>

    </div>

</section>


<!-- CORE VALUES -->
<section class="section about-core-values">

    <div class="about-section-heading">

        <span class="section-eyebrow">
            OUR PRINCIPLES
        </span>

        <h2>The Values That Define Us</h2>

        <p>
            The standards we uphold and the principles that shape
            every relationship and service we deliver.
        </p>

    </div>


    <?php

    $coreValues = [

        [
            'title' => 'Integrity',
            'icon' => 'fa-handshake',
            'description' => 'We uphold honesty, transparency and ethical conduct in all our business dealings.'
        ],

        [
            'title' => 'Professionalism',
            'icon' => 'fa-user-tie',
            'description' => 'We maintain high standards of service, expertise and attention to detail.'
        ],

        [
            'title' => 'Customer Focus',
            'icon' => 'fa-users',
            'description' => 'We listen to our clients, understand their needs and work towards solutions that serve them best.'
        ],

        [
            'title' => 'Excellence',
            'icon' => 'fa-shield-halved',
            'description' => 'We take responsibility for our actions, decisions and commitments.'
        ],

        [
            'title' => 'Excellence',
            'icon' => 'fa-chart-line',
            'description' => 'Our commitment to professional excellence ensures that our clients receive the highest quality
            service.'
        ],

        [
            'title' => 'Teamwork',
            'icon' => 'fa-people-group',
            'description' => 'Our culture of teamwork allows us to combine the quality and expertise of our professional staff to
            deliver optimum solutions to our clients.'
        ],

        [
            'title' => 'Innovation',
            'icon' => 'fa-lightbulb',
            'description' => 'We continuously seek better ways to deliver quality services and create lasting value.'
        ],

    ];

    ?>


    <div class="about-core-values-grid">

        <?php foreach ($coreValues as $value): ?>

            <article class="about-value-card">

                <div class="about-value-icon">
                    <i class="fa-solid <?= e($value['icon']); ?>"></i>
                </div>

                <h3>
                    <?= e($value['title']); ?>
                </h3>

                <p>
                    <?= e($value['description']); ?>
                </p>

            </article>

        <?php endforeach; ?>

    </div>

</section>


<!-- OUR SERVICES -->
<section class="about-services">

    <div class="about-services-inner">

        <div class="about-services-intro">

            <span class="section-eyebrow">
                WHAT WE DO
            </span>

            <h2>
                Comprehensive Real Estate Solutions.
            </h2>

            <p>
                We provide property services designed to support
                owners, buyers, sellers, tenants and investors
                at every stage of their property journey.
            </p>

            <a href="<?= e(url('contact.php')); ?>" class="about-text-link">
                Speak to our team
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>


        <?php

        $services = [

            [
                'title' => 'Property Management',
                'icon' => 'fa-building',
                'url' => 'property-management.php'
            ],

            [
                'title' => 'Property Marketing & Sales',
                'icon' => 'fa-house',
                'url' => 'property-sales.php'
            ],

            [
                'title' => 'Real Estate Consultancy',
                'icon' => 'fa-key',
                'url' => 'property-letting.php'
            ],

            [
                'title' => 'Buying and Selling of Land',
                'icon' => 'fa-map-location-dot',
                'url' => 'properties.php'
            ],

            [
                'title' => 'Property Appraisals',
                'icon' => 'fa-chart-pie',
                'url' => 'properties.php'
            ],

        ];

        ?>


        <div class="about-services-list">

            <?php foreach ($services as $service): ?>

                <a href="<?= e(url($service['url'])); ?>">

                    <span>
                        <i class="fa-solid <?= e($service['icon']); ?>"></i>

                        <?= e($service['title']); ?>
                    </span>

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- CONTACT CTA -->
<section class="about-contact-cta">

    <div class="about-contact-content">

        <span class="section-eyebrow">
            LET'S WORK TOGETHER
        </span>

        <h2>
            Your Property Goals Deserve the Right Partner.
        </h2>

        <p>
            Let Pajim Agency Limited help you navigate your next
            property decision with confidence.
        </p>

        <a href="<?= e(url('contact.php')); ?>" class="btn btn-primary">
            Contact Us Today
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </div>

</section>


<?php include __DIR__ . '/includes/footer.php'; ?>
