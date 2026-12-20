(() => {
    const bear = document.getElementById("labstockBear");
    const modal = document.getElementById("catalogLoginModal");

    if (!bear || !modal) return;

    const password = modal.querySelector('input[type="password"]');
    const username = modal.querySelector(
        'input[name="identifier"], input[name="username"], input[name="email"], input[type="email"]'
    );

    const watchPassword = () => {
        bear.classList.add("is-watching-password");
    };

    const lookAgain = () => {
        bear.classList.remove("is-watching-password");
    };

    password?.addEventListener("focus", watchPassword);
    username?.addEventListener("focus", lookAgain);

    modal.addEventListener("focusin", event => {
        if (event.target.matches('input[type="password"]')) {
            watchPassword();
        } else if (event.target.matches('input[type="text"], input[type="email"]')) {
            lookAgain();
        }
    });

    document.addEventListener("mousemove", event => {
        if (bear.classList.contains("is-watching-password")) return;

        const rect = bear.getBoundingClientRect();
        const x = (event.clientX - (rect.left + rect.width / 2)) / (rect.width / 2);
        const y = (event.clientY - (rect.top + rect.height / 2)) / (rect.height / 2);

        const eyeX = Math.max(-3, Math.min(3, x * 3));
        const eyeY = Math.max(-3, Math.min(3, y * 3));

        bear.querySelectorAll(".bear-pupil").forEach(pupil => {
            pupil.style.setProperty("--eye-x", eyeX + "px");
            pupil.style.setProperty("--eye-y", eyeY + "px");
        });
    });

    modal.addEventListener("click", event => {
        if (event.target.closest("#catalogLoginClose, #catalogLoginCancel")) {
            lookAgain();
        }
    });
})();
