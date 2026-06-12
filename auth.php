<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_role(): string
{
    $role = $_SESSION['role'] ?? '';
    return is_string($role) ? trim($role) : '';
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function require_login(): void
{
    if (!current_user_id()) {
        header('Location: /gestion interne/auth/login.php');
        exit;
    }
}

function require_role(array $allowedRoles): void
{
    require_login();

    $role = current_role();
    $allowed = array_map('strtolower', $allowedRoles);

    if (!in_array(strtolower($role), $allowed, true)) {
        header('Location: /gestion interne/auth/access_denied.php');
        exit;
    }
}

function redirect_by_role(string $role): void
{
    $normalized = strtolower($role);

    if ($normalized === 'admin' || $normalized === 'administrateur') {
        header('Location: /gestion interne/admin/dashboard.php');
    } elseif ($normalized === 'rh manager' || $normalized === 'rh') {
        header('Location: /gestion interne/rh/dashboard.php');
    } elseif ($normalized === 'finance manager' || $normalized === 'finance') {
        header('Location: /gestion interne/finance/dashboard.php');
    } else {
        header('Location: /gestion interne/index.php');
    }
    exit;
}
