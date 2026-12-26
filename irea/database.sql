-- الجمعية العراقية للطاقة المتجددة — مخطط قاعدة البيانات
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    username      VARCHAR(60)  NOT NULL UNIQUE,
    email         VARCHAR(190) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    permissions   VARCHAR(255) NOT NULL DEFAULT '',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at DATETIME     NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS articles (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    category     VARCHAR(60)  NOT NULL DEFAULT 'أخبار',
    excerpt      TEXT         NULL,
    body         MEDIUMTEXT   NOT NULL,
    cover_image  VARCHAR(255) NULL,
    status       ENUM('draft','pending','published') NOT NULL DEFAULT 'draft',
    is_featured  TINYINT(1)   NOT NULL DEFAULT 0,
    author_id    INT UNSIGNED NULL,
    views        INT UNSIGNED NOT NULL DEFAULT 0,
    published_at DATETIME     NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status_pub (status, published_at),
    CONSTRAINT fk_articles_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS members (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    membership_no VARCHAR(40)  NULL UNIQUE,
    token         CHAR(40)     NOT NULL UNIQUE,
    full_name     VARCHAR(190) NOT NULL,
    phone         VARCHAR(40)  NULL,
    email         VARCHAR(190) NULL,
    photo         VARCHAR(255) NULL,
    card_file     VARCHAR(255) NULL,
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    data          LONGTEXT     NOT NULL,
    notified      TINYINT(1)   NOT NULL DEFAULT 0,
    ip            VARCHAR(45)  NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_members_status (status),
    INDEX idx_members_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    `key`   VARCHAR(80) PRIMARY KEY,
    `value` MEDIUMTEXT  NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL,
    username   VARCHAR(60) NULL,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attempts_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
