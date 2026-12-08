<?php
require_once "functions.php";
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>VUA QUẠT</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <div class="logo">
        <a href="index.php">VUA QUẠT</a>
    </div>

    <nav>
        <a href="index.php">Trang chủ</a>
        <a href="index.php">Sản phẩm</a>
        <a href="cart.php">
            Giỏ hàng (<?= cart_count() ?>)
        </a>

        <?php if(isset($_SESSION['customer_id'])): ?>

            <a href="my-orders.php">Đơn hàng</a>
            <a href="logout.php">Đăng xuất</a>

        <?php else: ?>

            <a href="login.php">Đăng nhập</a>
            <a href="register.php">Đăng ký</a>

        <?php endif; ?>

        <a href="admin-login.php">Admin</a>
    </nav>
</header>

<div class="container"></div>