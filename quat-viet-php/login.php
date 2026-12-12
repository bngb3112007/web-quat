<?php

require "config.php";
require "functions.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT * FROM customers WHERE email = ?"
    );

    $stmt->execute([$email]);

    $customer = $stmt->fetch();

    if (
        $customer &&
        !empty($customer['password_hash']) &&
        password_verify($password, $customer['password_hash'])
    ) {

        $_SESSION['customer_id'] = $customer['id'];

        header("Location: index.php");
        exit;

    } else {

        $error = "Email hoặc mật khẩu không chính xác.";

    }
}

include "header.php";

?>

<div class="panel">

    <h1>Đăng nhập</h1>

    <p style="color:red"><?= e($error) ?></p>

    <form method="POST">

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Mật khẩu</label>
        <input type="password" name="password" required>

        <button>Đăng nhập</button>

    </form>

</div>

<?php include "footer.php"; ?>