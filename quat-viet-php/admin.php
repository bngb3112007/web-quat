<?php

require "config.php";
require "functions.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)$_POST['order_id'];
    $status = $_POST['status'];

    $allowed = [
        'Chờ xử lý',
        'Đang giao',
        'Hoàn thành',
        'Đã hủy'
    ];

    if (in_array($status, $allowed, true)) {

        $stmt = $conn->prepare(
            "UPDATE orders SET status = ? WHERE id = ?"
        );

        $stmt->execute([$status, $id]);

    }

    header("Location: admin.php");
    exit;
}

$total_products = $conn->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

$total_orders = $conn->query(
    "SELECT COUNT(*) FROM orders"
)->fetchColumn();

$total_customers = $conn->query(
    "SELECT COUNT(*) FROM customers"
)->fetchColumn();

$revenue = $conn->query("
    SELECT COALESCE(SUM(total), 0)
    FROM orders
    WHERE status = 'Hoàn thành'
")->fetchColumn();

$orders = $conn->query("
    SELECT orders.*, customers.name AS customer_name
    FROM orders
    LEFT JOIN customers
    ON orders.customer_id = customers.id
    ORDER BY orders.id DESC
")->fetchAll();

include "header.php";

?>

<h1>QUẢN TRỊ VUA QUẠT</h1>

<div class="products">

    <div class="panel">
        <h3>Sản phẩm</h3>
        <h2><?= $total_products ?></h2>
    </div>

    <div class="panel">
        <h3>Đơn hàng</h3>
        <h2><?= $total_orders ?></h2>
    </div>

    <div class="panel">
        <h3>Khách hàng</h3>
        <h2><?= $total_customers ?></h2>
    </div>

    <div class="panel">
        <h3>Doanh thu đơn hoàn thành</h3>
        <h2><?= money($revenue) ?></h2>
    </div>

</div>

<br>

<a href="admin-products.php" class="btn">
    Quản lý sản phẩm
</a>

<a href="admin-categories.php" class="btn">
    Danh mục và thương hiệu
</a>

<a href="admin-logout.php" class="btn">
    Đăng xuất
</a>

<h2 style="margin-top:30px">Quản lý đơn hàng</h2>

<table>

    <tr>
        <th>Mã đơn</th>
        <th>Khách hàng</th>
        <th>Tổng tiền</th>
        <th>Trạng thái</th>
        <th>Cập nhật</th>
    </tr>

    <?php foreach($orders as $o): ?>

    <tr>

        <td>#<?= $o['id'] ?></td>

        <td><?= e($o['customer_name'] ?? '') ?></td>

        <td><?= money($o['total']) ?></td>

        <td><?= e($o['status']) ?></td>

        <td>

            <form method="POST">

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= $o['id'] ?>"
                >

                <select name="status">

                    <?php foreach([
                        'Chờ xử lý',
                        'Đang giao',
                        'Hoàn thành',
                        'Đã hủy'
                    ] as $s): ?>

                        <option <?= $o['status'] === $s ? 'selected' : '' ?>>
                            <?= e($s) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button>Cập nhật</button>

            </form>

        </td>

    </tr>

    <?php endforeach; ?>

</table>

<?php include "footer.php"; ?>