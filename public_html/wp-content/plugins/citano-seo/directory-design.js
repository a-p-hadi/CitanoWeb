(()=>{
 const root=document.querySelector('.sd-page'),form=root?.querySelector('#sd-search');if(!root||!form)return;
 const panel=form.querySelector('#sd-search-panel'),toggle=form.querySelector('.sd-search-toggle'),heading=root.querySelector('.sd-heading-v2'),state=form.querySelector('[name="search_open"]');
 const controls=document.createElement('div');controls.className='ctdir-search-controls';toggle.before(controls);controls.append(toggle);
 const disclosure=document.createElement('button');disclosure.type='button';disclosure.className='ctdir-search-disclosure';disclosure.setAttribute('aria-controls','sd-search-panel');disclosure.innerHTML='<svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7 5 5 5-5"/></svg>';controls.append(disclosure);
 const openPanel=(open,focus=false)=>{form.classList.toggle('is-expanded',open);panel.hidden=!open;toggle.setAttribute('aria-expanded',String(open));toggle.querySelector('span').textContent='جستجو';disclosure.setAttribute('aria-expanded',String(open));disclosure.setAttribute('aria-label',open?'بستن فرم جستجو':'باز کردن فرم جستجو');if(heading)heading.hidden=open;state.value=open?'1':'0';if(open)bootstrapLocations();if(focus&&open)form.querySelector('[name="salon_q"]').focus({preventScroll:true});};
 toggle?.addEventListener('click',()=>openPanel(true,true));
 disclosure.addEventListener('click',()=>openPanel(panel.hidden,!panel.hidden));
 form.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){openPanel(false);toggle.focus();}});
 const country=form.querySelector('#sd-country'),province=form.querySelector('#sd-province'),city=form.querySelector('#sd-city'),cityName=form.querySelector('[name="salon_city"]'),status=form.querySelector('.sd-location-status'),summary=form.querySelector('.sd-scope-summary'),hint=form.querySelector('.sd-city-help');
 let locationSequence=0,pending=false,controller,booted=false;
 const reset=(select,label,disabled)=>{select.replaceChildren(new Option(label,''));select.disabled=disabled;};
 const populate=(select,rows,label)=>{reset(select,label,false);for(const row of rows)select.add(new Option(row.name,row.id));};
 const syncLocation=()=>{cityName.value=city.value?city.selectedOptions[0].textContent:'';summary.textContent=cityName.value?'جستجو در '+cityName.value:'شهر موردنظر را انتخاب کنید.';hint.hidden=!!province.value;};
 async function load(level,parent){const url=new URL(form.dataset.locationsUrl,location.href);url.searchParams.set('level',level);url.searchParams.set('parent',parent);const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',headers:{Accept:'application/json'}});const data=await response.json();if(!response.ok||!Array.isArray(data.results))throw Error('locations');return data.results;}
 async function bootstrapLocations(){
  if(booted)return;booted=true;const sequence=locationSequence,initialCountry=country.value,initialProvince=province.value,initialCity=city.value;const ctrl=new AbortController();status.textContent='در حال دریافت فهرست مناطق...';
  async function rows(level,parent){const url=new URL(form.dataset.locationsUrl,location.href);url.searchParams.set('level',level);url.searchParams.set('parent',parent);const res=await fetch(url,{signal:ctrl.signal,credentials:'same-origin',headers:{Accept:'application/json'}});const data=await res.json();if(!res.ok||!Array.isArray(data.results))throw Error('locations');return data.results;}
  const tasks=[rows('countries','').then(list=>{const value=country.value;populate(country,list,'همه کشورها');country.value=value;})];
  if(initialCountry)tasks.push(rows('provinces',initialCountry).then(list=>{if(locationSequence===sequence&&country.value===initialCountry){populate(province,list,'همه استان‌ها');province.value=initialProvince;}}));
  if(initialProvince)tasks.push(rows('cities',initialProvince).then(list=>{if(locationSequence===sequence){populate(city,list,'همه شهرها');city.value=initialCity;}}));
  const settled=await Promise.allSettled(tasks);if(locationSequence===sequence){status.textContent=settled.some(result=>result.status==='rejected')?'فهرست مناطق کامل دریافت نشد. دوباره تلاش کنید.':'';syncLocation();}
 }
 async function changed(level){const sequence=++locationSequence;controller?.abort();controller=new AbortController();pending=true;status.textContent='در حال دریافت فهرست مناطق...';
  if(level==='provinces'){reset(province,'همه استان‌ها',true);reset(city,'همه شهرها',true);}else reset(city,'همه شهرها',true);syncLocation();
  const parent=level==='provinces'?country.value:province.value;if(!parent){status.textContent='';pending=false;if(level==='provinces')province.disabled=!country.value;return;}
  try{const rows=await load(level,parent);if(sequence!==locationSequence)return;populate(level==='provinces'?province:city,rows,level==='provinces'?'همه استان‌ها':'همه شهرها');status.textContent=rows.length?'':'برای این محدوده گزینه‌ای ثبت نشده است.';}
  catch(error){if(error.name!=='AbortError'&&sequence===locationSequence)status.textContent='دریافت فهرست مناطق انجام نشد. دوباره انتخاب کنید.';}
  finally{if(sequence===locationSequence){pending=false;syncLocation();}}
 }
 country.addEventListener('change',()=>changed('provinces'));province.addEventListener('change',()=>changed('cities'));city.addEventListener('change',()=>{status.textContent='';syncLocation();});
 form.querySelector('.sd-anywhere').addEventListener('click',()=>{status.textContent='فعلاً برای نمایش نتایج، یک شهر انتخاب کنید.';});
 form.addEventListener('submit',e=>{if(pending){e.preventDefault();status.textContent='لطفاً تا دریافت فهرست مناطق صبر کنید.';openPanel(true);return;}if(!country.value||!province.value||!city.value){e.preventDefault();openPanel(true);status.textContent='برای نمایش نتایج، کشور، استان و شهر را انتخاب کنید.';const target=!country.value?country:!province.value?province:city;if(!target.disabled)target.focus();return;}syncLocation();});
 openPanel(false);
 const submitToolbar=event=>{
  const url=new URL(form.action,location.href);
  const current=new URL(location.href);
  for(const key of ['location_filters','location_country','location_province','location_city','salon_city','salon_q','salon_name','salon_service']){
   if(current.searchParams.has(key))url.searchParams.set(key,current.searchParams.get(key));
  }
  if(event.target.name==='salon_kind')url.searchParams.delete('salon_service');
  url.searchParams.delete('paged');
  url.searchParams.set('salon_kind',form.querySelector('[name="salon_kind"]:checked').value);
  url.searchParams.set('salon_sort',form.querySelector('#sd-order').value);
  location.assign(url);
 };
 form.querySelector('#sd-order').addEventListener('change',submitToolbar);form.querySelectorAll('[name="salon_kind"]').forEach(input=>input.addEventListener('change',submitToolbar));
 let favorites=[];try{const value=JSON.parse(localStorage.getItem('citano-favorite-salons')||'[]');if(Array.isArray(value))favorites=value.filter(v=>typeof v==='string');}catch{}
 root.querySelectorAll('.sd-favorite').forEach(button=>{const id=button.dataset.salonId;const sync=()=>{const saved=favorites.includes(id);button.setAttribute('aria-pressed',String(saved));button.setAttribute('aria-label',(saved?'حذف از علاقه‌مندی‌ها: ':'ذخیره در علاقه‌مندی‌ها: ')+button.closest('article').querySelector('h2').textContent);};sync();button.addEventListener('click',()=>{favorites=favorites.includes(id)?favorites.filter(v=>v!==id):[...favorites,id];try{localStorage.setItem('citano-favorite-salons',JSON.stringify(favorites));}catch{}sync();});});
})();
