-- Схема на базата за „Сливен наблизо“.
-- Изпълнява се в ВЕЧЕ създадена база (на хостинг: през phpMyAdmin → Import).
-- На собствен компютър първо: CREATE DATABASE sliven_map CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- после: mysql -u root -p sliven_map < database/database-candidate.sql

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    email_verified BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE profiles (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    display_name VARCHAR(80) NOT NULL,
    role ENUM('citizen', 'moderator', 'admin') NOT NULL DEFAULT 'citizen',
    neighborhood VARCHAR(100),
    age_confirmed BOOLEAN NOT NULL DEFAULT FALSE,
    avatar_path VARCHAR(500),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    expiry_type ENUM('end_date', 'days_after_creation', 'days_after_activity', 'manual') NOT NULL,
    expiry_days SMALLINT UNSIGNED,
    requires_moderation BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO categories (slug, name, expiry_type, expiry_days, requires_moderation, sort_order) VALUES
('water', 'Спиране на вода', 'end_date', NULL, FALSE, 1),
('power', 'Спиране на ток', 'end_date', NULL, FALSE, 2),
('roadworks', 'Ремонти и затворени пътища', 'end_date', 14, FALSE, 3),
('issue', 'Сигнали за проблеми', 'manual', NULL, FALSE, 4),
('complaint', 'Оплаквания и отговори от обекти', 'days_after_activity', 60, TRUE, 5),
('pets', 'Изгубени и намерени животни', 'days_after_creation', 30, TRUE, 6),
('question', 'Въпроси', 'days_after_activity', 30, FALSE, 7),
('event', 'Събития', 'end_date', NULL, TRUE, 8);

CREATE TABLE businesses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    eik VARCHAR(20),
    address VARCHAR(255),
    location POINT,
    website VARCHAR(500),
    email VARCHAR(255),
    phone VARCHAR(40),
    created_by BIGINT UNSIGNED NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_businesses_eik (eik),
    -- SPATIAL INDEX изисква NOT NULL, а обектът може да няма точка, затова тук няма такъв индекс

    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE business_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    applicant_id BIGINT UNSIGNED NOT NULL,
    reviewed_by BIGINT UNSIGNED,
    job_title VARCHAR(120) NOT NULL,
    verification_method ENUM('registry', 'email', 'phone', 'document', 'other'),
    verification_details TEXT,
    status ENUM('pending', 'approved', 'rejected', 'expired') NOT NULL DEFAULT 'pending',
    verified_at DATETIME,
    expires_at DATETIME,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_verification_status (status),

    FOREIGN KEY (business_id) REFERENCES businesses(id),
    FOREIGN KEY (applicant_id) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE business_representatives (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    verification_id BIGINT UNSIGNED NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_business_representative (business_id, user_id),

    FOREIGN KEY (business_id) REFERENCES businesses(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (verification_id) REFERENCES business_verifications(id)
) ENGINE=InnoDB;

CREATE TABLE posts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id SMALLINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED,
    business_id BIGINT UNSIGNED,

    title VARCHAR(180) NOT NULL,
    body TEXT,

    location GEOMETRY NOT NULL,   -- точка или линия (затворен участък), lng/lat; работи и на MySQL, и на MariaDB
    address VARCHAR(255),
    neighborhood VARCHAR(100),

    starts_at DATETIME,
    ends_at DATETIME,

    source ENUM('citizen', 'vik', 'evn', 'municipality', 'other') NOT NULL DEFAULT 'citizen',
    source_name VARCHAR(150),
    source_url VARCHAR(1000),
    source_reference VARCHAR(190),

    status ENUM('draft', 'pending', 'active', 'resolved', 'expired', 'hidden', 'rejected') NOT NULL DEFAULT 'pending',

    resolved_at DATETIME,
    resolved_by BIGINT UNSIGNED,

    hidden_at DATETIME,
    hidden_by BIGINT UNSIGNED,
    moderation_note VARCHAR(1000),

    last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    is_anonymous BOOLEAN NOT NULL DEFAULT FALSE,   -- публикувано анонимно: другите виждат anon_name и anon_avatar
    anon_name VARCHAR(60),
    anon_avatar VARCHAR(40),

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_posts_category_status (category_id, status),
    INDEX idx_posts_author (author_id),
    INDEX idx_posts_business (business_id),
    INDEX idx_posts_neighborhood (neighborhood),
    INDEX idx_posts_expiration (status, ends_at),
    INDEX idx_posts_created (created_at),

    SPATIAL INDEX idx_posts_location (location),

    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (hidden_by) REFERENCES users(id) ON DELETE SET NULL,

    CHECK (ends_at IS NULL OR starts_at IS NULL OR ends_at >= starts_at)
) ENGINE=InnoDB;

CREATE TABLE photos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED,
    file_path VARCHAR(500) NOT NULL,
    file_size INT UNSIGNED,
    mime_type VARCHAR(100) NOT NULL,
    faces_blurred BOOLEAN NOT NULL DEFAULT FALSE,
    plates_blurred BOOLEAN NOT NULL DEFAULT FALSE,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_photos_post (post_id),

    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE comments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED,
    business_id BIGINT UNSIGNED,
    parent_id BIGINT UNSIGNED,

    body TEXT NOT NULL,

    status ENUM('visible', 'pending', 'hidden', 'deleted') NOT NULL DEFAULT 'visible',
    moderation_note VARCHAR(1000),

    is_anonymous BOOLEAN NOT NULL DEFAULT FALSE,
    anon_name VARCHAR(60),
    anon_avatar VARCHAR(40),

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_comments_post (post_id, created_at),
    INDEX idx_comments_author (author_id),

    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE post_confirmations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_post_confirmation (post_id, user_id),

    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id BIGINT UNSIGNED,
    comment_id BIGINT UNSIGNED,
    reporter_id BIGINT UNSIGNED,

    reason ENUM('false_information', 'abuse', 'personal_data', 'spam', 'defamation', 'unsafe', 'other') NOT NULL,
    details TEXT,

    status ENUM('pending', 'reviewing', 'actioned', 'dismissed') NOT NULL DEFAULT 'pending',

    reviewed_by BIGINT UNSIGNED,
    moderator_note TEXT,
    reviewed_at DATETIME,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_reports_status (status, created_at),

    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,

    CHECK (
        (post_id IS NOT NULL AND comment_id IS NULL)
    OR
        (post_id IS NULL AND comment_id IS NOT NULL)
    )
) ENGINE=InnoDB;

CREATE TABLE saved_places (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    location POINT NOT NULL,
    radius INT UNSIGNED NOT NULL DEFAULT 1000,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_saved_places_user (user_id),
    SPATIAL INDEX idx_saved_places_location (location),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
   id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
   user_id BIGINT UNSIGNED NOT NULL,
   saved_place_id BIGINT UNSIGNED NOT NULL,
   category_id SMALLINT UNSIGNED NOT NULL,

   channel ENUM('push', 'email', 'telegram') NOT NULL DEFAULT 'push',
   is_active BOOLEAN NOT NULL DEFAULT TRUE,

   created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

   UNIQUE KEY uq_subscription (user_id, saved_place_id, category_id, channel),

   FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
   FOREIGN KEY (saved_place_id) REFERENCES saved_places(id) ON DELETE CASCADE,
   FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE push_subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,

    endpoint VARCHAR(1000) NOT NULL,
    p256dh VARCHAR(255) NOT NULL,
    auth VARCHAR(255) NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_push_endpoint (endpoint(500)),
    INDEX idx_push_user (user_id),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
   id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
   user_id BIGINT UNSIGNED NOT NULL,
   post_id BIGINT UNSIGNED,

   channel ENUM('push', 'email', 'telegram') NOT NULL,

   title VARCHAR(180) NOT NULL,
   body VARCHAR(1000) NOT NULL,

   status ENUM('queued', 'sent', 'failed', 'read') NOT NULL DEFAULT 'queued',

   sent_at DATETIME,
   read_at DATETIME,

   created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

   INDEX idx_notifications_user (user_id, status, created_at),

   FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
   FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE source_imports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    source ENUM('vik', 'evn', 'municipality', 'other') NOT NULL,
    external_id VARCHAR(190),
    source_url VARCHAR(1000),

    title VARCHAR(180) NOT NULL,
    body TEXT,

    raw_data JSON,

    starts_at DATETIME,
    ends_at DATETIME,

    status ENUM('draft', 'imported', 'ignored', 'failed') NOT NULL DEFAULT 'draft',

    post_id BIGINT UNSIGNED,
    reviewed_by BIGINT UNSIGNED,
    reviewed_at DATETIME,

    error_message TEXT,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_source_external (source, external_id),
    INDEX idx_source_imports_status (status, created_at),

    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE moderation_actions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    moderator_id BIGINT UNSIGNED NOT NULL,
    post_id BIGINT UNSIGNED,
    comment_id BIGINT UNSIGNED,

    action ENUM('approve', 'request_changes', 'hide', 'restore', 'reject', 'resolve', 'block_user') NOT NULL,
    reason VARCHAR(1000),

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_moderation_post (post_id, created_at),
    INDEX idx_moderation_comment (comment_id, created_at),

    FOREIGN KEY (moderator_id) REFERENCES users(id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,

    CHECK (
        (post_id IS NOT NULL AND comment_id IS NULL)
    OR
        (post_id IS NULL AND comment_id IS NOT NULL)
    )
) ENGINE=InnoDB;

CREATE TABLE user_blocks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    blocked_by BIGINT UNSIGNED NOT NULL,

    reason VARCHAR(1000) NOT NULL,
    expires_at DATETIME,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_user_block (user_id),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (blocked_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE legal_acceptances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,

    document_type ENUM('terms', 'privacy') NOT NULL,
    document_version VARCHAR(30) NOT NULL,

    accepted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_legal_acceptance (user_id, document_type, document_version),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
