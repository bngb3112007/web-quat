<?php

require "config.php";
require "functions.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {

    $id = (int)$_POST['product_id'];
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    $stmt = $conn->prepare(
        "SELECT quantity FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    $product = $stmt->fetch();

    if ($product && $product['quantity'] > 0) {

        $current = $_SESSION['cart'][$id] ?? 0;

        $_SESSION['cart'][$id] = min(
            (int)$product['quantity'],
            $current + $quantity
        );
    }

    header("Location: cart.php");
    exit;
}

if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][(int)$_GET['remove']]);

    header("Location: cart.php");
    exit;
}

$items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {

    $ids = array_keys($_SESSION['cart']);
    $marks = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $conn->prepare(
        "SELECT * FROM products WHERE id IN ($marks)"
    );

    $stmt->execute($ids);

    foreach($stmt->fetchAll() as $p) {

        $p['cart_quantity'] = $_SESSION['cart'][$p['id']];

        $p['subtotal'] =
            $p['price'] * $p['cart_quantity'];

        $total += $p['subtotal'];

        $items[] = $p;
    }
}

include "header.php";

?>

<h1>Giỏ hàng</h1>

<div class="panel">

<?php if(empty($items)): ?>

    <p>Giỏ hàng đang trống.</p>

<?php else: ?>

    <table>

        <tr>
            <th>Sản phẩm</th>
            <th>Giá</th>
            <th>Số lượng</th>
            <th>Tạm tính</th>
            <th></th>
        </tr>

        <?php foreach($items as $p): ?>

        <tr>

            <td><?= e($p['name']) ?></td>

            <td><?= money($p['price']) ?></td>

            <td><?= $p['cart_quantity'] ?></td>

            <td><?= money($p['subtotal']) ?></td>

            <td>
                <a class="btn" href="cart.php?remove=<?= $p['id'] ?>">
                    Xóa
                </a>
            </td>

        </tr>

        <?php endforeach; ?>

    </table>

    <h2>Tổng tiền: <?= money($total) ?></h2>

    <a href="checkout.php" class="btn">
        Đặt hàng
    </a>

<?php endif; ?>

</div>

<?php include "footer.php"; ?>
