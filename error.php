<?php
// Get error code from URL
$error_code = isset($_GET['code']) ? $_GET['code'] : '404';

// Define error messages
$error_messages = array(
    '400' => 'Bad Request',
    '401' => 'Unauthorized',
    '403' => 'Forbidden',
    '404' => 'Page Not Found',
    '500' => 'Internal Server Error'
);

// Get error message or default
$error_message = isset($error_messages[$error_code]) ? $error_messages[$error_code] : 'Error';

// Set HTTP response code
http_response_code($error_code);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error <?php echo $error_code; ?> - Mineral Investment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .error-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 40px;
            text-align: center;
        }
        .error-code {
            font-size: 6rem;
            font-weight: bold;
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="error-container">
                    <div class="error-code">
                        <?php echo $error_code; ?>
                    </div>
                    <h1 class="mb-4"><?php echo $error_message; ?></h1>
                    
                    <?php if ($error_code == '404'): ?>
                        <p class="lead mb-4">The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.</p>
                    <?php elseif ($error_code == '403'): ?>
                        <p class="lead mb-4">You don't have permission to access this page.</p>
                    <?php elseif ($error_code == '500'): ?>
                        <p class="lead mb-4">Something went wrong on our end. Please try again later.</p>
                    <?php else: ?>
                        <p class="lead mb-4">An error occurred while processing your request.</p>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <a href="index.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-home me-2"></i>Go to Homepage
                        </a>
                        <button onclick="window.history.back()" class="btn btn-outline-secondary btn-lg ms-2">
                            <i class="fas fa-arrow-left me-2"></i>Go Back
                        </button>
                    </div>
                    
                    <div class="mt-4">
                        <p class="text-muted">
                            If you continue to experience issues, please <a href="contact.php">contact support</a>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>