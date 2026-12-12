<?php
require_once __DIR__ . '/../config/auth-guard.php';
requireRole('admin');
header('Location: dashboard.php');
exit;
