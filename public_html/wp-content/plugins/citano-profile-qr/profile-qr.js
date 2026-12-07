(() => {
    const url = window.citanoProfileQr;
    const tools = document.querySelector('.sp-quiet,.ap-tools');
    if (!tools || typeof window.qrcode !== 'function' || !url) return;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'citano-qr-trigger';
    trigger.textContent = 'کد QR';
    const isSalon = tools.matches('.sp-quiet');
    if (!isSalon) tools.append(trigger);

    const dialog = document.createElement('dialog');
    dialog.className = 'citano-qr-dialog';
    dialog.dir = 'rtl';
    dialog.setAttribute('aria-labelledby','citano-qr-title');
    const title = document.createElement('h2');
    title.id = 'citano-qr-title';
    title.textContent = 'کد QR این پروفایل';
    const image = document.createElement('img');
    image.width = 240;
    image.height = 240;
    image.alt = 'کد QR برای باز کردن این پروفایل در سیتانو';
    const download = document.createElement('a');
    download.download = 'citano-profile-qr.svg';
    download.textContent = 'دانلود کد QR';
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = 'بستن';
    close.addEventListener('click', () => dialog.close());
    dialog.append(title,image,download,close);
    document.body.append(dialog);

    let imageUrl;
    function prepareImage() {
        if (!imageUrl) {
            const qr = window.qrcode(0,'M');
            qr.addData(url);
            qr.make();
            imageUrl = URL.createObjectURL(new Blob(
                [qr.createSvgTag({cellSize:6,margin:24,scalable:true})],
                {type:'image/svg+xml'}
            ));
            image.src = download.href = imageUrl;
        }
        return imageUrl;
    }

    if (isSalon) {
        const card = document.createElement('section');
        card.className = 'citano-qr-salon-card';
        card.setAttribute('aria-label', 'کد QR سالن');
        const copy = document.createElement('div');
        const heading = document.createElement('h2');
        heading.textContent = 'کد QR سالن';
        const description = document.createElement('p');
        description.textContent = 'برای باز کردن صفحه سالن اسکن کنید';
        trigger.textContent = 'نمایش و دانلود کد';
        copy.append(heading, description, trigger);
        const preview = image.cloneNode();
        preview.width = preview.height = 120;
        preview.src = prepareImage();
        card.append(copy, preview);
        tools.after(card);
    }

    trigger.addEventListener('click', () => {
        prepareImage();
        dialog.showModal();
    });
})();
