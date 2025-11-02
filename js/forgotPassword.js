function copyToken() {
  const tokenText = document.getElementById("resetToken").textContent;
  navigator.clipboard.writeText(tokenText).then(
    function () {
      alert("Token copied to clipboard!");
    },
    function (err) {
      // Fallback for older browsers
      const textArea = document.createElement("textarea");
      textArea.value = tokenText;
      document.body.appendChild(textArea);
      textArea.select();
      document.execCommand("copy");
      document.body.removeChild(textArea);
      alert("Token copied to clipboard!");
    }
  );
}
