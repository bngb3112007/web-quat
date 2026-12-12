
<?php
require_once "config.php";
require_once "functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$keyword = trim($_GET['keyword'] ?? '');
$category = (int)($_GET['category'] ?? 0);

// Lấy danh mục
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Lấy sản phẩm
$sql = "SELECT products.*, categories.name AS category_name
        FROM products
        LEFT JOIN categories ON products.category_id = categories.id
        WHERE 1";

$params = [];

if ($keyword !== '') {
    $sql .= " AND products.name LIKE ?";
    $params[] = "%$keyword%";
}

if ($category > 0) {
    $sql .= " AND products.category_id = ?";
    $params[] = $category;
}

$sql .= " ORDER BY products.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

function safe($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function showMoney($value) {
    if (function_exists('money')) {
        return money($value);
    }
    return number_format((float)$value, 0, ',', '.') . 'đ';
}

$cartTotal = function_exists('cart_count') ? cart_count() : 0;
$isLoggedIn = isset($_SESSION['customer_id']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VUA QUẠT - Thế giới quạt điện</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --navy: #102b46;
            --blue: #1769aa;
            --orange: #ff7a21;
            --light: #f4f7fb;
            --text: #243447;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--light);
            color: var(--text);
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .container {
            width: 92%;
            max-width: 1250px;
            margin: auto;
        }

        /* TOP BAR */
        .topbar {
            background: var(--navy);
            color: white;
            padding: 9px 0;
            font-size: 13px;
        }

        .topbar-content {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        /* HEADER */
        .header {
            background: white;
            box-shadow: 0 3px 15px rgba(0,0,0,.07);
            position: relative;
            z-index: 10;
        }

        .header-main {
            min-height: 100px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }

        /* LOGO */
        .logo {
            display: flex;
            align-items: center;
            gap: 11px;
            flex-shrink: 0;
        }

        .logo-icon {
            width: 55px;
            height: 55px;
            border-radius: 16px;
            background: linear-gradient(135deg, #1769aa, #102b46);
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 29px;
            box-shadow: 0 5px 12px rgba(23,105,170,.25);
        }

        .logo-name {
            font-size: 27px;
            font-weight: 900;
            color: var(--navy);
            letter-spacing: 1px;
        }

        .logo-name span {
            color: var(--orange);
        }

        .logo-sub {
            color: #8794a2;
            font-size: 10px;
            letter-spacing: 2px;
            margin-top: 3px;
        }

        /* SEARCH */
        .search-box {
            display: flex;
            flex: 1;
            max-width: 530px;
            height: 47px;
            border: 2px solid #e6edf4;
            border-radius: 9px;
            overflow: hidden;
            transition: .25s;
        }

        .search-box:focus-within {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(23,105,170,.08);
        }

        .search-box input {
            flex: 1;
            min-width: 0;
            border: none;
            outline: none;
            padding: 0 15px;
            font-size: 14px;
        }

        .search-box button {
            width: 58px;
            border: none;
            background: var(--orange);
            color: white;
            font-size: 20px;
            cursor: pointer;
            transition: .2s;
        }

        .search-box button:hover {
            background: #e9630c;
        }

        /* ACCOUNT BUTTONS */
        .account-area {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .account-btn {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            transition: .2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .login-btn {
            color: var(--blue);
            border: 1px solid var(--blue);
            background: white;
        }

        .login-btn:hover {
            background: #edf6ff;
        }

        .register-btn {
            color: white;
            background: var(--orange);
            border: 1px solid var(--orange);
        }

        .register-btn:hover {
            background: #e9630c;
        }

        .cart-btn {
            background: #eef5fb;
            color: var(--navy);
            padding: 11px 13px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        /* MENU */
        .nav {
            background: var(--navy);
        }

        .nav-list {
            display: flex;
            align-items: center;
            list-style: none;
            gap: 5px;
            flex-wrap: wrap;
        }

        .nav-list a {
            display: block;
            color: white;
            padding: 15px 19px;
            font-size: 14px;
            font-weight: bold;
            transition: .2s;
        }

        .nav-list a:hover,
        .nav-list a.active {
            background: var(--orange);
        }

        /* BANNER */
        .banner-section {
            margin-top: 25px;
        }

        .banner {
            height: 390px;
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            background: linear-gradient(110deg, #102b46, #1769aa);
            box-shadow: 0 10px 30px rgba(16,43,70,.15);
        }

        .slide {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 45px 9%;
            opacity: 0;
            visibility: hidden;
            transition: opacity .6s ease;
            color: white;
        }

        .slide.active {
            opacity: 1;
            visibility: visible;
        }

        .slide:nth-child(1) {
            background: linear-gradient(110deg, #102b46, #1769aa);
        }

        .slide:nth-child(2) {
            background: linear-gradient(110deg, #123c56, #168b9b);
        }

        .slide:nth-child(3) {
            background: linear-gradient(110deg, #35264e, #7751a3);
        }

        .slide:nth-child(4) {
            background: linear-gradient(110deg, #8b3c1d, #ef8a36);
        }

        .slide:nth-child(5) {
            background: linear-gradient(110deg, #174a3b, #269a75);
        }

        .banner-text {
            max-width: 560px;
            position: relative;
            z-index: 2;
        }

        .banner-tag {
            display: inline-block;
            background: rgba(255,255,255,.17);
            border: 1px solid rgba(255,255,255,.3);
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 18px;
            letter-spacing: 1px;
        }

        .banner-text h1 {
            font-size: clamp(30px, 4vw, 49px);
            line-height: 1.15;
            margin-bottom: 17px;
            font-weight: 900;
        }

        .banner-text p {
            font-size: 16px;
            line-height: 1.7;
            color: rgba(255,255,255,.85);
            margin-bottom: 25px;
        }

        .banner-link {
            display: inline-block;
            background: var(--orange);
            color: white;
            padding: 14px 25px;
            border-radius: 8px;
            font-weight: bold;
            transition: .2s;
        }

        .banner-link:hover {
            background: white;
            color: var(--navy);
        }

        /* FAN ILLUSTRATION */
        .fan-art {
            width: 260px;
            height: 260px;
            border: 15px solid rgba(255,255,255,.18);
            border-radius: 50%;
            position: relative;
            flex-shrink: 0;
            margin-right: 5%;
            animation: fanRotate 16s linear infinite;
            box-shadow: 0 0 40px rgba(255,255,255,.12);
        }

        .fan-art::before {
            content: "";
            position: absolute;
            width: 48px;
            height: 48px;
            background: white;
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%,-50%);
            z-index: 2;
        }

        .fan-blade {
            position: absolute;
            width: 70px;
            height: 105px;
            background: linear-gradient(135deg, #fff, #a9d7f5);
            border-radius: 70% 15% 70% 15%;
            left: 50%;
            top: 50%;
            transform-origin: 0 0;
            opacity: .9;
        }

        .fan-blade:nth-child(1) {
            transform: rotate(0deg) translate(10px,-95px);
        }

        .fan-blade:nth-child(2) {
            transform: rotate(120deg) translate(10px,-95px);
        }

        .fan-blade:nth-child(3) {
            transform: rotate(240deg) translate(10px,-95px);
        }

        @keyframes fanRotate {
            to { transform: rotate(360deg); }
        }

        /* BANNER CONTROLS */
        .banner-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 42px;
            height: 42px;
            border: none;
            border-radius: 50%;
            background: rgba(255,255,255,.2);
            color: white;
            font-size: 23px;
            cursor: pointer;
            z-index: 4;
        }

        .banner-arrow:hover {
            background: var(--orange);
        }

        .banner-prev { left: 17px; }
        .banner-next { right: 17px; }

        .banner-dots {
            position: absolute;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 9px;
            z-index: 5;
        }

        .banner-dots button {
            width: 9px;
            height: 9px;
            border: none;
            border-radius: 20px;
            background: rgba(255,255,255,.5);
            cursor: pointer;
            transition: .3s;
        }

        .banner-dots button.active {
            width: 28px;
            background: var(--orange);
        }

        /* BENEFITS */
        .benefits {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin: 25px 0 35px;
        }

        .benefit {
            background: white;
            padding: 20px 14px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.035);
        }

        .benefit-icon {
            width: 43px;
            height: 43px;
            border-radius: 10px;
            background: #edf6ff;
            display: grid;
            place-items: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .benefit strong {
            display: block;
            color: var(--navy);
            font-size: 13px;
            margin-bottom: 5px;
        }

        .benefit small {
            color: #8794a2;
            font-size: 11px;
        }

        /* PRODUCT SECTION */
        .section {
            margin-bottom: 45px;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .section-heading h2 {
            font-size: 25px;
            color: var(--navy);
            position: relative;
            padding-left: 14px;
        }

        .section-heading h2::before {
            content: "";
            position: absolute;
            left: 0;
            top: 3px;
            bottom: 3px;
            width: 5px;
            border-radius: 5px;
            background: var(--orange);
        }

        .category-filter {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .category-filter a {
            padding: 9px 15px;
            border-radius: 25px;
            background: white;
            color: #536477;
            border: 1px solid #e5ebf1;
            font-size: 13px;
            transition: .2s;
        }

        .category-filter a:hover,
        .category-filter a.active {
            background: var(--blue);
            color: white;
            border-color: var(--blue);
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .product-card {
            background: white;
            border-radius: 13px;
            overflow: hidden;
            border: 1px solid #edf0f4;
            transition: .25s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(16,43,70,.1);
        }

        .product-image {
            height: 220px;
            background: #f7f9fc;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 12px;
            transition: .3s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .no-image {
            font-size: 55px;
            color: #b7c6d5;
        }

        .product-info {
            padding: 16px;
        }

        .product-category {
            color: var(--blue);
            font-size: 11px;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: bold;
        }

        .product-name {
            font-size: 15px;
            line-height: 1.5;
            min-height: 45px;
            color: var(--navy);
            font-weight: bold;
            margin-bottom: 10px;
        }

        .product-price {
            color: #ed5c20;
            font-size: 19px;
            font-weight: 900;
            margin-bottom: 13px;
        }

        .detail-btn {
            display: block;
            text-align: center;
            padding: 11px;
            border: 1px solid var(--blue);
            color: var(--blue);
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
            transition: .2s;
        }

        .detail-btn:hover {
            color: white;
            background: var(--blue);
        }

        .empty-products {
            background: white;
            border-radius: 12px;
            padding: 50px 20px;
            text-align: center;
            color: #7b8998;
            grid-column: 1 / -1;
        }

        /* FOOTER */
        .footer {
            background: var(--navy);
            color: white;
            margin-top: 50px;
            padding: 45px 0 20px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 35px;
        }

        .footer h3 {
            font-size: 18px;
            margin-bottom: 18px;
        }

        .footer p,
        .footer a {
            color: #c2d0dc;
            font-size: 13px;
            line-height: 2;
        }

        .footer a:hover {
            color: var(--orange);
        }

        .copyright {
            text-align: center;
            border-top: 1px solid rgba(255,255,255,.13);
            padding-top: 18px;
            margin-top: 30px;
            color: #a9bac9;
            font-size: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 950px) {
            .header-main {
                flex-wrap: wrap;
                padding: 18px 0;
            }

            .search-box {
                order: 3;
                max-width: none;
                flex-basis: 100%;
            }

            .product-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .benefits {
                grid-template-columns: repeat(2, 1fr);
            }

            .fan-art {
                width: 190px;
                height: 190px;
            }

            .fan-blade {
                width: 52px;
                height: 78px;
            }

            .fan-blade:nth-child(1) {
                transform: rotate(0deg) translate(10px,-72px);
            }

            .fan-blade:nth-child(2) {
                transform: rotate(120deg) translate(10px,-72px);
            }

            .fan-blade:nth-child(3) {
                transform: rotate(240deg) translate(10px,-72px);
            }
        }

        @media (max-width: 650px) {
            .topbar-content {
                justify-content: center;
                text-align: center;
            }

            .header-main {
                justify-content: center;
            }

            .logo-name {
                font-size: 23px;
            }

            .account-area {
                width: 100%;
                justify-content: center;
            }

            .nav-list {
                justify-content: center;
            }

            .nav-list a {
                padding: 12px 10px;
                font-size: 12px;
            }

            .banner {
                height: 390px;
            }

            .slide {
                padding: 35px 35px 55px;
            }

            .banner-text {
                max-width: 100%;
            }

            .banner-text h1 {
                font-size: 30px;
            }

            .banner-text p {
                font-size: 13px;
            }

            .fan-art {
                display: none;
            }

            .product-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .product-image {
                height: 155px;
            }

            .product-info {
                padding: 11px;
            }

            .product-name {
                font-size: 13px;
            }

            .product-price {
                font-size: 16px;
            }

            .benefits {
                gap: 9px;
            }

            .benefit {
                padding: 12px 8px;
            }

            .benefit small {
                font-size: 10px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
        }
    </style>
</head>

<body>

<!-- TOP BAR -->
<div class="topbar">
    <div class="container topbar-content">
        <span>📞 Hotline: +84 865777696
        </span>
        <span>Chào mừng bạn đến với VUA QUẠT - Thế giới quạt điện</span>
    </div>
</div>

<!-- HEADER -->
<header class="header">
    <div class="container header-main">

        <a href="index.php" class="logo">
            <div class="logo-icon">✺</div>
            <div>
                <div class="logo-name">VUA <span>QUẠT</span></div>
                <div class="logo-sub">THẾ GIỚI QUẠT ĐIỆN</div>
            </div>
        </a>

        <form action="index.php" method="GET" class="search-box">
            <input
                type="text"
                name="keyword"
                placeholder="Tìm kiếm quạt điện bạn cần..."
                value="<?= safe($keyword) ?>"
            >
            <?php if ($category > 0): ?>
                <input type="hidden" name="category" value="<?= $category ?>">
            <?php endif; ?>
            <button type="submit">⌕</button>
        </form>

        <div class="account-area">
            <?php if ($isLoggedIn): ?>
                <a href="my-orders.php" class="account-btn login-btn">👤 Tài khoản</a>
            <?php else: ?>
                <a href="login.php" class="account-btn login-btn">Đăng nhập</a>
                <a href="register.php" class="account-btn register-btn">Đăng ký</a>
            <?php endif; ?>

            <a href="cart.php" class="cart-btn">🛒 Giỏ hàng (<?= (int)$cartTotal ?>)</a>
        </div>

    </div>

    <!-- MENU -->
    <nav class="nav">
        <div class="container">
            <ul class="nav-list">
                <li><a href="index.php" class="active">⌂ Trang chủ</a></li>
                <li><a href="index.php">Sản phẩm</a></li>
                <li><a href="my-orders.php">Đơn hàng</a></li>
                <li><a href="cart.php">Giỏ hàng</a></li>
                <li><a href="login.php">Tài khoản</a></li>
            </ul>
        </div>
    </nav>
</header>

<main class="container">

    <!-- BANNER -->
    <section class="banner-section">
        <div class="banner" id="banner">

            <div class="slide active">
                <div class="banner-text">
                    <span class="banner-tag">VUA QUẠT - CHẤT LƯỢNG CHO MỌI NHÀ</span>
                    <h1>Không gian mát mẻ, cuộc sống dễ chịu</h1>
                    <p>Khám phá các dòng quạt điện đa dạng, phù hợp với nhu cầu sử dụng của gia đình bạn.</p>
                    <a href="#products" class="banner-link">KHÁM PHÁ NGAY →</a>
                </div>
                <div class="fan-art">
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                </div>
            </div>

            <div class="slide">
                <div class="banner-text">
                    <span class="banner-tag">THIẾT KẾ HIỆN ĐẠI</span>
                    <h1>Chọn quạt phù hợp với ngôi nhà của bạn</h1>
                    <p>Nhiều kiểu dáng và lựa chọn cho phòng khách, phòng ngủ và không gian làm việc.</p>
                    <a href="#products" class="banner-link">XEM SẢN PHẨM →</a>
                </div>
                <div class="fan-art">
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                </div>
            </div>

            <div class="slide">
                <div class="banner-text">
                    <span class="banner-tag">ĐA DẠNG MẪU MÃ</span>
                    <h1>Tìm chiếc quạt dành riêng cho bạn</h1>
                    <p>Tham khảo các sản phẩm quạt điện với kiểu dáng và tính năng đa dạng.</p>
                    <a href="#products" class="banner-link">MUA SẮM NGAY →</a>
                </div>
                <div class="fan-art">
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                </div>
            </div>

            <div class="slide">
                <div class="banner-text">
                    <span class="banner-tag">LỰA CHỌN THÔNG MINH</span>
                    <h1>Nâng tầm không gian sống</h1>
                    <p>Chọn sản phẩm phù hợp để không gian của bạn thêm tiện nghi.</p>
                    <a href="#products" class="banner-link">XEM NGAY →</a>
                </div>
                <div class="fan-art">
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                </div>
            </div>

            <div class="slide">
                <div class="banner-text">
                    <span class="banner-tag">VUA QUẠT - ĐỒNG HÀNH CÙNG GIA ĐÌNH</span>
                    <h1>Mát lành từng góc nhỏ</h1>
                    <p>Khám phá bộ sưu tập quạt điện ngay hôm nay.</p>
                    <a href="#products" class="banner-link">KHÁM PHÁ →</a>
                </div>
                <div class="fan-art">
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                    <div class="fan-blade"></div>
                </div>
            </div>

            <button class="banner-arrow banner-prev" type="button" aria-label="Banner trước">‹</button>
            <button class="banner-arrow banner-next" type="button" aria-label="Banner tiếp theo">›</button>

            <div class="banner-dots">
                <button class="active" type="button" aria-label="Slide 1"></button>
                <button type="button" aria-label="Slide 2"></button>
                <button type="button" aria-label="Slide 3"></button>
                <button type="button" aria-label="Slide 4"></button>
                <button type="button" aria-label="Slide 5"></button>
            </div>

        </div>
    </section>

    <!-- BENEFITS -->
    <section class="benefits">
        <div class="benefit">
            <div class="benefit-icon">🚚</div>
            <div>
                <strong>Giao hàng tận nơi</strong>
                <small>Thuận tiện khi mua sắm</small>
            </div>
        </div>

        <div class="benefit">
            <div class="benefit-icon">🛡️</div>
            <div>
                <strong>Sản phẩm chất lượng</strong>
                <small>Thông tin rõ ràng</small>
            </div>
        </div>

        <div class="benefit">
            <div class="benefit-icon">💳</div>
            <div>
                <strong>Thanh toán tiện lợi</strong>
                <small>Nhiều lựa chọn thanh toán</small>
            </div>
        </div>

        <div class="benefit">
            <div class="benefit-icon">☎️</div>
            <div>
                <strong>Hỗ trợ khách hàng</strong>
                <small>Tư vấn khi cần thiết</small>
            </div>
        </div>
    </section>

    <!-- PRODUCTS -->
    <section class="section" id="products">

        <div class="section-heading">
            <h2><?= $keyword !== '' ? 'KẾT QUẢ TÌM KIẾM' : 'SẢN PHẨM NỔI BẬT' ?></h2>
        </div>

        <div class="category-filter">
            <a href="index.php" class="<?= $category === 0 ? 'active' : '' ?>">Tất cả</a>

            <?php foreach ($categories as $cat): ?>
                <a
                    href="index.php?category=<?= (int)$cat['id'] ?>"
                    class="<?= $category === (int)$cat['id'] ? 'active' : '' ?>"
                >
                    <?= safe($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="product-grid">

            <?php if (count($products) > 0): ?>

                <?php foreach ($products as $product): ?>
                    <div class="product-card">

                        <a href="product.php?id=<?= (int)$product['id'] ?>">
                            <div class="product-image">
                                <?php if (!empty($product['image'])): ?>
                                    <img
                                        src="<?= safe($product['image']) ?>"
                                        alt="<?= safe($product['name']) ?>"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="no-image">🌀</div>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="product-info">

                            <div class="product-category">
                                <?= safe($product['category_name'] ?? 'Sản phẩm') ?>
                            </div>

                            <a href="product.php?id=<?= (int)$product['id'] ?>">
                                <div class="product-name">
                                    <?= safe($product['name']) ?>
                                </div>
                            </a>

                            <div class="product-price">
                                <?= showMoney($product['price'] ?? 0) ?>
                            </div>

                            <a
                                href="product.php?id=<?= (int)$product['id'] ?>"
                                class="detail-btn"
                            >
                                XEM CHI TIẾT
                            </a>

                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-products">
                    <h3>Không tìm thấy sản phẩm phù hợp</h3>
                    <p>Thử tìm kiếm bằng từ khóa khác nhé.</p>
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<!-- FOOTER -->
<footer class="footer">
    <div class="container">

        <div class="footer-grid">

            <div>
                <h3>VUA QUẠT</h3>
                <p>VUA QUẠT - Thế giới quạt điện.</p>
                <p>Chuyên cung cấp các sản phẩm quạt điện đa dạng cho gia đình và văn phòng.</p>
            </div>

            <div>
                <h3>LIÊN KẾT</h3>
                <p><a href="index.php">Trang chủ</a></p>
                <p><a href="#products">Sản phẩm</a></p>
                <p><a href="cart.php">Giỏ hàng</a></p>
                <p><a href="my-orders.php">Đơn hàng</a></p>
            </div>

            <div>
                <h3>HỖ TRỢ</h3>
                <p>Hotline: +84 865777696</p>
                <p>Email: vuquat@example.com</p>
                <p>Thời gian: 9:00 - 21:00</p>
            </div>

        </div>

        <div class="copyright">
            © <?= date('Y') ?> VUA QUẠT. All rights reserved.
        </div>

    </div>
</footer>

<script>
    // BANNER SLIDER
    const banner = document.getElementById('banner');
    const slides = banner.querySelectorAll('.slide');
    const dots = banner.querySelectorAll('.banner-dots button');
    const prevButton = banner.querySelector('.banner-prev');
    const nextButton = banner.querySelector('.banner-next');

    let currentSlide = 0;
    let autoSlide;

    function showSlide(index) {
        currentSlide = (index + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === currentSlide);
        });

        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === currentSlide);
        });
    }

    function nextSlide() {
        showSlide(currentSlide + 1);
    }

    function previousSlide() {
        showSlide(currentSlide - 1);
    }

    function startAutoSlide() {
        clearInterval(autoSlide);
        autoSlide = setInterval(nextSlide, 4000);
    }

    nextButton.addEventListener('click', () => {
        nextSlide();
        startAutoSlide();
    });

    prevButton.addEventListener('click', () => {
        previousSlide();
        startAutoSlide();
    });

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            startAutoSlide();
        });
    });

    banner.addEventListener('mouseenter', () => {
        clearInterval(autoSlide);
    });

    banner.addEventListener('mouseleave', startAutoSlide);

    // Vuốt banner trên điện thoại
    let touchStartX = 0;

    banner.addEventListener('touchstart', (event) => {
        touchStartX = event.changedTouches[0].screenX;
    }, { passive: true });

    banner.addEventListener('touchend', (event) => {
        const touchEndX = event.changedTouches[0].screenX;
        const distance = touchEndX - touchStartX;

        if (Math.abs(distance) > 50) {
            if (distance < 0) {
                nextSlide();
            } else {
                previousSlide();
            }
            startAutoSlide();
        }
    }, { passive: true });

    startAutoSlide();
</script>

</body>
</html>
