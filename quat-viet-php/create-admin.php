<?php

require "config.php";

$username = "admin";
$password = "Admin@12345";

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("
    INSERT INTO admins(username, password_hash)
    VALUES (?, ?)
");

$stmt->execute([$username, $hash]);

echo "Tạo tài khoản Admin thành công!";

?>