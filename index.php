<?php
session_start();

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthTracker - Your Personal Health Journey</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
</head>
<body>
    <!-- Navigation -->
    <nav>
        <div class="container">
            <h1>HealthTracker</h1>
            <div class="nav-links">
                <a href="login.php">Sign In</a>
                <a href="register.php" class="btn-primary">Get Started</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content animate-fade-in-up">
                <h1>Your Health Journey<br><span class="gradient-text">Reimagined</span></h1>
                <p class="animate-fade-in-up animate-stagger-2">
                    Track your daily wellness with precision and style. Monitor steps, meals, and progress 
                    with our beautifully crafted health dashboard.
                </p>
                <div class="hero-actions animate-fade-in-up animate-stagger-3">
                    <a href="register.php" class="btn-primary btn-large">
                        <span>Start Your Journey</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                    <a href="login.php" class="btn-secondary btn-large">
                        <span>Sign In</span>
                    </a>
                </div>
            </div>
            
            <!-- Floating Elements -->
            <div class="hero-graphics">
                <div class="floating-card animate-scale-in animate-stagger-4" style="--float-delay: 0s;">
                    <div class="card-icon">📊</div>
                    <div class="card-title">Analytics</div>
                    <div class="card-metric">98% Accuracy</div>
                </div>
                <div class="floating-card animate-scale-in animate-stagger-5" style="--float-delay: 2s;">
                    <div class="card-icon">🏃‍♂️</div>
                    <div class="card-title">Activity</div>
                    <div class="card-metric">12,847 Steps</div>
                </div>
                <div class="floating-card animate-scale-in animate-stagger-4" style="--float-delay: 4s;">
                    <div class="card-icon">🥗</div>
                    <div class="card-title">Nutrition</div>
                    <div class="card-metric">2,180 Calories</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features scroll-reveal">
        <div class="container">
            <div class="section-header">
                <h2>Everything you need to thrive</h2>
                <p>Powerful tools designed for your wellness journey</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card scroll-reveal">
                    <div class="feature-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M3 3v18h18"/>
                            <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                        </svg>
                    </div>
                    <h3>Smart Analytics</h3>
                    <p>Visualize your progress with beautiful charts and insights that help you understand your health patterns.</p>
                </div>
                
                <div class="feature-card scroll-reveal">
                    <div class="feature-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                    </div>
                    <h3>Daily Tracking</h3>
                    <p>Effortlessly log your daily activities, meals, and measurements with our intuitive interface.</p>
                </div>
                
                <div class="feature-card scroll-reveal">
                    <div class="feature-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1 1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                    </div>
                    <h3>Personalized</h3>
                    <p>Tailored recommendations and insights based on your unique health profile and goals.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta scroll-reveal">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to transform your health?</h2>
                <p>Join thousands of users who have already started their wellness journey with HealthTracker.</p>
                <a href="register.php" class="btn-primary btn-large">
                    <span>Start Free Today</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <h3>HealthTracker</h3>
                    <p>Your personal health companion</p>
                </div>
                <div class="footer-links">
                    <a href="login.php">Sign In</a>
                    <a href="register.php">Register</a>
                </div>
            </div>
        </div>
    </footer>

    <style>
        /* Additional styles for landing page */
        .gradient-text {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple), var(--accent-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-content {
            position: relative;
            z-index: 10;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero-actions {
            display: flex;
            gap: var(--space-lg);
            justify-content: center;
            flex-wrap: wrap;
            margin-top: var(--space-2xl);
        }

        .hero-graphics {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .floating-card {
            position: absolute;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            text-align: center;
            box-shadow: var(--glass-shadow);
            animation: float 6s ease-in-out infinite;
            animation-delay: var(--float-delay, 0s);
        }

        .floating-card:nth-child(1) {
            top: 20%;
            right: 10%;
            width: 140px;
        }

        .floating-card:nth-child(2) {
            bottom: 30%;
            left: 5%;
            width: 140px;
        }

        .floating-card:nth-child(3) {
            top: 40%;
            right: 5%;
            width: 140px;
        }

        .card-icon {
            font-size: 2rem;
            margin-bottom: var(--space-sm);
        }

        .card-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: var(--space-xs);
        }

        .card-metric {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--accent-blue);
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .features {
            padding: var(--space-3xl) 0;
            position: relative;
            z-index: 5;
            background: var(--bg-primary);
        }

        .section-header {
            text-align: center;
            margin-bottom: var(--space-3xl);
        }

        .section-header h2 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: var(--space-lg);
            background: linear-gradient(135deg, var(--text-primary), var(--text-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-header p {
            font-size: 1.25rem;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-xl);
        }

        .feature-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: var(--space-2xl);
            text-align: center;
            transition: all var(--transition-medium);
        }

        .feature-card:hover {
            transform: translateY(-8px);
            border-color: var(--accent-blue);
            box-shadow: 0 20px 40px rgba(0, 122, 255, 0.2);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto var(--space-lg);
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .feature-card h3 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: var(--space-md);
            color: var(--text-primary);
        }

        .feature-card p {
            color: var(--text-secondary);
            line-height: 1.7;
        }

        .cta {
            padding: var(--space-3xl) 0;
            text-align: center;
            position: relative;
            z-index: 5;
            background: var(--bg-primary);
        }

        .cta-content h2 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: var(--space-lg);
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .cta-content p {
            font-size: 1.25rem;
            color: var(--text-secondary);
            margin-bottom: var(--space-2xl);
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        footer {
            border-top: 1px solid var(--glass-border);
            padding: var(--space-xl) 0;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-brand h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: var(--space-sm);
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .footer-brand p {
            color: var(--text-secondary);
        }

        .footer-links {
            display: flex;
            gap: var(--space-lg);
        }

        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color var(--transition-fast);
        }

        .footer-links a:hover {
            color: var(--accent-blue);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-graphics {
                display: none;
            }
            
            .hero-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .section-header h2,
            .cta-content h2 {
                font-size: 2rem;
            }
            
            .footer-content {
                flex-direction: column;
                gap: var(--space-lg);
                text-align: center;
            }
        }
    </style>

    <script>
        // Scroll reveal animation
        function revealOnScroll() {
            const reveals = document.querySelectorAll('.scroll-reveal');
            
            reveals.forEach(element => {
                const elementTop = element.getBoundingClientRect().top;
                const elementVisible = 150;
                
                if (elementTop < window.innerHeight - elementVisible) {
                    element.classList.add('revealed');
                }
            });
        }

        window.addEventListener('scroll', revealOnScroll);
        
        // Initial check
        revealOnScroll();

        // Add subtle parallax effect to hero background only
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const heroGraphics = document.querySelector('.hero-graphics');
            
            if (heroGraphics && scrolled < window.innerHeight) {
                const parallax = scrolled * 0.2; // Reduced parallax effect
                heroGraphics.style.transform = `translate(-50%, -50%) translateY(${parallax}px)`;
            }
        });
    </script>
</body>
</html>