$(document).ready(function () {
  tooglepassword();
  $("#login-btn").click(function (e) {
    e.preventDefault();
    login();
  });
});
function tooglepassword() {
  const togglePasswordBtn = document.getElementById("toggle-password");
  const passwordInput = document.getElementById("password");

  if (!togglePasswordBtn || !passwordInput) return;

  togglePasswordBtn.addEventListener("click", function (e) {
    e.preventDefault();
    const isHidden = passwordInput.getAttribute("type") === "password";
    passwordInput.setAttribute("type", isHidden ? "text" : "password");
    togglePasswordBtn.textContent = isHidden ? "Hide" : "Show";
  });
}
function login() {
  const email = document.getElementById("email").value;
  const password = document.getElementById("password").value;
  const newLocal = "http://localhost/senior/php/login/check_user.php";
  if (!email || !password) {
    alert("Please fill in all fields.");
    return;
  }
  $.ajax({
    url: newLocal,
    method: "POST",
    data: {
      email: email,
      password: password,
    },
    success: function (response) {
      if (response === "Admin") {
        window.location.href =
          "http://localhost/senior/admin/pending_users.php";
      } else if (response === "User") {
        window.location.href = "http://localhost/senior/user/index.html";
      } else {
        alert(response);
      }
    },
    error: function (xhr, status, error) {
      alert("connection error");
    },
  });
}
