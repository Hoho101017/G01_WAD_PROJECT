
document.addEventListener("DOMContentLoaded", function () {
    const emailInput = document.getElementById("resetEmail");
    const csrfInput = document.getElementById("passwordResetCsrf");
    const sendOtpBtn = document.getElementById("sendResetOtpBtn");
    const otpMessage = document.getElementById("resetOtpMessage");
    const resetForm = document.getElementById("passwordResetForm");
    const passwordInput = document.getElementById("resetPassword");
    const passwordFeedback = document.getElementById("resetPasswordFeedback");
    const confirmPasswordInput = document.getElementById("confirmResetPassword");

    if (
        !emailInput ||
        !csrfInput ||
        !sendOtpBtn ||
        !otpMessage ||
        !resetForm ||
        !passwordInput ||
        !passwordFeedback ||
        !confirmPasswordInput
    ) {
        console.error("Password reset form elements are missing.");
        return;
    }

    const passwordPattern =
        /^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{6,8}$/;

    const passwordErrorMessage =
        "Password must contain 6–8 characters, at least one uppercase letter, one number and one special character, no space.";

    function validatePasswordFormat() {
        const password = passwordInput.value;
        const isValid = password === "" || passwordPattern.test(password);

        passwordInput.setCustomValidity(
            isValid ? "" : passwordErrorMessage
        );
        passwordInput.classList.toggle("is-invalid", !isValid);
        passwordInput.setAttribute("aria-invalid", String(!isValid));
        passwordFeedback.textContent = isValid ? "" : passwordErrorMessage;

        return isValid;
    }

    // Send OTP
    sendOtpBtn.addEventListener("click", async function () {
        const email = emailInput.value.trim().toLowerCase();

        emailInput.setCustomValidity("");

        if (!emailInput.checkValidity()) {
            emailInput.reportValidity();
            return;
        }

        const formData = new FormData();
        formData.append("purpose", "password_reset");
        formData.append("email", email);
        formData.append("csrf_token", csrfInput.value);

        sendOtpBtn.disabled = true;
        sendOtpBtn.textContent = "Sending...";
        otpMessage.textContent = "";

        try {
            const response = await fetch(
                "/G01_WAD_PROJECT/sign_up_otp/send_otp.php",
                {
                    method: "POST",
                    body: formData
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "Unable to request a reset code."
                );
            }

            otpMessage.textContent = result.message;
            otpMessage.className = "text-success small";
            sendOtpBtn.textContent = "Resend code";

        } catch (error) {
            otpMessage.textContent = error.message;
            otpMessage.className = "text-danger small";
            sendOtpBtn.textContent = "Send code";

        } finally {
            sendOtpBtn.disabled = false;
        }
    });

    
    // Password format validation - immediate inline feedback
    passwordInput.addEventListener("input", function () {
        validatePasswordFormat();
        confirmPasswordInput.setCustomValidity("");
    });

    // Confirm password validation - immediate feedback
    confirmPasswordInput.addEventListener("input", function () {

        if (confirmPasswordInput.value === "") {
            confirmPasswordInput.setCustomValidity("");
            return;
        }

        if (confirmPasswordInput.value !== passwordInput.value) {
            confirmPasswordInput.setCustomValidity(
                "Passwords do not match."
            );
            confirmPasswordInput.reportValidity();
        } else {
            confirmPasswordInput.setCustomValidity("");
        }
    });

 

    // Form submission validation
    resetForm.addEventListener("submit", function (event) {
        const passwordIsValid = validatePasswordFormat();
        confirmPasswordInput.setCustomValidity("");

        // Check password format
        if (!passwordIsValid || passwordInput.value === "") {
            event.preventDefault();
            passwordInput.reportValidity();
            return;
        }

        // Check confirm password
        if (passwordInput.value !== confirmPasswordInput.value) {
            event.preventDefault();

            confirmPasswordInput.setCustomValidity(
                "Passwords do not match."
            );

            confirmPasswordInput.reportValidity();
            return;
        }

        // Check other required fields
        if (!resetForm.checkValidity()) {
            event.preventDefault();
            resetForm.reportValidity();
        }
    });
});
