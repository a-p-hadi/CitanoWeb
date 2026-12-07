for(const group of document.querySelectorAll('.cthome-explore .cthome-choice-group')){
  const list=group.querySelector('ul');
  if(!list || list.children.length<2)continue;
  const carousel=document.createElement('div');
  carousel.className='citano-account-carousel';
  list.before(carousel);
  const motion=matchMedia('(prefers-reduced-motion: reduce)');
  let moving=false,visible=false,paused=motion.matches;
  function control(label,arrow,handler){
    const button=document.createElement('button');
    button.type='button';
    button.textContent=arrow;
    button.setAttribute('aria-label',label);
    button.onclick=handler;
    return button;
  }
  function shift(forward){
    if(moving || list.scrollWidth<=list.clientWidth+1)return;
    moving=true;
    list.scrollLeft=0;
    const item=forward?list.firstElementChild:list.lastElementChild;
    const gap=parseFloat(getComputedStyle(list).columnGap)||0;
    const distance=item.getBoundingClientRect().width+gap;
    if(!forward){list.prepend(item);list.scrollLeft=-distance}
    let copy;
    if(forward){
      copy=item.cloneNode(true);
      copy.inert=true;
      copy.setAttribute('aria-hidden','true');
      list.append(copy);
    }
    const start=performance.now();
    const duration=motion.matches?0:420;
    function frame(now){
      const t=duration?Math.min(1,(now-start)/duration):1;
      const progress=t*t*(3-2*t);
      list.scrollLeft=-distance*(forward?progress:1-progress);
      if(t<1){requestAnimationFrame(frame);return}
      if(forward){copy.remove();list.append(item)}
      list.scrollLeft=0;
      moving=false;
    }
    requestAnimationFrame(frame);
  }
  const previous=control('قبلی','›',()=>shift(false));
  const next=control('بعدی','‹',()=>shift(true));
  carousel.append(next,list,previous);
  new IntersectionObserver(([entry])=>{visible=entry.isIntersecting}).observe(carousel);
  function updatePause(){
    pause.textContent=paused?'▶':'Ⅱ';
    pause.setAttribute('aria-label',paused?'شروع چرخش خودکار':'توقف چرخش خودکار');
  }
  const pause=control('توقف چرخش خودکار','Ⅱ',()=>{paused=!paused;updatePause()});
  group.querySelector('h3').append(pause);
  updatePause();
  setInterval(()=>{
    if(visible&&!paused&&!document.hidden&&!carousel.matches(':hover,:focus-within'))shift(!group.querySelector('.cthome-icon-scissors'));
  },3500);
}
