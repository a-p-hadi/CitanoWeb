(() => {
    const doctors = document.querySelector('#primary-menu > [data-citano-info="doctors"]');
    if (!doctors) return;

    const groups = [
        ['پزشکان'],
        ['مراکز درمانی', ['بیمارستان', 'کلینیک/درمانگاه']],
        ['آزمایشگاه'],
        ['تصویربرداری', ['رادیولوژی', 'سونوگرافی', 'سی تی اسکن', 'MRI', 'PET Scan', 'آنژیو', 'اکو', 'اسکن استخوان', 'ترموگرافی', 'فلوروسکوپی', 'نوکلئار (اسکنتیگرافی)']],
        ['داروخانه'],
        ['فیزیوتراپی'],
        ['ماساژ'],
    ];
    const menu = document.createElement('details');
    menu.className = 'citano-medical-menu';
    menu.dataset.menuKey = 'doctors';
    const trigger = document.createElement('summary');
    trigger.append(document.createTextNode('پزشکی'));
    const panel = document.createElement('ul');
    panel.className = 'citano-medical-panel';
    menu.append(trigger, panel);
    doctors.replaceWith(menu);
    const doctorDirectory = document.body.classList.contains('citano-dr-page');
    const downloadMenu = menu.parentElement.querySelector(':scope > .cv8-download');
    const downloadPage = downloadMenu && (downloadMenu.classList.contains('dl-nav-current') ||
        /^\/download(?:\/|-|$)/.test(location.pathname));
    if (doctorDirectory || downloadPage) {
        for (const item of menu.parentElement.querySelectorAll(':scope > .cv2-current, :scope > [aria-current]')) {
            item.classList.remove('cv2-current');
            item.removeAttribute('aria-current');
        }
        (doctorDirectory ? menu : downloadMenu).classList.add('cv2-current');
        if (downloadPage) {
            for (const link of downloadMenu.querySelectorAll('a[href]')) {
                if (link.pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '')) {
                    link.setAttribute('aria-current', 'page');
                }
            }
        }
    }
    const icon = doctors.querySelector('svg.cm-icon');
    if (icon) trigger.prepend(icon);
    const submenus = [];
    for (const [label, children] of groups) {
        const row = document.createElement('li');
        if (children) {
            const group = document.createElement('details');
            submenus.push(group);
            const heading = document.createElement('summary');
            heading.textContent = label;
            const list = document.createElement('ul');
            for (const child of children) {
                const item = document.createElement('li');
                item.textContent = child;
                list.append(item);
            }
            group.append(heading, list);
            row.append(group);
            group.addEventListener('toggle', () => {
                if (!group.open) return;
                for (const other of submenus) {
                    if (other !== group) other.open = false;
                }
            });
        } else if (label === 'پزشکان') {
            const link = document.createElement('a');
            link.className = 'cv8-nav-button';
            link.href = '/dr/';
            if (doctorDirectory) link.setAttribute('aria-current', 'page');
            link.textContent = label;
            row.append(link);
        } else {
            row.textContent = label;
        }
        panel.append(row);
    }
    document.addEventListener('click', event => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !menu.open) return;
        event.preventDefault();
        event.stopPropagation();
        const group = submenus.find(item => item.open);
        if (group) {
            group.open = false;
            group.querySelector('summary').focus();
        } else {
            menu.open = false;
            trigger.focus();
        }
    });
})();
