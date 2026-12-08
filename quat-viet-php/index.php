<?php

require "config.php";
require "functions.php";

$keyword = trim($_GET['keyword'] ?? '');
$category = (int)($_GET['category'] ?? 0);

$categories = $conn->query(
    "SELECT * FROM categories ORDER BY name"
)->fetchAll();

$sql = "
    SELECT products.*, categories.name AS category_name
    FROM products
    LEFT JOIN categories
    ON products.category_id = categories.id
    WHERE 1
";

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

$products = $stmt->fetchAll();

include "header.php";

?>

<div class="banner">
    <h1>VUA QUẠT</h1>

    <p>Không gian mát lành – Cuộc sống tiện nghi.</p>
</div>

<h2>Tìm kiếm sản phẩm</h2>

<form method="GET">

    <input
        type="text"
        name="keyword"
        placeholder="Nhập tên sản phẩm..."
        value="<?= e($keyword) ?>"
    >

    <select name="category">

        <option value="0">Tất cả danh mục</option>

        <?php foreach($categories as $c): ?>

            <option
                value="<?= $c['id'] ?>"
                <?= $category == $c['id'] ? 'selected' : '' ?>
            >
                <?= e($c['name']) ?>
            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit">Tìm kiếm</button>

</form>

<h2>Sản phẩm nổi bật</h2>

<div class="products">

    <?php foreach($products as $p): ?>

        <div class="product">

            <?php if(!empty($p['image'])): ?>
                <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>">
            <?php else: ?>
                <div style="height:180px;display:grid;place-items:center;font-size:60px">🌀</div>
            <?php endif; ?>

            <h3><?= e($p['name']) ?></h3>

            <p><?= e($p['category_name'] ?? '') ?></p>

            <p class="price">
                <?= money($p['price']) ?>
            </p>

            <a class="btn" href="product.php?id=<?= $p['id'] ?>">
                Xem chi tiết
            </a>

        </div>

    <?php endforeach; ?>

</div>

<?php include "footer.php"; ?>
