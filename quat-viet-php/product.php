<?php

require "config.php";
require "functions.php";

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT * FROM products WHERE id = ?"
);

$stmt->execute([$id]);

$p = $stmt->fetch();

if (!$p) {
    die("Không tìm thấy sản phẩm.");
}

include "header.php";

?>

<div class="panel">

    <?php if(!empty($p['image'])): ?>
        <img src="<?= e($p['image']) ?>" style="width:250px" alt="<?= e($p['name']) ?>">
    <?php else: ?>
        <div style="font-size:100px">🌀</div>
    <?php endif; ?>

    <h1><?= e($p['name']) ?></h1>

    <p class="price"><?= money($p['price']) ?></p>

    <p><?= nl2br(e($p['description'] ?? '')) ?></p>

    <p>Số lượng còn: <?= (int)$p['quantity'] ?></p>

    <form action="cart.php" method="POST">

        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">

        <label>Số lượng:</label>

        <input
            type="number"
            name="quantity"
            value="1"
            min="1"
            max="<?= max(1, (int)$p['quantity']) ?>"
        >

        <button type="submit">Thêm vào giỏ hàng</button>

    </form>

</div>

<?php include "footer.php"; ?>