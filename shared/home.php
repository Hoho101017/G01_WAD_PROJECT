
<style>
/* MAIN PAGE */
.home-page {
    max-width: 1150px;
    margin: auto;
    padding: 30px 20px 40px;
    font-family: Arial, sans-serif;
    color: #172b3a;
}

/* HERO SECTION */
.home-hero {
    display: flex;
    align-items: center;
    gap: 30px;
    padding: 35px;
    background: linear-gradient(135deg, #e3f5ff, #f8fcff);
    border-radius: 18px;
    margin-bottom: 35px;
    animation: fadeUp 0.8s ease;
}

<<<<<<< Updated upstream
    .home-hero h1 {
        font-size:42px;
        font-weight:bold;
        margin-bottom: 8px;
    }
    
    .home-hero p {
        font-size:15px;
        margin-bottom: 15px;
    }
    
    .home-btn {
        display:inline-block;
        padding: 9px 22px;
        border: 1px solid #333;
        border-radius:6px;
        color:#111;
        background-color:white;
        text-decoration: none;
        margin-right:10px;
        text-align:center;
        min-width:115px;
    }
=======
.home-hero-content {
    flex: 1;
}
>>>>>>> Stashed changes

.home-label {
    color: #087eae;
    font-size: 14px;
    font-weight: bold;
}

.home-hero h1 {
    font-size: 42px;
    font-weight: bold;
    line-height: 1.2;
    margin: 15px 0;
}

.home-hero h1 span {
    color: #0788bd;
}

.home-hero p {
    font-size: 15px;
    line-height: 1.6;
}

.home-actions {
    margin-top: 20px;
}

.home-btn {
    display: inline-block;
    padding: 12px 22px;
    border-radius: 7px;
    text-decoration: none;
    margin-right: 8px;
    margin-bottom: 8px;
    font-size: 14px;
    transition: 0.3s;
}

.home-btn-primary {
    background: #0788bd;
    color: white;
}

.home-btn-secondary {
    background: white;
    color: #0788bd;
    border: 1px solid #0788bd;
}

.home-btn:hover {
    transform: translateY(-3px);
    background: #075b85;
    color: white;
}

.home-benefits {
    margin-top: 20px;
    font-size: 12px;
    color: #476575;
}

.home-hero-visual {
    flex: 1;
    position: relative;
    padding: 0 15px 20px 0;
}

.home-banner {
    width: 100%;
    height: 250px;
    object-fit: cover;
    border-radius: 15px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.12);
}

.home-logo-card {
    position: absolute;
    bottom: -5px;
    left: -15px;
    width: 140px;
    height: 140px;
    padding: 8px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    animation: floatLogo 3s ease-in-out infinite;
}

.home-logo {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

/* SECTION HEADING */
.home-section {
    margin-top: 35px;
}

.home-section h2 {
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #173c52;
}

.home-description {
    color: #71818a;
    font-size: 14px;
    margin-bottom: 18px;
}

/* SERVICE CARDS */
.home-services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.home-service-card {
    background: white;
    border: 1px solid #d8eaf2;
    border-radius: 12px;
    padding: 22px;
    transition: 0.3s;
    box-shadow: 0 3px 10px rgba(0,0,0,0.04);
}

.home-service-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 7px 18px rgba(0,0,0,0.10);
    border-color: #0788bd;
}

.home-service-icon {
    font-size: 30px;
    color: #0788bd;
    margin-bottom: 12px;
}

.home-service-card h3 {
    font-size: 16px;
    font-weight: bold;
    margin-bottom: 8px;
}

.home-service-card p {
    font-size: 13px;
    color: #71818a;
    line-height: 1.5;
    margin: 0;
}

/* ABOUT US */
.home-about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.home-about-box {
    background: #f2f9fc;
    border: 1px solid #d8eaf2;
    border-radius: 12px;
    padding: 22px;
    font-size: 14px;
    line-height: 1.7;
}

.home-detail {
    margin-bottom: 12px;
}

.home-detail i {
    color: #0788bd;
    margin-right: 8px;
}

/* CUSTOMER FEEDBACK */
.home-feedback-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.home-feedback-card {
    background: white;
    border: 1px solid #d8eaf2;
    border-radius: 12px;
    padding: 20px;
    transition: 0.3s;
}

.home-feedback-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.home-stars {
    color: #f5ad27;
    margin-bottom: 12px;
}

.home-feedback-card p {
    font-size: 13px;
    line-height: 1.6;
}

.home-feedback-card small {
    color: #0788bd;
    font-weight: bold;
}

/* BOTTOM BOOKING BANNER */
.home-bottom {
    background: #0788bd;
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-top: 35px;
    text-align: center;
}

.home-bottom h2 {
    color: white;
    margin-bottom: 10px;
}

.home-bottom p {
    font-size: 14px;
}

.home-bottom a {
    display: inline-block;
    background: white;
    color: #0788bd;
    padding: 10px 22px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
    margin-top: 8px;
}

/* SIMPLE ANIMATION */
@keyframes floatLogo {
    0% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-8px);
    }

    100% {
        transform: translateY(0);
    }
}

@keyframes fadeUp {
    from {
        opacity: 0;
        transform: translateY(15px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* MOBILE RESPONSIVE */
@media (max-width: 768px) {

    .home-page {
        padding: 18px 12px;
    }

    .home-hero {
        display: block;
        padding: 22px;
    }

    .home-hero h1 {
        font-size: 30px;
    }

    .home-hero-visual {
        margin-top: 30px;
        margin-left: 10px;
    }

    .home-banner {
        height: 190px;
    }

    .home-logo-card {
        width: 105px;
        height: 105px;
    }

    .home-services-grid {
        grid-template-columns: 1fr;
    }

    .home-about-grid {
        grid-template-columns: 1fr;
    }

    .home-feedback-grid {
        grid-template-columns: 1fr;
    }

    .home-section h2 {
        font-size: 20px;
    }

    .home-bottom {
        padding: 20px 12px;
    }

}
</style>


<div class="home-page">

    <!-- HERO SECTION -->
    <section class="home-hero">

        <div class="home-hero-content">

            <div class="home-label">
                <i class="bi bi-stars"></i>
                Trusted Housekeeping Services
            </div>

            <h1>
                Clean homes,<br>
                <span>made simple.</span>
            </h1>

            <p>
                Enjoy a cleaner and more comfortable home
                with our reliable housekeeping services.
                Book your cleaning service easily online!
            </p>

            <div class="home-actions">

                <a href="index.php?page=services"
                   class="home-btn home-btn-primary">
                    <i class="bi bi-house-check"></i>
                    Browse Services
                </a>

                <a href="index.php?page=contact_us"
                   class="home-btn home-btn-secondary">
                    <i class="bi bi-telephone"></i>
                    Contact Us
                </a>

            </div>

            <div class="home-benefits">
                <i class="bi bi-check-circle-fill"></i>
                Reliable Service

                &nbsp;&nbsp;

                <i class="bi bi-check-circle-fill"></i>
                Easy Booking
            </div>

        </div>


        <!-- BANNER AND LOGO -->
        <div class="home-hero-visual">

            <img src="assets/images/cleaning-banner.png"
                 alt="Housekeeping Cleaning"
                 class="home-banner">

            <div class="home-logo-card">

                <img src="assets/images/madam-logo.png"
                     alt="Madam Housekeeping Logo"
                     class="home-logo">

            </div>

        </div>

    </section>


    <!-- HOUSEKEEPING SERVICES -->
    <section class="home-section">

        <h2>Our Housekeeping Services</h2>

        <p class="home-description">
            Find the right cleaning service for your home.
        </p>

        <div class="home-services-grid">

            <div class="home-service-card">

                <div class="home-service-icon">
                    <i class="bi bi-house-check"></i>
                </div>

                <h3>Regular Cleaning</h3>

                <p>
                    Keep your home clean and tidy
                    with our regular cleaning service.
                </p>

            </div>


            <div class="home-service-card">

                <div class="home-service-icon">
                    <i class="bi bi-stars"></i>
                </div>

                <h3>Deep Cleaning</h3>

                <p>
                    Enjoy a detailed cleaning service
                    for a fresher and cleaner home.
                </p>

            </div>


            <div class="home-service-card">

                <div class="home-service-icon">
                    <i class="bi bi-box-seam"></i>
                </div>

                <h3>Move-in/Move-out Cleaning</h3>

                <p>
                    Prepare your home for moving in
                    or leaving your previous property.
                </p>

            </div>

            <div class="home-service-card">
                Customized Cleaning
            </div>

        </div>

    </section>


    <!-- ABOUT US -->
    <section class="home-section" id="about-us">

        <h2>About Us</h2>
<<<<<<< Updated upstream
=======

        <p class="home-description">
            Get to know more about Madam Housekeeping Company.
        </p>
>>>>>>> Stashed changes

        <div class="home-about-grid">

            <div class="home-about-box">

                <h3>Who We Are</h3>

                Madam Housekeeping Company is a small
                housekeeping service business in Kuching,
                Sarawak, established in 2022 and owned by
                Ms. Voon Lee Sei.

                We provide cleaning services for homes and
                offices, from regular cleaning and deep
                cleaning to move-in/move-out and customized
                cleaning.

            </div>


            <div class="home-about-box">

                <div class="home-detail">
                    <i class="bi bi-person-fill"></i>
                    Founder: Ms. Voon Lee Sei
                </div>

                <div class="home-detail">
                    <i class="bi bi-telephone-fill"></i>
                    Phone: 082-555 0123
                </div>

                <div class="home-detail">
                    <i class="bi bi-clock-fill"></i>
                    Operating hours: Mon-Sat,
                    8:00 AM - 6:00 PM
                    (closed on Sunday)
                </div>

            </div>

        </div>

    </section>


    <!-- CUSTOMER FEEDBACK -->
    <section class="home-section">

        <h2>Customer Feedback</h2>
<<<<<<< Updated upstream
=======

        <p class="home-description">
            See what our customers say about our services.
        </p>
>>>>>>> Stashed changes

        <div class="home-feedback-grid">

            <div class="home-feedback-card">

                <div class="home-stars">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                </div>

                <p>
                    "Very neat and on time. Easy to book online."
                </p>

                <small>-  ALI (5/5)</small>

            </div>


            <div class="home-feedback-card">

                <div class="home-stars">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                </div>

                <p>
                    "The team was friendly and my home looks new."
                </p>

                <small>- Akau (5/5)</small>

            </div>


            <div class="home-feedback-card">

                <div class="home-stars">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                </div>

                <p>
                    "Good price for the deep cleaning service."
                </p>

                <small>- Muthu (5/5)</small>

            </div>

        </div>

    </section>


    <!-- BOOKING BANNER -->
    <section class="home-bottom">

        <h2>Ready for a Cleaner Home?</h2>

        <p>
            Let Madam Housekeeping Company take care
            of your cleaning needs.
        </p>

        <a href="index.php?page=services">
            Book Your Service
            <i class="bi bi-arrow-right"></i>
        </a>

    </section>

</div>
