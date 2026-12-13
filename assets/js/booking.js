
document.addEventListener("DOMContentLoaded", function () {

    const bookingForm = document.getElementById("bookingForm");

    const fullNameInput = document.getElementById("full_name");
    const phoneInput = document.getElementById("phone");
    const emailInput = document.getElementById("email");
    const addressInput = document.getElementById("address");

    if (
        !bookingForm ||
        !fullNameInput ||
        !phoneInput ||
        !emailInput ||
        !addressInput
    ) {
        console.error("Booking form elements are missing.");
        return;
    }

    function showError(input, message) {

        let errorMessage = input.parentElement.querySelector(
            ".validation-error"
        );

        if (!errorMessage) {
            errorMessage = document.createElement("small");
            errorMessage.className = "validation-error text-danger d-block";
            input.insertAdjacentElement("afterend", errorMessage);
        }

        errorMessage.textContent = message;
        input.classList.add("is-invalid");
    }

    function clearError(input) {

        input.setCustomValidity("");
        input.classList.remove("is-invalid");

        const errorMessage = input.parentElement.querySelector(
            ".validation-error"
        );

        if (errorMessage) {
            errorMessage.remove();
        }
    }

    function validateFullName() {

        const namePattern = /^[A-Za-z ]+$/;
        const value = fullNameInput.value.trim();

        fullNameInput.setCustomValidity("");

        if (value === "") {

            const message = "Please enter your full name.";
            fullNameInput.setCustomValidity(message);
            showError(fullNameInput, message);

        } else if (!namePattern.test(value)) {

            const message = "Full name can only contain uppercase and lowercase letters.";
            fullNameInput.setCustomValidity(message);
            showError(fullNameInput, message);

        } else if (value.length > 100) {

            const message = "Full name must not exceed 100 characters.";
            fullNameInput.setCustomValidity(message);
            showError(fullNameInput, message);

        } else {

            clearError(fullNameInput);
        }
    }

    function validatePhone() {

        const phone = phoneInput.value.trim();
        const phonePattern = /^01[0-9]{8,9}$/;

        phoneInput.setCustomValidity("");

        if (phone === "") {

            const message = "Please enter your phone number.";
            phoneInput.setCustomValidity(message);
            showError(phoneInput, message);

        } else if (!phonePattern.test(phone)) {

            const message =
                "Please enter a valid Malaysian phone number (e.g. 0123456789).";

            phoneInput.setCustomValidity(message);
            showError(phoneInput, message);

        } else {

            clearError(phoneInput);
        }
    }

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

            const message = "Please enter a valid email address.";
            emailInput.setCustomValidity(message);
            showError(emailInput, message);

        } else {

            clearError(emailInput);
        }
    }

    function validateAddress() {

        const address = addressInput.value.trim();

        addressInput.setCustomValidity("");

        if (address === "") {

            const message = "Please enter your address.";
            addressInput.setCustomValidity(message);
            showError(addressInput, message);

        } else if (address.length > 100) {

            const message = "Address must not exceed 100 characters.";
            addressInput.setCustomValidity(message);
            showError(addressInput, message);

        } else {

            clearError(addressInput);
        }
    }

    fullNameInput.addEventListener("input", validateFullName);
    fullNameInput.addEventListener("blur", validateFullName);

    phoneInput.addEventListener("input", validatePhone);
    phoneInput.addEventListener("blur", validatePhone);

    emailInput.addEventListener("input", validateEmail);
    emailInput.addEventListener("blur", validateEmail);

    addressInput.addEventListener("input", validateAddress);
    addressInput.addEventListener("blur", validateAddress);

    bookingForm.addEventListener("submit", function (event) {

        validateFullName();
        validatePhone();
        validateEmail();
        validateAddress();

        if (!bookingForm.checkValidity()) {

            event.preventDefault();

            const firstInvalidInput =
                bookingForm.querySelector(":invalid");

            if (firstInvalidInput) {
                firstInvalidInput.focus();
                firstInvalidInput.reportValidity();
            }

            return;
        }

    });

    console.log("Booking JavaScript connected successfully!");

});
