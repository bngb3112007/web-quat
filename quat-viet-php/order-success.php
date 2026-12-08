<?php

require "functions.php";

$order_id = $_SESSION['last_order'] ?? 0;

include "header.php";

?>

<div class="panel">

    <h1>Đặt hàng thành công!</h1>

    <p>Mã đơn hàng: #<?= (int)$order_id ?></p>

    <p>Cảm ơn bạn đã mua hàng tại VUA QUẠT.</p>

    <a href="index.php" class="btn">
        Tiếp tục mua hàng
    </a>

</div>

<?php include "footer.php"; ?>