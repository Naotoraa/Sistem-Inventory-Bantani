<?php

function app_current_role(mysqli $conn): string
{
    static $cachedUserId = null;
    static $cachedRole = '';

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return '';
    }

    if ((string) $cachedUserId === (string) $userId) {
        return $cachedRole;
    }

    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($role);
    $cachedRole = $stmt->fetch() ? (string) $role : '';
    $stmt->close();
    $cachedUserId = $userId;

    return $cachedRole;
}

function app_user_can(mysqli $conn, string $module, string $action): bool
{
    $permissionColumns = [
        'view' => 'can_view',
        'create' => 'can_create',
        'update' => 'can_update',
        'delete' => 'can_delete',
        'restore' => 'can_restore',
    ];

    if (!isset($permissionColumns[$action])) {
        return false;
    }

    $role = app_current_role($conn);
    if ($role === 'admin') {
        return true;
    }
    if ($role === '') {
        return false;
    }

    static $permissionCache = [];
    $cacheKey = $role . ':' . $module . ':' . $action;
    if (array_key_exists($cacheKey, $permissionCache)) {
        return $permissionCache[$cacheKey];
    }

    $column = $permissionColumns[$action];
    $stmt = $conn->prepare("SELECT `$column` FROM role_permissions WHERE role = ? AND module = ?");
    $stmt->bind_param("ss", $role, $module);
    $stmt->execute();
    $stmt->bind_result($allowed);
    $permissionCache[$cacheKey] = $stmt->fetch() && (bool) $allowed;
    $stmt->close();

    return $permissionCache[$cacheKey];
}

function app_require_permission(mysqli $conn, string $module, string $action): void
{
    if (!isset($_SESSION['username'])) {
        http_response_code(401);
        exit('Sesi login diperlukan.');
    }

    if (!app_user_can($conn, $module, $action)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk melakukan tindakan ini.');
    }
}

function app_require_admin(mysqli $conn): void
{
    app_require_permission($conn, 'manage_privilege', 'view');
    if (app_current_role($conn) !== 'admin') {
        http_response_code(403);
        exit('Fitur ini hanya dapat diakses administrator.');
    }
}
