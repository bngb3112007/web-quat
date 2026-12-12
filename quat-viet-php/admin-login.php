<?php

require "config.php";
require "functions.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT * FROM admins WHERE username = ?"
    );

    $stmt->execute([$username]);

    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {

        $_SESSION['admin_id'] = $admin['id'];

        header("Location: admin.php");
        exit;

    } else {

        $error = "Sai tài khoản hoặc mật khẩu.";

    }
}

include "header.php";

?>

<div class="panel">

    <h1>Đăng nhập Admin</h1>

    <p style="color:red"><?= e($error) ?></p>

    <form method="POST">

        <label>Tài khoản</label>
        <input name="username" required>

        <label>Mật khẩu</label>
        <input type="password" name="password" required>

        <button>Đăng nhập</button>

    </form>

</div>

<?php include "footer.php"; ?>