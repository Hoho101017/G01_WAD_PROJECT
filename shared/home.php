<style>
    .home-page{
        max-width: 1150px;
        margin: auto;
        padding: 30px 20px 40px;
        color: #101011;
        font-family: Arial, sans-serif;
    }

    .home-hero{
        padding: 5px 0 25px;
    }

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
        background-color: lightgreen;
        text-decoration: none;
        margin-right:10px;
        text-align:center;
        min-width:115px;
    }

    .home-btn:hover{
        background: blue;
        color: white;
    }

    .home-section h2 {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 12px;
    }

    .home-services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 12px;
    }

    .home-service-card {
        border: 1px solid #333;
        background-color: #f8f9fa;
        padding: 18px 12px;
        border-radius: 6px;
       min-height: 65px;
        display: flex;
        align-items: center;
    font-size: 15px;
    }

    .home-about-grid{
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 12px;
    }

    .home-about-box {
        border: 1px solid #333;
    border-radius: 6px;
    padding: 15px;
    font-size: 13px;
    line-height: 1.6;
}

.home-detail {
    margin-bottom: 8px;
}

.home-feedback-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.home-feedback-card {
    border: 1px solid #333;
    border-radius: 6px;
    padding: 14px;
    min-height: 85px;
    font-size: 13px;
}

.home-feedback-card p {
    margin-bottom: 10px;
}

.home-feedback-card small {
    font-size: 12px;
}

/* Mobile responsive */
@media (max-width: 768px) {

    .home-page {
        padding: 20px 15px;
    }

    .home-hero h1 {
        font-size: 30px;
    }

    .home-services-grid,
    .home-feedback-grid {
        display: flex;
        overflow-x: auto;
        gap: 12px;
        padding-bottom: 8px;
    }

    .home-service-card {
        min-width: 160px;
    }

    .home-feedback-card {
        min-width: 210px;
    }

    .home-about-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="home-page">

    <!-- HERO SECTION -->
    <section class="home-hero">

        <h1>Clean homes, made simple.</h1>

        <p>
            Reliable home cleaning, booked online in minutes.
        </p>

        <a href="index.php?page=services" class="home-btn">
            Browse Services
        </a>

        <a href="index.php?page=contact_us" class="home-btn">
            Contact Us
        </a>

    </section>


    <!-- HOUSEKEEPING SERVICES -->
    <section class="home-section">

        <h2>Our Housekeeping Services</h2>

        <div class="home-services-grid">

            <div class="home-service-card">
                Regular Cleaning
            </div>

            <div class="home-service-card">
                Deep Cleaning
            </div>

            <div class="home-service-card">
                Move-in/Move-out Cleaning
            </div>

            <div class="home-service-card">
                Customized Cleaning
            </div>

        </div>

    </section>


    <!-- ABOUT US -->
    <section class="home-section" id="about-us">

        <br><h2>About Us</h2>

        <div class="home-about-grid">

            <div class="home-about-box">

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
                    <i class="bi bi-person"></i>
                    &nbsp; Founder: Ms. Voon Lee Sei
                </div>

                <div class="home-detail">
                    <i class="bi bi-telephone"></i>
                    &nbsp; Phone: 082-555 0123
                </div>

                <div class="home-detail">
                    <i class="bi bi-clock"></i>
                    &nbsp; Operating hours: Mon-Sat,
                    8:00 AM - 6:00 PM (closed on Sunday)
                </div>

            </div>

        </div>

    </section>


    <!-- CUSTOMER FEEDBACK -->
    <section class="home-section">

        <br><h2>Customer Feedback</h2>

        <div class="home-feedback-grid">

            <div class="home-feedback-card">

                <p>
                    "Very neat and on time. Easy to book online."
                </p>

                <small>- Sample Customer A (5/5)</small>

            </div>


            <div class="home-feedback-card">

                <p>
                    "The team was friendly and my home looks new."
                </p>

                <small>- Sample Customer B (5/5)</small>

            </div>


            <div class="home-feedback-card">

                <p>
                    "Good price for the deep cleaning service."
                </p>

                <small>- Sample Customer C (5/5)</small>

            </div>

        </div>

    </section>

</div>
    