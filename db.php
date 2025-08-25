<?php
$dsn  = 'mysql:host=localhost;dbname=cds;charset=utf8mb4';
$user = 'cds';
$pass = '31bxC0Q6V6kGDUi';

$pdo = new PDO($dsn, $user, $pass, [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+01:00'"
]);