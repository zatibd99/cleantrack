<?php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>CleanTrack - Smart Waste Collection System Malaysia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Swiper CSS for slider -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        /* Additional Landing Page Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: #ffffff;
            min-height: 100vh;
            display: block;
            color: #333333;
            line-height: 1.5;
        }

        /* Better color palette - more accessible */
        :root {
            --primary: #2e7d32;
            --primary-light: #4caf50;
            --primary-soft: #e8f5e9;
            --secondary: #1976d2;
            --text-dark: #1e293b;
            --text-medium: #334155;
            --text-light: #64748b;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --border: #e2e8f0;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        /* Typography */
        h1, h2, h3, h4 {
            color: var(--text-dark);
            line-height: 1.3;
        }

        p {
            color: var(--text-medium);
        }

        /* ============================================ */
        /* MODERN NAVIGATION STYLES */
        /* ============================================ */
        
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 4%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(12px);
            padding: 0.7rem 4%;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo i {
            font-size: 1.8rem;
            color: var(--primary);
            transition: transform 0.3s ease;
        }

        .logo:hover i {
            transform: scale(1.05);
        }

        .logo h2 {
            color: var(--text-dark);
            font-size: 1.3rem;
            font-weight: 700;
        }

        .logo span {
            color: var(--text-light);
            font-size: 0.7rem;
            display: block;
        }

        .nav-links {
            display: flex;
            gap: 1.8rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s;
            position: relative;
            padding: 0.5rem 0;
        }

        .nav-links a:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-links a:hover:after {
            width: 100%;
        }

        .nav-links a:hover {
            color: var(--primary);
            transform: translateY(-1px);
        }

        .nav-links a.active {
            color: var(--primary);
        }

        .nav-links a.active:after {
            width: 100%;
        }

        .btn-login {
            background: var(--primary);
            color: white !important;
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .btn-login:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }

        .btn-login:after {
            display: none;
        }

        .btn-login:last-child {
            background: #1976d2;
        }

        .btn-login:last-child:hover {
            background: #1565c0;
            box-shadow: 0 4px 12px rgba(25, 118, 210, 0.3);
        }

        .mobile-menu-btn {
            display: none;
            font-size: 1.5rem;
            color: var(--text-dark);
            cursor: pointer;
            background: none;
            border: none;
            padding: 0.5rem;
            transition: all 0.3s;
            border-radius: 8px;
        }

        .mobile-menu-btn:hover {
            background: var(--primary-soft);
            color: var(--primary);
        }

        /* ============================================ */
        /* HERO SECTION */
        /* ============================================ */
        
        .hero {
            background: linear-gradient(135deg, #f8fafc 0%, #e8f5e9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 0 4%;
            margin-top: 60px;
        }

        .hero-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .hero-text {
            flex: 1;
            padding-right: 2rem;
        }

        .hero-text h1 {
            font-size: 2.8rem;
            margin-bottom: 1.2rem;
            line-height: 1.2;
            color: var(--text-dark);
        }

        .hero-text p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            color: var(--text-medium);
            max-width: 600px;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.9rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: var(--shadow);
        }

        .btn-primary:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: transparent;
            color: var(--primary);
            padding: 0.9rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            border: 2px solid var(--primary);
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: var(--primary-soft);
            transform: translateY(-2px);
        }

        .hero-slider {
            flex: 1;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 35px -10px rgba(0,0,0,0.15);
        }

        .swiper {
            width: 100%;
            height: 400px;
            border-radius: 24px;
        }

        .swiper-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .swiper-pagination-bullet {
            background: white;
            opacity: 0.7;
        }

        .swiper-pagination-bullet-active {
            background: var(--primary);
        }

        .swiper-button-next,
        .swiper-button-prev {
            color: white;
            background: rgba(0,0,0,0.3);
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }

        .swiper-button-next:after,
        .swiper-button-prev:after {
            font-size: 1.2rem;
        }

        .swiper-button-next:hover,
        .swiper-button-prev:hover {
            background: var(--primary);
        }

        /* Features Section */
        .features {
            padding: 4rem 4%;
            background: var(--bg-white);
        }

        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title h2 {
            font-size: 2.2rem;
            color: var(--text-dark);
            margin-bottom: 0.8rem;
        }

        .section-title p {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.8rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            padding: 2rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.03);
            text-align: center;
            transition: all 0.3s;
            border: 1px solid var(--border);
            background: var(--bg-white);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(46, 125, 50, 0.1);
            border-color: var(--primary-light);
        }

        .feature-card i {
            font-size: 2.8rem;
            color: var(--primary);
            margin-bottom: 1.2rem;
        }

        .feature-card h3 {
            font-size: 1.4rem;
            color: var(--text-dark);
            margin-bottom: 0.8rem;
        }

        .feature-card p {
            color: var(--text-light);
            line-height: 1.6;
            font-size: 0.95rem;
        }

        /* How It Works */
        .how-it-works {
            padding: 4rem 4%;
            background: var(--bg-light);
        }

        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .step {
            text-align: center;
            position: relative;
            padding: 1.5rem;
        }

        .step-number {
            width: 48px;
            height: 48px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            font-weight: bold;
            margin: 0 auto 1.2rem;
        }

        .step h3 {
            font-size: 1.3rem;
            color: var(--text-dark);
            margin-bottom: 0.8rem;
        }

        .step p {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* About Us Section - CENTERED */
        .about {
            padding: 5rem 4%;
            background: var(--bg-white);
            text-align: center;
        }

        .about-content {
            max-width: 900px;
            margin: 0 auto;
        }

        .about-text h3 {
            font-size: 2.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            position: relative;
            display: inline-block;
            padding-bottom: 0.75rem;
        }

        .about-text h3:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--primary);
            border-radius: 2px;
        }

        .about-text p {
            color: var(--text-medium);
            line-height: 1.8;
            margin-bottom: 1.5rem;
            font-size: 1.05rem;
            font-weight: 400;
            letter-spacing: 0.01em;
            text-align: center;
        }

        .about-text p:first-of-type {
            font-size: 1.1rem;
            font-weight: 400;
            color: var(--text-dark);
        }

        .about-stats {
            display: flex;
            gap: 2rem;
            margin-top: 2rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .stat {
            text-align: center;
            position: relative;
            padding: 1.5rem;
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border-radius: 24px;
            box-shadow: 
                0 15px 30px rgba(46, 125, 50, 0.15),
                0 5px 15px rgba(0, 0, 0, 0.08),
                inset 0 -3px 0 rgba(46, 125, 50, 0.2),
                inset 0 2px 0 rgba(255, 255, 255, 0.8);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(255, 255, 255, 0.5);
            min-width: 130px;
            backdrop-filter: blur(5px);
        }

        .stat:hover {
            transform: translateY(-10px) perspective(800px) rotateX(0deg) scale(1.03);
            box-shadow: 
                0 25px 40px rgba(46, 125, 50, 0.25),
                0 10px 20px rgba(0, 0, 0, 0.12),
                inset 0 -3px 0 var(--primary),
                inset 0 2px 0 rgba(255, 255, 255, 0.9);
        }

        .stat h4 {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 0.3rem;
            line-height: 1.1;
        }

        .stat p {
            color: var(--text-dark);
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0;
        }

        /* Coverage Areas - PAHANG ONLY (4 CARDS) */
        .coverage {
            padding: 4rem 4%;
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            color: white;
        }

        .coverage h2 {
            text-align: center;
            font-size: 2.2rem;
            margin-bottom: 1rem;
            color: white;
        }

        .coverage-subtitle {
            text-align: center;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2.5rem;
            font-size: 1rem;
        }

        .states-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        .state-item {
            padding: 1.5rem;
            text-align: center;
            background: rgba(255,255,255,0.1);
            border-radius: 16px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s;
        }

        .state-item:hover {
            transform: translateY(-5px);
            background: rgba(255,255,255,0.2);
        }

        .state-item i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: rgba(255,255,255,0.9);
        }

        .state-item h4 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .state-item p {
            color: rgba(255,255,255,0.9);
            font-size: 0.85rem;
            line-height: 1.5;
        }

        /* Testimonials */
        .testimonials {
            padding: 4rem 4%;
            background: var(--bg-light);
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.8rem;
            margin-top: 2rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .testimonial-card {
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.03);
            background: var(--bg-white);
            border: 1px solid var(--border);
            transition: all 0.3s;
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .testimonial-card i {
            color: var(--primary);
            font-size: 2rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .testimonial-card p {
            color: var(--text-medium);
            line-height: 1.7;
            margin-bottom: 1.5rem;
            font-style: italic;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .author-avatar {
            width: 48px;
            height: 48px;
            background: var(--primary-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: bold;
            font-size: 1.2rem;
        }

        .author-info h4 {
            color: var(--text-dark);
            margin-bottom: 0.2rem;
            font-size: 1rem;
        }

        .author-info p {
            color: var(--text-light);
            font-size: 0.85rem;
            margin: 0;
            font-style: normal;
        }

        /* Footer */
        .footer {
            background: #1e293b;
            color: white;
            padding: 3rem 4% 1.5rem;
            position: relative;
        }

        .footer:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-section h3 {
            color: white;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1.2rem;
            position: relative;
            padding-bottom: 0.5rem;
        }

        .footer-section h3:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 2px;
            background: var(--primary-light);
            border-radius: 2px;
        }

        .footer-desc {
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
        }

        .footer-tagline {
            color: var(--primary-light);
            font-size: 0.9rem;
            font-style: italic;
        }

        .footer-links, .footer-contact {
            list-style: none;
            padding: 0;
        }

        .footer-links li, .footer-contact li {
            margin-bottom: 0.8rem;
        }

        .footer-links a, .footer-contact a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.95rem;
            transition: all 0.3s;
            display: inline-block;
        }

        .footer-links a:hover {
            color: white;
            transform: translateX(5px);
        }

        .footer-links i {
            font-size: 0.8rem;
            margin-right: 8px;
            color: var(--primary-light);
        }

        .footer-contact i {
            width: 20px;
            margin-right: 8px;
            color: var(--primary-light);
            font-size: 1rem;
        }

        .footer-contact a:hover {
            color: white;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #94a3b8;
            font-size: 0.9rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .footer-bottom p {
            line-height: 1.6;
        }

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            .hero-text h1 {
                font-size: 2.4rem;
            }
            .swiper {
                height: 350px;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(10px);
                padding: 1rem;
                box-shadow: 0 10px 20px rgba(0,0,0,0.1);
                border-bottom: 1px solid var(--border);
                flex-direction: column;
                gap: 1rem;
                animation: slideDown 0.3s ease;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links a {
                width: 100%;
                text-align: center;
                padding: 0.8rem;
            }
            
            .btn-login {
                width: 100%;
                text-align: center;
            }
            
            .hero-content {
                flex-direction: column;
                text-align: center;
                gap: 2rem;
            }
            
            .hero-text {
                padding-right: 0;
            }
            
            .hero-text h1 {
                font-size: 2rem;
            }
            
            .hero-text p {
                font-size: 1rem;
                margin-left: auto;
                margin-right: auto;
            }
            
            .hero-buttons {
                justify-content: center;
            }
            
            .swiper {
                height: 280px;
            }
            
            .section-title h2 {
                font-size: 1.8rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .about-stats {
                flex-direction: column;
                align-items: center;
            }
            
            .stat {
                width: 100%;
                max-width: 250px;
            }
            
            .states-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .testimonials-grid {
                grid-template-columns: 1fr;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .footer-section h3:after {
                left: 50%;
                transform: translateX(-50%);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 480px) {
            .hero-text h1 {
                font-size: 1.6rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                gap: 0.8rem;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
                text-align: center;
            }
            
            .swiper {
                height: 220px;
            }
            
            .states-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-trash-alt"></i>
            <div>
                <h2>CleanTrack</h2>
                <span>Smart Waste Collection</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#how-it-works">How It Works</a>
            <a href="#about">About Us</a>
            <a href="#coverage">Coverage</a>
            <a href="login.php" class="btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>
            <a href="register.php" class="btn-login" style="background: #1976d2;">Register</a>
        </div>
        <button class="mobile-menu-btn">
            <i class="fas fa-bars"></i>
        </button>
    </nav>

    <!-- Hero Section with Image Slider -->
    <section id="home" class="hero">
        <div class="hero-content">
            <div class="hero-text" data-aos="fade-right">
                <h1>Smart Waste Collection<br>Tracking & Reporting System</h1>
                <p>CleanTrack helps residents report missed collections, track complaints in real-time, and monitor waste collection performance across Malaysia.</p>
                <div class="hero-buttons">
                    <a href="register.php" class="btn-primary">Get Started</a>
                    <a href="#how-it-works" class="btn-secondary">Learn More</a>
                </div>
            </div>
            <div class="hero-slider" data-aos="fade-left">
                <div class="swiper heroSwiper">
                    <div class="swiper-wrapper">
                        <div class="swiper-slide">
                            <img src="images/alam_1.jpg" alt="Waste Collection">
                        </div>
                        <div class="swiper-slide">
                            <img src="images/alam_2.jpg" alt="Clean Environment">
                        </div>
                        <div class="swiper-slide">
                            <img src="images/alam_3.jpeg" alt="Recycling">
                        </div>
                    </div>
                    <div class="swiper-pagination"></div>
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="section-title" data-aos="fade-up">
            <h2>Why Choose CleanTrack?</h2>
            <p>Smart solutions for better waste management</p>
        </div>
        <div class="features-grid">
            <div class="feature-card" data-aos="zoom-in" data-aos-delay="100">
                <i class="fas fa-map-marked-alt"></i>
                <h3>Real-Time Tracking</h3>
                <p>Track your waste collection vehicles in real-time on live map.</p>
            </div>
            <div class="feature-card" data-aos="zoom-in" data-aos-delay="200">
                <i class="fas fa-mobile-alt"></i>
                <h3>Easy Reporting</h3>
                <p>Report missed collections instantly with just a few clicks.</p>
            </div>
            <div class="feature-card" data-aos="zoom-in" data-aos-delay="300">
                <i class="fas fa-bell"></i>
                <h3>WhatsApp Notifications</h3>
                <p>Get instant notifications via WhatsApp for updates.</p>
            </div>
            <div class="feature-card" data-aos="zoom-in" data-aos-delay="400">
                <i class="fas fa-chart-line"></i>
                <h3>Performance Dashboard</h3>
                <p>Monitor contractor performance and complaint trends.</p>
            </div>
            <div class="feature-card" data-aos="zoom-in" data-aos-delay="500">
                <i class="fas fa-truck"></i>
                <h3>Contractor Management</h3>
                <p>Contractors can view assigned jobs and update status.</p>
            </div>
            <div class="feature-card" data-aos="zoom-in" data-aos-delay="600">
                <i class="fas fa-calendar-alt"></i>
                <h3>Collection Schedule</h3>
                <p>Check waste collection schedule for your area anytime.</p>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="how-it-works">
        <div class="section-title" data-aos="fade-up">
            <h2>How CleanTrack Works</h2>
            <p>Simple 3-step process for residents</p>
        </div>
        <div class="steps">
            <div class="step" data-aos="flip-up" data-aos-delay="100">
                <div class="step-number">1</div>
                <h3>Register Account</h3>
                <p>Create your free account as resident.</p>
            </div>
            <div class="step" data-aos="flip-up" data-aos-delay="200">
                <div class="step-number">2</div>
                <h3>Report Issue</h3>
                <p>Report missed collection with location and photos.</p>
            </div>
            <div class="step" data-aos="flip-up" data-aos-delay="300">
                <div class="step-number">3</div>
                <h3>Track Progress</h3>
                <p>Monitor complaint status in real-time.</p>
            </div>
        </div>
    </section>

    <!-- About Us Section - CENTERED -->
    <section id="about" class="about">
        <div class="about-content">
            <div class="about-text">
                <h3>About CleanTrack</h3>
                <p>CleanTrack is a Smart Waste Collection Tracking & Reporting System designed to improve the efficiency of waste collection management. The system allows residents to check collection schedules, report missed pickups, and track the status of their complaints online. Contractors can view assigned reports, update action status, and provide feedback, while administrators can monitor overall performance through a real-time dashboard that displays statistics and reports.</p>
                <p>The development of this system focuses on three main objectives: to study the current process and challenges in waste collection management faced by residents, contractors, and local authorities; to develop a smart waste collection tracking and reporting system that enables real-time reporting and tracking; and to evaluate how the system improves information sharing and performance monitoring between all parties involved.</p>
                <div class="about-stats">
                    <div class="stat" data-aos="zoom-in" data-aos-delay="100">
                        <h4>10+</h4>
                        <p>States Covered</p>
                    </div>
                    <div class="stat" data-aos="zoom-in" data-aos-delay="200">
                        <h4>100+</h4>
                        <p>Areas</p>
                    </div>
                    <div class="stat" data-aos="zoom-in" data-aos-delay="300">
                        <h4>24/7</h4>
                        <p>Support</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Coverage Areas - PAHANG ONLY (4 CARDS) -->
    <section id="coverage" class="coverage">
        <h2 data-aos="fade-up">Our Coverage Areas in Pahang</h2>
        <p class="coverage-subtitle" data-aos="fade-up" data-aos-delay="50">Serving communities across Pahang Darul Makmur</p>
        <div class="states-grid">
            <div class="state-item" data-aos="zoom-in" data-aos-delay="100">
                <i class="fas fa-city"></i>
                <h4>Kuantan</h4>
                <p>Kuantan City, Indera Mahkota, Beserah, Balok, Sungai Isap, Bukit Setongkol, Cherating</p>
            </div>
            <div class="state-item" data-aos="zoom-in" data-aos-delay="150">
                <i class="fas fa-landmark"></i>
                <h4>Pekan</h4>
                <p>Pekan Town, Pekan Lama, Nenasi, Kuala Pahang, Mengkarak</p>
            </div>
            <div class="state-item" data-aos="zoom-in" data-aos-delay="200">
                <i class="fas fa-university"></i>
                <h4>Gambang</h4>
                <p>Gambang Town, Gambang Heights, UMP Gambang</p>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="testimonials">
        <div class="section-title" data-aos="fade-up">
            <h2>What Users Say</h2>
            <p>Feedback from our community</p>
        </div>
        <div class="testimonials-grid">
            <div class="testimonial-card" data-aos="flip-left" data-aos-delay="100">
                <i class="fas fa-quote-left"></i>
                <p>"Finally a system that works! I reported missed collection and within 2 hours the contractor came. I could track them on map!"</p>
                <div class="testimonial-author">
                    <div class="author-avatar">W</div>
                    <div class="author-info">
                        <h4>Wardah wafin</h4>
                        <p>Resident, Kuantan</p>
                    </div>
                </div>
            </div>
            <div class="testimonial-card" data-aos="flip-left" data-aos-delay="200">
                <i class="fas fa-quote-left"></i>
                <p>"As contractor, this system helps me manage my jobs better. No more missed tasks and residents know when I'm coming."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">H</div>
                    <div class="author-info">
                        <h4>Hazirah</h4>
                        <p>Contractor, Pekan</p>
                    </div>
                </div>
            </div>
            <div class="testimonial-card" data-aos="flip-left" data-aos-delay="300">
                <i class="fas fa-quote-left"></i>
                <p>"The admin dashboard gives us clear view of performance. We can now make data-driven decisions for waste management."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">H</div>
                    <div class="author-info">
                        <h4>Hidayah</h4>
                        <p>Admin, Gambang</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>CleanTrack</h3>
                <p class="footer-desc">Smart Waste Collection Tracking & Reporting System</p>
                <p class="footer-tagline">Making Pahang cleaner, one collection at a time.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="#home"><i class="fas fa-chevron-right"></i> Home</a></li>
                    <li><a href="#features"><i class="fas fa-chevron-right"></i> Features</a></li>
                    <li><a href="#about"><i class="fas fa-chevron-right"></i> About Us</a></li>
                    <li><a href="#coverage"><i class="fas fa-chevron-right"></i> Coverage Areas</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <ul class="footer-contact">
                    <li><i class="fas fa-envelope"></i> <a href="mailto:info@cleantrack.my">info@cleantrack.my</a></li>
                    <li><i class="fas fa-phone-alt"></i> <a href="tel:03-12345678">03-1234 5678</a></li>
                    <li><i class="fas fa-map-marker-alt"></i> Universiti Malaysia Pahang Al-Sultan Abdullah</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 CleanTrack. All rights reserved. Developed by Siti Nurizzati Binti Zabidi (CA23075) - Universiti Malaysia Pahang Al-Sultan Abdullah</p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        const swiper = new Swiper('.heroSwiper', {
            loop: true,
            autoplay: {
                delay: 4000,
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            effect: 'slide',
            speed: 800,
        });

        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        const sections = document.querySelectorAll('section');
        const navItems = document.querySelectorAll('.nav-links a[href^="#"]');

        window.addEventListener('scroll', () => {
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop - 100;
                const sectionHeight = section.clientHeight;
                if (pageYOffset >= sectionTop) {
                    current = section.getAttribute('id');
                }
            });

            navItems.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === `#${current}`) {
                    link.classList.add('active');
                }
            });
        });

        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const navLinks = document.querySelector('.nav-links');

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                navLinks.classList.toggle('active');
                
                const icon = mobileMenuBtn.querySelector('i');
                if (navLinks.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        }

        document.addEventListener('click', function(event) {
            const isClickInsideNav = navLinks && navLinks.contains(event.target);
            const isClickOnMenuBtn = mobileMenuBtn && mobileMenuBtn.contains(event.target);
            
            if (navLinks && navLinks.classList.contains('active') && !isClickInsideNav && !isClickOnMenuBtn) {
                navLinks.classList.remove('active');
                const icon = mobileMenuBtn.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });

        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('active');
                const icon = mobileMenuBtn.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        });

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