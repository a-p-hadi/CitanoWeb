(()=>{
 const root=document.querySelector('.ap-page');if(!root)return;
 const status=root.querySelector('.ap-live');
 root.querySelector('[data-ap-share]')?.addEventListener('click',async()=>{const url=document.querySelector('link[rel="canonical"]')?.href||location.href;try{if(navigator.share)await navigator.share({title:document.title,url});else{await navigator.clipboard.writeText(url);status.textContent='نشانی پروفایل کپی شد.';}}catch(e){if(e.name!=='AbortError')status.textContent='برای اشتراک‌گذاری، نشانی صفحه را از نوار مرورگر کپی کنید.';}});
 const box=root.querySelector('.ap-lightbox');if(!box)return;let images=[],index=0,trigger;
 const photo=box.querySelector('img'),caption=box.querySelector('p'),prev=box.querySelector('[data-ap-prev]'),next=box.querySelector('[data-ap-next]');
 const render=()=>{photo.src=images[index];prev.disabled=index===0;next.disabled=index===images.length-1;box.querySelector('.ap-image-index').textContent=new Intl.NumberFormat('fa').format(index+1)+' / '+new Intl.NumberFormat('fa').format(images.length);};
 root.querySelectorAll('[data-ap-images]').forEach(button=>button.addEventListener('click',()=>{try{images=JSON.parse(button.dataset.apImages).filter(src=>new URL(src).origin==='https://api.citano.ir');}catch{images=[];}if(!images.length)return;index=0;trigger=button;photo.alt=button.dataset.apCaption;caption.textContent=button.dataset.apCaption;render();box.showModal();}));
 prev.addEventListener('click',()=>{if(index>0){index--;render();}});next.addEventListener('click',()=>{if(index<images.length-1){index++;render();}});
 box.querySelector('.ap-close').addEventListener('click',()=>box.close());box.addEventListener('close',()=>{photo.removeAttribute('src');trigger?.focus();});
 box.addEventListener('keydown',e=>{if(e.key==='ArrowLeft'){e.preventDefault();next.click();}if(e.key==='ArrowRight'){e.preventDefault();prev.click();}});
})();
