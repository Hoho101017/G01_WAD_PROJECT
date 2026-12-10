
document.addEventListener("DOMContentLoaded", function () {

    // ========================================
    // 1. GET HTML ELEMENTS
    // ========================================

    const signupForm = document.getElementById("signupForm");

    const fullNameInput = document.getElementById("full_name");
    const phoneInput = document.getElementById("phone");
    const emailInput = document.getElementById("email");
    const otpInput = document.getElementById("otp");
    const addressInput = document.getElementById("address");

    const passwordInput = document.getElementById("password");
    const confirmPasswordInput =
        document.getElementById("confirm_password");

    const sendOtpBtn = document.getElementById("sendOtpBtn");
    const verifyOtpBtn = document.getElementById("verifyOtpBtn");

    const otpMessage = document.getElementById("otpMessage");
    const otpVerifyMessage =
        document.getElementById("otpVerifyMessage");

    const csrfInput = document.getElementById("signupCsrf");


    // Check required elements

    if (
        !signupForm ||
        !fullNameInput ||
        !phoneInput ||
        !emailInput ||
        !otpInput ||
        !addressInput ||
        !passwordInput ||
        !confirmPasswordInput ||
        !sendOtpBtn ||
        !verifyOtpBtn ||
        !csrfInput
    ) {
        console.error("Signup form elements are missing.");
        return;
    }


    // ========================================
    // 2. OTP STATE
    // ========================================

    let otpSentTo = (
        otpInput.dataset.otpEmail || ""
    ).trim().toLowerCase();

    let otpVerified = false;
    let verifiedEmail = "";
    let verifiedOtp = "";


    if (otpSentTo && !otpInput.disabled) {
        verifyOtpBtn.disabled = false;
    } else {
        otpInput.disabled = true;
        verifyOtpBtn.disabled = true;
    }


    // ========================================
    // 3. FULL NAME VALIDATION
    // ========================================

    function validateFullName() {

    const value = fullNameInput.value.trim();

    if (value === "") {
        fullNameInput.setCustomValidity(
            "Please enter your full name."
        );
        showError(fullNameInput, "Please enter your full name.");

    } else if (value.length > 100) {
        fullNameInput.setCustomValidity(
            "Full name must not exceed 100 characters."
        );
        showError(fullNameInput, "Full name must not exceed 100 characters.");

    } else {
        fullNameInput.setCustomValidity("");
        clearError(fullNameInput);
    }
}

    // ========================================
    // 4. PHONE NUMBER VALIDATION
    // ========================================

function validatePhone() {

    const phone = phoneInput.value.trim();

    const phonePattern = /^01[0-9]{8,9}$/;

    if (phone === "") {

        showError(phoneInput, "Please enter your phone number.");

    } else if (!phonePattern.test(phone)) {

        showError(
            phoneInput,
            "Please enter a valid Malaysian phone number (e.g. 0123456789)."
        );

    } else {

        clearError(phoneInput);

    }
}
    // ========================================
    // 5. EMAIL VALIDATION
    // ========================================

 function validateEmail() {

    const email = emailInput.value.trim();

    emailInput.setCustomValidity("");

    if (email === "") {
        const message = "Please enter your email address.";
        emailInput.setCustomValidity(message);
        showError(emailInput, message);

    } else if (email.length > 50) {
        const message = "Email must not exceed 50 characters.";
        emailInput.setCustomValidity(message);
        showError(emailInput, message);

    } else if (emailInput.validity.typeMismatch) {
        const message = "Please enter a valid email address (e.g. example@gmail.com).";
        emailInput.setCustomValidity(message);
        showError(emailInput, message);

    } else {
        clearError(emailInput);
    }
}


    // ========================================
    // 6. ADDRESS VALIDATION
    // ========================================

    function validateAddress() {

    const address = addressInput.value.trim();

    if (address === "") {

        const message = "Please enter your address.";

        addressInput.setCustomValidity(message);
        showError(addressInput, message);

    } else if (address.length > 100) {

        const message = "Address must not exceed 100 characters.";

        addressInput.setCustomValidity(message);
        showError(addressInput, message);

    } else {

        addressInput.setCustomValidity("");
        clearError(addressInput);
    }
}

    // ========================================
    // 7. PASSWORD VALIDATION
    // ========================================

   function validatePassword() {

    const password = passwordInput.value;
    const confirmPassword = confirmPasswordInput.value;

    passwordInput.setCustomValidity("");
    confirmPasswordInput.setCustomValidity("");

    // Password
    if (password.length < 8) {
        const message = "Password must contain at least 8 characters.";
        passwordInput.setCustomValidity(message);
        showError(passwordInput, message);

    } else {
        clearError(passwordInput);
    }

    // Confirm Password
    if (confirmPassword !== "") {

        if (password !== confirmPassword) {
            const message = "Passwords do not match.";
            confirmPasswordInput.setCustomValidity(message);
            showError(confirmPasswordInput, message);

        } else {
            clearError(confirmPasswordInput);
        }

    } else {
        clearError(confirmPasswordInput);
    }
}


function showError(input, message) {

    input.classList.add("is-invalid");

    let errorMessage = input.parentElement.querySelector(
        ".validation-error"
    );

    if (!errorMessage) {
        errorMessage = document.createElement("small");
        errorMessage.className = "validation-error";
        input.insertAdjacentElement("afterend", errorMessage);
    }

    errorMessage.textContent = message;
}

function clearError(input) {

    input.classList.remove("is-invalid");

    const errorMessage = input.parentElement.querySelector(
        ".validation-error"
    );

    if (errorMessage) {
        errorMessage.remove();
    }
}

            // ========================================
        // LIVE INPUT & BLUR VALIDATION
        // ========================================

        // FULL NAME
        fullNameInput.addEventListener("input", validateFullName);
        fullNameInput.addEventListener("blur", validateFullName);
        // PHONE
        phoneInput.addEventListener("input", validatePhone);
        phoneInput.addEventListener("blur", validatePhone);

        // EMAIL
        emailInput.addEventListener("input", validateEmail);
        emailInput.addEventListener("blur", validateEmail);

        // ADDRESS
        addressInput.addEventListener("input", validateAddress);
        addressInput.addEventListener("blur", validateAddress);
        
        // PASSWORD
        passwordInput.addEventListener("input", validatePassword);
        passwordInput.addEventListener("blur", validatePassword);
        // CONFIRM PASSWORD
        confirmPasswordInput.addEventListener("input", validatePassword);
        confirmPasswordInput.addEventListener("blur", validatePassword);
    // ========================================
    // 8. OTP FORMAT VALIDATION
    // ========================================

    function validateOTP() {

        const otp = otpInput.value.trim();

        if (otpInput.disabled) {
            otpInput.setCustomValidity(
                "Please send an OTP first."
            );
        } else if (!/^[0-9]{6}$/.test(otp)) {
            otpInput.setCustomValidity(
                "OTP must contain exactly 6 digits."
            );
        } else {
            otpInput.setCustomValidity("");
        }
    }
// ========================================
// LIVE INPUT & FOCUS LOCK VALIDATION
// ========================================

// Function to prevent leaving an invalid input
function lockFieldUntilValid(input, validateFunction) {

    // Validate while typing
    input.addEventListener("input", function () {
        validateFunction();
    });

    // Validate when leaving the input
    input.addEventListener("blur", function () {

        validateFunction();

        // If input is invalid, force focus back
        if (!input.checkValidity()) {

            setTimeout(function () {

                input.focus();

                input.reportValidity();

            }, 0);

        }

    });

}


// ========================================
// APPLY TO ALL INPUTS
// ========================================

lockFieldUntilValid(fullNameInput, validateFullName);

lockFieldUntilValid(phoneInput, validatePhone);

lockFieldUntilValid(emailInput, validateEmail);

lockFieldUntilValid(addressInput, validateAddress);

lockFieldUntilValid(passwordInput, validatePassword);

lockFieldUntilValid(confirmPasswordInput, validatePassword);

lockFieldUntilValid(otpInput, validateOTP);

// OTP
otpInput.addEventListener("input", validateOTP);

otpInput.addEventListener("blur", function () {
    validateOTP();
    otpInput.reportValidity();
});


    // ========================================
    // 10. SEND EMAIL OTP
    // ========================================

    sendOtpBtn.addEventListener("click", async function () {

        validateEmail();

        if (!emailInput.checkValidity()) {
            emailInput.reportValidity();
            return;
        }

        const email = emailInput.value.trim().toLowerCase();

        try {

            sendOtpBtn.disabled = true;
            sendOtpBtn.textContent = "Sending...";

            otpMessage.textContent = "";

            const formData = new FormData();

            formData.append("email", email);
            formData.append("csrf_token", csrfInput.value);

            const response = await fetch(
                "/G01_WAD_PROJECT/sign_up_otp/send_otp.php",
                {
                    method: "POST",
                    body: formData
                }
            );

          const responseText = await response.text();

console.log("HTTP Status:", response.status);
console.log("Response URL:", response.url);
console.log("Server Response:", responseText);

const result = JSON.parse(responseText);

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "Unable to send OTP."
                );
            }


            // OTP sent successfully

            otpSentTo = email;

            otpVerified = false;
            verifiedEmail = "";
            verifiedOtp = "";

            otpInput.disabled = false;
            otpInput.readOnly = false;
            otpInput.value = "";
            otpInput.placeholder = "Enter your 6-digit OTP";

            otpInput.dataset.otpEmail = email;

            verifyOtpBtn.disabled = false;
            verifyOtpBtn.textContent = "Verify OTP";

            otpVerifyMessage.textContent = "";

            otpMessage.textContent =
                "OTP sent successfully. Please check your email.";

            otpMessage.className = "text-success small";

            sendOtpBtn.textContent = "Resend OTP";

            otpInput.focus();

        } catch (error) {

            otpMessage.textContent = error.message;
            otpMessage.className = "text-danger small";

            sendOtpBtn.textContent = "✉ OTP";

        } finally {

            sendOtpBtn.disabled = false;

        }
    });


    // ========================================
    // 11. VERIFY OTP
    // ========================================

    verifyOtpBtn.addEventListener("click", async function () {

        const email = emailInput.value.trim().toLowerCase();

        const otp = otpInput.value.trim();


        if (otpSentTo === "" || email !== otpSentTo) {

            otpVerifyMessage.textContent =
                "Please request an OTP for this email first.";

            otpVerifyMessage.className = "text-danger small";
            return;
        }


        validateOTP();

        if (!otpInput.checkValidity()) {

            otpInput.reportValidity();
            return;
        }


        try {

            verifyOtpBtn.disabled = true;
            verifyOtpBtn.textContent = "Verifying...";

            const formData = new FormData();

            formData.append("email", email);
            formData.append("otp", otp);
            formData.append("csrf_token", csrfInput.value);

            const response = await fetch(
                "/G01_WAD_PROJECT/sign_up_otp/verify_otp.php",
                {
                    method: "POST",
                    body: formData
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "Incorrect OTP."
                );
            }


            // Verification successful

            otpVerified = true;

            verifiedEmail = email;
            verifiedOtp = otp;

            otpInput.readOnly = true;

            verifyOtpBtn.textContent = "Verified ✓";

            otpVerifyMessage.textContent =
                "Email verified successfully!";

            otpVerifyMessage.className = "text-success small";


        } catch (error) {

            otpVerified = false;
            verifiedEmail = "";
            verifiedOtp = "";

            verifyOtpBtn.disabled = false;
            verifyOtpBtn.textContent = "Verify OTP";

            otpVerifyMessage.textContent = error.message;
            otpVerifyMessage.className = "text-danger small";

        }

    });


    // ========================================
    // 12. EMAIL CHANGE DETECTION
    // ========================================

    emailInput.addEventListener("input", function () {

        const currentEmail =
            emailInput.value.trim().toLowerCase();

        if (currentEmail !== otpSentTo) {

            otpSentTo = "";

            otpVerified = false;
            verifiedEmail = "";
            verifiedOtp = "";

            otpInput.disabled = true;
            otpInput.readOnly = false;
            otpInput.value = "";
            otpInput.placeholder = "Please send OTP first";
            otpInput.dataset.otpEmail = "";

            verifyOtpBtn.disabled = true;
            verifyOtpBtn.textContent = "Verify OTP";

            otpMessage.textContent =
                "Email changed. Please request a new OTP.";

            otpMessage.className = "text-warning small";

            otpVerifyMessage.textContent = "";

            sendOtpBtn.textContent = "✉ OTP";
        }

    });


    // ========================================
    // 13. FINAL FORM SUBMISSION
    // ========================================

    signupForm.addEventListener("submit", function (event) {

    // 1. Validate every input again
    validateFullName();
    validatePhone();
    validateEmail();
    validateAddress();
    validatePassword();
    validateOTP();

     if (confirmPasswordInput.value.trim() === "") {

    const message = "Please confirm your password.";

    confirmPasswordInput.setCustomValidity(message);
    showError(confirmPasswordInput, message);
    }

    // 2. Check all form validations first
   if (!signupForm.checkValidity()) {

    event.preventDefault();

    const firstInvalidInput =
        signupForm.querySelector(":invalid");

    if (firstInvalidInput) {
        firstInvalidInput.focus();
    }

    return;
}


    // 3. Check whether OTP was verified successfully
    const currentEmail =
        emailInput.value.trim().toLowerCase();

    const currentOtp =
        otpInput.value.trim();

    if (
        !otpVerified ||
        currentEmail !== verifiedEmail ||
        currentEmail !== otpSentTo ||
        currentOtp !== verifiedOtp
    ) {

        event.preventDefault();

        otpVerifyMessage.textContent =
            "Please verify your email OTP before creating an account.";

        otpVerifyMessage.className = "text-danger small";

        otpInput.focus();

        return;
    }

});

});
