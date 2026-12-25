<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to D-GRAM | Digital Gram Panchayat Management System</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main Style -->
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Hero Carousel Styles */
        .hero-carousel {
            position: relative;
            width: 100%;
            height: 400px;
            overflow: hidden;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .carousel-container {
            position: relative;
            width: 100%;
            height: 100%;
        }
        
        .carousel-slide {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 0.5s ease-in-out;
        }
        
        .carousel-slide.active {
            opacity: 1;
        }
        
        .carousel-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .carousel-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.7));
            color: white;
            padding: 2rem;
            text-align: left;
        }
        
        .carousel-overlay h2 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .carousel-overlay p {
            margin: 0;
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .carousel-controls {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 100%;
            display: flex;
            justify-content: space-between;
            padding: 0 1rem;
            pointer-events: none;
        }
        
        .carousel-btn {
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            pointer-events: all;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .carousel-btn:hover {
            background: white;
            transform: scale(1.1);
        }
        
        .carousel-indicators {
            position: absolute;
            bottom: 1rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 0.5rem;
        }
        
        .indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .indicator.active {
            background: white;
            transform: scale(1.2);
        }
        
        .hero-content {
            text-align: center;
            padding: 2rem 0;
        }
        
        /* Schemes Section Styles */
        .schemes-section {
            padding: 4rem 0;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-header h2 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 0.5rem;
        }
        
        .section-header p {
            font-size: 1.1rem;
            color: var(--text-muted);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .schemes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .scheme-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .scheme-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .scheme-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .scheme-content {
            padding: 1.5rem;
        }
        
        .scheme-content h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .scheme-content p {
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .scheme-stats {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .scheme-stats span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-dark);
        }
        
        .scheme-stats i {
            color: var(--primary-blue);
        }

        /* Statistics Section Styles */
        .stats-section {
            padding: 4rem 0;
            background: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary-blue), #1e40af);
            color: white;
            padding: 2rem;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Testimonials Section Styles */
        .testimonials-section {
            padding: 4rem 0;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .testimonial-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .testimonial-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin-bottom: 1rem;
            overflow: hidden;
        }
        
        .testimonial-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .testimonial-content {
            margin-bottom: 1rem;
        }
        
        .testimonial-text {
            font-size: 1rem;
            line-height: 1.6;
            color: var(--text-dark);
            margin-bottom: 1rem;
            font-style: italic;
            position: relative;
            padding-left: 1.5rem;
        }
        
        .testimonial-text::before {
            content: '"';
            position: absolute;
            left: 0;
            top: 0;
            color: var(--primary-blue);
            font-size: 2rem;
            font-style: normal;
        }
        
        .testimonial-text::after {
            content: '"';
            position: absolute;
            left: auto;
            right: 0;
            bottom: 0;
            color: var(--primary-blue);
            font-size: 2rem;
            font-style: normal;
        }
        
        .testimonial-author {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .testimonial-author strong {
            color: var(--text-dark);
            font-size: 1.1rem;
        }
        
        .testimonial-author span {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .testimonial-rating {
            color: #fbbf24;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-carousel {
                height: 300px;
            }
            
            .carousel-overlay {
                padding: 1rem;
            }
            
            .carousel-overlay h2 {
                font-size: 1.5rem;
            }
            
            .schemes-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .section-header h2 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>

    <!-- Hero Header -->
    <header class="main-header">
        <div class="brand-section">
            <img src="img/karnataka_logo.jpg" alt="Government Logo" class="logo-img" style="height: 60px; width: auto;">
            <div class="brand-text">
                <h1>D-GRAM</h1>
                <p>Digital Gram Panchayat Management System</p>
            </div>
        </div>
        <div class="header-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn btn-register-small">Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-login-small">Login</a>
                <a href="register.php" class="btn btn-register-small">Register</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Hero Content with Photo Carousel -->
    <section class="hero-section">
        <div class="hero-carousel">
            <div class="carousel-container">
                <div class="carousel-slide active">
                    <img src="uploads/mgnrega_poster.jpg" alt="MGNREGA" class="carousel-image">
                    <div class="carousel-overlay">
                        <h2>MGNREGA</h2>
                        <p>Employment Guarantee Scheme</p>
                    </div>
                </div>
                <div class="carousel-slide">
                    <img src="uploads/pmay.jpg" alt="PMAY" class="carousel-image">
                    <div class="carousel-overlay">
                        <h2>Pradhan Mantri Awas Yojana</h2>
                        <p>Housing for All</p>
                    </div>
                </div>
                <div class="carousel-slide">
                    <img src="uploads/pds.jpg" alt="PDS" class="carousel-image">
                    <div class="carousel-overlay">
                        <h2>Public Distribution System</h2>
                        <p>Food Security for Citizens</p>
                    </div>
                </div>
                <div class="carousel-slide">
                    <img src="uploads/sbm.jpg" alt="SBM" class="carousel-image">
                    <div class="carousel-overlay">
                        <h2>Swachh Bharat Mission</h2>
                        <p>Clean India Initiative</p>
                    </div>
                </div>
            </div>
            <div class="carousel-controls">
                <button class="carousel-btn prev-btn" onclick="changeSlide(-1)">❮</button>
                <button class="carousel-btn next-btn" onclick="changeSlide(1)">❯</button>
            </div>
            <div class="carousel-indicators">
                <span class="indicator active" onclick="goToSlide(0)"></span>
                <span class="indicator" onclick="goToSlide(1)"></span>
                <span class="indicator" onclick="goToSlide(2)"></span>
                <span class="indicator" onclick="goToSlide(3)"></span>
            </div>
        </div>
        
        <div class="hero-content">
            <div class="hero-titles">
                <h2>Welcome to D-GRAM</h2>
                <h3>Digital Gram Panchayat Management System</h3>
                <p>Empowering <strong>Rural India</strong> through Digital Governance</p>
            </div>
        </div>
    </section>

    <!-- Recent Government Schemes -->
    <section class="schemes-section">
        <div class="container">
            <div class="section-header">
                <h2>Popular Government Schemes</h2>
                <p>Explore the latest government initiatives for rural development</p>
            </div>
            
            <div class="schemes-grid">
                <div class="scheme-card">
                    <img src="uploads/mgnrega_work.jpg" alt="MGNREGA Work" class="scheme-image">
                    <div class="scheme-content">
                        <h3>MGNREGA</h3>
                        <p>Mahatma Gandhi National Rural Employment Guarantee Act</p>
                        <div class="scheme-stats">
                            <span><i class="fa-solid fa-users"></i> 10.5 Crore Beneficiaries</span>
                            <span><i class="fa-solid fa-clock"></i> 100 Days Employment</span>
                        </div>
                    </div>
                </div>
                
                <div class="scheme-card">
                    <img src="uploads/pmay.jpg" alt="PMAY Housing" class="scheme-image">
                    <div class="scheme-content">
                        <h3>PMAY</h3>
                        <p>Pradhan Mantri Awas Yojana - Housing for All</p>
                        <div class="scheme-stats">
                            <span><i class="fa-solid fa-home"></i> 1.2 Crore Houses</span>
                            <span><i class="fa-solid fa-indian-rupee-sign"></i> 2.5 Lakh Subsidy</span>
                        </div>
                    </div>
                </div>
                
                <div class="scheme-card">
                    <img src="uploads/pds.jpg" alt="PDS Food" class="scheme-image">
                    <div class="scheme-content">
                        <h3>PDS</h3>
                        <p>Public Distribution System - Food Security</p>
                        <div class="scheme-stats">
                            <span><i class="fa-solid fa-bowl-food"></i> 80 Crore People</span>
                            <span><i class="fa-solid fa-wheat-awn"></i> 5 Kg Wheat/Month</span>
                        </div>
                    </div>
                </div>
                
                <div class="scheme-card">
                    <img src="uploads/sbm.jpg" alt="Swachh Bharat" class="scheme-image">
                    <div class="scheme-content">
                        <h3>Swachh Bharat Mission</h3>
                        <p>Clean India Initiative - Sanitation for All</p>
                        <div class="scheme-stats">
                            <span><i class="fa-solid fa-toilet"></i> 11 Crore Toilets</span>
                            <span><i class="fa-solid fa-leaf"></i> Clean Villages</span>
                        </div>
                    </div>
                </div>
                
                <div class="scheme-card">
                    <img src="uploads/jjm.jpg" alt="JJM" class="scheme-image">
                    <div class="scheme-content">
                        <h3>Jan Dhan Yojana</h3>
                        <p>Women's Self Help Group - Financial Empowerment</p>
                        <div class="scheme-stats">
                            <span><i class="fa-solid fa-hand-holding-dollar"></i> 2.5 Crore SHGs</span>
                            <span><i class="fa-solid fa-people-group"></i> 50 Lakh Women</span>
                        </div>
                    </div>
                </div>
                
                <div class="scheme-card">
                    <img src="uploads/pmuy.jpg" alt="PM Kisan" class="scheme-image">
                    <div class="scheme-content">
                        <h3>PM Kisan Samman Nidhi</h3>
                        <p>Farmer's Income Support Scheme</p>
                        <div class="scheme-stats">
                            <span><i class="fa-solid fa-seedling"></i> 12 Crore Farmers</span>
                            <span><i class="fa-solid fa-coins"></i> 6000 Cr Support</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Spacing -->
    <div style="height: 4rem; background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.02));"></div>

    <!-- Features & Action Bar -->
    <section class="container">
        <div class="features-action-bar">
            <div class="features-list">
                <div class="feature-item">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Efficient Services</span>
                </div>
                <div class="feature-item">
                    <i class="fa-solid fa-users"></i>
                    <span>Citizen Participation</span>
                </div>
                <div class="feature-item">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Transparent Administration</span>
                </div>
                <div class="feature-item">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Secure & Reliable</span>
                </div>
            </div>
            <div class="actions-large">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="btn btn-large btn-orange">Login</a>
                    <a href="register.php" class="btn btn-large btn-green">Register</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-large btn-green">Go to Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section">
        <div class="container">
            <div class="section-header">
                <h2>Citizen Voices</h2>
                <p>Real stories from people benefiting from D-GRAM services</p>
            </div>
            
            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <div class="testimonial-avatar">
                        <img src="https://ui-avatars.com/api/?name=Ramesh&background=004a99&color=fff" alt="Ramesh">
                    </div>
                    <div class="testimonial-content">
                        <div class="testimonial-text">
                            "D-GRAM made applying for my building permit so easy. I submitted everything online and got approval within days!"
                        </div>
                        <div class="testimonial-author">
                            <strong>Ramesh Kumar</strong>
                            <span>Farmer, Village Doddaballapur</span>
                        </div>
                        <div class="testimonial-rating">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-avatar">
                        <img src="https://ui-avatars.com/api/?name=Lakshmi&background=48bb78&color=fff" alt="Lakshmi">
                    </div>
                    <div class="testimonial-content">
                        <div class="testimonial-text">
                            "The tax payment system is transparent and efficient. I can track all my payments and download receipts instantly."
                        </div>
                        <div class="testimonial-author">
                            <strong>Lakshmi Devi</strong>
                            <span>Small Business Owner</span>
                        </div>
                        <div class="testimonial-rating">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-avatar">
                        <img src="https://ui-avatars.com/api/?name=Anand&background=4299e1&color=fff" alt="Anand">
                    </div>
                    <div class="testimonial-content">
                        <div class="testimonial-text">
                            "I filed a complaint about road damage and it was resolved within 48 hours. The system works perfectly!"
                        </div>
                        <div class="testimonial-author">
                            <strong>Anand Patel</strong>
                            <span>Village Elder</span>
                        </div>
                        <div class="testimonial-rating">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.9rem;">
        <p>&copy; <?php echo date('Y'); ?> Digital Gram Panchayat Management System. All rights reserved.</p>
    </footer>

    <script>
        let currentSlide = 0;
        const slides = document.querySelectorAll('.carousel-slide');
        const indicators = document.querySelectorAll('.indicator');
        const totalSlides = slides.length;

        function showSlide(index) {
            slides.forEach(slide => slide.classList.remove('active'));
            indicators.forEach(indicator => indicator.classList.remove('active'));
            
            slides[index].classList.add('active');
            indicators[index].classList.add('active');
            currentSlide = index;
        }

        function changeSlide(direction) {
            currentSlide += direction;
            
            if (currentSlide < 0) {
                currentSlide = totalSlides - 1;
            } else if (currentSlide >= totalSlides) {
                currentSlide = 0;
            }
            
            showSlide(currentSlide);
        }

        function goToSlide(index) {
            currentSlide = index;
            showSlide(currentSlide);
        }

        // Auto-advance carousel
        setInterval(() => {
            changeSlide(1);
        }, 5000);

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') {
                changeSlide(-1);
            } else if (e.key === 'ArrowRight') {
                changeSlide(1);
            }
        });

        // Touch/swipe support for mobile
        let touchStartX = 0;
        let touchEndX = 0;

        document.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        });

        document.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });

        function handleSwipe() {
            if (touchEndX < touchStartX - 50) {
                changeSlide(1);
            } else if (touchEndX > touchStartX + 50) {
                changeSlide(-1);
            }
        }

        // Animated Counter
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-target'));
                const duration = 2000;
                const increment = target / (duration / 16);
                let current = 0;
                
                const updateCounter = () => {
                    current += increment;
                    if (current < target) {
                        counter.textContent = Math.floor(current).toLocaleString();
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                };
                
                updateCounter();
            });
        }

        // Intersection Observer for counter animation
        const observerOptions = {
            threshold: 0.5,
            rootMargin: '0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounters();
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        const statsSection = document.querySelector('.stats-section');
        if (statsSection) {
            observer.observe(statsSection);
        }
    </script>

</body>
</html>
