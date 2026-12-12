
const loginForm = document.getElementById("loginForm");

const email = document.getElementById("email");

const password = document.getElementById("password");
const emailError = document.getElementById("emailError");
const passwordError = document.getElementById("passwordError");
const errorMessage = document.getElementById("errorMessage");

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


// EMAIL VALIDATION
email.addEventListener("blur", function() {

    if (email.value.trim() === "") {
        emailError.textContent = "";

    } else if (!emailPattern.test(email.value.trim())) {
        emailError.textContent = "Please enter a valid email address.";

    } else {
        emailError.textContent = "";
    }

});


// FORM SUBMISSION VALIDATION
loginForm.addEventListener("submit", function(event) {

    const emailValue = email.value.trim();
    const passwordValue = password.value;

    emailError.textContent = "";
    passwordError.textContent = "";

    if (emailValue === "" || passwordValue === "") {

        errorMessage.textContent = "Please fill in all fields.";
        event.preventDefault();

    } else if (!emailPattern.test(emailValue)) {

        errorMessage.textContent = "Please enter a valid email address.";
        event.preventDefault();

    }

});
