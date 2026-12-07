(() => {
    const form = document.querySelector('form[data-otp]');
    const verify = document.querySelector('form[data-verify]');
    const label = verify?.querySelector('[data-phone-label]');
    const change = verify?.querySelector('[data-change-phone]');
    if (!form || !label || !change) return;

    const resend = document.createElement('button');
    resend.type = 'button';
    resend.className = change.className;
    resend.classList.add('citano-otp-resend');
    const clock = document.createElement('bdi');
    clock.dir = 'ltr';
    clock.style.fontVariantNumeric = 'tabular-nums';
    change.before(resend);
    change.textContent = 'تغییر شماره';
    const digits = new Intl.NumberFormat('fa-IR', {minimumIntegerDigits: 2});
    let deadline = 0;
    let timer;
    function render() {
        const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        resend.disabled = seconds > 0;
        if (seconds) {
            clock.textContent = digits.format(Math.floor(seconds / 60)) + ':' + digits.format(seconds % 60);
            resend.replaceChildren('دریافت دوبارهٔ کد تا ', clock);
        } else {
            clearInterval(timer);
            resend.textContent = 'دریافت دوبارهٔ کد';
        }
    }
    // The account form writes the masked phone label after SMS acceptance.
    new MutationObserver(() => {
        deadline = Number(verify.dataset.resendAt) || Date.now() + 120000;
        clearInterval(timer);
        render();
        timer = setInterval(render, 250);
    }).observe(label, {childList: true, characterData: true, subtree: true});
    resend.addEventListener('click', () => {
        if (Date.now() >= deadline) form.requestSubmit(form.querySelector('[type=submit]'));
    });
    render();
})();


