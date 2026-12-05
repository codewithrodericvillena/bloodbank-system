<?php require 'includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
</head>
<body>
    <h1><?php echo APP_NAME; ?></h1>
    <?php
    $count = $pdo->query("SELECT COUNT(*) from users")->fetchColumn();
    echo "<p>Connected Users in database $count</p>";
    ?>
</body>
</html>