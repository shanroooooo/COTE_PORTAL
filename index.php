<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $isLoggedIn ? $_SESSION['user_role'] : null;

// Remove automatic redirect - let users view the landing page even when logged in
// They can navigate to their dashboard using the navigation
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CTU-Daanbantayan Online Tutoring Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="landing-body">
    <!-- Animated Background -->
    <div class="landing-background">
        <div class="grid-overlay"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container">
            <a class="navbar-brand-modern" href="index.php">
                <img src="assets/images/ctu-logo.png" alt="CTU Logo" class="ctu-logo-nav">
                <span class="brand-text">CoTE Tutoring Portal</span>
            </a>
            <button class="navbar-toggler-modern d-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link-modern" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link-modern" href="#subjects">Programs</a>
                    </li>   
                    <li class="nav-item">
                        <a class="nav-link-modern" href="#about">About</a>
                    </li>
                    <?php if ($isLoggedIn): ?>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="<?php echo $userRole; ?>/dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn-modern-primary" href="register.php">Get Started</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section-modern">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="hero-title">
                            Connect with Expert Tutors
                            <span class="text-gradient">1-on-1</span>
                        </h1>
                        <p class="hero-description">
                            Join College of Technology and Engeneering within CTU-Daanbantayan's premier online tutoring platform. Get personalized  support from verified tutors and excel in your academic journey.
                        </p>
                        <div class="hero-buttons">
                            <a href="register.php?role=student" class="btn-hero-primary">
                                <i class="fas fa-user-graduate me-2"></i>
                                <span>Start Learning</span>
                                <div class="btn-glow"></div>
                            </a>
                            <a href="register.php?role=tutor" class="btn-hero-secondary">
                                <i class="fas fa-chalkboard-teacher me-2"></i>
                                <span>Become a Tutor</span>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-visual">
                        <div class="hero-card-modern">
                            <div class="card-header-modern">
                                <div class="tutor-info">
                                    <div class="tutor-avatar">
                                        <i class="fas fa-laptop-code"></i>
                                    </div>
                                    <div class="tutor-details">
                                        <h4 class="tutor-name">Sir Bamzkie</h4>
                                        <p class="tutor-specialty">BSIT Part Timer</p>
                                    </div>
                                    <div class="status-indicator">
                                        <span class="status-dot"></span>
                                        <span class="status-text">Online</span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-content-modern">
                                <div class="message-container">
                                    <div class="message-bubble-modern">
                                        <p>"Let's debug this JavaScript function together..."</p>
                                    </div>
                                    <div class="message-actions">
                                        <button class="action-btn">
                                            <i class="fas fa-code"></i>
                                        </button>
                                        <button class="action-btn">
                                            <i class="fas fa-terminal"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="typing-indicator-modern">
                                    <span class="typing-dot"></span>
                                    <span class="typing-dot"></span>
                                    <span class="typing-dot"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- Features Section -->
    <section id="features" class="features-section-modern" style="scroll-margin-top: 100px;">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="section-title-modern">Why Choose Our Platform?</h2>
                    <p class="section-subtitle-modern">Experience the future of online education with our comprehensive tutoring solution</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-search"></i>
                        </div>
                        <h4 class="feature-title-modern">Smart Search</h4>
                        <p class="feature-description-modern">Find the perfect tutor with advanced filtering by subject, availability, and ratings</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <h4 class="feature-title-modern">Easy Booking</h4>
                        <p class="feature-description-modern">Schedule sessions seamlessly with our integrated calendar system</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card-modern">
                        <div class="feature-icon-modern">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="feature-title-modern">Progress Tracking</h4>
                        <p class="feature-description-modern">Monitor your learning journey with detailed analytics and reports</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Subjects Section -->
    <section id="subjects" class="py-5 bg-light" style="scroll-margin-top: 100px;">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="display-5 fw-bold mb-3">Programs We Cover</h2>
                    <p class="lead text-muted">Expert tutoring across all major disciplines</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-calculator fa-2x text-primary mb-2"></i>
                        <h6>BSIT</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-atom fa-2x text-primary mb-2"></i>
                        <h6>BSIE</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-flask fa-2x text-primary mb-2"></i>
                        <h6>BIT-AUTO</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-dna fa-2x text-primary mb-2"></i>
                        <h6>BIT-ELEX</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-laptop-code fa-2x text-primary mb-2"></i>
                        <h6>BSHM</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-cogs fa-2x text-primary mb-2"></i>
                        <h6>BSFI</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-database fa-2x text-primary mb-2"></i>
                        <h6>BIT-COMP</h6>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="subject-card text-center p-3">
                        <i class="fas fa-plus-circle fa-2x text-primary mb-2"></i>
                        <h6>And More...</h6>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about-section-modern" style="scroll-margin-top: 100px;">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="section-title-modern">About CTU-Daanbantayan Tutoring Portal</h2>
                    <p class="section-subtitle-modern">Empowering students through personalized education within College of Technology and Engineering</p>
                </div>
            </div>
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4">
                    <div class="about-content-modern">
                        <h3 class="about-title-modern">Our Mission</h3>
                        <p class="about-description-modern">
                            At Cebu Technological University - Daanbantayan Campus, we believe that every student deserves access to quality education and personalized support. Our online tutoring platform bridges the gap between students and expert tutors, creating an environment where learning thrives.
                        </p>
                        <p class="about-description-modern">
                            We're committed to providing students with the tools, and guidance they need to excel academically and prepare for successful careers within College of Technology in Engineering.
                        </p>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <span class="about-feature-text">Verified Tutors</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <span class="about-feature-text">24/7 Support</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <span class="about-feature-text">Flexible Scheduling</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <span class="about-feature-text">Progress Tracking</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="about-cards-modern">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="about-card-modern card-1">
                                    <i class="fas fa-graduation-cap"></i>
                                    <h5>Academic Excellence</h5>
                                    <p>Supporting student success through quality education</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="about-card-modern card-2">
                                    <i class="fas fa-users"></i>
                                    <h5>Community</h5>
                                    <p>Building a supportive learning community</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="about-card-modern card-3">
                                    <i class="fas fa-lightbulb"></i>
                                    <h5>Innovation</h5>
                                    <p>Embracing technology for better learning</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="about-card-modern card-4">
                                    <i class="fas fa-chart-line"></i>
                                    <h5>Growth</h5>
                                    <p>Continuous improvement and development</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Values Section -->
            <div class="row mt-5">
                <div class="col-12">
                    <h3 class="section-title-modern text-center mb-5">Our Core Values</h3>
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="value-item-modern">
                                <div class="value-icon-modern">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <h5 class="value-title-modern">Passion for Learning</h5>
                                <p class="value-description-modern">We foster a love for learning and curiosity that drives academic success.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="value-item-modern">
                                <div class="value-icon-modern">
                                    <i class="fas fa-handshake"></i>
                                </div>
                                <h5 class="value-title-modern">Integrity</h5>
                                <p class="value-description-modern">We maintain the highest standards of academic honesty and ethical conduct.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="value-item-modern">
                                <div class="value-icon-modern">
                                    <i class="fas fa-star"></i>
                                </div>
                                <h5 class="value-title-modern">Excellence</h5>
                                <p class="value-description-modern">We strive for excellence in everything we do, from teaching to student support.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container text-center">
            <h2 class="display-5 fw-bold mb-3">Ready to Get Started?</h2>
            <p class="lead mb-4">Join our platform today!</p>
            <a href="register.php" class="btn btn-warning btn-lg px-5">
                <i class="fas fa-rocket me-2"></i>Get Started Now
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Cebu Technological University</h5>
                    <p class="text-muted">Daanbantayan Campus</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted">&copy; 2024 CTU Tutoring Portal. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Navbar scroll effect and active navigation
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar-modern');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
            
            // Update active navigation link
            const sections = document.querySelectorAll('section[id]');
            const navLinks = document.querySelectorAll('.nav-link-modern[href^="#"]');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop - 150;
                const sectionHeight = section.offsetHeight;
                if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
                    current = section.getAttribute('id');
                }
            });
            
            navLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + current) {
                    link.classList.add('active');
                }
            });
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault(); // Always prevent default for anchor links
                const targetId = this.getAttribute('href');
                const target = document.querySelector(targetId);
                
                console.log('Navigation clicked:', targetId, 'Target found:', !!target);
                
                if (target) {
                    const navbarHeight = document.querySelector('.navbar-modern').offsetHeight;
                    const targetPosition = target.offsetTop - navbarHeight - 20;
                    
                    console.log('Scrolling to position:', targetPosition);
                    
                    // Check if smooth scrolling is supported
                    if ('scrollBehavior' in document.documentElement.style) {
                        window.scrollTo({
                            top: targetPosition,
                            behavior: 'smooth'
                        });
                    } else {
                        // Fallback for older browsers
                        window.scrollTo(0, targetPosition);
                    }
                    
                    // Close mobile menu if open
                    const navbarCollapse = document.querySelector('.navbar-collapse');
                    if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                        const navbarToggler = document.querySelector('.navbar-toggler-modern');
                        if (navbarToggler) {
                            navbarToggler.click();
                        }
                    }
                } else {
                    console.error('Target section not found:', targetId);
                    // If target doesn't exist, scroll to top
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });

        // Parallax effect for floating shapes
        window.addEventListener('mousemove', function(e) {
            const shapes = document.querySelectorAll('.floating-icon');
            const x = e.clientX / window.innerWidth;
            const y = e.clientY / window.innerHeight;
            
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 0.5;
                const xPos = (x - 0.5) * speed * 20;
                const yPos = (y - 0.5) * speed * 20;
                
                shape.style.transform = `translate(${xPos}px, ${yPos}px)`;
            });
        });

        // Typing animation for hero card
        function startTypingAnimation() {
            const typingIndicator = document.querySelector('.typing-indicator');
            if (typingIndicator) {
                setInterval(() => {
                    typingIndicator.style.opacity = '0';
                    setTimeout(() => {
                        typingIndicator.style.opacity = '1';
                    }, 2000);
                }, 5000);
            }
        }

        // Test function to verify sections exist
        function testSections() {
            console.log('Testing sections:');
            console.log('About section:', document.querySelector('#about'));
            console.log('Features section:', document.querySelector('#features'));
            console.log('Subjects section:', document.querySelector('#subjects'));
        }

        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            testSections();
            startTypingAnimation();
            
            // Add entrance animations to elements as they come into view
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            // Observe elements for animation
            document.querySelectorAll('.feature-card, .subject-card, .stat-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(el);
            });
        });

        // Removed problematic JavaScript hover effects to prevent flickering
        // CSS transitions now handle all hover effects smoothly
    </script>
</body>
</html>
