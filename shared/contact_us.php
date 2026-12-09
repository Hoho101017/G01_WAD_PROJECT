
<?php

$whatsapp = "60105553136";

$message = "Hello, I would like to enquire about your housekeeping services.";

$link = "https://wa.me/" . $whatsapp . "?text=" . urlencode($message);

?>

<style>

.contact {
    padding: 30px;
    font-family: Arial;
}

.contact h1 {
    font-size: 36px;
    font-weight: bold;
}

.contact-info {
    border: 2px solid #168BDF;
    padding: 25px;
    border-radius: 5px;
}

.contact-info p {
    margin-bottom: 20px;
    font-size: 14px;
}

.contact-message {
    margin-top: 35px;
    display: flex;
    align-items: center;
    gap: 20px;
}

.contact-message h2 {
    font-size: 30px;
}

.whatsapp {
    display:inline-block;
    text-align:center;
    text-decoration:none;

}

.whatsapp img{
    width:50px;
    height:50px;

}

.whatsapp:hover {
    color: green;
}

/* Phone Size */
@media screen and (max-width: 768px) {

    .contact {
        padding: 15px;
    }

    .contact h1 {
        font-size: 30px;
    }

    .contact-info {
        padding: 15px;
    }

    .contact-message h2 {
        font-size: 22px;
    }

    .contact-message {
        gap: 10px;
    }

}

</style>


<div class="contact">

    <h1>Contact Us</h1>

    <!-- Contact Information -->
    <div class="contact-info">

        <p>
            <i class="bi bi-person"></i>
            &nbsp; Founder: Ms. Voon Lee Sei
        </p>

        <p>
            <i class="bi bi-telephone"></i>
            &nbsp; Phone: 082-555 0123
        </p>

        <p>
            <i class="bi bi-clock"></i>
            &nbsp; Operating hours: Mon-Sat, 8:00 AM - 6:00 PM
            (Closed on Sunday)
        </p>

        <p>
            <i class="bi bi-envelope"></i>
            &nbsp; Email: madamhousekeeping@gmail.com
        </p>

        <p>
            <i class="bi bi-geo-alt"></i>
            &nbsp; First Floor, No. 191-D, Lot 3167,
            Block 10, KCLD, Jalan Rock,
            93200 Kuching, Sarawak.
        </p>

    </div>


    <!-- WhatsApp -->
    <div class="contact-message">

        <h2>Message for more Information!</h2>

        <a href="<?php echo $link; ?>"
           target="_blank"
           class="whatsapp">

           <img src="assets/images/whatsapp.png" alt="WhatsApp Icon">
            <small>Click to WhatsApp</small>

        </a>

    </div>

</div>
