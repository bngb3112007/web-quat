<?php

require "config.php";
require "functions.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8
    ) {

        $error = "Thông tin không hợp lệ. Mật khẩu cần ít nhất 8 ký tự.";

    } else {

        try {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO customers(name, email, password_hash)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([$name, $email, $hash]);

            $_SESSION['customer_id'] = $conn->lastInsertId();

            header("Location: index.php");
            exit;

        } catch(PDOException $e) {

            $error = "Email đã được sử dụng.";

        }
    }
}

include "header.php";

?>

<div class="panel">

    <h1>Đăng ký tài khoản</h1>

    <p style="color:red"><?= e($error) ?></p>

    <form method="POST">

        <label>Họ tên</label>
        <input name="name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Mật khẩu</label>
        <input type="password" name="password" minlength="8" required>

        <button>Đăng ký</button>

    </form>

</div>

<?php include "footer.php"; ?>