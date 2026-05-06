<?php
// Database connection and form processing at the top of the file
require_once 'connection.php';

$formSubmitted = false;
$successMessage = '';
$errorMessage = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data and sanitize it
    $name = mysqli_real_escape_string($conp, $_POST['name']);
    $email = mysqli_real_escape_string($conp, $_POST['email']);
    $subject = mysqli_real_escape_string($conp, $_POST['subject']);
    $message = mysqli_real_escape_string($conp, $_POST['message']);

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Invalid email format";
    } else {
        // Prepare the SQL query using prepared statements
        $stmt = $conp->prepare("INSERT INTO contactus (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $subject, $message);

        if ($stmt->execute()) {
            $formSubmitted = true;
            $successMessage = "Thank you for your message! We'll get back to you soon.";
        } else {
            $errorMessage = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Freelio</title>
    <link rel="icon" type="image/png" sizes="720*720"  href="src/logoo.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <script src="https://kit.fontawesome.com/2d4cb77b3b.js" crossorigin="anonymous"></script>
    <style>
        :root {
            --primary: #096B68;
            --accent: #129990;
            --light-bg: #FFFBDE;
            --soft-cyan: #90D1CA;
            --glow: #129990;
            --gray: #6c757d;
            --light-gray: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: white;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        /* Success and error messages */
        .alert {
            padding: 15px;
            margin: 20px auto;
            max-width: 800px;
            border-radius: 6px;
            text-align: center;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Contact Section */
        .contact-section {
            padding: 80px 20px;
            background-color: white;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 40px;
            text-align: center;
            width: 100%;
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            width: 60px;
            height: 3px;
            background: var(--accent);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 40px;
            color: #666;
            font-size: 1rem;
        }
        
        .contact-container {
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            margin-bottom: 50px;
        }
        
        .contact-info {
            flex: 1;
            min-width: 300px;
            background: var(--light-bg);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        
        .contact-form {
            flex: 2;
            min-width: 300px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .info-icon {
            font-size: 1.2rem;
            color: var(--primary);
            margin-right: 15px;
            margin-top: 3px;
        }
        
        .info-content h3 {
            color: var(--primary);
            margin-bottom: 5px;
            font-size: 1.1rem;
        }
        
        .info-content p, .info-content a {
            color: #555;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .info-content a:hover {
            color: var(--accent);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(18, 153, 144, 0.1);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .submit-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(9, 107, 104, 0.2);
        }
        
        .submit-btn:hover {
            background-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(18, 153, 144, 0.3);
        }
        
        /* Map Section */
        .map-section {
            margin-bottom: 50px;
        }
        
        .map-container {
            height: 400px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        
        /* Contact Cards */
        .contact-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 50px;
        }
        
        .contact-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .contact-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
        }
        
        .contact-card-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .contact-card-title {
            color: var(--primary);
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        
        .contact-card-text {
            color: #555;
            margin-bottom: 15px;
        }
        
        .contact-card-link {
            color: var(--accent);
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .contact-card-link:hover {
            color: var(--primary);
        }
        
        /* Business Hours */
        .hours-section {
            background: var(--light-bg);
            padding: 40px;
            border-radius: 10px;
            margin-bottom: 50px;
        }
        
        .hours-title {
            color: var(--primary);
            text-align: center;
            margin-bottom: 25px;
            font-size: 1.5rem;
        }
        
        .hours-list {
            list-style: none;
            padding: 0;
            max-width: 400px;
            margin: 0 auto;
        }
        
        .hours-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(9, 107, 104, 0.1);
        }
        
        .hours-item:last-child {
            border-bottom: none;
        }
        
        .day {
            color: var(--primary);
            font-weight: 500;
        }
        
        .time {
            color: #555;
        }
        
        /* Social Media */
        .social-section {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .social-title {
            color: var(--primary);
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        
        .social-links {
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        .social-link {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--light-bg);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .social-link:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-5px);
        }
        
        @media (max-width: 768px) {
            .section-title {
                font-size: 1.8rem;
            }
            
            .contact-container {
                flex-direction: column;
            }
            
            .contact-info, .contact-form {
                width: 100%;
            }
            
            .map-container {
                height: 300px;
            }
        }
    </style>
</head>
<body>
    <?php include 'Component/header.php'; ?>  
    
    <!-- Contact Section -->
    <section class="contact-section">
        <h1 class="section-title">Contact Us</h1>
        <p class="section-subtitle">We'd love to hear from you! Get in touch with our team for any questions or inquiries.</p>
        
        <?php if ($formSubmitted && $successMessage): ?>
            <div class="alert alert-success">
                <?php echo $successMessage; ?>
            </div>
        <?php elseif ($errorMessage): ?>
            <div class="alert alert-error">
                <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>
        
        <div class="contact-container">
            <div class="contact-info">
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="info-content">
                        <h3>Our Location</h3>
                        <p>123 Business Avenue, Suite 456<br>San Francisco, CA 94107</p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="info-content">
                        <h3>Phone Number</h3>
                        <p><a href="tel:+11234567890">+1 (123) 456-7890</a></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="info-content">
                        <h3>Email Address</h3>
                        <p><a href="mailto:info@freelio.com">info@freelio.com</a></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="info-content">
                        <h3>Working Hours</h3>
                        <p>Monday - Friday: 9am - 6pm<br>Saturday: 10am - 4pm<br>Sunday: Closed</p>
                    </div>
                </div>
            </div>
            
            <?php if (!$formSubmitted): ?>
            <div class="contact-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <div class="form-group">
                        <label for="name" class="form-label">Your Name</label>
                        <input type="text" id="name" name="name" class="form-control" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" id="subject" name="subject" class="form-control" required value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="message" class="form-label">Your Message</label>
                        <textarea id="message" name="message" class="form-control" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="submit-btn">Send Message</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Map Section -->
        <div class="map-section">
            <h2 class="section-title" style="font-size: 1.8rem;">Find Us on Map</h2>
            <div class="map-container">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3153.681129072167!2d-122.4194!3d37.7749!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzfCsDQ2JzI5LjYiTiAxMjLCsDI1JzA5LjkiVw!5e0!3m2!1sen!2sus!4v1620000000000!5m2!1sen!2sus" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
        
        <!-- Contact Cards -->
        <div class="contact-cards">
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 class="contact-card-title">Customer Support</h3>
                <p class="contact-card-text">Our support team is here to help you with any questions.</p>
                <a href="mailto:support@freelio.com" class="contact-card-link">support@freelio.com</a>
            </div>
            
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <h3 class="contact-card-title">Marketing</h3>
                <p class="contact-card-text">For partnership and marketing opportunities.</p>
                <a href="mailto:marketing@freelio.com" class="contact-card-link">marketing@freelio.com</a>
            </div>
            
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <h3 class="contact-card-title">Careers</h3>
                <p class="contact-card-text">Join our growing team of professionals.</p>
                <a href="mailto:careers@freelio.com" class="contact-card-link">careers@freelio.com</a>
            </div>
            
            <div class="contact-card">
                <div class="contact-card-icon">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <h3 class="contact-card-title">Ideas & Feedback</h3>
                <p class="contact-card-text">We value your suggestions to improve our services.</p>
                <a href="mailto:ideas@freelio.com" class="contact-card-link">ideas@freelio.com</a>
            </div>
        </div>
        
        <!-- Business Hours -->
        <div class="hours-section">
            <h3 class="hours-title">Business Hours</h3>
            <ul class="hours-list">
                <li class="hours-item">
                    <span class="day">Monday - Friday</span>
                    <span class="time">9:00 AM - 6:00 PM</span>
                </li>
                <li class="hours-item">
                    <span class="day">Saturday</span>
                    <span class="time">10:00 AM - 4:00 PM</span>
                </li>
                <li class="hours-item">
                    <span class="day">Sunday</span>
                    <span class="time">Closed</span>
                </li>
                <li class="hours-item">
                    <span class="day">Public Holidays</span>
                    <span class="time">Closed</span>
                </li>
            </ul>
        </div>
        
        <!-- Social Media -->
        <div class="social-section">
            <h3 class="social-title">Connect With Us</h3>
            <div class="social-links">
                <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-link"><i class="fab fa-x-twitter"></i></a>
                <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </section>

    <?php include 'Component/footer.php'; ?>
</body>
</html>