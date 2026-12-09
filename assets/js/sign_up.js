
document.addEventListener("DOMContentLoaded", function () {

   
    // GET HTML ELEMENTS
 
    const signupForm = document.getElementById("signupForm");

    const emailInput = document.getElementById("email");

    const sendOtpBtn = document.getElementById("sendOtpBtn");

    const otpInput = document.getElementById("otp");

    const otpMessage = document.getElementById("otpMessage");

    const passwordInput = document.getElementById("password");

    const confirmPasswordInput =
        document.getElementById("confirm_password");

    const csrfInput = document.getElementById("signupCsrf");


    // Stop if this is not the Signup Page
    if (
        !signupForm ||
        !emailInput ||
        !sendOtpBtn ||
        !otpInput ||
        !csrfInput
    ) {
        return;
    }


    // Store the email address that received the OTP
    let otpSentTo = (
        otpInput.dataset.otpEmail || ""
    ).trim().toLowerCase();


   
    // 1. SEND EMAIL OTP
   

    sendOtpBtn.addEventListener("click", async function () {

        const email = emailInput.value.trim().toLowerCase();


        // Validate Email
        if (!emailInput.checkValidity()) {

            emailInput.reportValidity();

            return;

        }


        try {

            sendOtpBtn.disabled = true;

            sendOtpBtn.textContent = "Sending...";

            otpMessage.textContent = "";

            otpMessage.className = "form-text";


            // Prepare request data
            const formData = new FormData();

            formData.append("email", email);

            formData.append(
                "csrf_token",
                csrfInput.value
            );


            // Send request to PHP
            const response = await fetch(
                "/G01_WAD_PROJECT/shared/send_otp.php",
                {
                    method: "POST",
                    body: formData
                }
            );


            const result = await response.json();


            // Check response
            if (!response.ok || !result.success) {

                throw new Error(
                    result.message || "Unable to send OTP."
                );

            }


         
            // OTP SENT SUCCESSFULLY
          

            otpSentTo = email;

            otpInput.disabled = false;

            otpInput.value = "";

            otpInput.placeholder = "Enter your 6-digit OTP";

            otpInput.dataset.otpEmail = email;

            otpInput.focus();


            // Show success message
            otpMessage.textContent =
                "OTP sent successfully. Please check your email.";

            otpMessage.className = "text-success small";


            // Update button
            sendOtpBtn.textContent = "Resend OTP";


        } catch (error) {

            otpMessage.textContent = error.message;

            otpMessage.className = "text-danger small";

            sendOtpBtn.textContent = "✉ OTP";


        } finally {

            sendOtpBtn.disabled = false;

        }

    });


    
    // 2. EMAIL CHANGE DETECTION
    

    emailInput.addEventListener("input", function () {

        const currentEmail =
            emailInput.value.trim().toLowerCase();


        // If user changes email after requesting OTP
        if (
            otpSentTo !== "" &&
            currentEmail !== otpSentTo
        ) {

            otpInput.disabled = true;

            otpInput.value = "";

            otpInput.placeholder = "Please send OTP again";

            otpSentTo = "";

            otpMessage.textContent =
                "Email changed. Please request a new OTP.";

            otpMessage.className = "text-warning small";

            sendOtpBtn.textContent = "✉ OTP";

        }

    });


   
    // 3. PASSWORD CONFIRMATION
    

    function validatePassword() {

        if (
            confirmPasswordInput.value !== "" &&
            passwordInput.value !== confirmPasswordInput.value
        ) {

            confirmPasswordInput.setCustomValidity(
                "Passwords do not match."
            );

        } else {

            confirmPasswordInput.setCustomValidity("");

        }

    }


    passwordInput.addEventListener(
        "input",
        validatePassword
    );

    confirmPasswordInput.addEventListener(
        "input",
        validatePassword
    );


  
    // 4. FORM SUBMISSION VALIDATION
    

    signupForm.addEventListener("submit", function (event) {

        const currentEmail =
            emailInput.value.trim().toLowerCase();


        // Check whether OTP was sent to this email
        if (
            otpSentTo === "" ||
            currentEmail !== otpSentTo
        ) {

            event.preventDefault();

            otpMessage.textContent =
                "Please send an OTP to your email first.";

            otpMessage.className = "text-danger small";

            return;

        }


        // Check OTP input
        if (otpInput.disabled || otpInput.value.trim() === "") {

            event.preventDefault();

            otpMessage.textContent =
                "Please enter your verification code.";

            otpMessage.className = "text-danger small";

            return;

        }


        // Check password confirmation
        validatePassword();

        if (!signupForm.checkValidity()) {

            event.preventDefault();

            signupForm.reportValidity();

            return;

        }

    });

});
