<?php
require_once __DIR__ . '/../config/config.php';
session_name(SESSION_NAME);
session_start();
session_unset();
session_destroy();
header('Location: ' . APP_URL . '/index.php');
exit;
