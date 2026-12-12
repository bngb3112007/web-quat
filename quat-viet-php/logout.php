<?php

require "functions.php";

unset($_SESSION['customer_id']);

header("Location: index.php");
exit;