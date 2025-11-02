function autoVerifyToken() {
  // Get the token from the URL parameter
  const urlParams = new URLSearchParams(window.location.search);
  const token = urlParams.get("token");

  if (token) {
    // Set the token in the form field
    document.getElementById("token").value = token;
    // Submit the form automatically
    document.getElementById("resetForm").submit();
  }
}

// Auto-submit if token is in URL
window.addEventListener("DOMContentLoaded", function () {
  const urlParams = new URLSearchParams(window.location.search);
});
