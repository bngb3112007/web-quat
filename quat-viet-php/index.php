
<?php
require_once "config.php";
require_once "functions.php";

// ==============================
// XỬ LÝ DỮ LIỆU
// ==============================

$keyword = trim($_GET['keyword'] ?? '');
$category = (int)($_GET['category'] ?? 0);

// Lấy danh mục
$stmt = $conn->query("
    SELECT *
    FROM categories
    ORDER BY id DESC
");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy sản phẩm
$sql = "
    SELECT products.*,
           categories.name AS category_name
    FROM products
    LEFT JOIN categories
        ON products.category_id = categories.id
    WHERE 1=1
";

$params = [];

if ($keyword !== '') {
    $sql .= " AND products.name LIKE ?";
    $params[] = "%{$keyword}%";
}

if ($category > 0) {
    $sql .= " AND products.category_id = ?";
    $params[] = $category;
}

$sql .= " ORDER BY products.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Đếm giỏ hàng
$cartTotal = function_exists('cart_count')
    ? cart_count()
    : 0;

// Hàm định dạng giá
if (!function_exists('formatPrice')) {
    function formatPrice($price) {
        return number_format((float)$price, 0, ',', '.') . 'đ';
    }
}

// Hàm lấy hình ảnh
if (!function_exists('productImage')) {
    function productImage($image) {
        if (empty($image)) {
            return 'https://placehold.co/600x450/f1f5fa/64748b?text=VUA+QUAT';
        }

        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        return 'uploads/' . ltrim($image, '/');
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>VUA QUẠT | Thiết bị làm mát hiện đại</title>

<meta name="description" content="VUA QUẠT chuyên cung cấp quạt trần, quạt đứng, quạt treo tường và quạt công nghiệp.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
:root {
    --blue: #087cf0;
    --blue-dark: #0755bd;
    --navy: #071b35;
    --text: #172b45;
    --muted: #7a8ba1;
    --bg: #f5f8fc;
    --border: #e7edf5;
    --white: #fff;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: 'Be Vietnam Pro', sans-serif;
    background: var(--bg);
    color: var(--text);
}

a {
    color: inherit;
    text-decoration: none;
}

button, input {
    font-family: inherit;
}

button {
    cursor: pointer;
}

.container {
    width: min(1200px, 92%);
    margin: auto;
}

/* TOPBAR */

.topbar {
    background: var(--navy);
    color: #c5d5e9;
    padding: 9px 0;
    font-size: 11px;
}

.topbar-inner {
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.topbar strong {
    color: #48adff;
}

/* HEADER */

.header {
    background: white;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 5px 25px #102e5010;
}

.header-main {
    min-height: 83px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

.logo-icon {
    width: 47px;
    height: 47px;
    display: grid;
    place-items: center;
    color: white;
    font-size: 25px;
    border-radius: 13px;
    background: linear-gradient(135deg, #079cff, #0755c7);
    box-shadow: 0 7px 18px #087cf033;
}

.logo-text h2 {
    color: var(--navy);
    font-size: 22px;
    font-weight: 900;
    letter-spacing: -1px;
}

.logo-text h2 span {
    color: var(--blue);
}

.logo-text small {
    display: block;
    color: #8b9aae;
    font-size: 8px;
    letter-spacing: 1.7px;
    font-weight: 800;
}

/* SEARCH */

.search-box {
    flex: 1;
    max-width: 470px;
    height: 46px;
    display: flex;
    border: 1px solid var(--border);
    border-radius: 9px;
    overflow: hidden;
    background: #f8fafd;
}

.search-box input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: none;
    background: transparent;
    padding: 0 15px;
    font-size: 12px;
}

.search-box button {
    width: 53px;
    border: 0;
    color: white;
    background: var(--blue);
    font-size: 20px;
}

.search-box button:hover {
    background: var(--blue-dark);
}

/* HEADER ACTIONS */

.header-actions {
    display: flex;
    align-items: center;
    gap: 20px;
}

.header-action {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 11px;
    font-weight: 800;
}

.action-icon {
    font-size: 22px;
}

.cart-link {
    position: relative;
}

.cart-count {
    position: absolute;
    top: -10px;
    left: 14px;
    width: 18px;
    height: 18px;
    display: grid;
    place-items: center;
    background: #ff563b;
    color: white;
    font-size: 10px;
    border-radius: 50%;
}

/* NAVIGATION */

.nav {
    border-top: 1px solid #f0f3f7;
}

.nav-inner {
    min-height: 47px;
    display: flex;
    align-items: center;
    gap: 32px;
    overflow-x: auto;
    white-space: nowrap;
}

.nav a {
    font-size: 11px;
    font-weight: 800;
    color: #52647c;
    transition: .2s;
}

.nav a:hover,
.nav a.active {
    color: var(--blue);
}

/* HERO */

.hero {
    padding: 30px 0 25px;
}

.hero-banner {
    height: 440px;
    position: relative;
    overflow: hidden;
    border-radius: 17px;
    background: #071b35;
    touch-action: pan-y;
}

.hero-track {
    height: 100%;
    display: flex;
    transition: transform .65s ease;
}

.hero-slide {
    min-width: 100%;
    height: 100%;
    position: relative;
    display: flex;
    align-items: center;
    padding: 45px 65px;
    overflow: hidden;
    background: linear-gradient(120deg, #06172d, #0755a5);
}

.hero-slide::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        rgba(3,18,40,.97),
        rgba(3,28,58,.83) 45%,
        rgba(3,28,58,.08)
    );
    z-index: 1;
}

.hero-slide img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.hero-content {
    position: relative;
    z-index: 2;
    max-width: 570px;
    color: white;
}

.hero-tag {
    display: inline-block;
    padding: 9px 15px;
    border: 1px solid #53aaff66;
    border-radius: 30px;
    background: #168cff22;
    color: #70c0ff;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
    margin-bottom: 20px;
}

.hero-content h1 {
    font-size: clamp(30px, 5vw, 49px);
    line-height: 1.3;
    font-weight: 900;
    letter-spacing: -1.7px;
    margin-bottom: 15px;
}

.hero-content h1 span {
    color: #48aaff;
}

.hero-content p {
    max-width: 460px;
    color: #c4d4e8;
    font-size: 13px;
    line-height: 1.9;
    margin-bottom: 25px;
}

.hero-buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 13px 21px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 800;
    transition: .25s;
}

.btn-primary {
    color: white;
    background: linear-gradient(120deg, #078cff, #0860d7);
    box-shadow: 0 8px 22px #087cf044;
}

.btn-primary:hover {
    transform: translateY(-3px);
}

.btn-outline {
    color: white;
    border: 1px solid #ffffff77;
}

.btn-outline:hover {
    background: white;
    color: var(--navy);
}

.hero-arrow {
    position: absolute;
    z-index: 5;
    top: 50%;
    transform: translateY(-50%);
    width: 42px;
    height: 42px;
    border: 1px solid #ffffff66;
    border-radius: 50%;
    color: white;
    background: #071b3580;
    font-size: 20px;
}

.hero-arrow:hover {
    background: var(--blue);
}

.hero-prev {
    left: 15px;
}

.hero-next {
    right: 15px;
}

.hero-controls {
    position: absolute;
    z-index: 5;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
}

.hero-dot {
    width: 9px;
    height: 9px;
    border: 0;
    border-radius: 20px;
    background: #ffffff88;
    transition: .3s;
}

.hero-dot.active {
    width: 27px;
    background: #36a5ff;
}

.hero-counter {
    position: absolute;
    right: 23px;
    bottom: 19px;
    z-index: 5;
    color: white;
    font-size: 10px;
    letter-spacing: 2px;
}

/* BENEFITS */

.benefits {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 13px;
    margin: 15px 0 55px;
}

.benefit {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 19px 14px;
    transition: .25s;
}

.benefit:hover {
    transform: translateY(-4px);
    border-color: #b5d9ff;
}

.benefit-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: #edf6ff;
    font-size: 21px;
}

.benefit h4 {
    font-size: 11px;
    margin-bottom: 4px;
}

.benefit p {
    font-size: 9px;
    color: var(--muted);
}

/* SECTION */

.section {
    margin-bottom: 58px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: end;
    gap: 15px;
    margin-bottom: 24px;
}

.section-label {
    color: var(--blue);
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 1.7px;
    margin-bottom: 7px;
}

.section-heading h2 {
    font-size: 25px;
    font-weight: 900;
}

.section-heading p {
    margin-top: 7px;
    color: var(--muted);
    font-size: 11px;
}

.view-all {
    color: var(--blue);
    font-size: 11px;
    font-weight: 900;
    white-space: nowrap;
}

/* CATEGORIES */

.category-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.category-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 23px 14px;
    text-align: center;
    transition: .3s;
}

.category-card:hover {
    transform: translateY(-5px);
    border-color: var(--blue);
    box-shadow: 0 12px 30px #0a4c8810;
}

.category-icon {
    width: 72px;
    height: 72px;
    margin: 0 auto 13px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: linear-gradient(135deg, #e7f3ff, #f5faff);
    font-size: 34px;
}

.category-card h3 {
    font-size: 12px;
    margin-bottom: 6px;
}

.category-card p {
    font-size: 10px;
    color: var(--muted);
}

/* PROMO */

.promo {
    margin-bottom: 58px;
    padding: 35px 38px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    color: white;
    background: linear-gradient(115deg, #071b38, #075bb2);
}

.promo-tag {
    color: #72c2ff;
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 2px;
}

.promo h2 {
    font-size: 25px;
    margin: 10px 0;
}

.promo p {
    font-size: 11px;
    color: #c0d7f2;
}

/* PRODUCTS */

.product-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
}

.product-card {
    position: relative;
    overflow: hidden;
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    transition: .3s;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px #15395d14;
    border-color: #c3dcf8;
}

.product-image {
    height: 215px;
    position: relative;
    overflow: hidden;
    background: #f1f5fa;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 13px;
    transition: .4s;
}

.product-card:hover .product-image img {
    transform: scale(1.07);
}

.product-badge {
    position: absolute;
    z-index: 2;
    top: 12px;
    left: 12px;
    padding: 6px 9px;
    border-radius: 5px;
    color: var(--blue);
    background: #eaf4ff;
    font-size: 9px;
    font-weight: 900;
}

.product-info {
    padding: 15px;
}

.product-category {
    color: var(--blue);
    font-size: 9px;
    font-weight: 900;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.product-name {
    height: 42px;
    overflow: hidden;
    font-size: 12px;
    font-weight: 800;
    line-height: 1.7;
    margin-bottom: 10px;
}

.product-price {
    color: var(--blue);
    font-size: 17px;
    font-weight: 900;
    margin-bottom: 13px;
}

.product-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid #edf1f6;
    padding-top: 12px;
}

.product-bottom span {
    color: var(--muted);
    font-size: 9px;
}

.detail-btn {
    padding: 8px 11px;
    border-radius: 6px;
    color: var(--blue);
    background: #edf6ff;
    font-size: 9px;
    font-weight: 900;
}

.detail-btn:hover {
    color: white;
    background: var(--blue);
}

.empty {
    grid-column: 1 / -1;
    padding: 45px 20px;
    border-radius: 12px;
    background: white;
    text-align: center;
    color: var(--muted);
}

/* TECHNOLOGY */

.tech-section {
    margin-bottom: 58px;
    padding: 60px 0;
    background: #071b35;
    color: white;
}

.tech-heading {
    text-align: center;
    margin-bottom: 35px;
}

.tech-heading .section-label {
    color: #50b4ff;
}

.tech-heading h2 {
    font-size: 27px;
    font-weight: 900;
}

.tech-heading p {
    margin-top: 10px;
    color: #aabed5;
    font-size: 11px;
}

.tech-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 17px;
}

.tech-card {
    padding: 26px;
    border: 1px solid #244363;
    border-radius: 12px;
    background: #102a49;
    transition: .3s;
}

.tech-card:hover {
    border-color: #219cff;
    transform: translateY(-4px);
}

.tech-icon {
    font-size: 30px;
    margin-bottom: 15px;
}

.tech-card h3 {
    font-size: 14px;
    margin-bottom: 10px;
}

.tech-card p {
    color: #a9bed5;
    font-size: 11px;
    line-height: 1.8;
}

/* FOOTER */

.footer {
    padding: 48px 0 20px;
    color: white;
    background: #06162b;
}

.footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1fr;
    gap: 30px;
    padding-bottom: 35px;
}

.footer h3 {
    font-size: 13px;
    margin-bottom: 15px;
}

.footer p,
.footer a {
    color: #9eb0c5;
    font-size: 10px;
    line-height: 2.2;
}

.footer a:hover {
    color: #4daeff;
}

.footer-links {
    display: flex;
    flex-direction: column;
}

.footer-bottom {
    border-top: 1px solid #23354a;
    padding-top: 18px;
    text-align: center;
    color: #8397ae;
    font-size: 10px;
}

/* RESPONSIVE */

@media(max-width: 950px) {
    .product-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .benefits {
        grid-template-columns: repeat(2, 1fr);
    }

    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .header-actions .action-text {
        display: none;
    }
}

@media(max-width: 650px) {
    .topbar-inner {
        justify-content: center;
        text-align: center;
        flex-wrap: wrap;
    }

    .header-main {
        flex-wrap: wrap;
        padding: 13px 0;
        gap: 13px;
    }

    .logo-text h2 {
        font-size: 19px;
    }

    .search-box {
        order: 3;
        flex-basis: 100%;
        max-width: none;
    }

    .header-actions {
        gap: 13px;
    }

    .nav-inner {
        gap: 23px;
    }

    .hero {
        padding-top: 16px;
    }

    .hero-banner {
        height: 400px;
    }

    .hero-slide {
        padding: 24px;
    }

    .hero-content h1 {
        font-size: 30px;
    }

    .hero-content p {
        font-size: 11px;
    }

    .hero-arrow {
        width: 33px;
        height: 33px;
        font-size: 16px;
    }

    .hero-prev {
        left: 7px;
    }

    .hero-next {
        right: 7px;
    }

    .hero-counter {
        display: none;
    }

    .benefits {
        gap: 9px;
        margin-bottom: 40px;
    }

    .benefit {
        padding: 12px 8px;
        gap: 7px;
    }

    .benefit-icon {
        width: 33px;
        height: 33px;
        font-size: 16px;
    }

    .benefit h4 {
        font-size: 9px;
    }

    .benefit p {
        font-size: 8px;
    }

    .category-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .product-image {
        height: 150px;
    }

    .product-info {
        padding: 11px;
    }

    .product-name {
        font-size: 10px;
    }

    .product-price {
        font-size: 14px;
    }

    .section-heading h2 {
        font-size: 19px;
    }

    .promo {
        padding: 24px 19px;
        align-items: flex-start;
        flex-direction: column;
    }

    .promo h2 {
        font-size: 21px;
    }

    .tech-grid {
        grid-template-columns: 1fr;
    }

    .tech-heading h2 {
        font-size: 21px;
    }

    .footer-grid {
        grid-template-columns: 1fr 1fr;
        gap: 24px 13px;
    }
}

@media(max-width: 370px) {
    .product-image {
        height: 125px;
    }
}
</style>
</head>

<body>

<!-- TOPBAR -->

<div class="topbar">
    <div class="container topbar-inner">
        <span>⚡ Giải pháp làm mát hiện đại - Công nghệ tiên tiến</span>
        <span>Hotline: <strong>1900 0000</strong></span>
    </div>
</div>

<!-- HEADER -->

<header class="header">

    <div class="container header-main">

        <a href="index.php" class="logo">
            <div class="logo-icon">✥</div>

            <div class="logo-text">
                <h2>VUA <span>QUẠT</span></h2>
                <small>SMART COOLING SOLUTIONS</small>
            </div>
        </a>

        <form class="search-box" action="index.php" method="GET">

            <input
                type="text"
                name="keyword"
                placeholder="Tìm kiếm sản phẩm..."
                value="<?= e($keyword) ?>"
            >

            <?php if ($category > 0): ?>
                <input type="hidden" name="category" value="<?= $category ?>">
            <?php endif; ?>

            <button type="submit">⌕</button>

        </form>

        <div class="header-actions">

            <a href="login.php" class="header-action">
                <span class="action-icon">♙</span>
                <span class="action-text">Tài khoản</span>
            </a>

            <a href="cart.php" class="header-action cart-link">
                <span class="action-icon">🛒</span>
                <span class="action-text">Giỏ hàng</span>

                <span class="cart-count">
                    <?= (int)$cartTotal ?>
                </span>
            </a>

        </div>

    </div>

    <nav class="nav">
        <div class="container nav-inner">
            <a href="index.php" class="active">TRANG CHỦ</a>
            <a href="#categories">DANH MỤC</a>
            <a href="#products">SẢN PHẨM</a>
            <a href="#technology">CÔNG NGHỆ</a>
            <a href="#footer">LIÊN HỆ</a>
        </div>
    </nav>

</header>

<main>

<!-- BANNER SLIDER -->

<section class="hero">
    <div class="container">

        <div class="hero-banner" id="heroSlider">

            <div class="hero-track" id="heroTrack">

                <div class="hero-slide">
                    <img src="https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=1600&q=85" alt="Quạt trần" onerror="this.style.display='none'">

                    <div class="hero-content">
                        <div class="hero-tag">✦ VUA QUẠT TECHNOLOGY</div>

                        <h1>
                            Không gian mát lành.<br>
                            <span>Sống chuẩn công nghệ.</span>
                        </h1>

                        <p>
                            Khám phá các dòng quạt hiện đại,
                            thiết kế tinh tế, vận hành mạnh mẽ
                            cho không gian sống của bạn.
                        </p>

                        <div class="hero-buttons">
                            <a href="#products" class="btn btn-primary">KHÁM PHÁ SẢN PHẨM →</a>
                            <a href="#categories" class="btn btn-outline">XEM DANH MỤC</a>
                        </div>
                    </div>
                </div>

                <div class="hero-slide">
                    <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1600&q=85" alt="Không gian phòng khách" onerror="this.style.display='none'">

                    <div class="hero-content">
                        <div class="hero-tag">✦ COOLING SOLUTION</div>

                        <h1>
                            Làm mát mọi góc nhà.<br>
                            <span>Thoải mái mỗi ngày.</span>
                        </h1>

                        <p>
                            Những sản phẩm làm mát tiện lợi,
                            phù hợp với nhiều không gian sử dụng.
                        </p>

                        <div class="hero-buttons">
                            <a href="#products" class="btn btn-primary">MUA SẮM NGAY →</a>
                            <a href="#categories" class="btn btn-outline">KHÁM PHÁ</a>
                        </div>
                    </div>
                </div>

                <div class="hero-slide">
                    <img src="https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1600&q=85" alt="Không gian làm việc" onerror="this.style.display='none'">

                    <div class="hero-content">
                        <div class="hero-tag">✦ INDUSTRIAL COOLING</div>

                        <h1>
                            Sức gió mạnh mẽ.<br>
                            <span>Không gian rộng lớn.</span>
                        </h1>

                        <p>
                            Giải pháp làm mát cho nhà xưởng,
                            cửa hàng và các khu vực rộng lớn.
                        </p>

                        <div class="hero-buttons">
                            <a href="#products" class="btn btn-primary">XEM SẢN PHẨM →</a>
                            <a href="#technology" class="btn btn-outline">TÌM HIỂU THÊM</a>
                        </div>
                    </div>
                </div>

                <div class="hero-slide">
                    <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1600&q=85" alt="Không gian nội thất" onerror="this.style.display='none'">

                    <div class="hero-content">
                        <div class="hero-tag">✦ MODERN DESIGN</div>

                        <h1>
                            Tối ưu diện tích.<br>
                            <span>Mát lành từng góc nhỏ.</span>
                        </h1>

                        <p>
                            Thiết kế gọn gàng, tiết kiệm không gian
                            và mang lại sự tiện nghi cho gia đình.
                        </p>

                        <div class="hero-buttons">
                            <a href="#products" class="btn btn-primary">KHÁM PHÁ NGAY →</a>
                            <a href="#categories" class="btn btn-outline">XEM DANH MỤC</a>
                        </div>
                    </div>
                </div>

                <div class="hero-slide">
                    <img src="https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=1600&q=85" alt="Không gian sống hiện đại" onerror="this.style.display='none'">

                    <div class="hero-content">
                        <div class="hero-tag">✦ SMART COOLING</div>

                        <h1>
                            Trải nghiệm làm mát mới.<br>
                            <span>Nâng tầm cuộc sống.</span>
                        </h1>

                        <p>
                            Khám phá các thiết bị làm mát hiện đại,
                            đáp ứng nhu cầu sử dụng của gia đình.
                        </p>

                        <div class="hero-buttons">
                            <a href="#products" class="btn btn-primary">XEM TẤT CẢ SẢN PHẨM →</a>
                            <a href="#technology" class="btn btn-outline">CÔNG NGHỆ</a>
                        </div>
                    </div>
                </div>

            </div>

            <button type="button" class="hero-arrow hero-prev" id="heroPrev" aria-label="Slide trước">&#10094;</button>
            <button type="button" class="hero-arrow hero-next" id="heroNext" aria-label="Slide tiếp theo">&#10095;</button>

            <div class="hero-controls" id="heroDots">
                <button class="hero-dot active" aria-label="Slide 1"></button>
                <button class="hero-dot" aria-label="Slide 2"></button>
                <button class="hero-dot" aria-label="Slide 3"></button>
                <button class="hero-dot" aria-label="Slide 4"></button>
                <button class="hero-dot" aria-label="Slide 5"></button>
            </div>

            <div class="hero-counter" id="heroCounter">01 / 05</div>

        </div>

    </div>
</section>

<!-- LỢI ÍCH -->

<div class="container">
    <div class="benefits">

        <div class="benefit">
            <div class="benefit-icon">🚚</div>
            <div>
                <h4>GIAO HÀNG TOÀN QUỐC</h4>
                <p>Giao hàng nhanh chóng</p>
            </div>
        </div>

        <div class="benefit">
            <div class="benefit-icon">🛡️</div>
            <div>
                <h4>BẢO HÀNH CHÍNH HÃNG</h4>
                <p>An tâm khi sử dụng</p>
            </div>
        </div>

        <div class="benefit">
            <div class="benefit-icon">💳</div>
            <div>
                <h4>THANH TOÁN LINH HOẠT</h4>
                <p>Nhiều hình thức thanh toán</p>
            </div>
        </div>

        <div class="benefit">
            <div class="benefit-icon">🎧</div>
            <div>
                <h4>HỖ TRỢ KHÁCH HÀNG</h4>
                <p>Tư vấn tận tình</p>
            </div>
        </div>

    </div>
</div>

<!-- DANH MỤC -->

<section class="section container" id="categories">

    <div class="section-heading">
        <div>
            <div class="section-label">DANH MỤC SẢN PHẨM</div>
            <h2>Khám phá sản phẩm</h2>
            <p>Lựa chọn giải pháp làm mát phù hợp với không gian của bạn.</p>
        </div>

        <a href="#products" class="view-all">XEM TẤT CẢ →</a>
    </div>

    <div class="category-grid">

        <?php
        $categoryIcons = ['🌀', '🌬️', '❄️', '⚙️', '💨', '🏠'];
        ?>

        <?php if (!empty($categories)): ?>

            <?php foreach ($categories as $index => $cat): ?>

                <a
                    href="index.php?category=<?= (int)$cat['id'] ?>#products"
                    class="category-card"
                >
                    <div class="category-icon">
                        <?= $categoryIcons[$index % count($categoryIcons)] ?>
                    </div>

                    <h3><?= e($cat['name']) ?></h3>
                    <p>Khám phá ngay →</p>
                </a>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                Chưa có danh mục sản phẩm.
            </div>

        <?php endif; ?>

    </div>
</section>

<!-- BANNER QUẢNG CÁO -->

<div class="container">
    <section class="promo">

        <div>
            <div class="promo-tag">VUA QUẠT TECHNOLOGY</div>
            <h2>Nâng tầm không gian sống</h2>
            <p>Thiết kế hiện đại - Hiệu suất mạnh mẽ - Trải nghiệm khác biệt.</p>
        </div>

        <a href="#products" class="btn btn-primary">MUA SẮM NGAY →</a>

    </section>
</div>

<!-- SẢN PHẨM -->

<section class="section container" id="products">

    <div class="section-heading">

        <div>
            <div class="section-label">BỘ SƯU TẬP VUA QUẠT</div>

            <h2>
                <?=
                    $keyword !== ''
                    ? 'Kết quả tìm kiếm'
                    : ($category > 0 ? 'Sản phẩm theo danh mục' : 'Sản phẩm nổi bật')
                ?>
            </h2>

            <p>
                <?php if ($keyword !== ''): ?>
                    Từ khóa: <?= e($keyword) ?>
                <?php else: ?>
                    Những lựa chọn làm mát dành cho không gian hiện đại.
                <?php endif; ?>
            </p>
        </div>

        <?php if ($keyword !== '' || $category > 0): ?>
            <a href="index.php#products" class="view-all">XÓA BỘ LỌC ✕</a>
        <?php endif; ?>

    </div>

    <div class="product-grid">

        <?php if (!empty($products)): ?>

            <?php foreach ($products as $product): ?>

                <div class="product-card">

                    <a href="product.php?id=<?= (int)$product['id'] ?>">
                        <div class="product-image">

                            <span class="product-badge">VUA QUẠT</span>

                            <img
                                src="<?= e(productImage($product['image'] ?? '')) ?>"
                                alt="<?= e($product['name']) ?>"
                                loading="lazy"
                                onerror="this.onerror=null;this.src='https://placehold.co/600x450/f0f5fa/64748b?text=VUA+QUAT';"
                            >

                        </div>
                    </a>

                    <div class="product-info">

                        <div class="product-category">
                            <?= e($product['category_name'] ?? 'Sản phẩm') ?>
                        </div>

                        <a href="product.php?id=<?= (int)$product['id'] ?>">
                            <h3 class="product-name">
                                <?= e($product['name']) ?>
                            </h3>
                        </a>

                        <div class="product-price">
                            <?= formatPrice($product['price']) ?>
                        </div>

                        <div class="product-bottom">
                            <span>⚡ Chính hãng</span>

                            <a
                                href="product.php?id=<?= (int)$product['id'] ?>"
                                class="detail-btn"
                            >
                                CHI TIẾT →
                            </a>
                        </div>

                    </div>
                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <div style="font-size:40px;margin-bottom:12px">🔎</div>
                <h3>Không tìm thấy sản phẩm</h3>
                <p>Thử tìm kiếm với từ khóa khác nhé.</p>
                <br>
                <a href="index.php" class="btn btn-primary">XEM TẤT CẢ SẢN PHẨM</a>
            </div>

        <?php endif; ?>

    </div>
</section>

<!-- CÔNG NGHỆ -->

<section class="tech-section" id="technology">

    <div class="container">

        <div class="tech-heading">
            <div class="section-label">SMART COOLING TECHNOLOGY</div>
            <h2>Công nghệ tạo nên sự khác biệt</h2>
            <p>VUA QUẠT hướng tới trải nghiệm làm mát tiện nghi và hiện đại.</p>
        </div>

        <div class="tech-grid">

            <div class="tech-card">
                <div class="tech-icon">⚡</div>
                <h3>Vận hành hiệu quả</h3>
                <p>Lựa chọn các sản phẩm có hiệu suất vận hành phù hợp, mang lại trải nghiệm làm mát tiện nghi.</p>
            </div>

            <div class="tech-card">
                <div class="tech-icon">🔇</div>
                <h3>Trải nghiệm êm ái</h3>
                <p>Khám phá các dòng quạt được thiết kế hướng tới khả năng vận hành ổn định và êm ái.</p>
            </div>

            <div class="tech-card">
                <div class="tech-icon">📱</div>
                <h3>Thiết kế thông minh</h3>
                <p>Nhiều mẫu quạt tích hợp điều khiển từ xa, chế độ gió và tiện ích hiện đại.</p>
            </div>

        </div>

    </div>
</section>

</main>

<!-- FOOTER -->

<footer class="footer" id="footer">

    <div class="container">

        <div class="footer-grid">

            <div>
                <div class="logo" style="margin-bottom:18px">
                    <div class="logo-icon">✥</div>

                    <div class="logo-text">
                        <h2 style="color:white">VUA <span>QUẠT</span></h2>
                        <small style="color:#9eb0c5">SMART COOLING SOLUTIONS</small>
                    </div>
                </div>

                <p>
                    VUA QUẠT - Giải pháp làm mát cho không gian sống hiện đại.
                    Chúng tôi hướng tới trải nghiệm mua sắm tiện lợi và chuyên nghiệp.
                </p>
            </div>

            <div>
                <h3>VỀ CHÚNG TÔI</h3>
                <div class="footer-links">
                    <a href="index.php">Trang chủ</a>
                    <a href="#categories">Danh mục sản phẩm</a>
                    <a href="#products">Sản phẩm</a>
                    <a href="#technology">Công nghệ</a>
                </div>
            </div>

            <div>
                <h3>HỖ TRỢ</h3>
                <div class="footer-links">
                    <a href="#">Chính sách bảo hành</a>
                    <a href="#">Chính sách vận chuyển</a>
                    <a href="#">Hướng dẫn mua hàng</a>
                    <a href="#">Chính sách đổi trả</a>
                </div>
            </div>

            <div>
                <h3>LIÊN HỆ</h3>
                <div class="footer-links">
                    <p>☎ Hotline: 1900 0000</p>
                    <p>✉ Email: support@vuaquat.vn</p>
                    <p>📍 Việt Nam</p>
                </div>
            </div>

        </div>

        <div class="footer-bottom">
            © <?= date('Y') ?> VUA QUẠT. ALL RIGHTS RESERVED.
        </div>

    </div>

</footer>

<!-- JAVASCRIPT SLIDER -->

<script>
(function() {

    const slider = document.getElementById('heroSlider');
    const track = document.getElementById('heroTrack');

    if (!slider || !track) return;

    const slides = Array.from(document.querySelectorAll('.hero-slide'));
    const dots = Array.from(document.querySelectorAll('.hero-dot'));

    const prev = document.getElementById('heroPrev');
    const next = document.getElementById('heroNext');
    const counter = document.getElementById('heroCounter');

    let current = 0;
    let timer = null;
    let startX = 0;
    let dragging = false;

    const total = slides.length;

    function showSlide(index) {

        current = (index + total) % total;

        track.style.transform =
            `translateX(-${current * 100}%)`;

        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === current);
        });

        counter.textContent =
            `0${current + 1} / 0${total}`;
    }

    function nextSlide() {
        showSlide(current + 1);
    }

    function prevSlide() {
        showSlide(current - 1);
    }

    function stopAuto() {
        clearInterval(timer);
        timer = null;
    }

    function startAuto() {
        stopAuto();

        if (!document.hidden) {
            timer = setInterval(nextSlide, 5000);
        }
    }

    next.addEventListener('click', function() {
        nextSlide();
        startAuto();
    });

    prev.addEventListener('click', function() {
        prevSlide();
        startAuto();
    });

    dots.forEach((dot, index) => {
        dot.addEventListener('click', function() {
            showSlide(index);
            startAuto();
        });
    });

    slider.addEventListener('mouseenter', stopAuto);
    slider.addEventListener('mouseleave', startAuto);

    slider.addEventListener('pointerdown', function(e) {

        if (e.target.closest('a, button')) return;

        startX = e.clientX;
        dragging = true;
    });

    slider.addEventListener('pointerup', function(e) {

        if (!dragging) return;

        const distance = e.clientX - startX;

        if (distance < -50) {
            nextSlide();
            startAuto();
        } else if (distance > 50) {
            prevSlide();
            startAuto();
        }

        dragging = false;
    });

    slider.addEventListener('pointercancel', function() {
        dragging = false;
    });

    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            stopAuto();
        } else {
            startAuto();
        }
    });

    showSlide(0);
    startAuto();

})();
</script>

</body>
</html>
