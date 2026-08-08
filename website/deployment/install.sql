-- DeepWorld database schema
-- Import this file through Timeweb/phpMyAdmin for a clean installation.
-- Existing installations can be updated from: /pages/admin_database.php

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(32) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    bio TEXT NULL,
    avatar VARCHAR(500) NULL,
    skin VARCHAR(500) NULL,
    balance INT NOT NULL DEFAULT 0,
    telegram_chat_id VARCHAR(64) NULL,
    telegram_code VARCHAR(128) NULL,
    telegram_code_expires DATETIME NULL,
    verification_token VARCHAR(128) NULL,
    reset_token VARCHAR(128) NULL,
    reset_token_expires DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    session_token CHAR(64) NOT NULL,
    launcher_token VARCHAR(128) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_sessions_token (session_token),
    UNIQUE KEY uq_user_sessions_launcher (launcher_token),
    KEY idx_user_sessions_user (user_id),
    KEY idx_user_sessions_expires (expires_at),
    CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    failure_reason VARCHAR(100) NULL,
    login_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_history_user (user_id),
    KEY idx_login_history_ip_time (ip_address, login_time),
    CONSTRAINT fk_login_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_activity (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    activity_type VARCHAR(64) NOT NULL,
    description VARCHAR(500) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_activity_user (user_id),
    KEY idx_user_activity_type (activity_type),
    KEY idx_user_activity_created (created_at),
    CONSTRAINT fk_user_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NULL,
    description TEXT NULL,
    ip_address VARCHAR(190) NOT NULL,
    port SMALLINT UNSIGNED NOT NULL DEFAULT 25565,
    status VARCHAR(24) NOT NULL DEFAULT 'development',
    player_count INT UNSIGNED NOT NULL DEFAULT 0,
    max_players INT UNSIGNED NOT NULL DEFAULT 100,
    version VARCHAR(50) NULL,
    tagline VARCHAR(190) NULL,
    full_description MEDIUMTEXT NULL,
    loader VARCHAR(50) NULL,
    loader_version VARCHAR(50) NULL,
    modpack_version VARCHAR(50) NULL,
    category VARCHAR(60) NULL,
    mod_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    ram_min TINYINT UNSIGNED NOT NULL DEFAULT 6,
    ram_recommended TINYINT UNSIGNED NOT NULL DEFAULT 8,
    difficulty VARCHAR(40) NULL,
    pvp_mode VARCHAR(40) NULL,
    map_size VARCHAR(80) NULL,
    wipe_date DATE NULL,
    launcher_required TINYINT(1) NOT NULL DEFAULT 1,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    features TEXT NULL,
    key_mods MEDIUMTEXT NULL,
    progression_steps MEDIUMTEXT NULL,
    image_url VARCHAR(500) NULL,
    icon VARCHAR(60) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    monitor_enabled TINYINT(1) NOT NULL DEFAULT 0,
    monitor_token VARCHAR(128) NULL,
    bridge_enabled TINYINT(1) NOT NULL DEFAULT 0,
    bridge_token VARCHAR(128) NULL,
    bridge_last_seen_at DATETIME NULL,
    bridge_version VARCHAR(50) NULL,
    bridge_instance_id VARCHAR(100) NULL,
    bridge_capabilities TEXT NULL,
    monitor_status VARCHAR(24) NOT NULL DEFAULT 'offline',
    monitor_message VARCHAR(500) NULL,
    last_heartbeat_at DATETIME NULL,
    tps DECIMAL(5,2) NULL,
    mspt DECIMAL(8,2) NULL,
    latency_ms INT UNSIGNED NULL,
    memory_used_mb INT UNSIGNED NULL,
    memory_max_mb INT UNSIGNED NULL,
    uptime_seconds BIGINT UNSIGNED NULL,
    loaded_chunks INT UNSIGNED NULL,
    motd VARCHAR(500) NULL,
    player_list TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_servers_slug (slug),
    KEY idx_servers_status (status),
    KEY idx_servers_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content MEDIUMTEXT NOT NULL,
    author_id INT UNSIGNED NULL,
    image_url VARCHAR(500) NULL,
    views INT UNSIGNED NOT NULL DEFAULT 0,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_news_author (author_id),
    KEY idx_news_published (is_published, published_at),
    FULLTEXT KEY ft_news_content (title, content),
    CONSTRAINT fk_news_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS donations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    amount DECIMAL(10,2) NOT NULL,
    tier VARCHAR(50) NOT NULL DEFAULT 'custom',
    payment_method VARCHAR(50) NULL,
    transaction_id VARCHAR(190) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_donations_transaction (transaction_id),
    KEY idx_donations_user (user_id),
    KEY idx_donations_status (status),
    CONSTRAINT fk_donations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bonus_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    donation_id BIGINT UNSIGNED NULL,
    amount INT NOT NULL,
    reason VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bonus_donation (donation_id),
    KEY idx_bonus_user (user_id),
    CONSTRAINT fk_bonus_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bonus_donation FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id VARCHAR(190) NULL,
    status VARCHAR(50) NULL,
    data LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_webhook_payment (payment_id),
    KEY idx_webhook_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS launcher_versions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    version VARCHAR(50) NOT NULL,
    title VARCHAR(150) NULL,
    type VARCHAR(30) NOT NULL DEFAULT 'release',
    changelog TEXT NULL,
    release_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_launcher_version (version),
    KEY idx_launcher_release (release_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS download_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    platform VARCHAR(30) NOT NULL,
    version VARCHAR(50) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_download_user (user_id),
    KEY idx_download_platform (platform),
    KEY idx_download_created (created_at),
    CONSTRAINT fk_download_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS skin_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    skin_url VARCHAR(500) NOT NULL,
    width SMALLINT UNSIGNED NULL,
    height SMALLINT UNSIGNED NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_skin_history_user (user_id),
    CONSTRAINT fk_skin_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_tickets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'other',
    message TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'open',
    priority VARCHAR(20) NOT NULL DEFAULT 'normal',
    admin_reply TEXT NULL,
    guest_name VARCHAR(80) NULL,
    guest_token_hash CHAR(64) NULL,
    assigned_to INT UNSIGNED NULL,
    source VARCHAR(20) NOT NULL DEFAULT 'page',
    last_message_at DATETIME NULL,
    unread_user INT UNSIGNED NOT NULL DEFAULT 0,
    unread_agent INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    closed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_support_user (user_id),
    KEY idx_support_status (status),
    KEY idx_support_created (created_at),
    CONSTRAINT fk_support_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS support_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id BIGINT UNSIGNED NOT NULL,
    sender_type VARCHAR(20) NOT NULL,
    sender_id INT UNSIGNED NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_support_messages_ticket (ticket_id,id),
    KEY idx_support_messages_sender (sender_id),
    CONSTRAINT fk_support_messages_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    CONSTRAINT fk_support_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS server_monitor_samples (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    server_id INT UNSIGNED NOT NULL,
    players INT UNSIGNED NOT NULL DEFAULT 0,
    max_players INT UNSIGNED NOT NULL DEFAULT 0,
    tps DECIMAL(5,2) NULL,
    mspt DECIMAL(8,2) NULL,
    latency_ms INT UNSIGNED NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'offline',
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_monitor_server_time (server_id,recorded_at),
    CONSTRAINT fk_monitor_server FOREIGN KEY (server_id) REFERENCES servers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    type VARCHAR(40) NOT NULL DEFAULT 'system',
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    url VARCHAR(500) NULL,
    icon VARCHAR(60) NULL,
    priority VARCHAR(20) NOT NULL DEFAULT 'normal',
    created_by INT UNSIGNED NULL,
    dedupe_key VARCHAR(190) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    read_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notifications_dedupe (dedupe_key),
    KEY idx_notifications_user_read (user_id,read_at,id),
    KEY idx_notifications_global (user_id,created_at),
    KEY idx_notifications_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_reads (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    notification_id BIGINT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notification_reads (notification_id,user_id),
    KEY idx_notification_reads_user (user_id,read_at),
    CONSTRAINT fk_notification_reads_notification FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS bridge_commands (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    server_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    player_name VARCHAR(32) NULL,
    player_uuid VARCHAR(36) NULL,
    command_type VARCHAR(50) NOT NULL,
    payload LONGTEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    idempotency_key VARCHAR(190) NOT NULL,
    priority TINYINT UNSIGNED NOT NULL DEFAULT 5,
    available_at DATETIME NOT NULL,
    claimed_at DATETIME NULL,
    completed_at DATETIME NULL,
    claimed_by VARCHAR(100) NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    result LONGTEXT NULL,
    error_message VARCHAR(500) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bridge_command_idempotency (idempotency_key),
    KEY idx_bridge_commands_queue (server_id,status,available_at,priority,id),
    KEY idx_bridge_commands_user (user_id,id),
    CONSTRAINT fk_bridge_commands_server FOREIGN KEY (server_id) REFERENCES servers(id) ON DELETE CASCADE,
    CONSTRAINT fk_bridge_commands_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_bridge_commands_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bridge_player_stats (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    server_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    player_uuid VARCHAR(36) NOT NULL,
    player_name VARCHAR(32) NOT NULL,
    online TINYINT(1) NOT NULL DEFAULT 0,
    first_seen_at DATETIME NULL,
    last_seen_at DATETIME NULL,
    playtime_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0,
    kills INT UNSIGNED NOT NULL DEFAULT 0,
    deaths INT UNSIGNED NOT NULL DEFAULT 0,
    advancements INT UNSIGNED NOT NULL DEFAULT 0,
    last_dimension VARCHAR(100) NULL,
    data_json LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bridge_player_server_uuid (server_id,player_uuid),
    KEY idx_bridge_player_user (user_id,server_id),
    KEY idx_bridge_player_name (player_name,server_id),
    KEY idx_bridge_player_online (server_id,online),
    CONSTRAINT fk_bridge_player_server FOREIGN KEY (server_id) REFERENCES servers(id) ON DELETE CASCADE,
    CONSTRAINT fk_bridge_player_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bridge_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    server_id INT UNSIGNED NOT NULL,
    event_type VARCHAR(64) NOT NULL,
    player_uuid VARCHAR(36) NULL,
    player_name VARCHAR(32) NULL,
    payload LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bridge_events_server_time (server_id,created_at),
    KEY idx_bridge_events_type (event_type,created_at),
    KEY idx_bridge_events_player (player_name,created_at),
    CONSTRAINT fk_bridge_events_server FOREIGN KEY (server_id) REFERENCES servers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DeepWorld 1.3.0: единый rate limit и подготовка Invision Community / IPB
CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scope VARCHAR(64) NOT NULL,
    subject_hash CHAR(64) NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    blocked_until DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rate_limits_scope_subject (scope,subject_hash),
    KEY idx_rate_limits_blocked (blocked_until),
    KEY idx_rate_limits_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    version VARCHAR(50) NOT NULL,
    description VARCHAR(255) NULL,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_schema_migrations_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_account_links (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    forum_member_id BIGINT UNSIGNED NOT NULL,
    forum_name VARCHAR(190) NULL,
    forum_email VARCHAR(190) NULL,
    access_token_ciphertext MEDIUMTEXT NOT NULL,
    refresh_token_ciphertext MEDIUMTEXT NULL,
    scopes VARCHAR(500) NULL,
    token_expires_at DATETIME NULL,
    last_synced_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_forum_link_user (user_id),
    UNIQUE KEY uq_forum_link_member (forum_member_id),
    KEY idx_forum_link_sync (last_synced_at),
    CONSTRAINT fk_forum_link_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_sync_queue (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    job_type VARCHAR(64) NOT NULL,
    payload LONGTEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME NOT NULL,
    processed_at DATETIME NULL,
    error_message VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_forum_sync_queue (status,available_at,id),
    KEY idx_forum_sync_user (user_id,id),
    CONSTRAINT fk_forum_sync_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_webhook_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type VARCHAR(100) NOT NULL,
    external_id VARCHAR(190) NULL,
    payload LONGTEXT NOT NULL,
    dedupe_hash CHAR(64) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'received',
    error_message VARCHAR(500) NULL,
    received_at DATETIME NOT NULL,
    processed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_forum_webhook_dedupe (dedupe_hash),
    KEY idx_forum_webhook_status (status,received_at),
    KEY idx_forum_webhook_external (external_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DeepWorld 1.4.0: Launcher Backend API
CREATE TABLE IF NOT EXISTS launcher_auth_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    access_token_hash CHAR(64) NOT NULL,
    refresh_token_hash CHAR(64) NOT NULL,
    device_id VARCHAR(100) NOT NULL,
    device_name VARCHAR(100) NOT NULL,
    platform VARCHAR(30) NOT NULL,
    app_version VARCHAR(50) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    access_expires_at DATETIME NOT NULL,
    refresh_expires_at DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    revoked_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_launcher_access (access_token_hash),
    UNIQUE KEY uq_launcher_refresh (refresh_token_hash),
    KEY idx_launcher_tokens_user (user_id),
    KEY idx_launcher_tokens_device (user_id,device_id),
    KEY idx_launcher_tokens_expiry (refresh_expires_at,revoked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS launcher_app_releases (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    version VARCHAR(50) NOT NULL,
    channel VARCHAR(20) NOT NULL DEFAULT 'stable',
    platform VARCHAR(30) NOT NULL,
    title VARCHAR(150) NULL,
    changelog TEXT NULL,
    download_url VARCHAR(1000) NOT NULL,
    sha256 CHAR(64) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
    signature TEXT NULL,
    minimum_supported_version VARCHAR(50) NULL,
    is_mandatory TINYINT(1) NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_launcher_app_release (version,channel,platform),
    KEY idx_launcher_app_current (platform,channel,is_published,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modpack_releases (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    server_id INT UNSIGNED NOT NULL,
    release_version VARCHAR(50) NOT NULL,
    channel VARCHAR(20) NOT NULL DEFAULT 'stable',
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    minecraft_version VARCHAR(50) NULL,
    loader VARCHAR(50) NULL,
    loader_version VARCHAR(50) NULL,
    java_major TINYINT UNSIGNED NOT NULL DEFAULT 21,
    ram_min TINYINT UNSIGNED NOT NULL DEFAULT 4,
    ram_recommended TINYINT UNSIGNED NOT NULL DEFAULT 8,
    manifest_path VARCHAR(500) NOT NULL,
    manifest_sha256 CHAR(64) NOT NULL,
    total_files INT UNSIGNED NOT NULL DEFAULT 0,
    total_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
    changelog TEXT NULL,
    is_mandatory TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_modpack_release (server_id,release_version,channel),
    KEY idx_modpack_published (server_id,channel,status,published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS launcher_crash_reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    device_id VARCHAR(100) NULL,
    app_version VARCHAR(50) NULL,
    server_slug VARCHAR(100) NULL,
    report_type VARCHAR(40) NOT NULL DEFAULT 'crash',
    title VARCHAR(180) NOT NULL,
    message TEXT NULL,
    log_text MEDIUMTEXT NULL,
    metadata LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_launcher_crash_user (user_id),
    KEY idx_launcher_crash_created (created_at),
    KEY idx_launcher_crash_resolved (resolved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS launcher_game_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    server_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    device_id VARCHAR(100) NOT NULL,
    username VARCHAR(32) NOT NULL,
    connection_uuid VARCHAR(36) NULL,
    validation_count INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    last_validated_at DATETIME NULL,
    revoked_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_launcher_game_token (token_hash),
    KEY idx_launcher_game_user (user_id,created_at),
    KEY idx_launcher_game_expiry (expires_at,used_at),
    KEY idx_launcher_game_active (server_id,expires_at,revoked_at),
    KEY idx_launcher_game_device (user_id,server_id,device_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS launcher_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    device_id VARCHAR(100) NULL,
    app_version VARCHAR(50) NULL,
    platform VARCHAR(30) NULL,
    event_type VARCHAR(50) NOT NULL,
    server_slug VARCHAR(100) NULL,
    release_version VARCHAR(50) NULL,
    message VARCHAR(1000) NULL,
    metadata LONGTEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_launcher_events_user (user_id,created_at),
    KEY idx_launcher_events_type (event_type,created_at),
    KEY idx_launcher_events_server (server_slug,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations(version,description,applied_at)
VALUES ('1.8.0','Launcher game authentication, reconnect sessions и DeepWorld Core 0.3',NOW())
ON DUPLICATE KEY UPDATE description=VALUES(description);
