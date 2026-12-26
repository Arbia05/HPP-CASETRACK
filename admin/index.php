<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
header('Location: /admin/dashboard.php');
exit;
