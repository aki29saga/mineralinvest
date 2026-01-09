<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

// Initialize form data
$full_name = $email = $phone = $referral_code = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use null coalescing operator to avoid undefined array key warnings
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $referral_code = sanitize_input($_POST['referral_code'] ?? '');
    $terms = isset($_POST['terms']) ? true : false;

    // Validation
    if (empty($full_name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif (!$terms) {
        $error = 'You must agree to the terms and conditions';
    } else {
        // Validate phone number
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $error = 'Please enter a valid 10-digit Nigerian phone number (e.g., 8012345678)';
        } else {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Email already registered';
            } else {
                // Create user
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                try {
                    $pdo->beginTransaction();
                    
                    // Insert user - auto-verify since we're removing email verification
                    $stmt = $pdo->prepare("
                        INSERT INTO users (full_name, email, phone, password, is_verified, created_at) 
                        VALUES (?, ?, ?, ?, 1, NOW())
                    ");
                    $stmt->execute([$full_name, $email, $phone, $hashed_password]);
                    $user_id = $pdo->lastInsertId();
                    
                    // Check if referral code exists in URL
                    if (empty($referral_code) && isset($_GET['ref'])) {
                        $referral_code = sanitize_input($_GET['ref']);
                    }
                    
                    // Handle referral if provided
                    if (!empty($referral_code)) {
                        // Check if referral code exists
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ?");
                        $stmt->execute([$referral_code]);
                        $referrer = $stmt->fetch();
                        
                        if ($referrer) {
                            // Create referral record
                            // First, ensure referrals table exists
                            $pdo->exec("
                                CREATE TABLE IF NOT EXISTS referrals (
                                    id INT PRIMARY KEY AUTO_INCREMENT,
                                    referrer_id INT,
                                    referred_id INT,
                                    referral_code VARCHAR(20),
                                    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
                                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                                )
                            ");
                            
                            $stmt = $pdo->prepare("
                                INSERT INTO referrals (referrer_id, referred_id, referral_code, status) 
                                VALUES (?, ?, ?, 'pending')
                            ");
                            $stmt->execute([$referrer['id'], $user_id, $referral_code]);
                        }
                    }
                    
                    // Generate referral code for the new user
                    $user_referral_code = strtoupper(substr(md5(uniqid($user_id, true)), 0, 8));
                    $stmt = $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
                    $stmt->execute([$user_referral_code, $user_id]);
                    
                    $pdo->commit();
                    
                    // Auto-login after registration
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['is_admin'] = false;
                    $_SESSION['is_verified'] = true;
                    
                    // Redirect to dashboard
                    header('Location: user/dashboard.php');
                    exit();
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Registration failed. Please try again. Error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Check if there's a referral code in URL (for initial page load)
if (empty($referral_code) && isset($_GET['ref'])) {
    $referral_code = sanitize_input($_GET['ref']);
}

// Define SITE_NAME if not defined in constants
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'MineralInvest.ai');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join MineralInvest.ai - Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Custom Futuristic Registration Styles */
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
            overflow-x: hidden;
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

        /* Floating Gems */
        .floating-gems {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            pointer-events: none;
        }

        .gem {
            position: absolute;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 10px rgba(102, 126, 234, 0.5));
            opacity: 0.1;
            animation: float-gem 15s infinite linear;
        }

        .gem:nth-child(1) {
            top: 10%;
            left: 10%;
            font-size: 3rem;
            animation-delay: 0s;
        }

        .gem:nth-child(2) {
            top: 60%;
            right: 15%;
            font-size: 2rem;
            animation-delay: 5s;
        }

        .gem:nth-child(3) {
            bottom: 20%;
            left: 15%;
            font-size: 4rem;
            animation-delay: 10s;
        }

        @keyframes float-gem {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        /* Registration Container */
        .registration-container {
            max-width: 800px;
            width: 100%;
            margin: 0 auto;
            padding: 20px;
            z-index: 1;
        }

        /* Registration Card */
        .registration-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            padding: 40px;
            box-shadow: var(--neon-glow);
            transition: all 0.3s ease;
        }

        .registration-card:hover {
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

        .brand-logo h2 {
            font-weight: 800;
            background: linear-gradient(135deg, #fff 0%, #a8edea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .brand-logo p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
        }

        /* Form Elements */
        .form-label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-label .required {
            color: #ff6b6b;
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
            transform: translateY(-2px);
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
            background: var(--success-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }

        .btn-futuristic:hover::before {
            opacity: 1;
        }

        /* Password Strength */
        .password-strength {
            height: 8px;
            margin-top: 8px;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.1);
            overflow: hidden;
            position: relative;
        }

        .strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .strength-weak { background: linear-gradient(90deg, #dc3545 0%, #ff6b6b 100%); width: 25%; }
        .strength-fair { background: linear-gradient(90deg, #ffc107 0%, #ffd93d 100%); width: 50%; }
        .strength-good { background: linear-gradient(90deg, #28a745 0%, #20c997 100%); width: 75%; }
        .strength-strong { background: linear-gradient(90deg, #20c997 0%, #43e97b 100%); width: 100%; }

        .strength-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
        }

        /* Checkbox */
        .form-check-input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 6px;
            width: 20px;
            height: 20px;
            margin-top: 0.3em;
        }

        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='M6 10l3 3l6-6'/%3e%3c/svg%3e");
        }

        .form-check-label {
            color: rgba(255, 255, 255, 0.8);
            margin-left: 10px;
        }

        .form-check-label a {
            color: #667eea;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .form-check-label a:hover {
            color: #a8edea;
            text-decoration: underline;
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

        /* Password Toggle Buttons */
        .btn-password-toggle {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.7);
            transition: all 0.3s ease;
            padding: 10px 15px;
        }

        .btn-password-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        /* Helper Text */
        .form-text {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
            margin-top: 5px;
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

        /* Modal Styling */
        .modal-content {
            background: var(--dark-bg);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }

        .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
        }

        .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Referral Code Badge */
        .referral-badge {
            background: rgba(102, 126, 234, 0.2);
            border: 1px solid rgba(102, 126, 234, 0.3);
            color: #667eea;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            display: inline-block;
            margin-top: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .floating-gems {
                display: none;
            }
            
            .registration-container {
                padding: 15px;
            }
            
            .registration-card {
                padding: 30px 20px;
            }
            
            .brand-logo i {
                font-size: 3rem;
            }
            
            .brand-logo h2 {
                font-size: 1.8rem;
            }
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }

        .slide-in {
            animation: slideIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animated"></div>
    
    <!-- Floating Gems -->
    <div class="floating-gems">
        <div class="gem"><i class="fas fa-gem"></i></div>
        <div class="gem"><i class="fas fa-gem"></i></div>
        <div class="gem"><i class="fas fa-gem"></i></div>
    </div>

    <div class="container">
        <div class="registration-container fade-in">
            <div class="registration-card">
                <div class="brand-logo">
                    <i class="fas fa-gem"></i>
                    <h2>Join MineralInvest.ai</h2>
                    <p>Start your investment journey in minutes</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle me-3"></i>
                            <div>
                                <strong>Registration Error</strong>
                                <p class="mb-0"><?php echo $error; ?></p>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" id="registerForm" novalidate>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label">Full Name <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($full_name); ?>" 
                                       placeholder="Enter your full name" required>
                            </div>
                            <div class="invalid-feedback" id="nameError"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($email); ?>" 
                                       placeholder="Enter your email address" required>
                            </div>
                            <div class="invalid-feedback" id="emailError"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number <span class="required">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            <span class="input-group-text">+234</span>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($phone); ?>" 
                                   pattern="[0-9]{10}" 
                                   placeholder="8012345678"
                                   required
                                   maxlength="10">
                        </div>
                        <div class="form-text">Enter your 10-digit Nigerian number without the country code</div>
                        <div class="invalid-feedback" id="phoneError"></div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Create a strong password" 
                                       required 
                                       minlength="8">
                                <button class="btn btn-password-toggle" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength mt-2">
                                <div class="strength-bar" id="passwordStrengthBar"></div>
                            </div>
                            <div class="strength-labels">
                                <span>Weak</span>
                                <span>Fair</span>
                                <span>Good</span>
                                <span>Strong</span>
                            </div>
                            <div class="form-text">Must include uppercase, lowercase, number, and special character</div>
                            <div class="invalid-feedback" id="passwordError"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="required">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm your password" 
                                       required 
                                       minlength="8">
                                <button class="btn btn-password-toggle" type="button" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback" id="confirmPasswordError"></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="referral_code" class="form-label">Referral Code <span class="text-muted">(Optional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-friends"></i></span>
                            <input type="text" class="form-control" id="referral_code" name="referral_code" 
                                   value="<?php echo htmlspecialchars($referral_code); ?>"
                                   placeholder="Enter referral code if you have one"
                                   maxlength="20">
                        </div>
                        <div class="form-text">Get bonus credits when you're referred by an existing member</div>
                        <?php if (!empty($referral_code)): ?>
                            <div class="referral-badge slide-in">
                                <i class="fas fa-gift me-2"></i>Referral code detected! Bonus available upon registration.
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a> and <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                            </label>
                            <div class="invalid-feedback" id="termsError"></div>
                        </div>
                    </div>

                    <div class="d-grid mb-4">
                        <button type="submit" class="btn-futuristic">
                            <i class="fas fa-rocket me-2"></i>Launch Your Investment Journey
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="mb-0">Already have an account? <a href="login.php" class="login-link"><i class="fas fa-sign-in-alt me-1"></i>Sign In Here</a></p>
                    </div>
                </form>
            </div>

            <div class="footer-links">
                <a href="index.php">
                    <i class="fas fa-home me-1"></i> Home
                </a>
                <a href="login.php">
                    <i class="fas fa-sign-in-alt me-1"></i> Login
                </a>
                <a href="contact.php">
                    <i class="fas fa-phone me-1"></i> Contact
                </a>
                <a href="privacy.php">
                    <i class="fas fa-shield-alt me-1"></i> Privacy
                </a>
            </div>

            <div class="copyright">
                © <?php echo date('Y'); ?> MineralInvest.ai. Your gateway to smart mineral investments.
            </div>
        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-contract me-2"></i>Terms and Conditions</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6><i class="fas fa-gem me-2 text-primary"></i>1. Investment Terms</h6>
                    <p class="text-muted">All mineral investments are subject to market fluctuations and global economic conditions. Past performance is not indicative of future results.</p>
                    
                    <h6><i class="fas fa-shield-alt me-2 text-primary"></i>2. Account Security</h6>
                    <p class="text-muted">You are responsible for maintaining the confidentiality of your account credentials. Report any unauthorized access immediately.</p>
                    
                    <h6><i class="fas fa-money-bill-wave me-2 text-primary"></i>3. Withdrawal Policy</h6>
                    <p class="text-muted">Withdrawals are processed within 24-48 hours after audit and KYC verification. Minimum withdrawal amount is ₦5,000.</p>
                    
                    <h6><i class="fas fa-id-card me-2 text-primary"></i>4. KYC Requirements</h6>
                    <p class="text-muted">Complete KYC verification with valid government-issued ID is mandatory for all investment activities and withdrawals.</p>
                    
                    <h6><i class="fas fa-percentage me-2 text-primary"></i>5. Fees & Charges</h6>
                    <p class="text-muted">Transaction fees apply for deposits (2.5%) and withdrawals (1.5%) as per our transparent fee schedule.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-shield me-2"></i>Privacy Policy</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6><i class="fas fa-database me-2 text-primary"></i>1. Data Collection</h6>
                    <p class="text-muted">We collect personal information for KYC compliance, account management, and investment operations. All data is handled with utmost confidentiality.</p>
                    
                    <h6><i class="fas fa-lock me-2 text-primary"></i>2. Data Protection</h6>
                    <p class="text-muted">Your data is encrypted using 256-bit SSL encryption and stored in secure, ISO 27001 certified data centers following industry standards.</p>
                    
                    <h6><i class="fas fa-handshake me-2 text-primary"></i>3. Third-Party Sharing</h6>
                    <p class="text-muted">We do not share your personal data with third parties except for payment processing partners and as required by law enforcement or regulatory authorities.</p>
                    
                    <h6><i class="fas fa-cookie me-2 text-primary"></i>4. Cookies & Tracking</h6>
                    <p class="text-muted">We use essential cookies for security, session management, and analytics to enhance your user experience and platform security.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const togglePasswordBtn = document.getElementById('togglePassword');
            const toggleConfirmPasswordBtn = document.getElementById('toggleConfirmPassword');
            const strengthBar = document.getElementById('passwordStrengthBar');
            const form = document.getElementById('registerForm');
            
            // Toggle password visibility
            if (togglePasswordBtn) {
                togglePasswordBtn.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
                });
            }
            
            if (toggleConfirmPasswordBtn) {
                toggleConfirmPasswordBtn.addEventListener('click', function() {
                    const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    confirmPasswordInput.setAttribute('type', type);
                    this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
                });
            }
            
            // Password strength indicator
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let barClass = '';
                let barWidth = '0%';
                
                // Check password strength criteria
                if (password.length >= 8) strength++;
                if (/[a-z]/.test(password)) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[\W_]/.test(password)) strength++;
                
                // Update strength bar
                switch(strength) {
                    case 0:
                        barClass = '';
                        barWidth = '0%';
                        break;
                    case 1:
                    case 2:
                        barClass = 'strength-weak';
                        barWidth = '25%';
                        break;
                    case 3:
                        barClass = 'strength-fair';
                        barWidth = '50%';
                        break;
                    case 4:
                        barClass = 'strength-good';
                        barWidth = '75%';
                        break;
                    case 5:
                        barClass = 'strength-strong';
                        barWidth = '100%';
                        break;
                }
                
                strengthBar.className = 'strength-bar ' + barClass;
                strengthBar.style.width = barWidth;
            });
            
            // Form validation
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                // Clear previous errors
                document.querySelectorAll('.is-invalid').forEach(el => {
                    el.classList.remove('is-invalid');
                });
                
                document.querySelectorAll('.invalid-feedback').forEach(el => {
                    el.textContent = '';
                });
                
                // Validate name
                const name = document.getElementById('full_name').value.trim();
                if (name.length < 2) {
                    document.getElementById('full_name').classList.add('is-invalid');
                    document.getElementById('nameError').textContent = 'Name must be at least 2 characters';
                    isValid = false;
                }
                
                // Validate email
                const email = document.getElementById('email').value.trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    document.getElementById('email').classList.add('is-invalid');
                    document.getElementById('emailError').textContent = 'Please enter a valid email address';
                    isValid = false;
                }
                
                // Validate phone
                const phone = document.getElementById('phone').value.trim();
                const phoneRegex = /^[0-9]{10}$/;
                if (!phoneRegex.test(phone)) {
                    document.getElementById('phone').classList.add('is-invalid');
                    document.getElementById('phoneError').textContent = 'Please enter a valid 10-digit Nigerian phone number';
                    isValid = false;
                }
                
                // Validate password
                const password = passwordInput.value;
                if (password.length < 8) {
                    document.getElementById('password').classList.add('is-invalid');
                    document.getElementById('passwordError').textContent = 'Password must be at least 8 characters';
                    isValid = false;
                } else if (!/[A-Z]/.test(password)) {
                    document.getElementById('password').classList.add('is-invalid');
                    document.getElementById('passwordError').textContent = 'Password must contain at least one uppercase letter';
                    isValid = false;
                } else if (!/[a-z]/.test(password)) {
                    document.getElementById('password').classList.add('is-invalid');
                    document.getElementById('passwordError').textContent = 'Password must contain at least one lowercase letter';
                    isValid = false;
                } else if (!/[0-9]/.test(password)) {
                    document.getElementById('password').classList.add('is-invalid');
                    document.getElementById('passwordError').textContent = 'Password must contain at least one number';
                    isValid = false;
                } else if (!/[\W_]/.test(password)) {
                    document.getElementById('password').classList.add('is-invalid');
                    document.getElementById('passwordError').textContent = 'Password must contain at least one special character';
                    isValid = false;
                }
                
                // Validate confirm password
                if (password !== confirmPasswordInput.value) {
                    document.getElementById('confirm_password').classList.add('is-invalid');
                    document.getElementById('confirmPasswordError').textContent = 'Passwords do not match';
                    isValid = false;
                }
                
                // Validate terms
                if (!document.getElementById('terms').checked) {
                    document.getElementById('terms').classList.add('is-invalid');
                    document.getElementById('termsError').textContent = 'You must agree to the terms and conditions';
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
                    
                    // Scroll to first error
                    const firstError = document.querySelector('.is-invalid');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
            
            // Real-time password confirmation check
            confirmPasswordInput.addEventListener('input', function() {
                if (this.value !== passwordInput.value) {
                    this.classList.add('is-invalid');
                    document.getElementById('confirmPasswordError').textContent = 'Passwords do not match';
                } else {
                    this.classList.remove('is-invalid');
                    document.getElementById('confirmPasswordError').textContent = '';
                }
            });
            
            // Phone number formatting
            const phoneInput = document.getElementById('phone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    // Remove non-numeric characters
                    this.value = this.value.replace(/[^0-9]/g, '');
                    
                    // Limit to 10 digits
                    if (this.value.length > 10) {
                        this.value = this.value.slice(0, 10);
                    }
                });
            }
            
            // Auto-focus name field
            const nameField = document.getElementById('full_name');
            if (nameField && !nameField.value) {
                nameField.focus();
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
            
            // Terms checkbox validation
            const termsCheckbox = document.getElementById('terms');
            if (termsCheckbox) {
                termsCheckbox.addEventListener('change', function() {
                    if (this.classList.contains('is-invalid')) {
                        this.classList.remove('is-invalid');
                        document.getElementById('termsError').textContent = '';
                    }
                });
            }
        });
        
        // Add shake animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                20%, 40%, 60%, 80% { transform: translateX(5px); }
            }
            
            .btn-close-white {
                filter: invert(1) grayscale(100%) brightness(200%);
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>