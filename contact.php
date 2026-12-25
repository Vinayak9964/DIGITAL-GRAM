<?php
session_start();
require_once 'db.php';
require_once 'includes/header.php';

$success = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $success = "Thank you! Your message has been sent to the Panchayat office. We will get back to you soon.";
}
?>

<section class="container" style="padding-top: 100px; padding-bottom: 5rem;">
    <div style="text-align: center; margin-bottom: 3.5rem;">
        <h1 style="font-size: 2.5rem; color: var(--primary);">Contact Us</h1>
        <p style="color: #7f8c8d; max-width: 600px; margin: 1rem auto;">Have questions or need assistance? Reach out to your local Gram Panchayat office.</p>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 3rem; align-items: start;">
        <div class="card" style="padding: 2rem; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 1.5rem; color: var(--primary);">Get in Touch</h2>
            <p style="margin-bottom: 1rem;"><strong>Address:</strong><br>Panchayat Bhavan, Main Road,<br>Digital Gram, District HQ</p>
            <p style="margin-bottom: 1rem;"><strong>Phone:</strong><br>+91 99887 76655</p>
            <p style="margin-bottom: 1rem;"><strong>Email:</strong><br>support@dgpms.com</p>
        </div>

        <div class="card" style="padding: 2.5rem; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h2 style="margin-bottom: 1.5rem; color: var(--primary);">Send a Message</h2>
            <?php if ($success): ?>
                <p style="color: #27ae60; margin-bottom: 1rem;"><?php echo $success; ?></p>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Your Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" class="form-control" style="min-height: 120px;" required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn btn-primary" style="width: 100%;">Send Message</button>
            </form>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
