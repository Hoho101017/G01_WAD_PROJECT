document.addEventListener("DOMContentLoaded", function () {
    const emailInput = document.getElementById("resetEmail");
    const csrfInput = document.getElementById("passwordResetCsrf");
    const sendOtpBtn = document.getElementById("sendResetOtpBtn");
    const otpMessage = document.getElementById("resetOtpMessage");
    const resetForm = document.getElementById("passwordResetForm");
    const passwordInput = document.getElementById("resetPassword");
    const confirmPasswordInput = document.getElementById("confirmResetPassword");

    if (
        !emailInput ||
        !csrfInput ||
        !sendOtpBtn ||
        !otpMessage ||
        !resetForm ||
        !passwordInput ||
        !confirmPasswordInput
    ) {
        console.error("Password reset form elements are missing.");
        return;
    }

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
                throw new Error(result.message || "Unable to request a reset code.");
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

    resetForm.addEventListener("submit", function (event) {
        passwordInput.setCustomValidity("");
        confirmPasswordInput.setCustomValidity("");

        if (!resetForm.checkValidity()) {
            event.preventDefault();
            resetForm.reportValidity();
            return;
        }

        if (passwordInput.value !== confirmPasswordInput.value) {
            event.preventDefault();
            confirmPasswordInput.setCustomValidity("Passwords do not match.");
            confirmPasswordInput.reportValidity();
        }
    });
});
