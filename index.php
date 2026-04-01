<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/track.php';

$pageTitle = 'Expert Translation, Interpretation & Language Coaching';
include __DIR__ . '/includes/header.php';
?>

<!-- ── Hero ───────────────────────────────────────────────────────────────── -->
<?php
$_hero_slides = array_filter([
    setting('hero_slide_1', ''),
    setting('hero_slide_2', ''),
    setting('hero_slide_3', ''),
]);
?>
<section class="hero">

    <!-- Background slider -->
    <div class="hero-slides" id="heroSlides">
        <?php if (!empty($_hero_slides)): ?>
            <?php foreach (array_values($_hero_slides) as $i => $slide): ?>
                <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>"
                     style="background-image:url('<?= h($slide) ?>')"></div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="hero-slide hero-slide-fallback active"></div>
        <?php endif; ?>
    </div>
    <div class="hero-overlay"></div>

    <div class="container">
        <div class="hero-badge"><?= h(setting('hero_badge', '⭐⭐⭐⭐⭐  5-Star Rated · 10+ Years of Experience')) ?></div>
        <h1><?= nl2br(h(setting('hero_title', "Expert Interpretation, Translation\n& Language Coaching"))) ?></h1>
        <p><?= h(setting('hero_subtitle', 'Accurate, fast, and confidential language services in over 10 languages.')) ?></p>
        <div class="btn-group">
            <a href="<?= APP_URL ?>/quote.php" class="btn btn-white"><?= h(setting('hero_cta_primary', 'Get a Free Quote')) ?></a>
            <a href="tel:<?= h(setting('contact_phone', CONTACT_PHONE)) ?>" class="btn btn-outline">📞 <?= h(setting('hero_cta_secondary', 'Call Us')) ?></a>
        </div>
        <div class="hero-stats">
            <div class="hero-stat">
                <strong><?= h(setting('stat_experience', '10+')) ?></strong>
                <span>Years Experience</span>
            </div>
            <div class="hero-stat">
                <strong><?= h(setting('stat_languages', '10+')) ?></strong>
                <span>Languages Covered</span>
            </div>
            <div class="hero-stat">
                <strong><?= h(setting('stat_clients', '500+')) ?></strong>
                <span>Happy Clients</span>
            </div>
            <div class="hero-stat">
                <strong><?= h(setting('stat_rating', '5★')) ?></strong>
                <span>Client Rating</span>
            </div>
        </div>
    </div>

    <!-- Dot navigation (only shown when multiple slides exist) -->
    <?php if (count($_hero_slides) > 1): ?>
    <div class="hero-dots" id="heroDots">
        <?php foreach (array_values($_hero_slides) as $i => $_): ?>
            <button class="hero-dot <?= $i === 0 ? 'active' : '' ?>"
                    data-slide="<?= $i ?>" aria-label="Slide <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</section>

<?php if (count($_hero_slides) > 1): ?>
<script>
(function() {
    const slides = document.querySelectorAll('#heroSlides .hero-slide');
    const dots   = document.querySelectorAll('#heroDots .hero-dot');
    let   cur    = 0;
    let   timer;

    function go(n) {
        slides[cur].classList.remove('active');
        dots[cur]?.classList.remove('active');
        cur = (n + slides.length) % slides.length;
        slides[cur].classList.add('active');
        dots[cur]?.classList.add('active');
    }

    function next() { go(cur + 1); }

    function start() { timer = setInterval(next, 5000); }
    function stop()  { clearInterval(timer); }

    start();

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => { stop(); go(i); start(); });
    });

    // Pause on hover
    document.querySelector('.hero').addEventListener('mouseenter', stop);
    document.querySelector('.hero').addEventListener('mouseleave', start);
})();
</script>
<?php endif; ?>

<!-- ── How it Works ───────────────────────────────────────────────────────── -->
<section class="section section-light">
    <div class="container">
        <h2 class="section-title"><?= h(setting('section_how_title', 'How It Works')) ?></h2>
        <p class="section-sub"><?= h(setting('section_how_sub', 'From submission to delivery in four simple steps')) ?></p>
        <div class="steps">
            <?php for ($s = 1; $s <= 4; $s++): ?>
            <div class="step">
                <div class="step-num"><?= $s ?></div>
                <strong><?= h(setting("step_{$s}_title", '')) ?></strong>
                <span class="step-label"><?= h(setting("step_{$s}_desc", '')) ?></span>
            </div>
            <?php endfor; ?>
        </div>
        <div style="text-align:center; margin-top:2.5rem;">
            <a href="<?= APP_URL ?>/quote.php" class="btn btn-primary">Start Now — It's Free to Quote</a>
        </div>
    </div>
</section>

<!-- ── Services ───────────────────────────────────────────────────────────── -->
<section class="section" id="services">
    <div class="container">
        <h2 class="section-title"><?= h(setting('section_services_title', 'Our Dynamic Service Range')) ?></h2>
        <p class="section-sub"><?= h(setting('section_services_sub', 'Professional language solutions tailored to your every need')) ?></p>

        <div class="services-grid">

            <!-- Translation -->
            <div class="service-card">
                <div class="service-icon">📄</div>
                <div class="service-body">
                    <h3>Translation Services</h3>
                    <p>Professional translation services ensuring accuracy and clarity in every document.
                       We maintain the original intent and tone while adapting to cultural nuances.</p>
                    <ul class="service-list">
                        <li>Business Documents</li>
                        <li>Medical Documents</li>
                        <li>Academic Documents</li>
                        <li>Legal Documents</li>
                        <li>All Other Document Types</li>
                    </ul>
                    <p class="service-specs">📁 PDF, MS Word &nbsp;·&nbsp; Max 500 words/page</p>
                </div>
                <div class="service-footer">
                    <div class="service-price">
                        <strong><?= CURRENCY_SYMBOL ?><?= PRICING['translation']['general']['usd_min'] ?>–<?= CURRENCY_SYMBOL ?><?= PRICING['translation']['certified']['usd_max'] ?></strong> <span>/word</span>
                    </div>
                    <a href="<?= APP_URL ?>/quote.php?service=translation" class="btn btn-primary btn-sm">Get Quote</a>
                </div>
            </div>

            <!-- Interpretation -->
            <div class="service-card">
                <div class="service-icon">🎙️</div>
                <div class="service-body">
                    <h3>Interpretation Services</h3>
                    <p>Expert interpretation in all major languages and modes — ensuring seamless
                       communication for your most important events.</p>
                    <ul class="service-list">
                        <li>Conference Interpretation</li>
                        <li>Simultaneous Interpretation</li>
                        <li>Consecutive Interpretation</li>
                        <li>Whispered (Chuchotage)</li>
                        <li>Over-the-Phone (OPI) & VRI</li>
                    </ul>
                    <p class="service-specs">🌍 All major language pairs covered</p>
                </div>
                <div class="service-footer">
                    <div class="service-price">
                        <strong><?= CURRENCY_SYMBOL ?><?= number_format(PRICING['interpretation']['consecutive']['usd_min'], 0) ?>–<?= CURRENCY_SYMBOL ?><?= number_format(PRICING['interpretation']['simultaneous']['usd_max'], 0) ?></strong>
                        <span>/interpreter/day</span>
                    </div>
                    <a href="<?= APP_URL ?>/quote.php?service=interpretation" class="btn btn-primary btn-sm">Get Quote</a>
                </div>
            </div>

            <!-- Language Coaching -->
            <div class="service-card">
                <div class="service-icon">📚</div>
                <div class="service-body">
                    <h3>Language Coaching</h3>
                    <p>Structured coaching aligned with the European Reference for Languages (CEFR).
                       From beginner (A1) to proficiency (C2) — personalized to your goals.</p>
                    <ul class="service-list">
                        <li>French as a Foreign Language</li>
                        <li>Spanish Coaching</li>
                        <li>English Coaching</li>
                        <li>Hausa Coaching</li>
                    </ul>
                    <p class="service-specs">🎓 CEFR-aligned · Speaking, Listening, Reading & Writing</p>
                </div>
                <div class="service-footer">
                    <div class="service-price">
                        <strong><?= CURRENCY_SYMBOL ?><?= PRICING['coaching']['group']['usd_min'] ?>–<?= CURRENCY_SYMBOL ?><?= PRICING['coaching']['corporate']['usd_max'] ?></strong>
                        <span>/hour</span>
                    </div>
                    <a href="<?= APP_URL ?>/quote.php?service=coaching" class="btn btn-primary btn-sm">Get Quote</a>
                </div>
            </div>

            <!-- Voice Over -->
            <div class="service-card">
                <div class="service-icon">🎤</div>
                <div class="service-body">
                    <h3>Voice Over Services</h3>
                    <p>Professional French and multilingual voice over for ads, corporate videos,
                       e-learning, audiobooks, and high-profile broadcast campaigns.</p>
                    <ul class="service-list">
                        <li>Short Ads (15–60 sec)</li>
                        <li>Corporate &amp; Explainer Videos</li>
                        <li>E-learning Narration</li>
                        <li>Audiobooks</li>
                        <li>TV / International Campaigns</li>
                    </ul>
                    <p class="service-specs">🎙️ Per finished hour or per project</p>
                </div>
                <div class="service-footer">
                    <div class="service-price">
                        <strong><?= CURRENCY_SYMBOL ?><?= number_format(PRICING['voiceover']['short_ads']['usd_min'], 0) ?>–<?= CURRENCY_SYMBOL ?><?= number_format(PRICING['voiceover']['tv_campaign']['usd_max'], 0) ?>+</strong>
                        <span>/project</span>
                    </div>
                    <a href="<?= APP_URL ?>/quote.php?service=voiceover" class="btn btn-primary btn-sm">Get Quote</a>
                </div>
            </div>

            <!-- Equipment Rental -->
            <div class="service-card">
                <div class="service-icon">🎛️</div>
                <div class="service-body">
                    <h3>Interpretation Equipment Rental</h3>
                    <p>Full professional interpretation equipment for conferences, events, and meetings.
                       State-of-the-art systems ensuring crystal-clear multilingual communication.</p>
                    <ul class="service-list">
                        <li>Interpretation Booths</li>
                        <li>DCN-IDESK & DCN-CCU2 Systems</li>
                        <li>ITN-TXOB 32-Channel Transmitter</li>
                        <li>Radiators, Receivers & Microphones</li>
                    </ul>
                    <p class="service-specs">📦 Full setup & technical support included</p>
                </div>
                <div class="service-footer">
                    <div class="service-price">
                        <strong><?= CURRENCY_SYMBOL ?><?= number_format(PRICING['equipment']['standard']['usd_min'], 0) ?></strong>
                        <span>/day</span>
                    </div>
                    <a href="<?= APP_URL ?>/quote.php?service=equipment" class="btn btn-primary btn-sm">Get Quote</a>
                </div>
            </div>

        </div>

        <div class="cta-banner">
            <p>Interested in any of our services?</p>
            <div class="btn-group">
                <a href="<?= APP_URL ?>/quote.php" class="btn btn-white">Get a Free Quote</a>
                <a href="tel:<?= CONTACT_PHONE ?>" class="btn btn-outline-white">Call Us: <?= h(CONTACT_PHONE) ?></a>
            </div>
        </div>
    </div>
</section>

<!-- ── Why Choose Us ──────────────────────────────────────────────────────── -->
<section class="section section-light" id="about">
    <div class="container">
        <div class="about-grid">
            <div class="about-text">
                <span class="eyebrow"><?= h(setting('about_eyebrow', 'About MultiLingual Majoie')) ?></span>
                <h2><?= h(setting('about_title', 'Unmatched Language Solutions, Built on Trust')) ?></h2>
                <p><?= h(setting('about_body_1', '')) ?></p>
                <p><?= h(setting('about_body_2', '')) ?></p>
                <div class="about-values">
                    <?php for ($v = 1; $v <= 3; $v++): ?>
                    <div class="value-item">
                        <span class="value-icon"><?= h(setting("value_{$v}_icon", '')) ?></span>
                        <div>
                            <strong><?= h(setting("value_{$v}_title", '')) ?></strong>
                            <p><?= h(setting("value_{$v}_text", '')) ?></p>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="usp-cards">
                <?php for ($u = 1; $u <= 4; $u++): ?>
                <div class="usp-card">
                    <span><?= h(setting("usp_{$u}_icon", '')) ?></span>
                    <h4><?= h(setting("usp_{$u}_title", '')) ?></h4>
                    <p><?= h(setting("usp_{$u}_text", '')) ?></p>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</section>

<!-- ── Testimonials ───────────────────────────────────────────────────────── -->
<section class="section" id="testimonials">
    <div class="container">
        <h2 class="section-title"><?= h(setting('section_testimonials_title', 'Happy Clients Speak')) ?></h2>
        <p class="section-sub"><?= h(setting('section_testimonials_sub', 'What our clients say about working with us')) ?></p>
        <div class="testimonials-grid">

            <?php for ($t = 1; $t <= 3; $t++): ?>
            <div class="testimonial-card">
                <div class="stars">⭐⭐⭐⭐⭐</div>
                <blockquote><?= h(setting("testimonial_{$t}_text", '')) ?></blockquote>
                <div class="testimonial-author">
                    <div class="author-avatar"><?= h(setting("testimonial_{$t}_initials", '')) ?></div>
                    <div>
                        <strong><?= h(setting("testimonial_{$t}_author", '')) ?></strong>
                        <span><?= h(setting("testimonial_{$t}_role", '')) ?></span>
                    </div>
                </div>
            </div>
            <?php endfor; ?>

        </div>
    </div>
</section>

<!-- ── Final CTA ──────────────────────────────────────────────────────────── -->
<section class="section hero-cta">
    <div class="container" style="text-align:center;">
        <h2><?= h(setting('cta_title', 'Start Your Translation or Interpretation Today')) ?></h2>
        <p><?= h(setting('cta_subtitle', 'Get a free, no-obligation quote in minutes. Our team is ready to help.')) ?></p>
        <div class="btn-group" style="justify-content:center; margin-top:1.5rem;">
            <a href="<?= APP_URL ?>/quote.php" class="btn btn-white">Get a Free Quote</a>
            <a href="tel:<?= CONTACT_PHONE ?>" class="btn btn-outline-white">
                Free Consultation: <?= h(CONTACT_PHONE) ?>
            </a>
        </div>
    </div>
</section>

<!-- ── Languages ──────────────────────────────────────────────────────────── -->
<section class="section section-light">
    <div class="container" style="text-align:center;">
        <h2 class="section-title"><?= h(setting('section_languages_title', 'Languages We Work With')) ?></h2>
        <p class="section-sub"><?= h(setting('section_languages_sub', 'Covering 10+ languages and growing')) ?></p>
        <div style="display:flex; flex-wrap:wrap; gap:.6rem; justify-content:center; max-width:800px; margin:0 auto;">
            <?php foreach (LANGUAGES as $lang): ?>
                <span class="lang-badge"><?= h($lang) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
