</main>

<footer class="site-footer">
    <div class="container footer-grid">

        <div class="footer-col">
            <div class="footer-logo">
                <span class="logo-icon">M</span> <?= h(APP_NAME) ?>
            </div>
            <p class="footer-about">
                Empowering global communication through expert translation, interpretation,
                and language coaching. Accurate, fast, and confidential — in over 10 languages.
            </p>
        </div>

        <div class="footer-col">
            <h4>Services</h4>
            <ul>
                <li><a href="<?= APP_URL ?>/quote.php?service=translation">Document Translation</a></li>
                <li><a href="<?= APP_URL ?>/quote.php?service=interpretation">Interpretation</a></li>
                <li><a href="<?= APP_URL ?>/quote.php?service=coaching">Language Coaching</a></li>
                <li><a href="<?= APP_URL ?>/quote.php?service=equipment">Equipment Rental</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="<?= APP_URL ?>/#about">About Us</a></li>
                <li><a href="<?= APP_URL ?>/#services">Our Services</a></li>
                <li><a href="<?= APP_URL ?>/quote.php">Get a Quote</a></li>
                <li><a href="<?= APP_URL ?>/dashboard.php">Track My Job</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Contact Us</h4>
            <ul class="footer-contact">
                <li>📍 <?= h(setting('contact_address', CONTACT_ADDRESS)) ?></li>
                <li>📞 <a href="tel:<?= h(setting('contact_phone', CONTACT_PHONE)) ?>"><?= h(setting('contact_phone', CONTACT_PHONE)) ?></a></li>
                <li>✉ <a href="mailto:<?= h(setting('contact_email', CONTACT_EMAIL)) ?>"><?= h(setting('contact_email', CONTACT_EMAIL)) ?></a></li>
            </ul>
        </div>

    </div>
    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= h(APP_NAME) ?>. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
