<?php
session_start();

// Replace 'user_id' with whatever session key your login script sets
if (!empty($_SESSION['user_id'])) {
    header("Location: ./dashboard.php"); // Change to your logged-in home page
    exit();
}

header("Location: ./auth/login.php");
exit();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
</body>
</html>
