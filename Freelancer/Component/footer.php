<!-- Footer Section -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                <div class="footer-logo">
                    <img src="../src/logoo.png" width="64px" length="64px" alt="Freelio Logo">
                    <span class="footer-logo-text">Freelio</span>
                </div>
                <p class="footer-about">
                    Connect, collaborate, and create amazing things together. Freelio bridges the gap between talented freelancers and clients worldwide.
                </p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-x-twitter"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                <h5 class="footer-title">For Clients</h5>
                <ul class="footer-links">
                    <li><a href="#"><i class="fas fa-chevron-right"></i> How to Hire</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Browse Freelancers</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Post a Project</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Pricing</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Client Reviews</a></li>
                </ul>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                <h5 class="footer-title">For Freelancers</h5>
                <ul class="footer-links">
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Find Jobs</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Membership</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Freelancer Resources</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Get Certified</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Freelancer Success</a></li>
                </ul>
            </div>
            
            <div class="col-lg-4 col-md-6">
                <h5 class="footer-title">Newsletter</h5>
                <div class="footer-newsletter">
                    <p>Subscribe to our newsletter to get updates on new freelancers, projects, and special offers.</p>
                    <form class="newsletter-form">
                        <input type="email" class="newsletter-input" placeholder="Your email address">
                        <button type="submit" class="newsletter-btn"><i class="fas fa-paper-plane"></i></button>
                    </form>
                    <p class="small">We'll never share your email with anyone else.</p>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="row">
                <div class="col-md-6 text-md-start text-center mb-3 mb-md-0">
                    &copy; 2025 Freelio. All rights reserved.
                </div>
                <div class="col-md-6 text-md-end text-center">
                    <a href="#">Terms of Service</a> | 
                    <a href="#">Privacy Policy</a> | 
                    <a href="#">Cookie Policy</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
    /* Footer Styles */
    .footer {
        background-color: #1a1a1a;
        color: #fff;
        padding: 60px 0 30px;
        position: relative;
    }

    .footer::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--accent));
    }

    .footer-logo {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
    }

    .footer-logo img {
        width: 50px;
        height: 50px;
        margin-right: 10px;
    }

    .footer-logo-text {
        font-size: 24px;
        font-weight: 700;
        color: #fff;
    }

    .footer-about {
        margin-bottom: 20px;
        color: #bbb;
        line-height: 1.6;
    }

    .footer-social {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }

    .footer-social a {
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #333;
        color: #fff;
        transition: all 0.3s ease;
    }

    .footer-social a:hover {
        background-color: var(--primary);
        transform: translateY(-3px);
    }

    .footer-title {
        color: #fff;
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 20px;
        position: relative;
        padding-bottom: 10px;
    }

    .footer-title::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 40px;
        height: 2px;
        background: var(--primary);
    }

    .footer-links {
        list-style: none;
        padding: 0;
    }

    .footer-links li {
        margin-bottom: 12px;
    }

    .footer-links a {
        color: #bbb;
        text-decoration: none;
        transition: all 0.3s ease;
        display: inline-block;
    }

    .footer-links a:hover {
        color: var(--primary);
        transform: translateX(5px);
    }

    .footer-links i {
        margin-right: 8px;
        color: var(--primary);
        width: 20px;
        text-align: center;
    }

    .footer-newsletter {
        margin-bottom: 20px;
    }

    .footer-newsletter p {
        color: #bbb;
        margin-bottom: 15px;
        line-height: 1.6;
    }

    .newsletter-form {
        display: flex;
        margin-bottom: 15px;
    }

    .newsletter-input {
        flex: 1;
        padding: 10px 15px;
        border: none;
        border-radius: 4px 0 0 4px;
        background-color: #333;
        color: #fff;
    }

    .newsletter-input::placeholder {
        color: #999;
    }

    .newsletter-btn {
        background-color: var(--primary);
        color: #fff;
        border: none;
        padding: 0 15px;
        border-radius: 0 4px 4px 0;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .newsletter-btn:hover {
        background-color: var(--accent);
    }

    .footer-bottom {
        border-top: 1px solid #333;
        padding-top: 20px;
        margin-top: 40px;
        text-align: center;
        color: #999;
        font-size: 14px;
    }

    .footer-bottom a {
        color: var(--primary);
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .footer-bottom a:hover {
        color: var(--accent);
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        .footer {
            text-align: center;
        }

        .footer-title::after {
            left: 50%;
            transform: translateX(-50%);
        }

        .footer-social {
            justify-content: center;
        }

        .newsletter-form {
            flex-direction: column;
        }

        .newsletter-input {
            border-radius: 4px;
            margin-bottom: 10px;
        }

        .newsletter-btn {
            border-radius: 4px;
            padding: 10px;
        }
    }
</style>