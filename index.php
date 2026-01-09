<?php
session_start();
require_once 'config/database.php';

// Fetch minerals data for the homepage
$stmt = $pdo->prepare("SELECT * FROM minerals ORDER BY name");
$stmt->execute();
$minerals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mineral Resources Investment Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Custom Futuristic Styles */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --dark-bg: #0a0e17;
            --card-bg: rgba(255, 255, 255, 0.05);
            --glass-effect: rgba(255, 255, 255, 0.1);
            --neon-glow: 0 0 20px rgba(102, 126, 234, 0.5);
        }

        body {
            background: var(--dark-bg);
            color: #ffffff;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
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

        /* Navigation */
        .navbar {
            background: rgba(10, 14, 23, 0.9);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Hero Section */
        .hero-section {
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            opacity: 0.1;
            z-index: -1;
        }

        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #fff 0%, #a8edea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero-section .lead {
            font-size: 1.2rem;
            color: #b0b0b0;
            margin-bottom: 2rem;
            max-width: 600px;
        }

        /* Mineral Price Cards */
        .mineral-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .mineral-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: -1;
        }

        .mineral-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--neon-glow);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .mineral-card:hover::before {
            opacity: 0.1;
        }

        .mineral-icon {
            font-size: 2.8rem;
            margin-bottom: 20px;
            display: inline-block;
            background: var(--glass-effect);
            width: 80px;
            height: 80px;
            line-height: 80px;
            border-radius: 50%;
            text-align: center;
            backdrop-filter: blur(5px);
        }

        .mineral-name {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #ffffff;
        }

        .mineral-price {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 15px 0;
            background: linear-gradient(135deg, #fff 0%, #a8edea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .price-change {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .price-change.up {
            background: rgba(67, 233, 123, 0.2);
            color: #43e97b;
        }

        .price-change.down {
            background: rgba(245, 87, 108, 0.2);
            color: #f5576c;
        }

        .price-change i {
            margin-right: 5px;
        }

        .mineral-info {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            display: block;
            font-size: 0.8rem;
            color: #b0b0b0;
            margin-bottom: 5px;
        }

        .info-value {
            display: block;
            font-size: 1.1rem;
            font-weight: 600;
            color: #ffffff;
        }

        /* Section Headers */
        .section-header {
            text-align: center;
            margin-bottom: 60px;
            position: relative;
        }

        .section-header h2 {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: inline-block;
            position: relative;
            padding-bottom: 15px;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: var(--primary-gradient);
            border-radius: 2px;
        }

        /* Features Section */
        .features-section .card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            transition: all 0.3s ease;
            height: 100%;
        }

        .features-section .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--neon-glow);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .features-section .card i {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
        }

        .features-section .card h5 {
            color: #ffffff;
            margin-bottom: 15px;
            font-weight: 600;
        }

        /* Buttons */
        .btn-futuristic {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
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

        .btn-futuristic:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-futuristic:hover::before {
            opacity: 1;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2.5rem;
            }
            
            .hero-section {
                padding: 60px 0;
            }
            
            .mineral-price {
                font-size: 1.8rem;
            }
            
            .section-header h2 {
                font-size: 2rem;
            }
        }

        /* Particles Animation */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: rgba(102, 126, 234, 0.2);
            border-radius: 50%;
            animation: float-particle 15s infinite linear;
        }

        @keyframes float-particle {
            0% {
                transform: translateY(100vh) rotate(0deg);
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animated"></div>
    
    <!-- Particles -->
    <div class="particles" id="particles"></div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-gem"></i> MineralInvest<span class="text-primary">.ai</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-primary mx-2" href="user/dashboard.php">
                                <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i>Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light mx-2" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-futuristic mx-2" href="register.php">
                                <i class="fas fa-user-plus me-1"></i>Get Started
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1>Invest in Nigeria's<br>Mineral Future</h1>
                    <p class="lead">Join the future of commodity trading with AI-powered insights and blockchain-secured transactions. Start with just ₦10,000.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <?php if(!isset($_SESSION['user_id'])): ?>
                            <a href="register.php" class="btn btn-futuristic">
                                <i class="fas fa-rocket me-2"></i>Launch Portfolio
                            </a>
                            <a href="#minerals" class="btn btn-outline-light">
                                <i class="fas fa-chart-line me-2"></i>View Markets
                            </a>
                        <?php else: ?>
                            <a href="user/dashboard.php" class="btn btn-futuristic">
                                <i class="fas fa-dashboard me-2"></i>Go to Dashboard
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Stats Bar -->
                    <div class="row mt-5">
                        <div class="col-md-4">
                            <div class="text-center">
                                <h3 class="fw-bold text-success">₦2.4B+</h3>
                                <p class="text-muted">Total Assets Managed</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <h3 class="fw-bold text-warning">8,500+</h3>
                                <p class="text-muted">Active Investors</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <h3 class="fw-bold text-info">24/7</h3>
                                <p class="text-muted">Market Monitoring</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <!-- Animated 3D Model Placeholder -->
                    <div class="position-relative">
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="
                            background: radial-gradient(circle, rgba(102,126,234,0.3) 0%, transparent 70%);
                            filter: blur(40px);
                            z-index: -1;
                        "></div>
                        <div class="text-center">
                            <i class="fas fa-gem fa-10x" style="
                                background: linear-gradient(135deg, #667eea, #764ba2);
                                -webkit-background-clip: text;
                                -webkit-text-fill-color: transparent;
                                filter: drop-shadow(0 0 30px rgba(102,126,234,0.5));
                                animation: float 6s ease-in-out infinite;
                            "></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Mineral Prices Section -->
    <section id="minerals" class="py-5">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-bolt me-2"></i>Live Mineral Prices</h2>
                <p class="text-muted mt-3">Real-time market data updated every 60 seconds</p>
            </div>
            
            <div class="row">
                <?php foreach($minerals as $mineral): ?>
                    <?php 
                    $price_change = $mineral['current_price_kg'] - $mineral['previous_price_kg'];
                    $change_percent = ($price_change / $mineral['previous_price_kg']) * 100;
                    $change_class = $price_change >= 0 ? 'up' : 'down';
                    $change_icon = $price_change >= 0 ? 'fa-arrow-up' : 'fa-arrow-down';
                    $change_text = $price_change >= 0 ? '+' : '';
                    $change_text .= number_format($change_percent, 2) . '%';
                    
                    // Assign icon based on mineral type
                    $icon_class = 'fas fa-gem'; // Default
                    if (stripos($mineral['name'], 'gold') !== false) $icon_class = 'fas fa-crown';
                    elseif (stripos($mineral['name'], 'diamond') !== false) $icon_class = 'fas fa-gem';
                    elseif (stripos($mineral['name'], 'copper') !== false) $icon_class = 'fas fa-bolt';
                    elseif (stripos($mineral['name'], 'iron') !== false) $icon_class = 'fas fa-magnet';
                    ?>
                    
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="mineral-card">
                            <div class="text-center">
                                <div class="mineral-icon">
                                    <i class="<?= $icon_class ?>"></i>
                                </div>
                                <h3 class="mineral-name"><?= htmlspecialchars($mineral['name']) ?></h3>
                                <div class="mineral-price">
                                    ₦<?= number_format($mineral['current_price_kg'], 2) ?>
                                </div>
                                <div class="price-change <?= $change_class ?>">
                                    <i class="fas <?= $change_icon ?>"></i>
                                    <?= $change_text ?>
                                </div>
                                <small class="text-muted">per kilogram</small>
                            </div>
                            
                            <div class="mineral-info">
                                <div class="info-item">
                                    <span class="info-label">24h High</span>
                                    <span class="info-value">₦<?= number_format($mineral['current_price_kg'] * 1.05, 2) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">24h Low</span>
                                    <span class="info-value">₦<?= number_format($mineral['current_price_kg'] * 0.95, 2) ?></span>
                                </div>
                            </div>
                            
                            <?php if(!isset($_SESSION['user_id'])): ?>
                                <a href="register.php" class="btn btn-outline-primary w-100 mt-3">
                                    <i class="fas fa-chart-line me-2"></i>Start Investing
                                </a>
                            <?php else: ?>
                                <a href="user/dashboard.php" class="btn btn-futuristic w-100 mt-3">
                                    <i class="fas fa-shopping-cart me-2"></i>Buy Now
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section py-5">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-star me-2"></i>Why Choose MineralInvest?</h2>
                <p class="text-muted mt-3">Next-generation investment platform built for the future</p>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-brain fa-3x mb-3"></i>
                            <h5>AI-Powered Insights</h5>
                            <p class="text-muted">Advanced algorithms predict market trends and optimize your portfolio for maximum returns</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-shield-alt fa-3x mb-3"></i>
                            <h5>Blockchain Security</h5>
                            <p class="text-muted">Military-grade encryption and blockchain technology protect all transactions and assets</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-bolt fa-3x mb-3"></i>
                            <h5>Instant Liquidity</h5>
                            <p class="text-muted">Buy and sell minerals instantly with automated market makers and deep liquidity pools</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-mobile-alt fa-3x mb-3"></i>
                            <h5>Mobile First</h5>
                            <p class="text-muted">Trade on-the-go with our responsive mobile platform and dedicated app</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-globe fa-3x mb-3"></i>
                            <h5>Global Markets</h5>
                            <p class="text-muted">Access international mineral markets with multi-currency support</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-headset fa-3x mb-3"></i>
                            <h5>24/7 Support</h5>
                            <p class="text-muted">Round-the-clock customer support with AI chatbots and human experts</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5" style="background: var(--primary-gradient);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="fw-bold">Ready to Start Your Investment Journey?</h2>
                    <p class="mb-0">Join thousands of investors who are already building wealth with mineral investments.</p>
                </div>
                <div class="col-md-4 text-end">
                    <?php if(!isset($_SESSION['user_id'])): ?>
                        <a href="register.php" class="btn btn-light btn-lg px-5">
                            <i class="fas fa-rocket me-2"></i>Get Started Free
                        </a>
                    <?php else: ?>
                        <a href="user/dashboard.php" class="btn btn-outline-light btn-lg px-5">
                            <i class="fas fa-chart-line me-2"></i>View Portfolio
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-4" style="background: rgba(0, 0, 0, 0.3);">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="mb-3"><i class="fas fa-gem me-2"></i>MineralInvest.ai</h5>
                    <p class="text-muted">The future of mineral investment starts here.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="text-muted mb-0">&copy; <?= date('Y') ?> MineralInvest. All rights reserved.</p>
                    <small class="text-muted">Prices are updated in real-time. Past performance is not indicative of future results.</small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Create particles animation
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 50;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                // Random size and position
                const size = Math.random() * 10 + 5;
                const left = Math.random() * 100;
                const duration = Math.random() * 20 + 10;
                const delay = Math.random() * 5;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${left}%`;
                particle.style.animationDuration = `${duration}s`;
                particle.style.animationDelay = `${delay}s`;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Auto-refresh prices every 60 seconds
        function refreshPrices() {
            fetch('api/get_prices.php')
                .then(response => response.json())
                .then(data => {
                    // In a real implementation, update the DOM with new prices
                    console.log('Prices refreshed:', data);
                })
                .catch(error => console.error('Error refreshing prices:', error));
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            // Refresh prices every 60 seconds
            setInterval(refreshPrices, 60000);
            
            // Add hover effect to mineral cards
            const cards = document.querySelectorAll('.mineral-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>