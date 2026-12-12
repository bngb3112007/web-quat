<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function money($price) {
    return number_format($price, 0, ',', '.') . ' VNĐ';
}

function cart_count() {
    return array_sum($_SESSION['cart'] ?? []);
}

function require_admin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin-login.php");
        exit;
    }
}