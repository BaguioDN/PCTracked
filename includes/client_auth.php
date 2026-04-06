<?php
/**
 * Helpers for student clients logged in via students / highschool_students (not users table).
 */

if (!function_exists('pct_normalize_phone_for_login')) {
    function pct_normalize_phone_for_login($value)
    {
        return preg_replace('/\D+/', '', (string) $value);
    }
}

function pct_require_student_client($redirect_login_relative)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (
        empty($_SESSION['role']) || $_SESSION['role'] !== 'Client'
        || empty($_SESSION['client_student_id']) || empty($_SESSION['client_student_type'])
    ) {
        header('Location: ' . $redirect_login_relative);
        exit();
    }
}
