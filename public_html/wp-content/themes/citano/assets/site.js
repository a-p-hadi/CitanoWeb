// The same navigation is moved into a native modal on small screens.
(() => {
 const toggle=document.querySelector('.menu-toggle'), nav=document.querySelector('#primary-menu');
 if(!toggle || !nav) return;
 const origin=document.createComment('Citano desktop navigation');nav.before(origin);
 const sheet=document.createElement('dialog');sheet.className='cm-menu cv2-page';sheet.id='citano-mobile-menu';sheet.setAttribute('aria-label','منوی اصلی');
 const header=document.createElement('div');header.className='cm-menu-header';
 const brand=document.querySelector('.cv2-header .cv2-logo');if(brand)header.append(brand.cloneNode(true));
 const closeButton=document.createElement('button');closeButton.type='button';closeButton.className='cm-close';closeButton.setAttribute('aria-label','بستن منو');header.append(closeButton);
 const body=document.createElement('div');body.className='cm-menu-body';
 const footer=document.createElement('div');footer.className='cm-menu-footer';
 const register=document.createElement('a');register.className='cm-register';register.href='/#owners';register.textContent='ثبت‌نام آرایشگاه';
 const caption=document.createElement('p');caption.textContent='سیتانو، محصول آرا پیوند ایرانیان';footer.append(register,caption);sheet.append(header,body,footer);document.body.append(sheet);
 const owners=document.createElement('a');owners.href='/#owners';owners.className='cm-owners-row';owners.textContent='ویژه آرایشگاه‌ها';nav.children[1].after(owners);
 const paths={home:'<path d="m3 10 9-8 9 8v11h-6v-7H9v7H3Z"/>',salons:'<path d="M3 10v11h18V10M2 3h20v7c-2 3-4 0-5 0-2 3-4 0-5 0-2 3-4 0-5 0-2 3-4 0-5 0ZM9 21v-7h6v7"/>',owners:'<circle cx="6" cy="18" r="3"/><circle cx="18" cy="18" r="3"/><path d="m4 2 16 18M20 2 4 20"/>',doctors:'<path d="M5 3v6a5 5 0 0 0 10 0V3M3 3h4m6 0h4M10 14v3a4 4 0 0 0 8 0v-3"/><circle cx="18" cy="11" r="3"/>',download:'<path d="M12 2v13m-5-5 5 5 5-5M3 16v6h18v-6"/>',about:'<circle cx="12" cy="12" r="10"/><path d="M12 11v7m-2 0h4M12 6v1"/>',contact:'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 5 9 8 9-8"/>'};
 [...nav.children].forEach(row=>{const item=row.matches('details')?row.querySelector('summary'):row;const href=item.getAttribute('href')||'';const key=row.classList.contains('cm-owners-row')?'owners':row.matches('details')?'download':item.dataset.citanoInfo==='doctors'?'doctors':href.includes('about')?'about':href.includes('contact')?'contact':(href.includes('salons')||href.includes('citano_directory'))?'salons':'home';const icon=document.createElementNS('http://www.w3.org/2000/svg','svg');icon.setAttribute('viewBox','0 0 24 24');icon.setAttribute('aria-hidden','true');icon.classList.add('cm-icon');icon.innerHTML=paths[key];item.prepend(icon);if(key==='salons')register.prepend(icon.cloneNode(true));row.dataset.menuKey=key;});
 const cleanup=()=>{toggle.setAttribute('aria-expanded','false');document.body.classList.remove('cm-menu-open');};
 const close=()=>{if(sheet.open)sheet.close();cleanup();};
 document.addEventListener('citano:close-menu',close);sheet.addEventListener('close',cleanup);closeButton.addEventListener('click',close);register.addEventListener('click',close);
 sheet.addEventListener('click',e=>{if(e.target===sheet){const rect=sheet.getBoundingClientRect();if(e.clientY>rect.bottom||e.clientX<rect.left||e.clientX>rect.right)close();}});
 nav.addEventListener('click',e=>{if(e.target.closest('a'))close();});
 const media=matchMedia('(max-width:768px)');
 const arrange=()=>{close();if(media.matches){body.append(nav);toggle.setAttribute('aria-controls',sheet.id);}else{origin.after(nav);toggle.setAttribute('aria-controls',nav.id);}};
 media.addEventListener('change',arrange);arrange();
 toggle.addEventListener('click',()=>{if(!media.matches)return;if(sheet.open){close();return;}sheet.showModal();toggle.setAttribute('aria-expanded','true');document.body.classList.add('cm-menu-open');closeButton.focus();});
})();

// A published salon card may come from the standalone salon plugin.
document.querySelectorAll('.cv2-page .citano-card-body p:first-of-type').forEach(p => {
 if (p.querySelector('.citano-location-icon, a')) return;
 const pin = document.createElement('span'); pin.className='cv3-location-icon'; pin.setAttribute('aria-hidden','true');
 p.classList.add('cv3-location'); p.prepend(pin);
});


// Download choices remain informational until official release URLs exist.
(() => {
 const dialog = document.querySelector('.cv8-info-dialog');
 if (!dialog) return;
 const messages = {
  citano: ['دانلود سیتانو', 'لینک دانلود رسمی اپلیکیشن سیتانو به‌زودی در دسترس قرار می‌گیرد.'],
  barbers: ['دانلود اپلیکیشن آرایشگران', 'لینک دانلود رسمی اپلیکیشن آرایشگران به‌زودی در دسترس قرار می‌گیرد.'],
  medics: ['دانلود اپلیکیشن پزشکان', 'لینک دانلود رسمی اپلیکیشن پزشکان به‌زودی در دسترس قرار می‌گیرد.'],
  doctors: ['پزشکان', 'بخش پزشکان سیتانو هنوز در این سایت راه‌اندازی نشده است.'],
  about: ['درباره ما', 'سیتانو، محصول شرکت آرا پیوند ایرانیان، برای معرفی آرایشگاه‌ها و آسان‌تر کردن انتخاب خدمات و رزرو نوبت طراحی شده است.']
 };
 document.querySelectorAll('[data-citano-info]').forEach(button => button.addEventListener('click', () => {
  const message=messages[button.dataset.citanoInfo]; if (!message) return;
  dialog.querySelector('h2').textContent=message[0]; dialog.querySelector('.cv8-dialog-text').textContent=message[1];
  document.querySelectorAll('.cv8-download').forEach(d=>d.open=false);
  document.dispatchEvent(new Event('citano:close-menu'));
  dialog.showModal();
 }));
 document.addEventListener('click', e => document.querySelectorAll('.cv8-download[open]').forEach(d => {if(!d.contains(e.target)) d.open=false;}));
 document.addEventListener('keydown', e => {if(e.key==='Escape')document.querySelectorAll('.cv8-download').forEach(d=>d.open=false);});
})();
