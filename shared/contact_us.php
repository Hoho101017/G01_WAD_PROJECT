
<?php

$whatsapp = "60105553136";

$message = "Hello, I would like to enquire about your housekeeping services.";

$link = "https://wa.me/" . $whatsapp . "?text=" . urlencode($message);

?>

<style>

/* MAIN CONTACT PAGE */
.contact-page {
    max-width: 1050px;
    margin: auto;
    padding: 35px 20px 50px;
    font-family: Arial, sans-serif;
    color: #173c52;
}

/* PAGE HEADING */
.contact-heading h1 {
    font-size: 36px;
    font-weight: bold;
    margin-bottom: 8px;
}

.contact-heading p {
    font-size: 14px;
    color: #71818a;
    margin-bottom: 25px;
}

/* CONTACT INFORMATION BOX */
.contact-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    background: #f2f9fc;
    border: 1px solid #d8eaf2;
    border-radius: 12px;
    padding: 20px;
}

/* EACH CONTACT DETAIL */
.contact-info p {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    background: white;
    border: 1px solid #d8eaf2;
    border-radius: 8px;
    padding: 15px;
    margin: 0;
    font-size: 14px;
    line-height: 1.6;
}

/* CONTACT ICONS */
.contact-info i {
    color: #0788bd;
    font-size: 20px;
    min-width: 22px;
}

/* ADDRESS BOX */
.contact-info p:last-child {
    grid-column: 1 / -1;
}

/* WHATSAPP SECTION */
.contact-message {
    background: linear-gradient(135deg, #0788bd, #075b85);
    color: white;
    border-radius: 12px;
    padding: 25px;
    margin-top: 25px;

    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

/* WHATSAPP HEADING */
.contact-message h2 {
    font-size: 25px;
    font-weight: bold;
    color: white;
    margin-bottom: 8px;
}

.contact-message p {
    font-size: 14px;
    margin: 0;
}

/* WHATSAPP BUTTON */
.whatsapp {
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    padding: 10px 15px;
    border-radius: 10px;
    text-decoration: none;
    transition: 0.3s;
}

.whatsapp img {
    width: 45px;
    height: 45px;
    object-fit: contain;
}

.whatsapp small {
    color: #0788bd;
    font-weight: bold;
    font-size: 12px;
}

.whatsapp:hover {
    background: #e9f7ff;
    transform: translateY(-3px);
}

/* MOBILE RESPONSIVE */
@media screen and (max-width: 768px) {

    .contact-page {
        padding: 20px 12px;
    }

    .contact-heading h1 {
        font-size: 30px;
    }

    .contact-info {
        grid-template-columns: 1fr;
        padding: 12px;
    }

    .contact-info p:last-child {
        grid-column: auto;
    }

    .contact-message {
        flex-direction: column;
        align-items: flex-start;
        padding: 20px;
    }

    .contact-message h2 {
        font-size: 22px;
    }

}

</style>


<div class="contact-page">

    <!-- PAGE HEADING -->
    <div class="contact-heading">

        <h1>Contact Us</h1>

        <p>
            Have questions? We are happy to help you.
            Get in touch with our housekeeping team.
        </p>

    </div>


    <!-- CONTACT INFORMATION -->
    <div class="contact-info">

        <p>
            <i class="bi bi-person-fill"></i>

            <span>
                <strong>Founder</strong><br>
                Ms. Voon Lee Sei
            </span>
        </p>


        <p>
            <i class="bi bi-telephone-fill"></i>

            <span>
                <strong>Phone Number</strong><br>
                082-555 0123
            </span>
        </p>


        <p>
            <i class="bi bi-clock-fill"></i>

            <span>
                <strong>Operating Hours</strong><br>
                Monday - Saturday, 8:00 AM - 6:00 PM
                (Closed on Sunday)
            </span>
        </p>


        <p>
            <i class="bi bi-envelope-fill"></i>

            <span>
                <strong>Email Address</strong><br>
                madamhousekeeping@gmail.com
            </span>
        </p>


        <p>
            <i class="bi bi-geo-alt-fill"></i>

            <span>
                <strong>Business Address</strong><br>
                First Floor, No. 191-D, Lot 3167,
                Block 10, KCLD, Jalan Rock,
                93200 Kuching, Sarawak.
            </span>
        </p>

    </div>


    <!-- WHATSAPP CONTACT -->
    <div class="contact-message">

        <div>

            <h2>Need More Information?</h2>

            <p>
                Contact us directly through WhatsApp.
                We are ready to assist you!
            </p>

        </div>


        <a href="<?php echo $link; ?>"
           target="_blank"
           class="whatsapp">

            <img src="assets/images/whatsapp.png"
                 alt="WhatsApp Icon">

            <small>Click to WhatsApp</small>

        </a>

    </div>

</div>
