<?php
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['pelanggan_id'], $_SESSION['pelanggan_nama']);
header('Location: index.php');
exit;