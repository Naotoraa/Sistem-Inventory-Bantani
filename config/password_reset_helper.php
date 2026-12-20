<?php

/**
 * Memastikan tabel password_resets tersedia di database.
 */
function app_ensure_password_resets_table(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS `password_resets` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT NOT NULL,
        `email` VARCHAR(254) NOT NULL,
        `token_hash` CHAR(64) NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `used_at` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
        KEY `idx_password_resets_user_id` (`user_id`),
        KEY `idx_password_resets_expires` (`expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->query($sql);
}

/**
 * Membentuk URL halaman reset kata sandi berdasarkan host aktif atau BASE_URL.
 */
function app_build_reset_url(string $token): string
{
    $encodedToken = urlencode($token);

    if (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        return "{$scheme}://{$_SERVER['HTTP_HOST']}{$dir}/reset_password.php?token={$encodedToken}";
    }

    if (defined('BASE_URL')) {
        return rtrim(BASE_URL, '/') . "/pages/Menu/reset_password.php?token={$encodedToken}";
    }

    return "reset_password.php?token={$encodedToken}";
}
