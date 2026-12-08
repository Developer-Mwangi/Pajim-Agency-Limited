</main>

<footer class="site-footer">

    <div class="container footer-grid">

        <!-- COMPANY INFORMATION -->

        <div class="footer-about">

            <a href="<?= e(url()) ?>"
               class="footer-brand"
               aria-label="Pajim Agency Limited homepage">

                <img
                    src="<?= e(asset('images/pajim-logo.png')) ?>"
                    alt="Pajim Agency Limited"
                    class="footer-logo-image"
                >

            </a>

            <p>
                A real estate company with a purpose.
                We are committed to providing dependable,
                professional and customer-focused property solutions.
            </p>

            <div class="footer-socials">

                <a href="#" aria-label="Facebook">
                    <i class="fa-brands fa-facebook-f"></i>
                </a>

                <a href="#" aria-label="Instagram">
                    <i class="fa-brands fa-instagram"></i>
                </a>

                <a href="#" aria-label="LinkedIn">
                    <i class="fa-brands fa-linkedin-in"></i>
                </a>

            </div>

        </div>


        <!-- QUICK LINKS -->

        <div class="footer-column">

            <h4>Quick Links</h4>

            <ul>

                <li>
                    <a href="<?= e(url()) ?>">Home</a>
                </li>

                <li>
                    <a href="<?= e(url('about.php')) ?>">About Us</a>
                </li>

                <li>
                    <a href="<?= e(url('properties.php')) ?>">Properties</a>
                </li>

                <li>
                    <a href="<?= e(url('contact.php')) ?>">Contact Us</a>
                </li>

                <li>
                    <a href="<?= e(url('admin/login.php')) ?>">
                        <i class="fa-solid fa-lock"></i>
                        Admin Login
                    </a>
                </li>

            </ul>

        </div>


        <!-- OUR SERVICES -->

        <div class="footer-column">

            <h4>Our Services</h4>

            <ul>

                <li>
                    <a href="<?= e(url('property-management.php')) ?>">
                        Property Management
                    </a>
                </li>

                <li>
                    <a href="<?= e(url('property-sales.php')) ?>">
                        Property Sales
                    </a>
                </li>

                <li>
                    <a href="<?= e(url('property-letting.php')) ?>">
                        Property Letting
                    </a>
                </li>

            </ul>

        </div>


        <!-- CONTACT INFORMATION -->

        <div class="footer-column footer-contact">

            <h4>Get In Touch</h4>

            <ul>

                <li>
                    <i class="fa-solid fa-location-dot"></i>
                    <span>Kiambu, Kenya</span>
                </li>

                <li>
                    <i class="fa-solid fa-envelope"></i>
                    <span>info@pajimagency.com</span>
                </li>

                <li>
                    <i class="fa-solid fa-phone"></i>
                    <span>+254 707 609717 | +254 113 669086</span>
                </li>

            </ul>

            <a href="<?= e(url('contact.php')) ?>"
               class="footer-contact-link">

                Send Us An Enquiry

                <i class="fa-solid fa-arrow-right"></i>

            </a>

        </div>

    </div>


    <!-- FOOTER BOTTOM -->

    <div class="footer-bottom">

        <div class="container footer-bottom-content">

            <p>
                &copy; <?= date('Y') ?>
                Pajim Agency Limited.
                All Rights Reserved.
            </p>

            <div class="footer-legal">

                <a href="<?= e(url('privacy-policy.php')) ?>">
                    Privacy Policy
                </a>

                <span></span>

                <a href="<?= e(url('terms.php')) ?>">
                    Terms & Conditions
                </a>

            </div>

        </div>

    </div>

</footer>

<script src="<?= e(asset('js/main.js')) ?>"></script>

</body>
</html>