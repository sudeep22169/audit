<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f8d7da;
        }
        .container {
            text-align: center;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }
        .error-icon {
            font-size: 50px;
            color: #dc3545;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="error-icon">🚫</div>
    <h2 class="text-danger">Access Denied!</h2>
    <p>You do not have permission to access this page.</p>
    <a href="index.php" class="btn btn-primary">Go to Homepage</a>
    <?php if (isset($_SESSION['role_id'])): ?>
        <p class="mt-3"><small>Logged in as role ID: <?php echo $_SESSION['role_id']; ?></small></p>
    <?php endif; ?>
</div>

</body>
</html>
