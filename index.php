<?php
require_once __DIR__ . '/config/config.php';
header('Location: ' . (!empty($_SESSION['student_id']) ? 'dashboard.php' : 'login.php'));
exit;
