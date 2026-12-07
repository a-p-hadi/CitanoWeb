const citySlider = document.querySelector('.hc-city-slider');
const track = citySlider?.querySelector('.hc-city-track');
if (track?.children.length) {
  const viewport = track.parentElement;
  const slides = Array.from(track.children);
  const previous = citySlider.querySelector('.hc-city-prev');
  const next = citySlider.querySelector('.hc-city-next');
  const dots = citySlider.querySelector('.hc-city-dots');
  const position = citySlider.querySelector('.hc-city-position');
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const count = new Intl.NumberFormat('fa-IR');
  let index = 0, offset = 0, lastTime = 0, frame = 0, pointerStart;
  let hovering = false, focused = false, inView = true;
  const dotButtons = slides.map((slide, i) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.setAttribute('aria-label', slide.dataset.cityName);
    dot.addEventListener('click', () => show(i));
    dots.append(dot);
    return dot;
  });

  function updatePosition() {
    dotButtons.forEach((dot, i) => {
      if(i===index)dot.setAttribute('aria-current','true');
      else dot.removeAttribute('aria-current');
    });
    position.textContent = slides[index].dataset.cityName+' · '+count.format(index+1)+' از '+count.format(slides.length);
  }

  function draw() {
    track.style.transform = offset ? 'translateX('+offset+'px)' : '';
  }

  function show(target) {
    index = (target + slides.length) % slides.length;
    track.append(...slides.slice(index), ...slides.slice(0,index));
    offset = 0;
    draw();
    updatePosition();
  }

  function advance(time) {
    frame = 0;
    const elapsed = lastTime ? Math.min(time-lastTime,50) : 0;
    lastTime = time;
    const first = track.firstElementChild;
    const step = Math.abs(first.offsetLeft - first.nextElementSibling.offsetLeft);
    if(step && step*slides.length > viewport.clientWidth){
      offset += elapsed * 0.035;
      if(offset >= step){
        offset -= step;
        track.append(first);
        index = (index+1) % slides.length;
        updatePosition();
      }
      draw();
    }
    syncMotion();
  }

  function syncMotion() {
    const running = slides.length > 1 && !motion.matches && !hovering && !focused &&
      pointerStart===undefined && inView && !document.hidden;
    if(running && !frame)frame = requestAnimationFrame(advance);
    if(!running){
      cancelAnimationFrame(frame);
      frame = lastTime = 0;
    }
  }

  citySlider.classList.add('is-ready');
  show(0);
  if (slides.length > 1) {
    previous.hidden = next.hidden = false;
    previous.addEventListener('click', () => show(index-1));
    next.addEventListener('click', () => show(index+1));
    citySlider.addEventListener('mouseenter', () => {hovering = true;syncMotion();});
    citySlider.addEventListener('mouseleave', () => {hovering = false;syncMotion();});
    citySlider.addEventListener('focusin', () => {focused = true;syncMotion();});
    citySlider.addEventListener('focusout', event => {focused = citySlider.contains(event.relatedTarget);syncMotion();});
    motion.addEventListener('change', event => {
      if(event.matches){offset = 0;draw();}
      syncMotion();
    });
    document.addEventListener('visibilitychange',syncMotion);
    new IntersectionObserver(([entry]) => {inView = entry.isIntersecting;syncMotion();}).observe(citySlider);
    new ResizeObserver(() => {offset = 0;draw();}).observe(viewport);
    track.addEventListener('pointerdown',event => {
      if(event.pointerType==='touch'){pointerStart=event.clientX;syncMotion();}
    });
    track.addEventListener('pointerup',event => {
      if(pointerStart===undefined)return;
      const delta=event.clientX-pointerStart;
      pointerStart=undefined;
      if(Math.abs(delta)>45)show(index+(delta>0?1:-1));
      syncMotion();
    });
    track.addEventListener('pointercancel',() => {pointerStart=undefined;syncMotion();});
    syncMotion();
  }

  for(const slide of slides){
    const link=slide.querySelector('a');
    link.addEventListener('focus',() => {
      const bounds=link.getBoundingClientRect(), visible=viewport.getBoundingClientRect();
      if(bounds.left<visible.left || bounds.right>visible.right){
        show(slides.indexOf(slide));
        link.focus({preventScroll:true});
      }
      viewport.scrollLeft=0;
    });

  }
}
