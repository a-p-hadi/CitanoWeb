(()=>{
 const section=document.querySelector('#artist-services');if(!section||section.querySelector('.ctartist-service-scroll'))return;
 const rows=Array.from(section.children).filter(e=>e.matches('.ap-service,.ap-service-category'));
 if(!rows.length)return;
 const list=document.createElement('div');list.className='ctartist-service-scroll';list.tabIndex=0;list.setAttribute('role','region');list.setAttribute('aria-label','فهرست خدمات و تعرفه‌ها؛ قابل پیمایش');rows[0].before(list);rows.forEach(row=>list.append(row));
 const gallery=document.querySelector('.ap-columns>.ap-gallery');
 if(!gallery)return;
 const desktop=window.matchMedia('(min-width:801px)');let frame=0;
 const align=()=>{
  frame=0;
  if(!desktop.matches){section.classList.remove('ctartist-services-aligned');section.style.removeProperty('height');return;}
  const available=Math.floor(gallery.getBoundingClientRect().bottom-section.getBoundingClientRect().top);
  const fixed=section.getBoundingClientRect().height-list.getBoundingClientRect().height;
  if(available-fixed<100){section.classList.remove('ctartist-services-aligned');section.style.removeProperty('height');return;}
  section.classList.add('ctartist-services-aligned');section.style.height=available+'px';
 };
 const schedule=()=>{if(!frame)frame=requestAnimationFrame(align);};
 const observer=new ResizeObserver(schedule);observer.observe(gallery);
 Array.from(section.parentElement.children).filter(e=>e!==section).forEach(e=>observer.observe(e));
 window.addEventListener('resize',schedule,{passive:true});
 document.fonts?.ready.then(schedule);schedule();
})();
