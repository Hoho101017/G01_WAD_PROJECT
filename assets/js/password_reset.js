
document.addEventListener("DOMContentLoaded", function () {
    const emailInput = document.getElementById("resetEmail");
    const csrfInput = document.getElementById("passwordResetCsrf");
    const sendOtpBtn = document.getElementById("sendResetOtpBtn");
    const otpMessage = document.getElementById("resetOtpMessage");
    const resetForm = document.getElementById("passwordResetForm");
    const passwordInput = document.getElementById("resetPassword");
    const passwordFeedback = document.getElementById("resetPasswordFeedback");
    const confirmPasswordInput = document.getElementById("confirmResetPassword");
    const emailFeedback = document.getElementById("resetEmailFeedback");
    const otpInput = document.getElementById("resetOtp");
    const otpFeedback = document.getElementById("resetOtpFeedback");
    const confirmPasswordFeedback = document.getElementById(
        "confirmResetPasswordFeedback"
    );

    if (
        !emailInput ||
        !emailFeedback ||
        !csrfInput ||
        !sendOtpBtn ||
        !otpMessage ||
        !otpInput ||
        !otpFeedback ||
        !resetForm ||
        !passwordInput ||
        !passwordFeedback ||
        !confirmPasswordInput ||
        !confirmPasswordFeedback
    ) {
        console.error("Password reset form elements are missing.");
        return;
    }

    const passwordPattern =
        /^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{6,8}$/;

    const passwordErrorMessage =
        "Password must contain 6–8 characters, at least one uppercase letter, one number and one special character, no space.";

    function setFieldError(input, feedback, message) {
        input.classList.toggle("is-invalid", message !== "");
        input.setAttribute("aria-invalid", String(message !== ""));
        feedback.textContent = message;
        return message === "";
    }

    function validateEmail(showRequired) {
        if (emailInput.value.trim() === "") {
            return setFieldError(
                emailInput,
                emailFeedback,
                showRequired ? "Please enter your email address." : ""
            );
        }

        return setFieldError(
            emailInput,
            emailFeedback,
            emailInput.validity.valid ? "" : "Please enter a valid email address."
        );
    }

    function validateOtp(showRequired) {
        if (otpInput.value === "") {
            return setFieldError(
                otpInput,
                otpFeedback,
                showRequired ? "Enter the 6-digit password reset code." : ""
            );
        }

        return setFieldError(
            otpInput,
            otpFeedback,
            /^[0-9]{6}$/.test(otpInput.value)
                ? ""
                : "Enter the 6-digit password reset code."
        );
    }

    function validatePasswordFormat(showRequired) {
        const password = passwordInput.value;
        let errorMessage = "";

        if (password === "") {
            errorMessage = showRequired ? "Please enter your password." : "";
        } else if (!passwordPattern.test(password)) {
            errorMessage = passwordErrorMessage;
        }

        return setFieldError(
            passwordInput,
            passwordFeedback,
            errorMessage
        );
    }

    function validateConfirmPassword(showRequired) {
        let errorMessage = "";

        if (confirmPasswordInput.value === "") {
            if (showRequired) {
                errorMessage = "Please confirm your password.";
            }
        } else if (confirmPasswordInput.value !== passwordInput.value) {
            errorMessage = "Passwords do not match.";
        }

        return setFieldError(
            confirmPasswordInput,
            confirmPasswordFeedback,
            errorMessage
        );
    }

    // Send OTP
    sendOtpBtn.addEventListener("click", async function () {
        const email = emailInput.value.trim().toLowerCase();

        if (!validateEmail(true)) {
            emailInput.focus();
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

    
    emailInput.addEventListener("input", function () {
        validateEmail(false);
    });
    emailInput.addEventListener("blur", function () {
        validateEmail(true);
    });

    otpInput.addEventListener("input", function () {
        validateOtp(false);
    });
    otpInput.addEventListener("blur", function () {
        validateOtp(true);
    });

    passwordInput.addEventListener("input", function () {
        validatePasswordFormat(false);
        validateConfirmPassword(false);
    });
    passwordInput.addEventListener("blur", function () {
        validatePasswordFormat(true);
    });
    confirmPasswordInput.addEventListener("input", function () {
        validateConfirmPassword(false);
    });
    confirmPasswordInput.addEventListener("blur", function () {
        validateConfirmPassword(true);
    });

    // Form submission validation
    resetForm.addEventListener("submit", function (event) {
        const fieldsAreValid = [
            validateEmail(true),
            validateOtp(true),
            validatePasswordFormat(true),
            validateConfirmPassword(true)
        ].every(Boolean);

        if (!fieldsAreValid) {
            event.preventDefault();
        }
    });
});
