<?php
include '../config.php';
$query = new Database();

$user = $query->requireRole('admin', '../');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <title>Welcome admin · PHP Roles Manager</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            margin: 0;
        }

        .container {
            text-align: center;
            padding: 20px;
            border: 1px solid #ddd;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #333;
        }

        .role {
            color: #555;
            margin: 0;
        }

        .logout {
            display: inline-block;
            border: none;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
            padding: 10px 20px;
            color: #fff;
            background-color: #007bff;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .logout:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>

    <div class="container">
        <h1>Hello, <?= e($user['first_name']) ?>!</h1>
        <p class="role">Role: <strong><?= e($user['role']) ?></strong></p>
        <form method="post" action="../logout/">
            <?= csrf_field() ?>
            <button type="submit" class="logout">Logout</button>
        </form>
    </div>

</body>

</html>