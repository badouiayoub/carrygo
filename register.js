(function () {
  function initRegisterForm() {
    window.__registerMainLoaded = true;

    var form = document.getElementById("registerForm");
    var submitBtn = document.getElementById("submitBtn");
    var btnText = document.getElementById("btnText");
    var spinner = document.getElementById("spinner");
    var alertBox = document.getElementById("alertBox");
    var pwInput = document.getElementById("password");
    var pwBar = document.getElementById("pwBar");

    if (!form || !submitBtn || !btnText || !spinner || !alertBox || !pwBar) {
      return;
    }

    function showAlert(message, type) {
      var t = type || "error";
      alertBox.className = "alert " + t;
      alertBox.innerHTML = message;
      alertBox.scrollIntoView({ behavior: "smooth", block: "center" });
    }

    function hideAlert() {
      alertBox.className = "alert";
      alertBox.innerHTML = "";
    }

    if (pwInput) {
      pwInput.addEventListener("input", function () {
        var val = pwInput.value;
        var score = 0;

        if (val.length >= 8) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        var colors = ["#e57373", "#ff9800", "#c9a84c", "#81c784"];
        var widths = ["25%", "50%", "75%", "100%"];

        if (val.length === 0) {
          pwBar.style.width = "0%";
          pwBar.style.background = "transparent";
          return;
        }

        pwBar.style.width = widths[score - 1] || "10%";
        pwBar.style.background = colors[score - 1] || "#e57373";
      });
    }

    var cameras = {};

    window.initCamera = async function initCamera(blockId) {
      var block = document.getElementById(blockId);
      if (!block) return;

      var video = block.querySelector(".camera-video");
      var controls = block.querySelector(".camera-controls");
      var fileArea = block.querySelector(".file-upload-area");

      if (!video || !controls) return;
      if (fileArea) fileArea.style.display = "none";

      try {
        var stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: "user" },
        });
        cameras[blockId] = { stream: stream, captured: null };
        video.srcObject = stream;
        video.style.display = "block";
        video.play();
        controls.classList.add("visible");
      } catch (e) {
        showAlert(
          "Camera access denied. Please allow camera permissions or use file upload.",
          "error",
        );
      }
    };

    window.capturePhoto = function capturePhoto(blockId) {
      var block = document.getElementById(blockId);
      if (!block) return;

      var video = block.querySelector(".camera-video");
      var canvas = block.querySelector(".camera-canvas");
      var preview = block.querySelector(".preview-img");

      if (
        !video ||
        !canvas ||
        !preview ||
        !video.videoWidth ||
        !video.videoHeight
      ) {
        showAlert("Camera is not ready yet. Please try again.", "error");
        return;
      }

      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      canvas.getContext("2d").drawImage(video, 0, 0);

      var dataURL = canvas.toDataURL("image/jpeg", 0.85);
      if (!cameras[blockId])
        cameras[blockId] = { stream: null, captured: null };
      cameras[blockId].captured = dataURL;

      preview.src = dataURL;
      preview.style.display = "block";
      video.style.display = "none";

      var hiddenInput = block.querySelector(".camera-data");
      if (hiddenInput) hiddenInput.value = dataURL;
    };

    window.retakePhoto = function retakePhoto(blockId) {
      var block = document.getElementById(blockId);
      if (!block) return;

      var video = block.querySelector(".camera-video");
      var preview = block.querySelector(".preview-img");

      if (!video || !preview) return;

      if (cameras[blockId]) cameras[blockId].captured = null;
      preview.style.display = "none";
      video.style.display = "block";

      var hiddenInput = block.querySelector(".camera-data");
      if (hiddenInput) hiddenInput.value = "";
    };

    window.switchTab = function switchTab(blockId, tab) {
      var block = document.getElementById(blockId);
      if (!block) return;

      var tabs = block.querySelectorAll(".upload-tab");
      var fileArea = block.querySelector(".file-upload-area");
      var camArea = block.querySelector(".camera-area");
      var activeTab = block.querySelector('[data-tab="' + tab + '"]');

      tabs.forEach(function (t) {
        t.classList.remove("active");
      });
      if (activeTab) activeTab.classList.add("active");

      if (tab === "file") {
        if (fileArea) fileArea.style.display = "flex";
        if (camArea) camArea.style.display = "none";

        if (cameras[blockId] && cameras[blockId].stream) {
          cameras[blockId].stream.getTracks().forEach(function (t) {
            t.stop();
          });
        }
        delete cameras[blockId];
        return;
      }

      if (fileArea) fileArea.style.display = "none";
      if (camArea) camArea.style.display = "block";
      initCamera(blockId);
    };

    document.querySelectorAll('input[type="file"]').forEach(function (input) {
      input.addEventListener("change", function () {
        var file = input.files && input.files[0];
        if (!file) return;

        var block = input.closest(".upload-area");
        var preview = block ? block.querySelector(".preview-img") : null;
        var icon = block ? block.querySelector("svg") : null;
        var hint = block ? block.querySelector("p") : null;

        if (!preview) return;

        preview.src = URL.createObjectURL(file);
        preview.style.display = "block";
        if (icon) icon.style.display = "none";
        if (hint) hint.style.display = "none";
      });
    });

    form.addEventListener("submit", async function (e) {
      e.preventDefault();
      hideAlert();

      var fullNameEl = document.getElementById("fullName");
      var emailEl = document.getElementById("email");
      var passwordEl = document.getElementById("password");
      var confirmEl = document.getElementById("confirmPassword");
      var phoneEl = document.getElementById("phone");
      var cityEl = document.getElementById("city");
      var idNumberEl = document.getElementById("idNumber");
      var countryEl = document.getElementById("country");
      var selfieFileInput = document.getElementById("selfieFileInput");
      var selfieDataEl = document.getElementById("selfieData");
      var idFileInput = document.getElementById("idFileInput");
      var idDataEl = document.getElementById("idData");

      var fullName = fullNameEl ? fullNameEl.value.trim() : "";
      var email = emailEl ? emailEl.value.trim() : "";
      var password = passwordEl ? passwordEl.value : "";
      var confirm = confirmEl ? confirmEl.value : "";
      var phone = phoneEl ? phoneEl.value.trim() : "";
      var city = cityEl ? cityEl.value.trim() : "";
      var idNumber = idNumberEl ? idNumberEl.value.trim() : "";

      if (!fullName) return showAlert("Please enter your full name.");
      if (!/\S+@\S+\.\S+/.test(email))
        return showAlert("Please enter a valid email address.");
      if (password.length < 8)
        return showAlert("Password must be at least 8 characters.");
      if (password !== confirm) return showAlert("Passwords do not match.");
      if (!phone) return showAlert("Please enter your phone number.");
      if (!city) return showAlert("Please enter your city.");
      if (!idNumber) return showAlert("Please enter your ID number.");

      var selfieFile =
        selfieFileInput && selfieFileInput.files
          ? selfieFileInput.files[0]
          : null;
      var selfieBase64 = selfieDataEl ? selfieDataEl.value : "";
      if (!selfieFile && !selfieBase64)
        return showAlert(
          "Please provide a selfie photo (upload or take with camera).",
        );

      var idFile =
        idFileInput && idFileInput.files ? idFileInput.files[0] : null;
      var idBase64 = idDataEl ? idDataEl.value : "";
      if (!idFile && !idBase64)
        return showAlert(
          "Please provide your ID image (upload or take with camera).",
        );

      var fd = new FormData();
      fd.append("fullName", fullName);
      fd.append("email", email);
      fd.append("password", password);
      fd.append("phone", phone);
      fd.append("country", countryEl ? countryEl.value : "");
      fd.append("city", city);
      fd.append("idNumber", idNumber);

      if (selfieFile) fd.append("selfie", selfieFile);
      if (selfieBase64) fd.append("selfieBase64", selfieBase64);
      if (idFile) fd.append("idImage", idFile);
      if (idBase64) fd.append("idBase64", idBase64);

      submitBtn.disabled = true;
      btnText.style.display = "none";
      spinner.style.display = "block";

      var apiUrl = "http://localhost/senior/register.php";

      try {
        var response = await fetch(apiUrl, {
          method: "POST",
          body: fd,
        });

        var raw = await response.text();
        var result = null;

        try {
          result = JSON.parse(raw.replace(/^\uFEFF/, "").trim());
        } catch (err) {
          throw new Error(
            "Unexpected server response (HTTP " + response.status + ").",
          );
        }

        if (!response.ok) {
          if (response.status === 405) {
            throw new Error(
              "HTTP 405: PHP endpoint rejected this method on the current server. Open via http://localhost/senior/register.html",
            );
          }
          throw new Error(
            result && result.message
              ? result.message
              : "Request failed with HTTP " + response.status + ".",
          );
        }

        if (result.success) {
          form.reset();
          pwBar.style.width = "0%";
          pwBar.style.background = "transparent";

          document.querySelectorAll(".preview-img").forEach(function (img) {
            img.style.display = "none";
            img.removeAttribute("src");
          });

          Object.keys(cameras).forEach(function (id) {
            if (cameras[id] && cameras[id].stream) {
              cameras[id].stream.getTracks().forEach(function (t) {
                t.stop();
              });
            }
            delete cameras[id];
          });
        } else {
          var errors = Array.isArray(result.errors)
            ? result.errors
                .map(function (msg) {
                  return "- " + msg;
                })
                .join("<br>")
            : result.message || "Registration failed. Please try again.";
          showAlert(errors);
        }
      } catch (err) {
        var catchMessage =
          err && err.message
            ? err.message
            : "Request failed. Please try again.";
        showAlert(catchMessage);
      } finally {
        submitBtn.disabled = false;
        btnText.style.display = "block";
        spinner.style.display = "none";
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initRegisterForm);
  } else {
    initRegisterForm();
  }
})();
