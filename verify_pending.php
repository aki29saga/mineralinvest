<?php
session_start();

// Define SITE_NAME if not defined
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'Mineral Resources Investment');
}

$email = isset($_GET['email']) ? urldecode($_GET['email']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .verification-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="verification-card p-5 text-center">
                    <div class="mb-4">
                        <i class="fas fa-envelope fa-4x text-primary"></i>
                    </div>
                    
                    <h2>Check Your Email</h2>
                    <p class="text-muted">
                        We've sent a verification link to:<br>
                        <strong><?php echo htmlspecialchars($email); ?></strong>
                    </p>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Please check your inbox and click the verification link to activate your account.
                    </div>
                    
                    <div class="mt-4">
                        <p>Didn't receive the email?</p>
                        <a href="register.php" class="btn btn-outline-primary">
                            <i class="fas fa-redo me-2"></i>Try Again
                        </a>
                        <a href="login.php" class="btn btn-primary ms-2">
                            <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>