<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('finance');
header('Location: /finance/dashboard.php');
exit;
