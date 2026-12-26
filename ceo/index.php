<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('ceo');
header('Location: /ceo/dashboard.php');
exit;
