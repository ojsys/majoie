<?php
/**
 * Majoie Configuration File
 * Edit these values to match your environment before deploying.
 */

// ── Environment ──────────────────────────────────────────────────────────────
// Set to 'production' on your live server; affects DB driver and error display.
define('APP_ENV', getenv('APP_ENV') ?: 'development');

// ── Database ─────────────────────────────────────────────────────────────────
// development → SQLite (no server required)
// production  → MySQL (cPanel)
if (APP_ENV === 'production') {
    define('DB_DRIVER',  'mysql');
    define('DB_HOST',    'localhost');
    define('DB_NAME',    'majoie');
    define('DB_USER',    'root');
    define('DB_PASS',    '');
    define('DB_CHARSET', 'utf8mb4');
    define('DB_FILE',    '');  // unused for MySQL
} else {
    define('DB_DRIVER',  'sqlite');
    define('DB_FILE',    __DIR__ . '/database/majoie.sqlite');
    // These are unused for SQLite but defined to avoid undefined-constant errors
    define('DB_HOST',    '');
    define('DB_NAME',    '');
    define('DB_USER',    '');
    define('DB_PASS',    '');
    define('DB_CHARSET', 'utf8mb4');
}

// ── Application ──────────────────────────────────────────────────────────────
define('APP_NAME', 'MultiLingual Majoie');
define('APP_URL', 'http://localhost:8000');   // No trailing slash

// ── File Uploads ─────────────────────────────────────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('OUTPUT_DIR', __DIR__ . '/outputs/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);     // 10 MB
define('ALLOWED_TYPES', ['pdf', 'docx', 'txt', 'doc']);

// ── Paystack ─────────────────────────────────────────────────────────────────
define('PAYSTACK_SECRET_KEY', 'sk_test_REPLACE_WITH_YOUR_SECRET_KEY');
define('PAYSTACK_PUBLIC_KEY', 'pk_test_REPLACE_WITH_YOUR_PUBLIC_KEY');
define('PAYSTACK_CALLBACK_URL', APP_URL . '/api/paystack.php?action=verify');

// ── AI Translation ───────────────────────────────────────────────────────────
// Provider: 'openai' or 'google'
define('AI_PROVIDER', 'openai');
define('OPENAI_API_KEY', 'sk-REPLACE_WITH_YOUR_OPENAI_KEY');
define('GOOGLE_TRANSLATE_API_KEY', 'REPLACE_WITH_YOUR_GOOGLE_KEY');

// ── Pricing ──────────────────────────────────────────────────────────────────
// Each rate has usd_min/usd_max and ngn_min/ngn_max.
// Quotes display the full range; the minimum is used as the initial invoice amount.
// Admin confirms the final price before the client is asked to pay.
define('PRICING', [

    // ── Translation (per word) ────────────────────────────────────────────────
    'translation' => [
        'general'   => ['label' => 'General Translation',              'unit' => 'word',
                         'usd_min' => 0.12, 'usd_max' => 0.18,
                         'ngn_min' => 96,   'ngn_max' => 144],
        'academic'  => ['label' => 'Academic Translation',             'unit' => 'word',
                         'usd_min' => 0.18, 'usd_max' => 0.30,
                         'ngn_min' => 144,  'ngn_max' => 216],
        'legal'     => ['label' => 'Legal Translation',                'unit' => 'word',
                         'usd_min' => 0.24, 'usd_max' => 0.42,
                         'ngn_min' => 180,  'ngn_max' => 300],
        'technical' => ['label' => 'Technical / Specialised Translation','unit' => 'word',
                         'usd_min' => 0.30, 'usd_max' => 0.54,
                         'ngn_min' => 216,  'ngn_max' => 360],
        'certified' => ['label' => 'Certified / Notarised Translation', 'unit' => 'word',
                         'usd_min' => 0.42, 'usd_max' => 0.72,
                         'ngn_min' => 300,  'ngn_max' => 480],
    ],

    // ── Interpretation (per day, per interpreter) ─────────────────────────────
    'interpretation' => [
        'consecutive'  => ['label' => 'Consecutive Interpretation',   'unit' => 'day',
                            'usd_min' => 420,  'usd_max' => 720,
                            'ngn_min' => 180000, 'ngn_max' => 300000],
        'simultaneous' => ['label' => 'Simultaneous Interpretation',  'unit' => 'day',
                            'usd_min' => 960,  'usd_max' => 1440,
                            'ngn_min' => 360000, 'ngn_max' => 600000],
        'escort'       => ['label' => 'Escort / Liaison Interpretation','unit' => 'day',
                            'usd_min' => 360,  'usd_max' => 600,
                            'ngn_min' => 144000, 'ngn_max' => 240000],
        'legal'        => ['label' => 'Legal / Court Interpretation',  'unit' => 'day',
                            'usd_min' => 600,  'usd_max' => 1080,
                            'ngn_min' => 240000, 'ngn_max' => 420000],
    ],

    // ── French Language Teaching (per hour) ──────────────────────────────────
    'coaching' => [
        'private'   => ['label' => 'Private One-on-One',               'unit' => 'hour',
                         'usd_min' => 48,  'usd_max' => 84,
                         'ngn_min' => 18000, 'ngn_max' => 30000],
        'online'    => ['label' => 'Online Lessons',                   'unit' => 'hour',
                         'usd_min' => 42,  'usd_max' => 72,
                         'ngn_min' => 14400, 'ngn_max' => 24000],
        'group'     => ['label' => 'Group Classes (per learner)',       'unit' => 'hour',
                         'usd_min' => 30,  'usd_max' => 48,
                         'ngn_min' => 9600,  'ngn_max' => 14400],
        'corporate' => ['label' => 'Corporate / Institutional Training','unit' => 'hour',
                         'usd_min' => 96,  'usd_max' => 144,
                         'ngn_min' => 36000, 'ngn_max' => 60000],
        'children'  => ['label' => 'Children / Beginner French',       'unit' => 'hour',
                         'usd_min' => 36,  'usd_max' => 54,
                         'ngn_min' => 12000, 'ngn_max' => 18000],
    ],

    // ── Voice Over (USD only) ─────────────────────────────────────────────────
    'voiceover' => [
        'short_ads'   => ['label' => 'Short Ads (15–60 sec, online/radio)', 'unit' => 'project',
                           'usd_min' => 120, 'usd_max' => 300],
        'corporate'   => ['label' => 'Corporate / Explainer Video (1–5 min)','unit' => 'project',
                           'usd_min' => 240, 'usd_max' => 600],
        'elearning'   => ['label' => 'E-learning Narration',               'unit' => 'hour',
                           'usd_min' => 360, 'usd_max' => 720],
        'audiobook'   => ['label' => 'Audiobook',                          'unit' => 'hour',
                           'usd_min' => 250, 'usd_max' => 600],
        'tv_campaign' => ['label' => 'High-profile TV / International Campaign','unit' => 'project',
                           'usd_min' => 600, 'usd_max' => 2400, 'plus' => true],
    ],

    // ── Equipment Rental (per day, full set) ──────────────────────────────────
    'equipment' => [
        'standard' => ['label' => 'Full Interpretation Equipment Set', 'unit' => 'day',
                        'usd_min' => 900, 'usd_max' => 900],
    ],
]);

// ── Contact Information ───────────────────────────────────────────────────────
define('CONTACT_PHONE',   '+234 818 523 5375');
define('CONTACT_EMAIL',   'enquiries@multilingualmajoie.com');
define('CONTACT_ADDRESS', '5 Shasha Crescent, Maitama, Abuja');

// ── Admin ─────────────────────────────────────────────────────────────────────
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'changeme123');        // Change before going live!

// ── Currency ─────────────────────────────────────────────────────────────────
define('CURRENCY', 'USD');
define('CURRENCY_SYMBOL', '$');

// Supported languages
define('LANGUAGES', [
    'en' => 'English',
    'fr' => 'French',
    'es' => 'Spanish',
    'de' => 'German',
    'ar' => 'Arabic',
    'zh' => 'Chinese (Simplified)',
    'pt' => 'Portuguese',
    'ru' => 'Russian',
    'it' => 'Italian',
    'ja' => 'Japanese',
    'yo' => 'Yoruba',
    'ha' => 'Hausa',
    'ig' => 'Igbo',
    'sw' => 'Swahili',
]);
