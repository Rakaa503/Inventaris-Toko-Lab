(() => {
    const input = document.querySelector("#header-product-search");
    if (!input) return;

    const recommendations = [
        "Stetoskop",
        "Mikroskop",
        "Tensimeter",
        "Termometer Digital",
        "Tabung Reaksi",
        "Sarung Tangan Medis",
        "Pipet Laboratorium",
        "Centrifuge"
    ];

    let index = 0;
    let interval = null;
    let focused = false;
    let animationTimeout = null;

    function changePlaceholder() {
        if (focused || input.value.trim() !== "") return;

        input.classList.add("placeholder-changing");

        animationTimeout = setTimeout(() => {
            index = (index + 1) % recommendations.length;
            input.placeholder = "Cari " + recommendations[index] + "...";
            input.classList.remove("placeholder-changing");
        }, 250);
    }

    function startRotation() {
        if (interval || focused || input.value.trim() !== "") return;
        interval = setInterval(changePlaceholder, 2400);
    }

    function stopRotation() {
        clearInterval(interval);
        interval = null;
        clearTimeout(animationTimeout);
        input.classList.remove("placeholder-changing");
    }

    input.placeholder = "Cari " + recommendations[index] + "...";

    input.addEventListener("focus", () => {
        focused = true;
        stopRotation();
    });

    input.addEventListener("blur", () => {
        focused = false;
        startRotation();
    });

    input.addEventListener("input", () => {
        if (input.value.trim() !== "") {
            stopRotation();
        } else if (!focused) {
            startRotation();
        }
    });

    startRotation();
})();