<?php

require "config.php";
require "functions.php";

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$ids = array_keys($_SESSION['cart']);
$marks = implode(',', array_fill(0, count($ids), '?'));

$stmt = $conn->prepare(
    "SELECT * FROM products WHERE id IN ($marks)"
);

$stmt->execute($ids);

$items = $stmt->fetchAll();

$total = 0;

foreach($items as $p) {
    $total += $p['price'] * $_SESSION['cart'][$p['id']];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $phone === '' || $address === '') {

        $error = "Vui lòng nhập đầy đủ thông tin.";

    } else {

        try {

            $conn->beginTransaction();

            $stmt = $conn->prepare("
                INSERT INTO customers(name, phone, email, address)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $name,
                $phone,
                $email,
                $address
            ]);

            $customer_id = $conn->lastInsertId();

            $stmt = $conn->prepare("
                INSERT INTO orders(customer_id, total, status)
                VALUES (?, ?, 'Chờ xử lý')
            ");

            $stmt->execute([$customer_id, $total]);

            $order_id = $conn->lastInsertId();

            $insert = $conn->prepare("
                INSERT INTO order_items(order_id, product_id, quantity, price)
                VALUES (?, ?, ?, ?)
            ");

            $update = $conn->prepare("
                UPDATE products
                SET quantity = quantity - ?
                WHERE id = ? AND quantity >= ?
            ");

            foreach($items as $p) {

                $qty = (int)$_SESSION['cart'][$p['id']];

                $update->execute([
                    $qty,
                    $p['id'],
                    $qty
                ]);

                if ($update->rowCount() !== 1) {
                    throw new Exception("Sản phẩm không đủ tồn kho.");
                }

                $insert->execute([
                    $order_id,
                    $p['id'],
                    $qty,
                    $p['price']
                ]);
            }

            $conn->commit();

            unset($_SESSION['cart']);

            $_SESSION['last_order'] = $order_id;

            header("Location: order-success.php");
            exit;

        } catch(Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = "Đặt hàng thất bại. Vui lòng thử lại.";
        }
    }
}

include "header.php";

?>

<h1>Thông tin đặt hàng</h1>

<div class="panel">

    <h3>Tổng thanh toán: <?= money($total) ?></h3>

    <?php if($error): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Họ tên</label>
        <input type="text" name="name" required>

        <label>Số điện thoại</label>
        <input type="text" name="phone" required>

        <label>Email</label>
        <input type="email" name="email">

        <label>Địa chỉ nhận hàng</label>
        <textarea name="address" required></textarea>

        <button type="submit">Xác nhận đặt hàng</button>

    </form>

</div>

<?php include "footer.php"; ?>