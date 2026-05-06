<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720"  href="src/logoo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: white;
            color: #333;
        }
        /* Enhanced Button Styles */
        .btn-custom {
            background-color: var(--primary);
            color: white;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            border: none;
            box-shadow: 0 4px 15px rgba(9, 107, 104, 0.3);
            z-index: 1;
        }
        .btn-custom:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(18, 153, 144, 0.4);
        }
        .btn-custom:active {
            transform: translateY(1px);
            box-shadow: 0 2px 10px rgba(9, 107, 104, 0.3);
        }
        .btn-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.3),
                transparent
            );
            transition: 0.5s;
            z-index: -1;
        }

        .btn-custom:hover::before {
            left: 100%;
        }

        .btn-custom::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn-custom:focus:not(:active)::after {
            animation: ripple 0.6s ease-out;
        }

        /* Outline Button Styles */
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .btn-outline:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(9, 107, 104, 0.1);
            background-color: rgba(18, 153, 144, 0.05);
        }

        .btn-outline:active {
            transform: translateY(1px);
        }

        .btn-outline::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(18, 153, 144, 0.1);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn-outline:focus:not(:active)::after {
            animation: ripple 0.6s ease-out;
        }

        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0.5;
            }
            100% {
                transform: scale(20, 20);
                opacity: 0;
            }
        }

        /* Pulse Animation */
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(18, 153, 144, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(18, 153, 144, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(18, 153, 144, 0);
            }
        }

        .btn-pulse {
            animation: pulse 2s infinite;
        }

        .btn-pulse:hover {
            animation: none;
        }

        /* Hero Section with Video Background */     
        .hero-section {
            position: relative;
            height: 100vh;
            min-height: 600px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow: hidden;
        }
        
        .video-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
        }

        .video-background video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            pointer-events: none;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            padding: 2rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .text-light {
            color: white;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                min-height: 500px;
            }
            
            .hero-content {
                padding: 1rem;
            }
        }

        /* Feature Cards */
        .feature-card {
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 
                        0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .feature-img-container {
            position: relative;
            overflow: hidden;
            height: 250px;
        }

        .feature-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .feature-card:hover .feature-img {
            transform: scale(1.05);
        }

        .feature-content {
            padding: 25px;
            background: white;
            flex-grow: 1;
        }

        .feature-title {
            color: var(--primary);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .feature-title::after {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            background: var(--accent);
            bottom: -8px;
            left: 0;
            transition: width 0.3s ease;
        }

        .feature-card:hover .feature-title::after {
            width: 100%;
        }

        .feature-text {
            color: #555;
            margin-bottom: 20px;
        }

        .feature-link {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .feature-link:hover {
            color: var(--accent);
            transform: translateX(5px);
        }

        .feature-link i {
            margin-left: 5px;
            transition: transform 0.3s ease;
        }

        .feature-link:hover i {
            transform: translateX(3px);
        }

        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 50px;
            text-align: center;
            width: 100%;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .section-title::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--accent);
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 50px;
            color: #666;
            font-size: 1.1rem;
        }

        /* How It Works Section */
        .how-it-works {
            position: relative;
            padding: 100px 0 140px; /* Increased bottom padding */
            background-color: #f9f9f9;
        }

        .process-container {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
            padding-bottom: 40px;
        }

        .process-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin-top: 60px;
        }

        .process-step {
            position: relative;
            width: 30%;
            text-align: center;
            z-index: 1;
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .process-step.animate {
            opacity: 1;
            transform: translateY(0);
        }

        .step-number {
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            background-color: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            box-shadow: 0 10px 20px rgba(9, 107, 104, 0.2);
            transition: all 0.3s ease;
        }

        .process-step:hover .step-number {
            transform: scale(1.1);
            background-color: var(--accent);
        }

        .step-content {
            background: white;
            padding: 30px 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            height: 100%;
        }

        .process-step:hover .step-content {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        .step-title {
            color: var(--primary);
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 1.3rem;
        }

        .step-description {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
        }

        .process-line {
            position: absolute;
            top: 30px;
            left: 15%;
            width: 70%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            z-index: 0;
        }

        .process-line::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            animation: processLine 3s ease-in-out infinite;
        }

        @keyframes processLine {
            0% { width: 0%; }
            100% { width: 100%; }
        }

        .step-icon {
            font-size: 40px;
            color: var(--primary);
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .process-step:hover .step-icon {
            color: var(--accent);
            transform: scale(1.1);
        }

        /* Button Container in How It Works */
        .how-it-works-btn-container {
            margin-top: 80px; /* Increased margin */
            text-align: center;
            padding-top: 30px;
        }

        /* Feedback Section */
        .feedback-section {
            padding: 80px 0;
            background-color: var(--light-bg);
        }

        /* Scroll Animation */
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .process-steps {
                flex-direction: column;
                align-items: center;
            }
            
            .process-step {
                width: 90%;
                margin-bottom: 40px;
            }
            
            .process-line {
                display: none;
            }

            .section-title {
                font-size: 2rem;
            }

            .how-it-works-btn-container {
                margin-top: 50px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
       <?php include 'component/header.php'; ?>  
    <!-- Hero Section with Video Background -->
    <section class="hero-section">
        <div class="video-background">
            <video autoplay muted loop playsinline style="pointer-events: none;">
                <source src="src/bg2.mp4" type="video/mp4">
                Your browser does not support HTML5 video.
            </video>
        </div>
        <div class="hero-content text-center">
            <h1 class="fw-bold text-3xl md:text-5xl">Work Your Way</h1>
            <p class="mt-3 text-light">Connect with top-tier freelancers and bring your ideas to life.</p>
            <a href="user/login.php" class="btn btn-custom btn-pulse mt-3">Join us now</a>
        </div>
    </section>

    <!-- Features Section -->
    <section class="container py-5 my-5">
        <h2 class="section-title fade-in">Our Services</h2>
        <p class="section-subtitle fade-in">Discover the wide range of professional services offered by our talented freelancers</p>
        
        <div class="row g-4">
            <!-- Tech & Development -->
            <div class="col-lg-6">
                <div class="feature-card fade-in">
                    <div class="feature-img-container">
                        <img src="src/image1.jpeg" class="feature-img" alt="Tech & Development">
                    </div>
                    <div class="feature-content">
                        <h3 class="feature-title">Tech & Development</h3>
                        <p class="feature-text">Build and maintain websites, apps, and software solutions tailored to your needs. From front-end design to back-end functionality, expert developers provide scalable and secure tech services.</p>
                        <a href="#" class="feature-link">
                            Explore services
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Design & Creative -->
            <div class="col-lg-6">
                <div class="feature-card fade-in">
                    <div class="feature-img-container">
                        <img src="src/image2.jpeg" class="feature-img" alt="Design & Creative">
                    </div>
                    <div class="feature-content">
                        <h3 class="feature-title">Design & Creative</h3>
                        <p class="feature-text">Bring your ideas to life with visually compelling designs. Freelancers in this category specialize in branding, graphics, illustrations, and digital content that make your business stand out.</p>
                        <a href="#" class="feature-link">
                            View portfolio
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Writing & Translation -->
            <div class="col-lg-6">
                <div class="feature-card fade-in">
                    <div class="feature-img-container">
                        <img src="src/image3.jpeg" class="feature-img" alt="Writing & Translation">
                    </div>
                    <div class="feature-content">
                        <h3 class="feature-title">Writing & Translation</h3>
                        <p class="feature-text">Communicate clearly and professionally with high-quality content, copywriting, and multilingual translation services. Perfect for websites, marketing, technical docs, and global reach.</p>
                        <a href="#" class="feature-link">
                            Find writers
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Business & Admin Support -->
            <div class="col-lg-6">
                <div class="feature-card fade-in">
                    <div class="feature-img-container">
                        <img src="src/image4.jpeg" class="feature-img" alt="Business Support">
                    </div>
                    <div class="feature-content">
                        <h3 class="feature-title">Business & Admin Support</h3>
                        <p class="feature-text">Stay organized and efficient with reliable virtual assistance, data entry, customer support, and project coordination. Ideal for streamlining daily operations and boosting productivity.</p>
                        <a href="#" class="feature-link">
                            Get support
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Feedback Section -->
    <section class="py-5" style="background-color: var(--light-bg);">
        <div class="text-center mb-4">
            <h6 class="fw-semibold">Feedbacks</h6>
        </div>
        <div class="container text-center">
            <p class="text-lg">"Good work workworkwokworkworkworkworkworkwork"</p>
            <div class="mt-3">
                <img src="https://via.placeholder.com/40" class="rounded-circle" alt="User">
                <p class="mt-2">Name</p>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works">
        <div class="container">
            <h2 class="section-title fade-in">How Freelio Works</h2>
            <p class="section-subtitle fade-in">Getting your projects done has never been easier. Follow these simple steps to connect with top freelancers or start earning as a service provider.</p>
            
            <div class="process-container">
                <div class="process-line"></div>
                <div class="process-steps">
                    <!-- Step 1 -->
                    <div class="process-step fade-in">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <div class="step-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3 class="step-title">Find Your Service</h3>
                            <p class="step-description">
                                Browse through our extensive categories or use the search function to find the perfect service for your needs. Filter by skills, ratings, and budget.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Step 2 -->
                    <div class="process-step fade-in">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <div class="step-icon">
                                <i class="fas fa-handshake"></i>
                            </div>
                            <h3 class="step-title">Hire a Freelancer</h3>
                            <p class="step-description">
                                Review freelancer profiles, portfolios, and client feedback. Send a request with your project details and agree on terms before work begins.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Step 3 -->
                    <div class="process-step fade-in">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <div class="step-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h3 class="step-title">Complete & Pay</h3>
                            <p class="step-description">
                                Our secure payment system holds funds until you approve the work. Release payment when satisfied or request revisions if needed.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Button container with increased spacing -->
                <div class="how-it-works-btn-container">
                    <a href="user/userregister.php" class="btn btn-custom btn-pulse btn-lg">Get Started Now</a>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Scroll animation function
        function animateOnScroll() {
            const elements = document.querySelectorAll('.fade-in');
            
            elements.forEach(element => {
                const elementPosition = element.getBoundingClientRect().top;
                const screenPosition = window.innerHeight / 1.2;
                
                if(elementPosition < screenPosition) {
                    element.classList.add('visible');
                }
            });
        }

        // Initialize animation on load
        window.addEventListener('load', animateOnScroll);
        
        // Animate on scroll
        window.addEventListener('scroll', animateOnScroll);

        // Animate process steps sequentially
        document.addEventListener('DOMContentLoaded', function() {
            const steps = document.querySelectorAll('.process-step');
            
            function animateSteps() {
                steps.forEach((step, index) => {
                    setTimeout(() => {
                        step.classList.add('animate');
                    }, index * 300);
                });
            }

            // Check if steps are already in view on load
            const firstStep = steps[0];
            if (firstStep) {
                const firstStepPosition = firstStep.getBoundingClientRect().top;
                const screenPosition = window.innerHeight / 1.2;
                
                if(firstStepPosition < screenPosition) {
                    animateSteps();
                }
            }

            // Animate steps when scrolling to them
            window.addEventListener('scroll', function() {
                if (steps.length > 0) {
                    const firstStep = steps[0];
                    const firstStepPosition = firstStep.getBoundingClientRect().top;
                    const screenPosition = window.innerHeight / 1.2;
                    
                    if(firstStepPosition < screenPosition && !firstStep.classList.contains('animate')) {
                        animateSteps();
                    }
                }
            });
        });
    </script>
    <?php include './component/footer.php'; ?> 
</body>
</html>