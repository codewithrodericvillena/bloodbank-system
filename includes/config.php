<?php
define('APP_NAME', 'Campus Blood Bank');
define('BASE_URL','/CRUD/bloodbank');
date_default_timezone_set('Asia/Manila');
session_status() === PHP_SESSION_NONE && session_start();

$pdo = new PDO('mysql:host=localhost;dbname=bloodbank_db;charset=utf8mb4', 'root', '', [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,

]);
