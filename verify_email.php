<?php
session_start();
require_once 'config/database.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
$message = '';
$success = false;

if ($token) {
    // Check if token exists and is valid
    $stmt = $pdo->prepare("
        SELECT evt.*, u.email, u.is_verified 
        FROM email_verification_tokens evt
        JOIN users u ON evt.user_id = u.id
        WHERE evt.token = ? AND evt.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $verification = $stmt->fetch();
    
    if ($verification) {
        if ($verification['is_verified']) {
            $message = 'Email already verified. You can now login.';
            $success = true;
        } else {
            // Update user as verified
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
            $stmt->execute([$verification['user_id']]);
            
            // Delete used token
            $stmt = $pdo->prepare("DELETE FROM email_verification_tokens WHERE id = ?");
            $stmt->execute([$verification['id']]);
            
            $message = 'Email verified successfully! You can now login.';
            $success = true;
        }
    } else {
        $message = 'Invalid or expired verification token.';
    }
} else {
    $message = 'No verification token provided.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - <?php echo SITE_NAME; ?></title>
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
            text-align: center;
        }
        .verification-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="verification-card p-5">
                    <div class="verification-icon <?php echo $success ? 'success' : 'error'; ?>">
                        <i class="fas <?php echo $success ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    </div>
                    
                    <h2><?php echo $success ? 'Verification Successful!' : 'Verification Failed'; ?></h2>
                    
                    <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> mt-4">
                        <?php echo $message; ?>
                    </div>
                    
                    <div class="mt-4">
                        <?php if ($success): ?>
                            <a href="login.php?success=verified" class="btn btn-success">
                                <i class="fas fa-sign-in-alt me-2"></i>Proceed to Login
                            </a>
                        <?php else: ?>
                            <a href="resend_verification.php" class="btn btn-primary">
                                <i class="fas fa-redo me-2"></i>Resend Verification Email
                            </a>
                        <?php endif; ?>
                        
                        <a href="index.php" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-home me-2"></i>Go Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>