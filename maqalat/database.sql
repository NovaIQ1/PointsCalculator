-- مخطط قاعدة البيانات — يُنفَّذ تلقائياً من install.php
-- MySQL 5.7+ / MariaDB 10.3+

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(120) NOT NULL,
    username      VARCHAR(60)  NOT NULL,
    email         VARCHAR(190) NOT NULL DEFAULT '',
    bio           TEXT NULL,
    avatar        VARCHAR(255) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    is_admin      TINYINT(1)   NOT NULL DEFAULT 0,
    permissions   VARCHAR(255) NOT NULL DEFAULT '',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL,
    description VARCHAR(300) NOT NULL DEFAULT '',
    color       CHAR(7)      NOT NULL DEFAULT '#4B2A6B',
    sort_order  INT          NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title           VARCHAR(255) NOT NULL,
    slug            VARCHAR(190) NOT NULL,
    excerpt         VARCHAR(500) NOT NULL DEFAULT '',
    body            MEDIUMTEXT NOT NULL,
    cover           VARCHAR(255) NOT NULL DEFAULT '',
    category_id     INT UNSIGNED NULL,
    author_id       INT UNSIGNED NULL,
    status          ENUM('draft','pending','published') NOT NULL DEFAULT 'draft',
    is_featured     TINYINT(1) NOT NULL DEFAULT 0,
    feature_order   SMALLINT NOT NULL DEFAULT 0,
    views           INT UNSIGNED NOT NULL DEFAULT 0,
    reading_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    published_at    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_posts_slug (slug),
    KEY idx_posts_public (status, published_at),
    KEY idx_posts_category (category_id),
    KEY idx_posts_author (author_id),
    CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT fk_posts_author   FOREIGN KEY (author_id)   REFERENCES users (id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS members (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    membership_no VARCHAR(40)  NULL,
    member_seq    INT UNSIGNED NULL,
    token         CHAR(40)     NOT NULL,
    full_name     VARCHAR(190) NOT NULL,
    role_title    VARCHAR(120) NOT NULL DEFAULT '',
    in_registry   TINYINT(1)   NOT NULL DEFAULT 1,
    source        VARCHAR(10)  NOT NULL DEFAULT 'form',
    phone         VARCHAR(30)  NOT NULL DEFAULT '',
    email         VARCHAR(190) NOT NULL DEFAULT '',
    photo         VARCHAR(255) NOT NULL DEFAULT '',
    card_file     VARCHAR(255) NOT NULL DEFAULT '',
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    data          LONGTEXT NOT NULL,
    admin_note    VARCHAR(500) NOT NULL DEFAULT '',
    issued_at     DATE NULL,
    expires_at    DATE NULL,
    notified      TINYINT(1) NOT NULL DEFAULT 0,
    reviewed_by   INT UNSIGNED NULL,
    reviewed_at   DATETIME NULL,
    ip            VARCHAR(45) NOT NULL DEFAULT '',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_members_no (membership_no),
    UNIQUE KEY uq_members_token (token),
    KEY idx_members_status (status),
    KEY idx_members_phone (phone),
    KEY idx_members_seq (member_seq),
    KEY idx_members_name (full_name),
    CONSTRAINT fk_members_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
    slug          VARCHAR(40)  NOT NULL,
    title         VARCHAR(190) NOT NULL,
    lead          VARCHAR(500) NOT NULL DEFAULT '',
    body          MEDIUMTEXT NOT NULL,
    image         VARCHAR(255) NOT NULL DEFAULT '',
    image_caption TEXT NULL,
    updated_by    INT UNSIGNED NULL,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documents (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(190) NOT NULL,
    caption    VARCHAR(500) NOT NULL DEFAULT '',
    file       VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    name  VARCHAR(80) NOT NULL,
    value MEDIUMTEXT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS throttle (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    action     VARCHAR(30) NOT NULL,
    ip         VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_throttle (action, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(60)  NOT NULL,
    details    VARCHAR(255) NOT NULL DEFAULT '',
    link       VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_created (created_at),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
