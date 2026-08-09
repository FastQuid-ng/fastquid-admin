<?php
require_once __DIR__ . '/../utils/admin_guard.php';
$admin = require_admin();

$csrfToken = csrf_token();

$adminName  = htmlspecialchars($admin['name']);
$adminEmail = htmlspecialchars($admin['email']);
$adminRole  = htmlspecialchars($admin['role']);
$nameParts  = explode(' ', trim($adminName), 2);
$firstName  = $nameParts[0] ?? 'Admin';

$pageTitles = [
    'dashboard'       => 'Dashboard',
    'users'           => 'Users',
    'user-detail'     => 'User Details',
    'loans'           => 'Loan Applications',
    'loan-detail'     => 'Loan Application',
    'loan-types'      => 'Loan Types',
    'repayments'      => 'Repayments',
    'tickets'         => 'Support Tickets',
    'view-ticket'     => 'Support Ticket',
    'payment-proofs'  => 'Payment Proofs',
    'profile'         => 'Profile',
    'security'        => 'Security',
    'email-templates' => 'Email Templates',
];

$title = $pageTitles[$pageTitle] ?? 'FastQuid Admin';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="color-scheme" content="light">

    <title>FastQuid Admin &middot; <?= $title ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
    <meta name="author" content="Webify">

    <link rel="shortcut icon" href="./assets/img/favicon.png">

    <link rel="stylesheet" type="text/css" href="./assets/css/main.css">
    <link rel="stylesheet" type="text/css" href="./assets/css/utility.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://api.fontshare.com/v2/css?f=satoshi@900,700,500,300,401,400&amp;display=swap">
</head>

<body class="bg-body-tertiary">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>