<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['is_admin'] ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit();
}

$error = '';
$success = isset($_GET['success']) ? $_GET['success'] : '';

// Check for login attempts
$ip_address = $_SERVER['REMOTE_ADDR'];
$login_blocked = check_login_attempts($pdo, $ip_address);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$login_blocked) {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validate
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        // Get user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Check if account is locked (removed email verification check)
            if (isset($user['account_locked']) && $user['account_locked'] == 1) {
                $error = 'Account is locked. Please contact support.';
            } else {
                // Successful login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['is_admin'] = $user['is_admin'];
                $_SESSION['is_verified'] = true; // Always true since we removed email verification
                
                // Create session record
                $session_id = session_id();
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$user['id'], $session_id, $ip_address, $user_agent]);
                
                // Clear login attempts
                clear_login_attempts($pdo, $ip_address, $email);
                
                // Set remember me cookie if requested
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = time() + (30 * 24 * 60 * 60); // 30 days
                    
                    setcookie('remember_token', $token, $expiry, '/');
                    
                    // Store token in database
                    $stmt = $pdo->prepare("
                        INSERT INTO remember_tokens (user_id, token, expires_at) 
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$user['id'], $token, date('Y-m-d H:i:s', $expiry)]);
                }
                
                // Redirect based on user role
                if ($user['is_admin']) {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: user/dashboard.php');
                }
                exit();
            }
        } else {
            // Failed login - record attempt
            record_login_attempt($pdo, $ip_address, $email);
            $attempts = get_login_attempts($pdo, $ip_address, $email);
            
            if ($attempts >= 5) {
                $error = 'Too many failed attempts. Please try again in 15 minutes.';
            } else {
                $remaining = 5 - $attempts;
                $error = "Invalid email or password. $remaining attempts remaining.";
            }
        }
    }
}

// Define SITE_NAME if not defined
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'MineralInvest.ai');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Custom Futuristic Login Styles */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --dark-bg: #0a0e17;
            --card-bg: rgba(255, 255, 255, 0.05);
            --glass-effect: rgba(255, 255, 255, 0.1);
            --neon-glow: 0 0 30px rgba(102, 126, 234, 0.4);
            --hover-glow: 0 0 15px rgba(102, 126, 234, 0.3);
        }

        body {
            background: var(--dark-bg);
            color: #ffffff;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        /* Animated Background */
        .bg-animated {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: 
                radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(118, 75, 162, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(67, 233, 123, 0.1) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(120deg); }
            66% { transform: translateY(20px) rotate(240deg); }
        }

        /* Floating 3D Gem */
        .floating-gem {
            position: fixed;
            top: 50%;
            right: 10%;
            transform: translateY(-50%);
            z-index: -1;
            opacity: 0.2;
            animation: float-gem 8s ease-in-out infinite;
        }

        @keyframes float-gem {
            0%, 100% { transform: translateY(-50%) rotate(0deg); }
            50% { transform: translateY(-60%) rotate(180deg); }
        }

        .floating-gem i {
            font-size: 20rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 30px rgba(102, 126, 234, 0.5));
        }

        /* Login Container */
        .login-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
            padding: 20px;
            z-index: 1;
        }

        /* Login Card */
        .login-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            padding: 40px;
            box-shadow: var(--neon-glow);
            transition: all 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        /* Brand Logo */
        .brand-logo {
            text-align: center;
            margin-bottom: 40px;
        }

        .brand-logo i {
            font-size: 4rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
            display: inline-block;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .brand-logo h3 {
            font-weight: 800;
            background: linear-gradient(135deg, #fff 0%, #a8edea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .brand-logo p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        /* Form Elements */
        .form-label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            margin-bottom: 8px;
        }

        .input-group {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 2px;
            transition: all 0.3s ease;
        }

        .input-group:focus-within {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.25);
            background: rgba(255, 255, 255, 0.08);
        }

        .input-group-text {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            padding: 0 15px;
        }

        .form-control {
            background: transparent;
            border: none;
            color: #ffffff;
            padding: 12px 15px;
            font-size: 1rem;
        }

        .form-control:focus {
            background: transparent;
            color: #ffffff;
            box-shadow: none;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        /* Buttons */
        .btn-futuristic {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 14px 25px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            width: 100%;
        }

        .btn-futuristic:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-futuristic::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--secondary-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }

        .btn-futuristic:hover::before {
            opacity: 1;
        }

        .btn-futuristic-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
            padding: 14px 25px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-futuristic-outline:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
            color: #667eea;
        }

        /* Checkbox */
        .form-check-input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }

        .form-check-label {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Links */
        .login-link {
            color: #667eea;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .login-link:hover {
            color: #a8edea;
            text-decoration: underline;
        }

        /* Separator */
        .separator {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
        }

        .separator::before,
        .separator::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .separator span {
            padding: 0 15px;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.9rem;
        }

        /* Alert Styling */
        .alert {
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 15px 20px;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.15);
            border-color: rgba(220, 53, 69, 0.3);
            color: #f8d7da;
        }

        .alert-success {
            background: rgba(67, 233, 123, 0.15);
            border-color: rgba(67, 233, 123, 0.3);
            color: #d4edda;
        }

        /* Footer Links */
        .footer-links {
            margin-top: 30px;
            text-align: center;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            margin: 0 15px;
            transition: color 0.3s ease;
            font-size: 0.9rem;
        }

        .footer-links a:hover {
            color: #fff;
        }

        .copyright {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.85rem;
            margin-top: 15px;
            text-align: center;
        }

        /* Password Toggle Button */
        #togglePassword {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.7);
            transition: all 0.3s ease;
        }

        #togglePassword:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        /* Invalid Feedback */
        .invalid-feedback {
            color: #ff6b6b;
            font-size: 0.85rem;
            margin-top: 5px;
        }

        .is-invalid {
            border-color: #dc3545 !important;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .floating-gem {
                display: none;
            }
            
            .login-container {
                padding: 20px;
            }
            
            .login-card {
                padding: 30px 20px;
            }
            
            .brand-logo i {
                font-size: 3rem;
            }
            
            .footer-links a {
                display: block;
                margin: 5px 0;
            }
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animated"></div>
    
    <!-- Floating 3D Gem -->
    <div class="floating-gem">
        <i class="fas fa-gem"></i>
    </div>

    <div class="container">
        <div class="login-container fade-in">
            <div class="login-card">
                <div class="brand-logo">
                    <i class="fas fa-gem"></i>
                    <h3>MineralInvest.ai</h3>
                    <p>Welcome back! Sign in to continue your investment journey</p>
                </div>

                <?php if ($login_blocked): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-lock me-2"></i>
                        <strong>Access Temporarily Restricted</strong>
                        <p class="mb-0 mt-2">Too many login attempts detected. Please try again in 15 minutes.</p>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle me-3"></i>
                            <div>
                                <strong>Authentication Error</strong>
                                <p class="mb-0"><?php echo $error; ?></p>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success == 'registered'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3"></i>
                            <div>
                                <strong>Registration Successful!</strong>
                                <p class="mb-0">Your account has been created. You can now login.</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php elseif ($success == 'password_reset'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3"></i>
                            <div>
                                <strong>Password Reset Successful!</strong>
                                <p class="mb-0">You can now login with your new password.</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!$login_blocked): ?>
                <form method="POST" id="loginForm">
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                   placeholder="Enter your email address" required>
                        </div>
                        <div class="invalid-feedback" id="emailError"></div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Enter your password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback" id="passwordError"></div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                <label class="form-check-label" for="remember">
                                    Remember me
                                </label>
                            </div>
                            <a href="forgot_password.php" class="login-link">
                                <i class="fas fa-key me-1"></i>Forgot Password?
                            </a>
                        </div>
                    </div>

                    <div class="d-grid mb-4">
                        <button type="submit" class="btn-futuristic">
                            <i class="fas fa-sign-in-alt me-2"></i>Sign In
                        </button>
                    </div>

                    <div class="separator">
                        <span>New to MineralInvest?</span>
                    </div>

                    <div class="d-grid">
                        <a href="register.php" class="btn-futuristic-outline">
                            <i class="fas fa-user-plus me-2"></i>Create New Account
                        </a>
                    </div>
                </form>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-shield-alt fa-3x mb-3" style="color: rgba(255,255,255,0.2);"></i>
                        <h5 class="mb-3">Security Lock Active</h5>
                        <p class="text-muted">Your account security is temporarily locked due to multiple failed attempts.</p>
                        <p class="text-muted mb-4">Please try again later or contact our support team for immediate assistance.</p>
                        <a href="contact.php" class="btn-futuristic-outline">
                            <i class="fas fa-headset me-2"></i>Contact Support
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="footer-links">
                <a href="index.php" class="login-link">
                    <i class="fas fa-home me-1"></i> Home
                </a>
                <a href="contact.php" class="login-link">
                    <i class="fas fa-phone me-1"></i> Contact
                </a>
                <a href="privacy.php" class="login-link">
                    <i class="fas fa-shield-alt me-1"></i> Privacy
                </a>
                <a href="terms.php" class="login-link">
                    <i class="fas fa-file-contract me-1"></i> Terms
                </a>
            </div>

            <div class="copyright">
                © <?php echo date('Y'); ?> MineralInvest.ai. All rights reserved.
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const togglePasswordBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            // Toggle password visibility
            if (togglePasswordBtn) {
                togglePasswordBtn.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    this.innerHTML = type === 'password' ? 
                        '<i class="fas fa-eye"></i>' : 
                        '<i class="fas fa-eye-slash"></i>';
                });
            }
            
            // Form validation
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    const email = document.getElementById('email').value.trim();
                    const password = passwordInput.value.trim();
                    let isValid = true;
                    
                    // Clear previous errors
                    document.querySelectorAll('.is-invalid').forEach(el => {
                        el.classList.remove('is-invalid');
                    });
                    
                    document.querySelectorAll('.invalid-feedback').forEach(el => {
                        el.textContent = '';
                    });
                    
                    // Validate email
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(email)) {
                        document.getElementById('email').classList.add('is-invalid');
                        document.getElementById('emailError').textContent = 'Please enter a valid email address';
                        isValid = false;
                    }
                    
                    // Validate password
                    if (password.length < 8) {
                        document.getElementById('password').classList.add('is-invalid');
                        document.getElementById('passwordError').textContent = 'Password must be at least 8 characters';
                        isValid = false;
                    }
                    
                    if (!isValid) {
                        e.preventDefault();
                        
                        // Add shake animation to invalid fields
                        document.querySelectorAll('.is-invalid').forEach(el => {
                            el.style.animation = 'shake 0.5s ease-in-out';
                            setTimeout(() => {
                                el.style.animation = '';
                            }, 500);
                        });
                    }
                });
            }
            
            // Auto-focus email field
            const emailField = document.getElementById('email');
            if (emailField && !emailField.value) {
                emailField.focus();
            }
            
            // Add input focus effects
            document.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
            
            // Remove errors on input
            document.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', function() {
                    if (this.classList.contains('is-invalid')) {
                        this.classList.remove('is-invalid');
                        const errorId = this.id + 'Error';
                        const errorElement = document.getElementById(errorId);
                        if (errorElement) {
                            errorElement.textContent = '';
                        }
                    }
                });
            });
        });
        
        // Add shake animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                20%, 40%, 60%, 80% { transform: translateX(5px); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>