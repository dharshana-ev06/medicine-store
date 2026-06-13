<?php
$host = 'sqlXXX.epizy.com';     // from InfinityFree cPanel
$dbname = 'epiz_XXXX_medicine'; // your DB name
$username = 'epiz_XXXX';        // your DB user
$password = 'yourpassword';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>