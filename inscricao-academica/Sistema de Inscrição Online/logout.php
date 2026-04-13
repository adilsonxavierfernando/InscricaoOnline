<?php
require_once __DIR__ . '/config.php';

session_unset();
session_destroy();

$redirect = isset($_GET['redirect']) ? filter_var($_GET['redirect'], FILTER_SANITIZE_URL) : 'index.php';
header('Location: ' . $redirect);
exit;
