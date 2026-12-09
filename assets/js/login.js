
const loginForm = document.getElementById("loginForm");

const email = document.getElementById("email");
const password = document.getElementById("password");
const errorMessage = document.getElementById("errorMessage");

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


// EMAIL VALIDATION
email.addEventListener("blur", function() {

    if (email.value.trim() === "") {
        errorMessage.textContent = "";

    } else if (!emailPattern.test(email.value.trim())) {
        errorMessage.textContent = "Please enter a valid email address.";

    } else {
        errorMessage.textContent = "";
    }

});


// PASSWORD VALIDATION
password.addEventListener("blur", function() {

    if (password.value === "") {
        errorMessage.textContent = "";
    } else if (password.value.length < 8) {
        errorMessage.textContent = "Password must be at least 8 characters long.";
    } else {
        errorMessage.textContent = "";
    }

});


// FORM SUBMISSION VALIDATION
loginForm.addEventListener("submit", function(event) {

    const emailValue = email.value.trim();
    const passwordValue = password.value;

    errorMessage.textContent = "";

    if (emailValue === "" || passwordValue === "") {

        errorMessage.textContent = "Please fill in all fields.";
        event.preventDefault();

    } else if (!emailPattern.test(emailValue)) {

        errorMessage.textContent = "Please enter a valid email address.";
        event.preventDefault();

    }

});
