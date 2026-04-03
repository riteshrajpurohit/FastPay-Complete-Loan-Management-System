<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Get Instant Loans in Minutes | FastPay'); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/landing.css">
</head>
<body class="landing-body">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="?module=landing&action=index">
                <div class="brand-logo">ZP</div>
                <span class="brand-text ms-2">FastPay</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link" href="#trust">Trust & Safety</a></li>
                    <li class="nav-item ms-3">
                        <a href="?module=auth&action=login" class="btn btn-outline-primary">Login</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="?module=instant_signup&action=start" class="btn btn-primary">Get Loan Now</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content fade-in">
                        <h1 class="hero-title">Lightning-fast loans in minutes</h1>
                        <p class="hero-subtitle">Complete KYC in 2 mins, get approved instantly. No lengthy paperwork, no waiting.</p>
                        <div class="hero-cta mt-4">
                            <a href="?module=instant_signup&action=start" class="btn btn-primary btn-lg me-3">
                                <i class="fas fa-bolt me-2"></i>Get Loan Now
                            </a>
                            <a href="?module=auth&action=login" class="btn btn-outline-primary btn-lg">Login</a>
                        </div>
                        <div class="hero-stats mt-5">
                            <div class="stat-item">
                                <div class="stat-number" data-target="<?= $stats['loans_disbursed']; ?>">0</div>
                                <div class="stat-label">Loans Disbursed</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number" data-target="<?= $stats['active_users']; ?>">0</div>
                                <div class="stat-label">Active Users</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number" data-target="<?= round($stats['total_amount'] / 1000000); ?>">0</div>
                                <div class="stat-label">Cr+ Disbursed</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image fade-in-delay">
                        <div class="hero-card">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features-section py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Why Choose FastPay?</h2>
                <p class="section-subtitle">Get instant approval with minimal documentation</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="feature-title">Instant Approval</h3>
                        <p class="feature-text">Get approved in minutes, not days. Our AI-powered system evaluates your eligibility instantly.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h3 class="feature-title">Minimal Docs</h3>
                        <p class="feature-text">Just PAN and Aadhaar. No lengthy paperwork, no physical documents needed.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="feature-title">Transparent Pricing</h3>
                        <p class="feature-text">No hidden charges. Clear interest rates, processing fees, and EMI breakdown upfront.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3 class="feature-title">Secure & Regulated</h3>
                        <p class="feature-text">RBI-regulated, 256-bit encryption, and complete data privacy protection.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="how-it-works-section py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">How It Works</h2>
                <p class="section-subtitle">Get your loan in 4 simple steps</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="step-card fade-in">
                        <div class="step-number">1</div>
                        <h3 class="step-title">Sign Up</h3>
                        <p class="step-text">Enter your PAN & Aadhaar details. We verify instantly via OTP.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="step-card fade-in">
                        <div class="step-number">2</div>
                        <h3 class="step-title">Instant KYC</h3>
                        <p class="step-text">Complete KYC verification in 2 minutes. No physical documents needed.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="step-card fade-in">
                        <div class="step-number">3</div>
                        <h3 class="step-title">Get Approved</h3>
                        <p class="step-text">Receive instant approval with loan amount, ROI, and EMI details.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="step-card fade-in">
                        <div class="step-number">4</div>
                        <h3 class="step-title">Choose Option</h3>
                        <p class="step-text">Accept instant loan or apply for more with flexible terms.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Trust & Safety Section -->
    <section id="trust" class="trust-section py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Trusted by Thousands</h2>
                <p class="section-subtitle">Your security and privacy are our top priorities</p>
            </div>
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="trust-badge fade-in">
                        <i class="fas fa-university"></i>
                        <h4>Bank-Regulated</h4>
                        <p>RBI-compliant lending platform</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="trust-badge fade-in">
                        <i class="fas fa-lock"></i>
                        <h4>256-bit Encryption</h4>
                        <p>Bank-level security for your data</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="trust-badge fade-in">
                        <i class="fas fa-user-shield"></i>
                        <h4>Data Privacy</h4>
                        <p>Your information is never shared</p>
                    </div>
                </div>
            </div>
            <div class="testimonials">
                <div class="row">
                    <div class="col-md-4">
                        <div class="testimonial-card fade-in">
                            <div class="testimonial-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-text">"Got approved in 5 minutes! The process was so smooth and money was in my account within 2 hours."</p>
                            <div class="testimonial-author">
                                <strong>Rajesh Kumar</strong>
                                <span>Mumbai</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="testimonial-card fade-in">
                            <div class="testimonial-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-text">"Best loan experience ever! No paperwork, instant approval, and transparent pricing. Highly recommended!"</p>
                            <div class="testimonial-author">
                                <strong>Priya Sharma</strong>
                                <span>Delhi</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="testimonial-card fade-in">
                            <div class="testimonial-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-text">"The instant KYC feature is amazing. I got my loan approved while I was still filling the form!"</p>
                            <div class="testimonial-author">
                                <strong>Amit Patel</strong>
                                <span>Bangalore</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section py-5 bg-primary text-white">
        <div class="container text-center">
            <h2 class="cta-title mb-3">Ready to Get Started?</h2>
            <p class="cta-subtitle mb-4">Join thousands of satisfied customers. Get your instant loan now!</p>
            <a href="?module=instant_signup&action=start" class="btn btn-light btn-lg">
                <i class="fas fa-bolt me-2"></i>Get Loan Now
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer py-5 bg-dark text-white">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="footer-brand mb-3">
                        <div class="brand-logo">ZP</div>
                        <span class="brand-text ms-2">FastPay</span>
                    </div>
                    <p class="footer-text">Instant loans made simple. Get approved in minutes, not days.</p>
                </div>
                <div class="col-md-2 mb-4">
                    <h5 class="footer-heading">Company</h5>
                    <ul class="footer-links">
                        <li><a href="#about">About</a></li>
                        <li><a href="#contact">Contact</a></li>
                        <li><a href="#careers">Careers</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4">
                    <h5 class="footer-heading">Legal</h5>
                    <ul class="footer-links">
                        <li><a href="#terms">Terms</a></li>
                        <li><a href="#privacy">Privacy</a></li>
                        <li><a href="#disclaimer">Disclaimer</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5 class="footer-heading">Connect</h5>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    </div>
                    <p class="footer-text mt-3">Email: support@fastpay.in</p>
                </div>
            </div>
            <div class="row mt-4 pt-4 border-top">
                <div class="col-12 text-center">
                    <p class="footer-copyright">&copy; <?= date('Y'); ?> FastPay. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animate counters
        function animateCounter(element) {
            const target = parseInt(element.getAttribute('data-target'));
            const duration = 2000;
            const increment = target / (duration / 16);
            let current = 0;
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target.toLocaleString();
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current).toLocaleString();
                }
            }, 16);
        }

        // Intersection Observer for fade-in animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    if (entry.target.classList.contains('stat-number')) {
                        animateCounter(entry.target);
                    }
                }
            });
        }, observerOptions);

        // Observe all fade-in elements
        document.querySelectorAll('.fade-in, .fade-in-delay, .stat-number').forEach(el => {
            observer.observe(el);
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>

