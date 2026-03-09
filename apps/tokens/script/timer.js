document.addEventListener("DOMContentLoaded", function() {
    let timeLeft = 5;
    const counter = document.getElementById('counter');
    const downloadUrl = document.body.dataset.downloadUrl;

    function countdown() {
        counter.innerText = timeLeft;
        if (timeLeft <= 0) {
            window.location.href = downloadUrl;
        } else {
            timeLeft--;
            setTimeout(countdown, 1000);
        }
    }

    countdown();
});
