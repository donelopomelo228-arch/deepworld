<?php
declare(strict_types=1);

/**
 * Database installation and compatibility helpers for DeepWorld.
 */
function deepworld_table_statements(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS users (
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
            sponsor_badge VARCHAR(32) NULL,
            sponsor_tier VARCHAR(50) NULL,
            sponsor_until DATETIME NULL,
            priority_support TINYINT(1) NOT NULL DEFAULT 0,
            telegram_chat_id VARCHAR(64) NULL,
            telegram_code VARCHAR(128) NULL,
            telegram_code_expires DATETIME NULL,
            verification_token VARCHAR(128) NULL,
            reset_token VARCHAR(128) NULL,
            reset_token_expires DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_login DATETIME NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_users_username (username), UNIQUE KEY uq_users_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS user_sessions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            session_token CHAR(64) NOT NULL,
            launcher_token VARCHAR(128) NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(500) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_user_sessions_token (session_token), UNIQUE KEY uq_user_sessions_launcher (launcher_token),
            KEY idx_user_sessions_user (user_id), KEY idx_user_sessions_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS login_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(500) NULL, success TINYINT(1) NOT NULL DEFAULT 0, failure_reason VARCHAR(100) NULL,
            login_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id), KEY idx_login_history_user (user_id),
            KEY idx_login_history_ip_time (ip_address, login_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS user_activity (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, activity_type VARCHAR(64) NOT NULL,
            description VARCHAR(500) NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_user_activity_user (user_id), KEY idx_user_activity_type (activity_type), KEY idx_user_activity_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS servers (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NULL, description TEXT NULL,
            ip_address VARCHAR(190) NOT NULL, port SMALLINT UNSIGNED NOT NULL DEFAULT 25565, status VARCHAR(24) NOT NULL DEFAULT 'development',
            player_count INT UNSIGNED NOT NULL DEFAULT 0, max_players INT UNSIGNED NOT NULL DEFAULT 100, version VARCHAR(50) NULL,
            tagline VARCHAR(190) NULL, full_description MEDIUMTEXT NULL, loader VARCHAR(50) NULL, loader_version VARCHAR(50) NULL,
            modpack_version VARCHAR(50) NULL, category VARCHAR(60) NULL, mod_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            ram_min TINYINT UNSIGNED NOT NULL DEFAULT 6, ram_recommended TINYINT UNSIGNED NOT NULL DEFAULT 8,
            difficulty VARCHAR(40) NULL, pvp_mode VARCHAR(40) NULL, map_size VARCHAR(80) NULL, wipe_date DATE NULL,
            launcher_required TINYINT(1) NOT NULL DEFAULT 1, is_featured TINYINT(1) NOT NULL DEFAULT 0,
            features TEXT NULL, key_mods MEDIUMTEXT NULL, progression_steps MEDIUMTEXT NULL, image_url VARCHAR(500) NULL, icon VARCHAR(60) NULL,
            sort_order INT NOT NULL DEFAULT 0, monitor_enabled TINYINT(1) NOT NULL DEFAULT 0, monitor_token VARCHAR(128) NULL,
            bridge_enabled TINYINT(1) NOT NULL DEFAULT 0, bridge_token VARCHAR(128) NULL, bridge_last_seen_at DATETIME NULL,
            bridge_version VARCHAR(50) NULL, bridge_instance_id VARCHAR(100) NULL, bridge_capabilities TEXT NULL,
            monitor_status VARCHAR(24) NOT NULL DEFAULT 'offline', monitor_message VARCHAR(500) NULL, last_heartbeat_at DATETIME NULL,
            tps DECIMAL(5,2) NULL, mspt DECIMAL(8,2) NULL, latency_ms INT UNSIGNED NULL, memory_used_mb INT UNSIGNED NULL,
            memory_max_mb INT UNSIGNED NULL, uptime_seconds BIGINT UNSIGNED NULL, loaded_chunks INT UNSIGNED NULL, motd VARCHAR(500) NULL, player_list TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_servers_slug (slug), KEY idx_servers_status (status), KEY idx_servers_sort (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS news (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, title VARCHAR(200) NOT NULL, content MEDIUMTEXT NOT NULL,
            author_id INT UNSIGNED NULL, image_url VARCHAR(500) NULL, views INT UNSIGNED NOT NULL DEFAULT 0,
            published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, is_published TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_news_author (author_id), KEY idx_news_published (is_published, published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS donations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, amount DECIMAL(10,2) NOT NULL,
            tier VARCHAR(50) NOT NULL DEFAULT 'custom', server_slug VARCHAR(100) NULL, payment_method VARCHAR(50) NULL, transaction_id VARCHAR(190) NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, completed_at DATETIME NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_donations_transaction (transaction_id), KEY idx_donations_user (user_id), KEY idx_donations_status (status), KEY idx_donations_server (server_slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS bonus_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL, donation_id BIGINT UNSIGNED NULL,
            amount INT NOT NULL, reason VARCHAR(100) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_bonus_donation (donation_id), KEY idx_bonus_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS webhook_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, payment_id VARCHAR(190) NULL, status VARCHAR(50) NULL,
            data LONGTEXT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_webhook_payment (payment_id), KEY idx_webhook_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS launcher_versions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, version VARCHAR(50) NOT NULL, title VARCHAR(150) NULL, type VARCHAR(30) NOT NULL DEFAULT 'release',
            changelog TEXT NULL, release_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, is_current TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id), UNIQUE KEY uq_launcher_version (version), KEY idx_launcher_release (release_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS launcher_auth_tokens (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL,
            access_token_hash CHAR(64) NOT NULL, refresh_token_hash CHAR(64) NOT NULL,
            device_id VARCHAR(100) NOT NULL, device_name VARCHAR(100) NOT NULL, platform VARCHAR(30) NOT NULL,
            app_version VARCHAR(50) NULL, ip_address VARCHAR(45) NULL, user_agent VARCHAR(500) NULL,
            access_expires_at DATETIME NOT NULL, refresh_expires_at DATETIME NOT NULL,
            last_used_at DATETIME NULL, revoked_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_launcher_access (access_token_hash), UNIQUE KEY uq_launcher_refresh (refresh_token_hash),
            KEY idx_launcher_tokens_user (user_id), KEY idx_launcher_tokens_device (user_id,device_id),
            KEY idx_launcher_tokens_expiry (refresh_expires_at,revoked_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS launcher_app_releases (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, version VARCHAR(50) NOT NULL, channel VARCHAR(20) NOT NULL DEFAULT 'stable',
            platform VARCHAR(30) NOT NULL, title VARCHAR(150) NULL, changelog TEXT NULL, download_url VARCHAR(1000) NOT NULL,
            sha256 CHAR(64) NOT NULL, file_size BIGINT UNSIGNED NOT NULL DEFAULT 0, signature TEXT NULL,
            minimum_supported_version VARCHAR(50) NULL, is_mandatory TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 0, published_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_launcher_app_release (version,channel,platform),
            KEY idx_launcher_app_current (platform,channel,is_published,published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS modpack_releases (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, server_id INT UNSIGNED NOT NULL,
            release_version VARCHAR(50) NOT NULL, channel VARCHAR(20) NOT NULL DEFAULT 'stable', status VARCHAR(20) NOT NULL DEFAULT 'draft',
            minecraft_version VARCHAR(50) NULL, loader VARCHAR(50) NULL, loader_version VARCHAR(50) NULL, java_major TINYINT UNSIGNED NOT NULL DEFAULT 21,
            ram_min TINYINT UNSIGNED NOT NULL DEFAULT 4, ram_recommended TINYINT UNSIGNED NOT NULL DEFAULT 8,
            manifest_path VARCHAR(500) NOT NULL, manifest_sha256 CHAR(64) NOT NULL, total_files INT UNSIGNED NOT NULL DEFAULT 0,
            total_size BIGINT UNSIGNED NOT NULL DEFAULT 0, changelog TEXT NULL, is_mandatory TINYINT(1) NOT NULL DEFAULT 0,
            published_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_modpack_release (server_id,release_version,channel),
            KEY idx_modpack_published (server_id,channel,status,published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS launcher_crash_reports (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, device_id VARCHAR(100) NULL,
            app_version VARCHAR(50) NULL, server_slug VARCHAR(100) NULL, report_type VARCHAR(40) NOT NULL DEFAULT 'crash',
            title VARCHAR(180) NOT NULL, message TEXT NULL, log_text MEDIUMTEXT NULL, metadata LONGTEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, resolved_at DATETIME NULL,
            PRIMARY KEY (id), KEY idx_launcher_crash_user (user_id), KEY idx_launcher_crash_created (created_at),
            KEY idx_launcher_crash_resolved (resolved_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS launcher_game_sessions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL, server_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL, device_id VARCHAR(100) NOT NULL, username VARCHAR(32) NOT NULL,
            connection_uuid VARCHAR(36) NULL, validation_count INT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL, used_at DATETIME NULL, last_validated_at DATETIME NULL, revoked_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_launcher_game_token (token_hash),
            KEY idx_launcher_game_user (user_id,created_at),
            KEY idx_launcher_game_expiry (expires_at,used_at), KEY idx_launcher_game_active (server_id,expires_at,revoked_at), KEY idx_launcher_game_device (user_id,server_id,device_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS launcher_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, device_id VARCHAR(100) NULL,
            app_version VARCHAR(50) NULL, platform VARCHAR(30) NULL, event_type VARCHAR(50) NOT NULL,
            server_slug VARCHAR(100) NULL, release_version VARCHAR(50) NULL, message VARCHAR(1000) NULL,
            metadata LONGTEXT NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_launcher_events_user (user_id,created_at),
            KEY idx_launcher_events_type (event_type,created_at), KEY idx_launcher_events_server (server_slug,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS download_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, platform VARCHAR(30) NOT NULL,
            version VARCHAR(50) NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_download_user (user_id), KEY idx_download_platform (platform), KEY idx_download_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS skin_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL, skin_url VARCHAR(500) NOT NULL,
            width SMALLINT UNSIGNED NULL, height SMALLINT UNSIGNED NULL, uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_skin_history_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS support_tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, email VARCHAR(190) NOT NULL,
            subject VARCHAR(150) NOT NULL, category VARCHAR(40) NOT NULL DEFAULT 'other', message TEXT NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'open', priority VARCHAR(20) NOT NULL DEFAULT 'normal',
            admin_reply TEXT NULL, guest_name VARCHAR(80) NULL, guest_token_hash CHAR(64) NULL, assigned_to INT UNSIGNED NULL,
            source VARCHAR(20) NOT NULL DEFAULT 'page', last_message_at DATETIME NULL, unread_user INT UNSIGNED NOT NULL DEFAULT 0, unread_agent INT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, closed_at DATETIME NULL,
            PRIMARY KEY (id), KEY idx_support_user (user_id), KEY idx_support_status (status), KEY idx_support_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS support_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, ticket_id BIGINT UNSIGNED NOT NULL, sender_type VARCHAR(20) NOT NULL,
            sender_id INT UNSIGNED NULL, message TEXT NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_support_messages_ticket (ticket_id,id), KEY idx_support_messages_sender (sender_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS notifications (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, type VARCHAR(40) NOT NULL DEFAULT 'system',
            title VARCHAR(180) NOT NULL, message TEXT NOT NULL, url VARCHAR(500) NULL, icon VARCHAR(60) NULL,
            priority VARCHAR(20) NOT NULL DEFAULT 'normal', created_by INT UNSIGNED NULL, dedupe_key VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, expires_at DATETIME NULL, read_at DATETIME NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_notifications_dedupe (dedupe_key), KEY idx_notifications_user_read (user_id,read_at,id),
            KEY idx_notifications_global (user_id,created_at), KEY idx_notifications_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS notification_reads (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, notification_id BIGINT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
            read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
            UNIQUE KEY uq_notification_reads (notification_id,user_id), KEY idx_notification_reads_user (user_id,read_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS server_monitor_samples (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, server_id INT UNSIGNED NOT NULL, players INT UNSIGNED NOT NULL DEFAULT 0,
            max_players INT UNSIGNED NOT NULL DEFAULT 0, tps DECIMAL(5,2) NULL, mspt DECIMAL(8,2) NULL, latency_ms INT UNSIGNED NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'offline', recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_monitor_server_time (server_id,recorded_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS bridge_commands (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, server_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NULL,
            player_name VARCHAR(32) NULL, player_uuid VARCHAR(36) NULL, command_type VARCHAR(50) NOT NULL, payload LONGTEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending', idempotency_key VARCHAR(190) NOT NULL, priority TINYINT UNSIGNED NOT NULL DEFAULT 5,
            available_at DATETIME NOT NULL, claimed_at DATETIME NULL, completed_at DATETIME NULL, claimed_by VARCHAR(100) NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, result LONGTEXT NULL, error_message VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_bridge_command_idempotency (idempotency_key),
            KEY idx_bridge_commands_queue (server_id,status,available_at,priority,id), KEY idx_bridge_commands_user (user_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS bridge_player_stats (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, server_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NULL,
            player_uuid VARCHAR(36) NOT NULL, player_name VARCHAR(32) NOT NULL, online TINYINT(1) NOT NULL DEFAULT 0,
            first_seen_at DATETIME NULL, last_seen_at DATETIME NULL, playtime_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0,
            kills INT UNSIGNED NOT NULL DEFAULT 0, deaths INT UNSIGNED NOT NULL DEFAULT 0, advancements INT UNSIGNED NOT NULL DEFAULT 0,
            last_dimension VARCHAR(100) NULL, data_json LONGTEXT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_bridge_player_server_uuid (server_id,player_uuid),
            KEY idx_bridge_player_user (user_id,server_id), KEY idx_bridge_player_name (player_name,server_id), KEY idx_bridge_player_online (server_id,online)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS bridge_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, server_id INT UNSIGNED NOT NULL, event_type VARCHAR(64) NOT NULL,
            player_uuid VARCHAR(36) NULL, player_name VARCHAR(32) NULL, payload LONGTEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id),
            KEY idx_bridge_events_server_time (server_id,created_at), KEY idx_bridge_events_type (event_type,created_at),
            KEY idx_bridge_events_player (player_name,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS rate_limits (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, scope VARCHAR(64) NOT NULL, subject_hash CHAR(64) NOT NULL,
            attempts INT UNSIGNED NOT NULL DEFAULT 0, window_started_at DATETIME NOT NULL, blocked_until DATETIME NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_rate_limits_scope_subject (scope,subject_hash),
            KEY idx_rate_limits_blocked (blocked_until), KEY idx_rate_limits_updated (updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS schema_migrations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, version VARCHAR(50) NOT NULL, description VARCHAR(255) NULL,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_schema_migrations_version (version)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS forum_account_links (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL, forum_member_id BIGINT UNSIGNED NOT NULL,
            forum_name VARCHAR(190) NULL, forum_email VARCHAR(190) NULL, access_token_ciphertext MEDIUMTEXT NOT NULL,
            refresh_token_ciphertext MEDIUMTEXT NULL, scopes VARCHAR(500) NULL, token_expires_at DATETIME NULL,
            last_synced_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_forum_link_user (user_id), UNIQUE KEY uq_forum_link_member (forum_member_id),
            KEY idx_forum_link_sync (last_synced_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS forum_sync_queue (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NULL, job_type VARCHAR(64) NOT NULL,
            payload LONGTEXT NULL, status VARCHAR(20) NOT NULL DEFAULT 'pending', attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            available_at DATETIME NOT NULL, processed_at DATETIME NULL, error_message VARCHAR(500) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_forum_sync_queue (status,available_at,id), KEY idx_forum_sync_user (user_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS forum_webhook_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, event_type VARCHAR(100) NOT NULL, external_id VARCHAR(190) NULL,
            payload LONGTEXT NOT NULL, dedupe_hash CHAR(64) NULL, status VARCHAR(20) NOT NULL DEFAULT 'received', error_message VARCHAR(500) NULL,
            received_at DATETIME NOT NULL, processed_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_forum_webhook_dedupe (dedupe_hash), KEY idx_forum_webhook_status (status,received_at), KEY idx_forum_webhook_external (external_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS player_punishments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            player_name VARCHAR(32) NOT NULL,
            player_uuid VARCHAR(36) NULL,
            user_id INT UNSIGNED NULL,
            server_slug VARCHAR(100) NULL,
            type VARCHAR(20) NOT NULL DEFAULT 'ban',
            reason VARCHAR(500) NOT NULL,
            staff_name VARCHAR(64) NULL,
            evidence_url VARCHAR(500) NULL,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NULL,
            revoked_at DATETIME NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_punishments_player (player_name,created_at),
            KEY idx_punishments_active (revoked_at,ends_at),
            KEY idx_punishments_type (type,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS promo_codes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(40) NOT NULL,
            percent_off TINYINT UNSIGNED NOT NULL DEFAULT 0,
            fixed_off DECIMAL(10,2) NOT NULL DEFAULT 0,
            min_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            max_uses INT UNSIGNED NULL,
            used_count INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            valid_from DATETIME NULL,
            valid_until DATETIME NULL,
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_promo_code (code),
            KEY idx_promo_active (is_active,valid_until)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS promo_redemptions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            promo_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            donation_id INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_promo_user (promo_id,user_id),
            KEY idx_promo_redemptions_user (user_id,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

function deepworld_required_columns(): array
{
    return [
        'users' => [
            'role' => "VARCHAR(20) NOT NULL DEFAULT 'user'",
            'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'status' => "VARCHAR(20) NOT NULL DEFAULT 'active'",
            'bio' => 'TEXT NULL',
            'avatar' => 'VARCHAR(500) NULL',
            'skin' => 'VARCHAR(500) NULL',
            'balance' => 'INT NOT NULL DEFAULT 0',
            'sponsor_badge' => 'VARCHAR(32) NULL',
            'sponsor_tier' => 'VARCHAR(50) NULL',
            'sponsor_until' => 'DATETIME NULL',
            'priority_support' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'telegram_chat_id' => 'VARCHAR(64) NULL',
            'telegram_code' => 'VARCHAR(128) NULL',
            'telegram_code_expires' => 'DATETIME NULL',
            'verification_token' => 'VARCHAR(128) NULL',
            'reset_token' => 'VARCHAR(128) NULL',
            'reset_token_expires' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            'last_login' => 'DATETIME NULL',
        ],
        'user_sessions' => [
            'launcher_token' => 'VARCHAR(128) NULL',
            'ip_address' => 'VARCHAR(45) NULL',
            'user_agent' => 'VARCHAR(500) NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'last_activity' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'expires_at' => 'DATETIME NOT NULL',
        ],
        'login_history' => [
            'failure_reason' => 'VARCHAR(100) NULL',
            'login_time' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'user_activity' => [
            'description' => 'VARCHAR(500) NULL',
            'ip_address' => 'VARCHAR(45) NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'servers' => [
            'slug' => 'VARCHAR(100) NULL',
            'description' => 'TEXT NULL',
            'port' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 25565',
            'status' => "VARCHAR(24) NOT NULL DEFAULT 'development'",
            'player_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'max_players' => 'INT UNSIGNED NOT NULL DEFAULT 100',
            'version' => 'VARCHAR(50) NULL',
            'tagline' => 'VARCHAR(190) NULL',
            'full_description' => 'MEDIUMTEXT NULL',
            'loader' => 'VARCHAR(50) NULL',
            'loader_version' => 'VARCHAR(50) NULL',
            'modpack_version' => 'VARCHAR(50) NULL',
            'category' => 'VARCHAR(60) NULL',
            'mod_count' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
            'ram_min' => 'TINYINT UNSIGNED NOT NULL DEFAULT 6',
            'ram_recommended' => 'TINYINT UNSIGNED NOT NULL DEFAULT 8',
            'difficulty' => 'VARCHAR(40) NULL',
            'pvp_mode' => 'VARCHAR(40) NULL',
            'map_size' => 'VARCHAR(80) NULL',
            'wipe_date' => 'DATE NULL',
            'launcher_required' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'features' => 'TEXT NULL',
            'key_mods' => 'MEDIUMTEXT NULL',
            'progression_steps' => 'MEDIUMTEXT NULL',
            'image_url' => 'VARCHAR(500) NULL',
            'icon' => 'VARCHAR(60) NULL',
            'sort_order' => 'INT NOT NULL DEFAULT 0',
            'monitor_enabled' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'monitor_token' => 'VARCHAR(128) NULL',
            'bridge_enabled' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'bridge_token' => 'VARCHAR(128) NULL',
            'bridge_last_seen_at' => 'DATETIME NULL',
            'bridge_version' => 'VARCHAR(50) NULL',
            'bridge_instance_id' => 'VARCHAR(100) NULL',
            'bridge_capabilities' => 'TEXT NULL',
            'monitor_status' => "VARCHAR(24) NOT NULL DEFAULT 'offline'",
            'monitor_message' => 'VARCHAR(500) NULL',
            'last_heartbeat_at' => 'DATETIME NULL',
            'tps' => 'DECIMAL(5,2) NULL',
            'mspt' => 'DECIMAL(8,2) NULL',
            'latency_ms' => 'INT UNSIGNED NULL',
            'memory_used_mb' => 'INT UNSIGNED NULL',
            'memory_max_mb' => 'INT UNSIGNED NULL',
            'uptime_seconds' => 'BIGINT UNSIGNED NULL',
            'loaded_chunks' => 'INT UNSIGNED NULL',
            'motd' => 'VARCHAR(500) NULL',
            'player_list' => 'TEXT NULL',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'news' => [
            'author_id' => 'INT UNSIGNED NULL',
            'image_url' => 'VARCHAR(500) NULL',
            'views' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'published_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'is_published' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'launcher_versions' => [
            'title' => 'VARCHAR(150) NULL',
            'type' => "VARCHAR(30) NOT NULL DEFAULT 'release'",
            'changelog' => 'TEXT NULL',
            'release_date' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'is_current' => 'TINYINT(1) NOT NULL DEFAULT 0',
        ],
        'launcher_auth_tokens' => [
            'user_id' => 'INT UNSIGNED NOT NULL',
            'access_token_hash' => 'CHAR(64) NOT NULL',
            'refresh_token_hash' => 'CHAR(64) NOT NULL',
            'device_id' => 'VARCHAR(100) NOT NULL',
            'device_name' => 'VARCHAR(100) NOT NULL',
            'platform' => 'VARCHAR(30) NOT NULL',
            'app_version' => 'VARCHAR(50) NULL',
            'ip_address' => 'VARCHAR(45) NULL',
            'user_agent' => 'VARCHAR(500) NULL',
            'access_expires_at' => 'DATETIME NOT NULL',
            'refresh_expires_at' => 'DATETIME NOT NULL',
            'last_used_at' => 'DATETIME NULL',
            'revoked_at' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'launcher_app_releases' => [
            'version' => 'VARCHAR(50) NOT NULL',
            'channel' => "VARCHAR(20) NOT NULL DEFAULT 'stable'",
            'platform' => 'VARCHAR(30) NOT NULL',
            'title' => 'VARCHAR(150) NULL',
            'changelog' => 'TEXT NULL',
            'download_url' => 'VARCHAR(1000) NOT NULL',
            'sha256' => 'CHAR(64) NOT NULL',
            'file_size' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'signature' => 'TEXT NULL',
            'minimum_supported_version' => 'VARCHAR(50) NULL',
            'is_mandatory' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'is_published' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'published_at' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'modpack_releases' => [
            'server_id' => 'INT UNSIGNED NOT NULL',
            'release_version' => 'VARCHAR(50) NOT NULL',
            'channel' => "VARCHAR(20) NOT NULL DEFAULT 'stable'",
            'status' => "VARCHAR(20) NOT NULL DEFAULT 'draft'",
            'minecraft_version' => 'VARCHAR(50) NULL',
            'loader' => 'VARCHAR(50) NULL',
            'loader_version' => 'VARCHAR(50) NULL',
            'java_major' => 'TINYINT UNSIGNED NOT NULL DEFAULT 21',
            'ram_min' => 'TINYINT UNSIGNED NOT NULL DEFAULT 4',
            'ram_recommended' => 'TINYINT UNSIGNED NOT NULL DEFAULT 8',
            'manifest_path' => 'VARCHAR(500) NOT NULL',
            'manifest_sha256' => 'CHAR(64) NOT NULL',
            'total_files' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'total_size' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'changelog' => 'TEXT NULL',
            'is_mandatory' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'published_at' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'launcher_crash_reports' => [
            'user_id' => 'INT UNSIGNED NULL',
            'device_id' => 'VARCHAR(100) NULL',
            'app_version' => 'VARCHAR(50) NULL',
            'server_slug' => 'VARCHAR(100) NULL',
            'report_type' => "VARCHAR(40) NOT NULL DEFAULT 'crash'",
            'title' => 'VARCHAR(180) NOT NULL',
            'message' => 'TEXT NULL',
            'log_text' => 'MEDIUMTEXT NULL',
            'metadata' => 'LONGTEXT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'resolved_at' => 'DATETIME NULL',
        ],
        'launcher_game_sessions' => [
            'user_id' => 'INT UNSIGNED NOT NULL',
            'server_id' => 'INT UNSIGNED NOT NULL',
            'token_hash' => 'CHAR(64) NOT NULL',
            'device_id' => 'VARCHAR(100) NOT NULL',
            'username' => 'VARCHAR(32) NOT NULL',
            'connection_uuid' => 'VARCHAR(36) NULL',
            'validation_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'expires_at' => 'DATETIME NOT NULL',
            'used_at' => 'DATETIME NULL',
            'last_validated_at' => 'DATETIME NULL',
            'revoked_at' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'launcher_events' => [
            'user_id' => 'INT UNSIGNED NULL',
            'device_id' => 'VARCHAR(100) NULL',
            'app_version' => 'VARCHAR(50) NULL',
            'platform' => 'VARCHAR(30) NULL',
            'event_type' => 'VARCHAR(50) NOT NULL',
            'server_slug' => 'VARCHAR(100) NULL',
            'release_version' => 'VARCHAR(50) NULL',
            'message' => 'VARCHAR(1000) NULL',
            'metadata' => 'LONGTEXT NULL',
            'ip_address' => 'VARCHAR(45) NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'donations' => [
            'tier' => "VARCHAR(50) NOT NULL DEFAULT 'custom'",
            'server_slug' => 'VARCHAR(100) NULL',
            'promo_code' => 'VARCHAR(40) NULL',
            'payment_method' => 'VARCHAR(50) NULL',
            'transaction_id' => 'VARCHAR(190) NULL',
            'status' => "VARCHAR(30) NOT NULL DEFAULT 'pending'",
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'completed_at' => 'DATETIME NULL',
        ],
        'support_tickets' => [
            'user_id' => 'INT UNSIGNED NULL',
            'email' => 'VARCHAR(190) NOT NULL',
            'subject' => 'VARCHAR(150) NOT NULL',
            'category' => "VARCHAR(40) NOT NULL DEFAULT 'other'",
            'message' => 'TEXT NOT NULL',
            'status' => "VARCHAR(30) NOT NULL DEFAULT 'open'",
            'priority' => "VARCHAR(20) NOT NULL DEFAULT 'normal'",
            'admin_reply' => 'TEXT NULL',
            'guest_name' => 'VARCHAR(80) NULL',
            'guest_token_hash' => 'CHAR(64) NULL',
            'assigned_to' => 'INT UNSIGNED NULL',
            'source' => "VARCHAR(20) NOT NULL DEFAULT 'page'",
            'last_message_at' => 'DATETIME NULL',
            'unread_user' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'unread_agent' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            'closed_at' => 'DATETIME NULL',
        ],
        'support_messages' => [
            'ticket_id' => 'BIGINT UNSIGNED NOT NULL',
            'sender_type' => 'VARCHAR(20) NOT NULL',
            'sender_id' => 'INT UNSIGNED NULL',
            'message' => 'TEXT NOT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'notifications' => [
            'user_id' => 'INT UNSIGNED NULL',
            'type' => "VARCHAR(40) NOT NULL DEFAULT 'system'",
            'title' => 'VARCHAR(180) NOT NULL',
            'message' => 'TEXT NOT NULL',
            'url' => 'VARCHAR(500) NULL',
            'icon' => 'VARCHAR(60) NULL',
            'priority' => "VARCHAR(20) NOT NULL DEFAULT 'normal'",
            'created_by' => 'INT UNSIGNED NULL',
            'dedupe_key' => 'VARCHAR(190) NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'expires_at' => 'DATETIME NULL',
            'read_at' => 'DATETIME NULL',
        ],
        'notification_reads' => [
            'notification_id' => 'BIGINT UNSIGNED NOT NULL',
            'user_id' => 'INT UNSIGNED NOT NULL',
            'read_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'server_monitor_samples' => [
            'server_id' => 'INT UNSIGNED NOT NULL',
            'players' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'max_players' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'tps' => 'DECIMAL(5,2) NULL',
            'mspt' => 'DECIMAL(8,2) NULL',
            'latency_ms' => 'INT UNSIGNED NULL',
            'status' => "VARCHAR(24) NOT NULL DEFAULT 'offline'",
            'recorded_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'bridge_commands' => [
            'server_id' => 'INT UNSIGNED NOT NULL',
            'user_id' => 'INT UNSIGNED NULL',
            'player_name' => 'VARCHAR(32) NULL',
            'player_uuid' => 'VARCHAR(36) NULL',
            'command_type' => 'VARCHAR(50) NOT NULL',
            'payload' => 'LONGTEXT NULL',
            'status' => "VARCHAR(20) NOT NULL DEFAULT 'pending'",
            'idempotency_key' => 'VARCHAR(190) NOT NULL',
            'priority' => 'TINYINT UNSIGNED NOT NULL DEFAULT 5',
            'available_at' => 'DATETIME NOT NULL',
            'claimed_at' => 'DATETIME NULL',
            'completed_at' => 'DATETIME NULL',
            'claimed_by' => 'VARCHAR(100) NULL',
            'attempts' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
            'result' => 'LONGTEXT NULL',
            'error_message' => 'VARCHAR(500) NULL',
            'created_by' => 'INT UNSIGNED NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'bridge_player_stats' => [
            'server_id' => 'INT UNSIGNED NOT NULL',
            'user_id' => 'INT UNSIGNED NULL',
            'player_uuid' => 'VARCHAR(36) NOT NULL',
            'player_name' => 'VARCHAR(32) NOT NULL',
            'online' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'first_seen_at' => 'DATETIME NULL',
            'last_seen_at' => 'DATETIME NULL',
            'playtime_seconds' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'kills' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'deaths' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'advancements' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'last_dimension' => 'VARCHAR(100) NULL',
            'data_json' => 'LONGTEXT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'bridge_events' => [
            'server_id' => 'INT UNSIGNED NOT NULL',
            'event_type' => 'VARCHAR(64) NOT NULL',
            'player_uuid' => 'VARCHAR(36) NULL',
            'player_name' => 'VARCHAR(32) NULL',
            'payload' => 'LONGTEXT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'rate_limits' => [
            'scope' => 'VARCHAR(64) NOT NULL',
            'subject_hash' => 'CHAR(64) NOT NULL',
            'attempts' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'window_started_at' => 'DATETIME NOT NULL',
            'blocked_until' => 'DATETIME NULL',
            'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'schema_migrations' => [
            'version' => 'VARCHAR(50) NOT NULL',
            'description' => 'VARCHAR(255) NULL',
            'applied_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'forum_account_links' => [
            'user_id' => 'INT UNSIGNED NOT NULL',
            'forum_member_id' => 'BIGINT UNSIGNED NOT NULL',
            'forum_name' => 'VARCHAR(190) NULL',
            'forum_email' => 'VARCHAR(190) NULL',
            'access_token_ciphertext' => 'MEDIUMTEXT NOT NULL',
            'refresh_token_ciphertext' => 'MEDIUMTEXT NULL',
            'scopes' => 'VARCHAR(500) NULL',
            'token_expires_at' => 'DATETIME NULL',
            'last_synced_at' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'forum_sync_queue' => [
            'user_id' => 'INT UNSIGNED NULL',
            'job_type' => 'VARCHAR(64) NOT NULL',
            'payload' => 'LONGTEXT NULL',
            'status' => "VARCHAR(20) NOT NULL DEFAULT 'pending'",
            'attempts' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
            'available_at' => 'DATETIME NOT NULL',
            'processed_at' => 'DATETIME NULL',
            'error_message' => 'VARCHAR(500) NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ],
        'forum_webhook_events' => [
            'event_type' => 'VARCHAR(100) NOT NULL',
            'external_id' => 'VARCHAR(190) NULL',
            'payload' => 'LONGTEXT NOT NULL',
            'dedupe_hash' => 'CHAR(64) NULL',
            'status' => "VARCHAR(20) NOT NULL DEFAULT 'received'",
            'error_message' => 'VARCHAR(500) NULL',
            'received_at' => 'DATETIME NOT NULL',
            'processed_at' => 'DATETIME NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'player_punishments' => [
            'player_name' => 'VARCHAR(32) NOT NULL',
            'player_uuid' => 'VARCHAR(36) NULL',
            'user_id' => 'INT UNSIGNED NULL',
            'server_slug' => 'VARCHAR(100) NULL',
            'type' => "VARCHAR(20) NOT NULL DEFAULT 'ban'",
            'reason' => 'VARCHAR(500) NOT NULL',
            'staff_name' => 'VARCHAR(64) NULL',
            'evidence_url' => 'VARCHAR(500) NULL',
            'starts_at' => 'DATETIME NOT NULL',
            'ends_at' => 'DATETIME NULL',
            'revoked_at' => 'DATETIME NULL',
            'created_by' => 'INT UNSIGNED NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'promo_codes' => [
            'code' => 'VARCHAR(40) NOT NULL',
            'percent_off' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
            'fixed_off' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'min_amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'max_uses' => 'INT UNSIGNED NULL',
            'used_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'valid_from' => 'DATETIME NULL',
            'valid_until' => 'DATETIME NULL',
            'note' => 'VARCHAR(255) NULL',
            'created_by' => 'INT UNSIGNED NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
        'promo_redemptions' => [
            'promo_id' => 'INT UNSIGNED NOT NULL',
            'user_id' => 'INT UNSIGNED NOT NULL',
            'donation_id' => 'INT UNSIGNED NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ],
    ];
}

/**
 * Ensures a safe, predefined subset of columns exists in a project table.
 * Only definitions from deepworld_required_columns() are allowed.
 *
 * @param string[] $columns
 * @return array{added:string[],missing:string[]}
 */
function deepworld_ensure_required_columns(string $table, array $columns): array
{
    $schema = deepworld_required_columns();
    if (!isset($schema[$table])) {
        throw new InvalidArgumentException('Unknown database table: ' . $table);
    }
    if (!db_table_exists($table, true)) {
        throw new RuntimeException('Database table does not exist: ' . $table);
    }

    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
    $added = [];
    $missing = [];

    foreach ($columns as $column) {
        $column = (string) $column;
        if (!isset($schema[$table][$column])) {
            continue;
        }
        if (db_column_exists($table, $column, true)) {
            continue;
        }

        $safeColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $column) ?? '';
        if ($safeColumn === '') {
            continue;
        }

        $definition = $schema[$table][$column];
        db()->exec("ALTER TABLE `{$safeTable}` ADD COLUMN `{$safeColumn}` {$definition}");

        if (db_column_exists($table, $column, true)) {
            $added[] = $column;
        } else {
            $missing[] = $column;
        }
    }

    foreach ($columns as $column) {
        $column = (string) $column;
        if (isset($schema[$table][$column]) && !db_column_exists($table, $column, true) && !in_array($column, $missing, true)) {
            $missing[] = $column;
        }
    }

    return ['added' => $added, 'missing' => $missing];
}

/** @return array{added:string[],missing:string[]} */
function deepworld_ensure_telegram_columns(): array
{
    return deepworld_ensure_required_columns('users', [
        'telegram_chat_id',
        'telegram_code',
        'telegram_code_expires',
    ]);
}

function deepworld_migrate_database(): array
{
    $result = [
        'tables_created' => 0,
        'columns_added' => 0,
        'messages' => [],
        'ready' => false,
        'database' => db_current_database(),
    ];

    foreach (deepworld_table_statements() as $sql) {
        $table = '';
        if (preg_match('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $matches)) {
            $table = $matches[1];
        }

        $existedBefore = $table !== '' && db_table_exists($table, true);
        db()->exec($sql);
        db_schema_cache_clear();

        if ($table !== '' && !db_table_exists($table, true)) {
            throw new RuntimeException('После CREATE TABLE таблица не обнаружена: ' . $table);
        }

        if ($table !== '' && !$existedBefore) {
            $result['tables_created']++;
            $result['messages'][] = "Создана таблица {$table}";
        }
    }

    foreach (deepworld_required_columns() as $table => $columns) {
        if (!db_table_exists($table, true)) {
            continue;
        }

        foreach ($columns as $column => $definition) {
            if (db_column_exists($table, $column, true)) {
                continue;
            }

            $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
            $safeColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $column) ?? '';
            if ($safeTable === '' || $safeColumn === '') {
                continue;
            }

            db()->exec("ALTER TABLE `{$safeTable}` ADD COLUMN `{$safeColumn}` {$definition}");
            db_schema_cache_clear();

            if (!db_column_exists($table, $column, true)) {
                throw new RuntimeException("После ALTER TABLE поле не обнаружено: {$table}.{$column}");
            }

            $result['columns_added']++;
            $result['messages'][] = "Добавлено поле {$table}.{$column}";
        }
    }

    // Индексы, которые появились после первоначальной установки проекта.
    if (db_table_exists('forum_webhook_events', true)
        && db_column_exists('forum_webhook_events', 'dedupe_hash', true)
        && !db_index_exists('forum_webhook_events', 'uq_forum_webhook_dedupe', true)) {
        db()->exec('ALTER TABLE forum_webhook_events ADD UNIQUE KEY uq_forum_webhook_dedupe (dedupe_hash)');
        db_schema_cache_clear();
        $result['messages'][] = 'Добавлен индекс forum_webhook_events.uq_forum_webhook_dedupe';
    }

    if (db_table_exists('launcher_game_sessions', true)
        && db_column_exists('launcher_game_sessions', 'revoked_at', true)
        && !db_index_exists('launcher_game_sessions', 'idx_launcher_game_active', true)) {
        db()->exec('ALTER TABLE launcher_game_sessions ADD KEY idx_launcher_game_active (server_id,expires_at,revoked_at)');
        db_schema_cache_clear();
        $result['messages'][] = 'Добавлен индекс launcher_game_sessions.idx_launcher_game_active';
    }
    if (db_table_exists('launcher_game_sessions', true)
        && !db_index_exists('launcher_game_sessions', 'idx_launcher_game_device', true)) {
        db()->exec('ALTER TABLE launcher_game_sessions ADD KEY idx_launcher_game_device (user_id,server_id,device_id)');
        db_schema_cache_clear();
        $result['messages'][] = 'Добавлен индекс launcher_game_sessions.idx_launcher_game_device';
    }

    if (db_table_exists('launcher_game_sessions', true)
        && db_column_exists('launcher_game_sessions', 'validation_count', true)
        && db_column_exists('launcher_game_sessions', 'revoked_at', true)) {
        $legacySessions = db()->exec(
            'UPDATE launcher_game_sessions
             SET revoked_at=COALESCE(revoked_at,NOW())
             WHERE used_at IS NOT NULL AND validation_count=0 AND revoked_at IS NULL'
        );
        if ($legacySessions > 0) {
            $result['messages'][] = 'Отозваны старые одноразовые игровые сессии: ' . $legacySessions;
        }
    }

    // Перенос старых обращений в полноценную историю сообщений.
    if (db_table_exists('support_tickets', true) && db_table_exists('support_messages', true)) {
        $legacy = db()->query("SELECT t.* FROM support_tickets t WHERE NOT EXISTS (SELECT 1 FROM support_messages m WHERE m.ticket_id=t.id)")->fetchAll(PDO::FETCH_ASSOC);
        $messageStmt = db()->prepare('INSERT INTO support_messages(ticket_id,sender_type,sender_id,message,created_at) VALUES(?,?,?,?,?)');
        foreach ($legacy as $ticket) {
            if (trim((string)($ticket['message'] ?? '')) !== '') {
                $messageStmt->execute([(int)$ticket['id'], !empty($ticket['user_id']) ? 'user' : 'guest', $ticket['user_id'] ?: null, (string)$ticket['message'], (string)($ticket['created_at'] ?? date('Y-m-d H:i:s'))]);
            }
            if (trim((string)($ticket['admin_reply'] ?? '')) !== '') {
                $messageStmt->execute([(int)$ticket['id'], 'agent', null, (string)$ticket['admin_reply'], (string)($ticket['updated_at'] ?? date('Y-m-d H:i:s'))]);
            }
            db()->prepare('UPDATE support_tickets SET last_message_at=COALESCE(updated_at,created_at) WHERE id=?')->execute([(int)$ticket['id']]);
        }
        if ($legacy) $result['messages'][] = 'Старые обращения перенесены в формат диалогов.';
    }

    if (db_table_exists('servers', true)) {
        $tokenStmt = db()->prepare('UPDATE servers SET monitor_token=? WHERE id=? AND (monitor_token IS NULL OR monitor_token=\'\')');
        $bridgeTokenStmt = db()->prepare('UPDATE servers SET bridge_token=? WHERE id=? AND (bridge_token IS NULL OR bridge_token=\'\')');
        $serverIds = db()->query('SELECT id FROM servers')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($serverIds as $serverId) {
            $tokenStmt->execute([bin2hex(random_bytes(24)), (int)$serverId]);
            $bridgeTokenStmt->execute([bin2hex(random_bytes(32)), (int)$serverId]);
        }
    }

    if (db_table_exists('servers', true)) {
        $count = (int) db()->query('SELECT COUNT(*) FROM servers')->fetchColumn();
        if ($count === 0) {
            $stmt = db()->prepare('INSERT INTO servers (name, slug, tagline, description, full_description, ip_address, port, status, player_count, max_players, version, loader, loader_version, modpack_version, category, mod_count, ram_min, ram_recommended, difficulty, pvp_mode, map_size, launcher_required, is_featured, features, key_mods, progression_steps, icon, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute(['DeepWorld Industrial', 'industrial', 'Автоматизация, энергетика и масштабные производственные цепочки', 'Технический сервер с квестовой прогрессией и авторским балансом модификаций.', 'Развивайтесь от первых механизмов до крупных автоматизированных производственных комплексов.', '127.0.0.1', 25565, 'development', 0, 80, '1.20.1', 'Forge', '47.4.10', '0.1.0-alpha', 'Технологии', 179, 4, 6, 'Средняя', 'По согласию', '20 000 × 20 000', 1, 1, "Автоматизация
Авторские рецепты
Квестовая прогрессия", "Create
Applied Energistics 2
Mekanism
Modern Industrialization
Sophisticated Storage
FTB Quests", "Освойте базовую переработку ресурсов.
Постройте автоматические линии.
Объедините механизмы разных модов.
Создайте высокоуровневое производство.", 'fa-gears', 10]);
            $stmt->execute(['DeepWorld Arcane', 'arcane', 'Магические школы, древние измерения и запретные знания', 'Магический сервер с ритуалами, артефактами и боссами.', 'Изучайте разные школы магии, исследуйте измерения и создавайте легендарные артефакты.', 'arcane.deepworld.site', 25565, 'development', 0, 70, '1.20.1', 'Forge', '47.x', 'Концепт', 'Магия', 0, 6, 10, 'Средняя', 'Ограничено', '16 000 × 16 000', 1, 1, "Магические школы
Боссы и данжи
Исследование измерений", "Ars Nouveau
Botania
Occultism
Iron’s Spells ’n Spellbooks
The Twilight Forest
FTB Quests", "Выберите первую магическую школу.
Соберите компоненты для ритуалов.
Откройте дополнительные измерения.
Объедините несколько направлений магии.", 'fa-wand-sparkles', 20]);
            $result['messages'][] = 'Добавлены стартовые серверы Industrial и Arcane.';
        } else {
            // На старых установках status мог быть ENUM — расширяем до VARCHAR перед миграцией имён.
            try {
                db()->exec("ALTER TABLE servers MODIFY COLUMN status VARCHAR(24) NOT NULL DEFAULT 'development'");
            } catch (Throwable $exception) {
                error_log('servers.status widen: ' . $exception->getMessage());
            }
            $migrated = deepworld_migrate_legacy_server_rows();
            if ($migrated > 0) {
                $result['messages'][] = 'Старые серверы (Основной мир / Творческий / Мини-игры) приведены к Industrial и Arcane.';
            }
        }
    }

    db_schema_cache_clear();
    if (db_table_exists('schema_migrations', true)) {
        db()->prepare(
            'INSERT INTO schema_migrations(version,description,applied_at) VALUES(?,?,NOW())
             ON DUPLICATE KEY UPDATE description=VALUES(description)'
        )->execute(['1.8.0', 'Launcher game authentication, reconnect sessions и DeepWorld Core 0.3']);
        db()->prepare(
            'INSERT INTO schema_migrations(version,description,applied_at) VALUES(?,?,NOW())
             ON DUPLICATE KEY UPDATE description=VALUES(description)'
        )->execute(['1.8.1', 'Industrial + Arcane instead of survival/creative/minigames']);
        db()->prepare(
            'INSERT INTO schema_migrations(version,description,applied_at) VALUES(?,?,NOW())
             ON DUPLICATE KEY UPDATE description=VALUES(description)'
        )->execute(['1.9.0', 'Leaderboards helpers, punishments lookup, promo codes']);
    }

    $status = deepworld_schema_status(true);
    $result['ready'] = deepworld_schema_is_ready($status);

    if (!$result['ready']) {
        $missing = [];
        foreach ($status as $table => $item) {
            if (!$item['exists']) {
                $missing[] = $table;
                continue;
            }
            foreach ($item['missing_columns'] as $column) {
                $missing[] = $table . '.' . $column;
            }
        }
        throw new RuntimeException('Структура осталась неполной: ' . implode(', ', $missing));
    }

    if (!$result['messages']) {
        $result['messages'][] = 'Изменения не требовались: структура уже актуальна.';
    }

    return $result;
}

function deepworld_schema_is_ready(array $status): bool
{
    foreach ($status as $item) {
        if (empty($item['exists']) || !empty($item['missing_columns'])) {
            return false;
        }
    }
    return true;
}

/**
 * Переименовывает старые vanilla-карточки в Industrial/Arcane и убирает мини-игры.
 * @return int число затронутых строк
 */
function deepworld_migrate_legacy_server_rows(): int
{
    if (!db_table_exists('servers', true)) {
        return 0;
    }

    $changed = 0;
    $pdo = db();

    $updates = [
        [
            'where' => "(slug IN ('survival','industrial') OR name IN ('Основной мир','DeepWorld Survival','DeepWorld Industrial'))",
            'set' => [
                'name' => 'DeepWorld Industrial',
                'slug' => 'industrial',
                'tagline' => 'Автоматизация, энергетика и масштабные производственные цепочки',
                'category' => 'Технологии',
                'version' => '1.20.1',
                'loader' => 'Forge',
                'loader_version' => '47.4.10',
                'icon' => 'fa-gears',
                'ip_address' => '127.0.0.1',
                'is_featured' => 1,
                'sort_order' => 10,
            ],
        ],
        [
            'where' => "(slug IN ('creative','arcana','arcane') OR name IN ('Творческий мир','DeepWorld Arcana','DeepWorld Arcane','DeepWorld Adventure'))",
            'set' => [
                'name' => 'DeepWorld Arcane',
                'slug' => 'arcane',
                'tagline' => 'Магические школы, древние измерения и запретные знания',
                'category' => 'Магия',
                'version' => '1.20.1',
                'loader' => 'Forge',
                'loader_version' => '47.x',
                'icon' => 'fa-wand-sparkles',
                'ip_address' => 'arcane.deepworld.site',
                'is_featured' => 1,
                'sort_order' => 20,
            ],
        ],
    ];

    foreach ($updates as $update) {
        // Если целевой slug уже занят другой строкой — сначала переименуем текущие legacy-строки.
        $rows = $pdo->query('SELECT id, slug, name FROM servers WHERE ' . $update['where'])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $targetSlug = (string) $update['set']['slug'];
            $id = (int) $row['id'];
            $conflict = $pdo->prepare('SELECT id FROM servers WHERE slug=? AND id<>? LIMIT 1');
            $conflict->execute([$targetSlug, $id]);
            $otherId = (int) ($conflict->fetchColumn() ?: 0);
            if ($otherId > 0 && (string) $row['slug'] !== $targetSlug) {
                // Переносим релизы на целевой сервер и удаляем дубликат.
                if (db_table_exists('modpack_releases', true)) {
                    $pdo->prepare('UPDATE modpack_releases SET server_id=? WHERE server_id=?')->execute([$otherId, $id]);
                }
                $pdo->prepare('DELETE FROM servers WHERE id=?')->execute([$id]);
                $changed++;
                continue;
            }
            $sets = [];
            $params = [];
            foreach ($update['set'] as $column => $value) {
                $sets[] = $column . '=?';
                $params[] = $value;
            }
            $params[] = $id;
            $pdo->prepare('UPDATE servers SET ' . implode(',', $sets) . ' WHERE id=?')->execute($params);
            $changed++;
        }
    }

    // Мини-игры / Frontier больше не показываем.
    // На старых БД status мог быть ENUM без значения planned — используем development.
    $retire = $pdo->prepare(
        "UPDATE servers SET status='development', is_featured=0, sort_order=900
         WHERE slug IN ('minigames','frontier','events')
            OR name IN ('Мини-игры','DeepWorld Events','DeepWorld Frontier')"
    );
    $retire->execute();
    $changed += $retire->rowCount();

    // Удаляем retired, если нет привязанных релизов клиента.
    if (db_table_exists('modpack_releases', true)) {
        $orphans = $pdo->query(
            "SELECT s.id FROM servers s
             LEFT JOIN modpack_releases mr ON mr.server_id=s.id
             WHERE (s.slug IN ('minigames','frontier','events') OR s.name IN ('Мини-игры','DeepWorld Events','DeepWorld Frontier'))
               AND mr.id IS NULL"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($orphans as $orphanId) {
            $pdo->prepare('DELETE FROM servers WHERE id=?')->execute([(int) $orphanId]);
            $changed++;
        }
    } else {
        $pdo->exec(
            "DELETE FROM servers
             WHERE slug IN ('minigames','frontier','events')
                OR name IN ('Мини-игры','DeepWorld Events','DeepWorld Frontier')"
        );
    }

    return $changed;
}

function deepworld_schema_status(bool $refresh = false): array
{
    $tables = [];
    foreach (array_keys(deepworld_required_columns()) as $table) {
        $tables[$table] = [
            'exists' => db_table_exists($table, $refresh),
            'missing_columns' => [],
        ];
        if ($tables[$table]['exists']) {
            foreach (deepworld_required_columns()[$table] as $column => $_definition) {
                if (!db_column_exists($table, $column, $refresh)) {
                    $tables[$table]['missing_columns'][] = $column;
                }
            }
        }
    }
    foreach (['bonus_history','webhook_logs','download_logs','skin_history'] as $table) {
        $tables[$table] = ['exists' => db_table_exists($table, $refresh), 'missing_columns' => []];
    }
    return $tables;
}
