<?php

function userStatusBadgeClass(string $status): string {
    switch (strtolower($status)) {
        case 'active':
            return 'success';
        case 'suspended':
            return 'danger';
        case 'inactive':
        default:
            return 'secondary';
    }
}

function ticketStatusBadgeClass(string $status): string {
    switch (strtolower($status)) {
        case 'open':
            return 'warning';
        case 'in_progress':
            return 'info';
        case 'resolved':
            return 'success';
        case 'closed':
        default:
            return 'secondary';
    }
}

function repaymentStatusBadgeClass(string $status): string {
    switch (strtolower($status)) {
        case 'paid':
            return 'success';
        case 'partial':
            return 'info';
        case 'overdue':
            return 'danger';
        case 'pending':
        default:
            return 'warning';
    }
}

function proofStatusBadgeClass(string $status): string {
    switch (strtolower($status)) {
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'pending':
        default:
            return 'warning';
    }
}

function formatMoney(?float $amount): string {
    return '₦' . number_format((float)$amount, 2);
}

function formatDate(?string $datetime, string $format = 'M j, Y g:i A'): string {
    if (empty($datetime)) {
        return '—';
    }
    return date($format, strtotime($datetime));
}

// URL to a file uploaded by the user-facing app (fastquid-user), which lives
// in a separate app root and can't be reached via a relative path from here.
function userAppFileUrl(string $relativePath): string {
    $base = rtrim($_ENV['USER_APP_URL'] ?? '', '/');
    return $base . '/' . ltrim($relativePath, '/');
}
