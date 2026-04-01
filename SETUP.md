# Majoie — Setup Instructions

## Requirements
- PHP 7.4+ (PHP 8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` enabled
- PHP extensions: `pdo_mysql`, `fileinfo`, `zip`, `curl`

---

## 1. Database Setup

```bash
# Create the database and tables
mysql -u root -p < database.sql
```

Or via phpMyAdmin:
1. Create a database named `majoie`
2. Import `database.sql`

---

## 2. Configuration

Edit `config.php` and update:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'majoie');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');

// App URL (no trailing slash)
define('APP_URL', 'https://yourdomain.com');

// Paystack keys (from https://dashboard.paystack.com/#/settings/developer)
define('PAYSTACK_SECRET_KEY', 'sk_live_...');
define('PAYSTACK_PUBLIC_KEY', 'pk_live_...');

// AI Translation (choose one)
define('AI_PROVIDER', 'openai');  // or 'google'
define('OPENAI_API_KEY', 'sk-...');

// Admin login
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'your_secure_password');
```

---

## 3. Run Locally

### Using PHP built-in server:
```bash
cd /path/to/majoie
php -S localhost:8000
```
Then open http://localhost:8000

### Using XAMPP / MAMP:
1. Copy the `majoie` folder to `htdocs/` (XAMPP) or `htdocs/` (MAMP)
2. Start Apache and MySQL
3. Open http://localhost/majoie

---

## 4. Deploy on cPanel

1. **Upload files** via File Manager or FTP to `public_html/majoie/` (or root)
2. **Create MySQL database** via cPanel → MySQL Databases
3. **Import** `database.sql` via phpMyAdmin
4. **Update** `config.php` with your production credentials
5. **Set folder permissions**:
   ```
   uploads/  → 755
   outputs/  → 755
   ```
6. **Register Paystack webhook** at https://dashboard.paystack.com/#/settings/developer:
   - Webhook URL: `https://yourdomain.com/api/paystack.php?action=webhook`

---

## 5. Pages

| URL | Purpose |
|-----|---------|
| `/` | Landing page |
| `/quote.php` | Upload document & get quote |
| `/dashboard.php` | Track job by reference or email |
| `/admin/` | Admin dashboard (login required) |
| `/admin/login.php` | Admin login |
| `/api/paystack.php` | Payment API (used internally) |
| `/api/translate.php` | AI translation (admin only) |
| `/api/download.php` | Secure file download |

---

## 6. Pricing

Edit the `PRICING` constant in `config.php`:

```php
define('PRICING', [
    'translation' => [
        'general'  => 0.05,   // USD per word
        'legal'    => 0.12,
        'academic' => 0.08,
    ],
    'interpretation' => ['rate_per_day'  => 150.00],
    'teaching'       => ['rate_per_hour' => 50.00],
]);
```

---

## 7. Workflow

```
Client uploads document → word count extracted → price calculated
→ job saved (status: pending) → client pays via Paystack
→ payment verified → status: paid
→ admin processes (manually or via AI translate button) → uploads output
→ status: completed → client downloads translation
```
