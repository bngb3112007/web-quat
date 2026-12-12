<?php

require "config.php";
require "functions.php";

require_admin();

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare(
        "DELETE FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    header("Location: admin-products.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);

    $name = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $category = (int)$_POST['category_id'];
    $brand = (int)$_POST['brand_id'];
    $description = trim($_POST['description']);

    if ($id > 0) {

        $stmt = $conn->prepare("
            UPDATE products
            SET name=?, price=?, quantity=?,
                category_id=?, brand_id=?, description=?
            WHERE id=?
        ");

        $stmt->execute([
            $name, $price, $quantity,
            $category ?: null,
            $brand ?: null,
            $description, $id
        ]);

    } else {

        $stmt = $conn->prepare("
            INSERT INTO products
            (name, price, quantity, category_id, brand_id, description)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $name, $price, $quantity,
            $category ?: null,
            $brand ?: null,
            $description
        ]);

    }

    header("Location: admin-products.php");
    exit;
}

$categories = $conn->query(
    "SELECT * FROM categories"
)->fetchAll();

$brands = $conn->query(
    "SELECT * FROM brands"
)->fetchAll();

$products = $conn->query("
    SELECT products.*, categories.name AS category_name
    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
    ORDER BY products.id DESC
")->fetchAll();

$edit = null;

if (isset($_GET['edit'])) {

    $stmt = $conn->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([(int)$_GET['edit']]);

    $edit = $stmt->fetch();
}

include "header.php";

?>

<h1>Quản lý sản phẩm</h1>

<div class="panel">

    <h2><?= $edit ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h2>

    <form method="POST">

        <input
            type="hidden"
            name="id"
            value="<?= $edit['id'] ?? 0 ?>"
        >

        <label>Tên sản phẩm</label>

        <input
            name="name"
            required
            value="<?= e($edit['name'] ?? '') ?>"
        >

        <label>Giá sản phẩm</label>

        <input
            type="number"
            name="price"
            min="0"
            required
            value="<?= e($edit['price'] ?? '') ?>"
        >

        <label>Số lượng</label>

        <input
            type="number"
            name="quantity"
            min="0"
            value="<?= e($edit['quantity'] ?? 0) ?>"
        >

        <label>Danh mục</label>

        <select name="category_id">

            <option value="0">Chọn danh mục</option>

            <?php foreach($categories as $c): ?>

                <option
                    value="<?= $c['id'] ?>"
                    <?= isset($edit['category_id']) && $edit['category_id'] == $c['id'] ? 'selected' : '' ?>
                >
                    <?= e($c['name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Thương hiệu</label>

        <select name="brand_id">

            <option value="0">Chọn thương hiệu</option>

            <?php foreach($brands as $b): ?>

                <option
                    value="<?= $b['id'] ?>"
                    <?= isset($edit['brand_id']) && $edit['brand_id'] == $b['id'] ? 'selected' : '' ?>
                >
                    <?= e($b['name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Mô tả</label>

        <textarea name="description"><?= e($edit['description'] ?? '') ?></textarea>

        <button>Lưu sản phẩm</button>

    </form>

</div>

<h2>Danh sách sản phẩm</h2>

<table>

    <tr>
        <th>Tên</th>
        <th>Giá</th>
        <th>Số lượng</th>
        <th>Danh mục</th>
        <th>Thao tác</th>
    </tr>

    <?php foreach($products as $p): ?>

    <tr>

        <td><?= e($p['name']) ?></td>

        <td><?= money($p['price']) ?></td>

        <td><?= $p['quantity'] ?></td>

        <td><?= e($p['category_name'] ?? '') ?></td>

        <td>

            <a href="?edit=<?= $p['id'] ?>" class="btn">
                Sửa
            </a>

            <a
                href="?delete=<?= $p['id'] ?>"
                class="btn"
                onclick="return confirm('Bạn có chắc muốn xóa?')"
            >
                Xóa
            </a>

        </td>

    </tr>

    <?php endforeach; ?>

</table>

<?php include "footer.php"; ?>