<?php

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact Us | Pajim Agency Limited';

$pageDescription = 'Contact Pajim Agency Limited for professional property management, sales, letting and real estate consultancy services in Kenya.';

$successMessage = '';
$errorMessage = '';

$fullName = '';
$email = '';
$phone = '';
$subject = '';
$message = '';


// PROCESS CONTACT FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    try {

        // Verify CSRF token.
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

            throw new RuntimeException(
                'Your session has expired. Please refresh the page and try again.'
            );

        }

        // Validate required fields.
        if (
            $fullName === '' ||
            $email === '' ||
            $subject === '' ||
            $message === ''
        ) {

            throw new RuntimeException(
                'Please complete all required fields.'
            );

        }

        if (mb_strlen($fullName) > 150) {

            throw new RuntimeException(
                'Your name is too long.'
            );

        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            throw new RuntimeException(
                'Please enter a valid email address.'
            );

        }

        if (mb_strlen($subject) > 200) {

            throw new RuntimeException(
                'Your subject is too long.'
            );

        }

        if (mb_strlen($message) < 10) {

            throw new RuntimeException(
                'Please provide a little more information in your message.'
            );

        }

        // Save enquiry to database.
        $stmt = $pdo->prepare("
            INSERT INTO contact_enquiries (
                full_name,
                email,
                phone,
                subject,
                message
            ) VALUES (
                :full_name,
                :email,
                :phone,
                :subject,
                :message
            )
        ");

        $stmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'subject' => $subject,
            'message' => $message
        ]);

        $successMessage = 'Thank you for contacting Pajim Agency Limited. Your enquiry has been received successfully. Our team will get back to you.';

        // Clear submitted values.
        $fullName = '';
        $email = '';
        $phone = '';
        $subject = '';
        $message = '';

    } catch (RuntimeException $e) {

        $errorMessage = $e->getMessage();

    } catch (Throwable $e) {

        error_log('Contact form error: ' . $e->getMessage());

        $errorMessage = 'We could not submit your enquiry at this time. Please try again later.';

    }

}


require_once __DIR__ . '/includes/header.php';

?>

<!-- CONTACT HERO -->

<section class="contact-hero">

    <div class="container">

        <span>GET IN TOUCH</span>

        <h1 class="headingg">We Would Love to Hear From You</h1>

        <p>
            Whether you are looking for property management,
            buying or selling property, or professional real estate
            advice, our team is ready to assist.
        </p>

    </div>

</section>


<!-- CONTACT PAGE -->

<section class="contact-section">

    <div class="container">

        <div class="contact-layout">


            <!-- CONTACT INFORMATION -->

            <div class="contact-information">

                <span class="contact-eyebrow">
                    CONTACT INFORMATION
                </span>

                <h2>Let's Start a Conversation</h2>

                <p>
                    Get in touch with Pajim Agency Limited.
                    We are committed to providing dependable,
                    professional and customer-focused property solutions.
                </p>


                <div class="contact-information-list">

                    <div class="contact-information-item">

                        <div class="contact-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div>
                            <h3>Our Location</h3>
                            <p>Kiambu, Kenya</p>
                        </div>

                    </div>


                    <div class="contact-information-item">

                        <div class="contact-icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>

                        <div>
                            <h3>Call Us</h3>

                            <p>
                                <a href="tel:+254707609717">
                                    +254 707 609717
                                </a>
                            </p>

                            <p>
                                <a href="tel:+254113669086">
                                    +254 113 669086
                                </a>
                            </p>

                        </div>

                    </div>


                    <div class="contact-information-item">

                        <div class="contact-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>

                        <div>
                            <h3>Email Address</h3>

                            <p>
                                <a href="mailto:info@pajimagency.com">
                                    info@pajimagency.com
                                </a>
                            </p>

                        </div>

                    </div>


                    <div class="contact-information-item">

                        <div class="contact-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>

                        <div>
                            <h3>Working Hours</h3>
                            <p>Monday – Friday</p>
                            <p>8:00 AM – 5:00 PM</p>
                        </div>

                    </div>

                </div>


                <div class="contact-socials">

                    <h3>Connect With Us</h3>

                    <div>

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

            </div>


            <!-- CONTACT FORM -->

            <div class="contact-form-wrapper">

                <div class="contact-form-heading">

                    <span>SEND US A MESSAGE</span>

                    <h2>How Can We Help You?</h2>

                    <p>
                        Fill in the form below and our team
                        will get back to you.
                    </p>

                </div>


                <?php if ($successMessage): ?>

                    <div class="contact-alert contact-alert-success">

                        <i class="fa-solid fa-circle-check"></i>

                        <?= e($successMessage) ?>

                    </div>

                <?php endif; ?>


                <?php if ($errorMessage): ?>

                    <div class="contact-alert contact-alert-error">

                        <i class="fa-solid fa-circle-exclamation"></i>

                        <?= e($errorMessage) ?>

                    </div>

                <?php endif; ?>


                <form method="POST" action="<?= e(url('contact.php')) ?>"
                      class="contact-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >


                    <div class="contact-form-row">

                        <div class="contact-form-group">

                            <label for="full_name">
                                Full Name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                placeholder="Enter your full name"
                                value="<?= e($fullName) ?>"
                                maxlength="150"
                                autocomplete="name"
                                required
                            >

                        </div>


                        <div class="contact-form-group">

                            <label for="email">
                                Email Address <span>*</span>
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email address"
                                value="<?= e($email) ?>"
                                maxlength="150"
                                autocomplete="email"
                                required
                            >

                        </div>

                    </div>


                    <div class="contact-form-row">

                        <div class="contact-form-group">

                            <label for="phone">
                                Phone Number
                            </label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="e.g. 0707 609717"
                                value="<?= e($phone) ?>"
                                maxlength="30"
                                autocomplete="tel"
                            >

                        </div>


                        <div class="contact-form-group">

                            <label for="subject">
                                Subject <span>*</span>
                            </label>

                            <select
                                id="subject"
                                name="subject"
                                required
                            >

                                <option value="">Select an enquiry</option>

                                <?php
                                $subjects = [
                                    'Property Management',
                                    'Property Sales',
                                    'Property Letting',
                                    'Buying and Selling of Land',
                                    'Property Appraisal',
                                    'Real Estate Consultancy',
                                    'General Enquiry'
                                ];
                                ?>

                                <?php foreach ($subjects as $option): ?>

                                    <option
                                        value="<?= e($option) ?>"
                                        <?= $subject === $option ? 'selected' : '' ?>
                                    >
                                        <?= e($option) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>


                    <div class="contact-form-group">

                        <label for="message">
                            Your Message <span>*</span>
                        </label>

                        <textarea
                            id="message"
                            name="message"
                            rows="6"
                            placeholder="Tell us how we can assist you..."
                            required
                        ><?= e($message) ?></textarea>

                    </div>


                    <button type="submit" class="contact-submit-button">

                        Send Message

                        <i class="fa-solid fa-paper-plane"></i>

                    </button>


                    <p class="contact-form-note">
                        <i class="fa-solid fa-lock"></i>
                        Your information will be handled confidentially.
                    </p>

                </form>

            </div>

        </div>

    </div>

</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
