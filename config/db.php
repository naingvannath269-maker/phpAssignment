<?php

// $host = 'sql302.infinityfree.com';
// $port = 3306;
// $db = 'if0_43541816_au_inventory_db';
// $user = 'if0_43541816';
// $pass = 'bCxGzyF9SpHf';
// $charset = 'utf8mb4';

$host = 'localhost';
$port = 3307;
$db = 'au_inventory_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$pdo = new PDO($dsn, $user, $pass, $options);