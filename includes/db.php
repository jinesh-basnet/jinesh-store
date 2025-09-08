<?php
require_once 'config.php';

$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;
$db = DB_NAME;

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
