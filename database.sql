-- ============================================================
-- Majoie Language Services Platform — Database Setup
-- Run this file once to initialize the schema.
-- Usage: mysql -u root -p majoie < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS majoie CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE majoie;

-- ── Users ────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(180)  NOT NULL UNIQUE,
    password     VARCHAR(255)  NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Jobs ─────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS jobs (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED       NULL,                -- nullable for MVP guest orders
    reference        VARCHAR(64)        NOT NULL UNIQUE,     -- unique order reference
    service_type     ENUM('translation','interpretation','coaching','voiceover','equipment') NOT NULL,
    category         VARCHAR(50)        NOT NULL DEFAULT 'general',  -- general/legal/academic
    source_language  VARCHAR(10)        NOT NULL DEFAULT 'en',
    target_language  VARCHAR(10)        NOT NULL DEFAULT 'fr',
    word_count       INT UNSIGNED       NOT NULL DEFAULT 0,
    quantity         DECIMAL(8,2)       NOT NULL DEFAULT 1,  -- days or hours for non-translation
    rate             DECIMAL(10,4)      NOT NULL DEFAULT 0,  -- rate applied
    price            DECIMAL(10,2)      NOT NULL DEFAULT 0,   -- minimum / confirmed price
    price_max        DECIMAL(10,2)      NOT NULL DEFAULT 0,   -- maximum of range (0 = fixed)  -- total price USD
    status           ENUM('pending','paid','processing','completed','cancelled')
                                        NOT NULL DEFAULT 'pending',
    payment_status   ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
    payment_ref      VARCHAR(120)       NULL,                -- Paystack transaction reference
    client_email     VARCHAR(180)       NOT NULL,
    file_path        VARCHAR(500)       NULL,                -- relative path under /uploads
    original_filename VARCHAR(300)      NULL,
    output_path      VARCHAR(500)       NULL,                -- relative path under /outputs
    notes            TEXT               NULL,
    created_at       DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Indexes ───────────────────────────────────────────────────────────────────
CREATE INDEX idx_jobs_status       ON jobs(status);
CREATE INDEX idx_jobs_client_email ON jobs(client_email);
CREATE INDEX idx_jobs_created_at   ON jobs(created_at);
