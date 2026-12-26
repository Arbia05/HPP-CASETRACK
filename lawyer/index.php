<?php
require_once __DIR__ . '/../config/auth.php';
requireRole('lawyer');
header('Location: /lawyer/dashboard.php');
exit;
