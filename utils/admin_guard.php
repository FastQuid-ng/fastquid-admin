<?php
require_once __DIR__ . '/security.php';

// Enforces that an admin is logged in, redirecting to the login page otherwise.
// Returns the current admin's session data for convenience.
function require_admin(): array {
    secure_session_start();

    if (empty($_SESSION['admin_id'])) {
        header('Location: ./');
        exit();
    }

    return [
        'id'    => $_SESSION['admin_id'],
        'name'  => $_SESSION['admin_name'] ?? '',
        'email' => $_SESSION['admin_email'] ?? '',
        'role'  => $_SESSION['admin_role'] ?? 'admin',
    ];
}
