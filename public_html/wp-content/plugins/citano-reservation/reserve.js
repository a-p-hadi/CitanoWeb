(() => {
  const config = document.querySelector('#rb-config');
  if (!config) return;
  const c = JSON.parse(config.textContent), base='https://api.citano.ir/api/v1/';
  const $=s=>document.querySelector(s), view=$('#rb-view'), next=$('#rb-next'), back=$('#rb-back'), status=$('#rb-status');
  const layout=next.closest('.rb-layout'), gate=$('#rb-session-gate');
  const editId=c.onsiteEdit;
  const bookingsUrl='/index.php?citano_account=1&account_view=bookings';
  const salonSelection=new Map(), onsiteSelection=new Map(), models=new Map(), choices=new Map();
  let selected=salonSelection, serviceQuery='';
  const fa=n=>Number(n).toLocaleString('fa-IR'), money=n=>fa(n/10)+' تومان';
  const names=['انتخاب خدمات','انتخاب مدل','انتخاب زمان','تأیید و پرداخت'];
  const salon='salons/'+c.salon+'/', professional=salon+'stylists/'+c.id+'/';
  let onsite=Boolean(editId),places=[],place=null,needsModels=false,onsiteNote='';
  let savedItems=new Map(),unavailableItems=[],previousStart='';
  if(onsite)selected=onsiteSelection;
  let modelTab=null;
  const proposedTimes=new Map();
  let step=0,busy=false,account='',token='',date='',slot=null,quote=null,requestId='',finished=false,zone='Asia/Tehran',scope=0;
  function node(tag,text,parent){const e=document.createElement(tag);if(text!=null)e.textContent=text;parent.append(e);return e}
  function action(parent,label,fn,pressed){const b=node('button',label,parent);b.type='button';if(pressed!==undefined)b.setAttribute('aria-pressed',String(pressed));b.onclick=fn;return b}
  function grid(parent){const d=node('div',null,parent);d.className='rb-grid';return d}
  function displayTime(s){return new Intl.DateTimeFormat('fa-IR',{timeZone:zone,hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(new Date(s))}
  function dayLabel(d){return new Intl.DateTimeFormat('fa-IR',{weekday:'short',month:'long',day:'numeric',timeZone:'UTC'}).format(new Date(d+'T12:00:00Z'))}
  function message(e){status.textContent=e.name==='TimeoutError'||e instanceof TypeError?'ارتباط با سیتانو برقرار نشد. دوباره تلاش کنید.':e.message||'ارتباط برقرار نشد. دوباره تلاش کنید.'}
  function localDay(){
    const parts=new Intl.DateTimeFormat('en',{calendar:'gregory',numberingSystem:'latn',timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
    return ['year','month','day'].map(type=>parts.find(part=>part.type===type).value).join('-');
  }
  let personalAccount='',bookingRecipient='';
  async function access(){
    const r=await fetch(c.session,{method:'POST',headers:{'Content-Type':'application/json','X-Citano-Session':'1'},body:JSON.stringify({operation:'access'}),cache:'no-store',signal:AbortSignal.timeout(12000)});
    const s=await r.json();
    if(r.status===401||(r.ok&&!s.me?.personal_account_id)){
      account=personalAccount=token='';
      layout.hidden=true;
      location.replace(c.loginUrl);
      throw Error('برای ادامه وارد حساب سیتانو شوید.');
    }
    if(!r.ok||!s.access_token)throw Error('ارتباط با حساب سیتانو برقرار نشد. دوباره تلاش کنید.');
    if(personalAccount && personalAccount!==s.me.personal_account_id){
      layout.hidden=true;
      location.reload();
      throw Error('حساب تغییر کرده است.');
    }
    personalAccount=s.me.personal_account_id;
    token=s.access_token;
    if(account)return;
    let selection;
    try{selection=JSON.parse(sessionStorage.getItem('citano-booking-recipient'));}catch{}
    if(!editId&&selection?.owner===personalAccount&&selection.id!==personalAccount){
      const {results}=await api('accounts/');
      const member=results.find(row=>row.id===selection.id&&row.is_active&&['owner','manager'].includes(row.permission));
      if(!member)throw Error('عضو انتخاب‌شده در دسترس نیست. در پروفایل، عضو دیگری را برای رزرو انتخاب کنید.');
      account=member.id;
      bookingRecipient=member.full_name||member.display_name;
    }else account=personalAccount;
  }
  async function api(path,body,method=body?'POST':'GET'){const r=await fetch(base+path,{method,headers:{Authorization:'Bearer '+token,'X-Client-App':'citano','X-Client-Platform':'web','X-Client-Build':'2',...(body?{'Content-Type':'application/json'}:{})},cache:'no-store',credentials:'omit',redirect:'error',signal:AbortSignal.timeout(15000),body:body?JSON.stringify(body):undefined});
    const d=await r.json().catch(()=>null);if(!r.ok||!d){
      const error=new Error('درخواست پذیرفته نشد. انتخاب‌ها و زمان آزاد را دوباره بررسی کنید.');
      error.code=d?.error?.code;
      error.fields=d?.error?.detail;
      error.status=r.status;
      throw error;
    }return d}
  async function list(path){const all=[];for(let offset=0;;){const d=await api(path+'?limit=100&offset='+offset);all.push(...d.results);offset+=d.results.length;if(!d.results.length||offset>=d.count)return all}}
  function sync(){
    const onsiteFirst=onsite&&step===0;
    layout.classList.toggle('rb-onsite-first',onsiteFirst);
    layout.classList.toggle('rb-services-first',step===0);
    const entries=[...selected.values()];
    const pill=$('[data-rb-salon-place]');
    pill.textContent=onsite?'در محل شما':'در سالن';
    const pin=node('span',null,pill);
    pin.className=onsite?'dashicons dashicons-location':'dashicons dashicons-store';
    pin.setAttribute('aria-hidden','true');
    const summary=$('#rb-summary');summary.replaceChildren();
    if(bookingRecipient){
      node('strong','رزرو برای',summary);
      node('p',bookingRecipient,summary);
    }
    if(onsite){
      node('strong','نشانی انتخاب‌شده',summary);
      if(place){
        node('p',[addressTitle(place),place.city].filter(Boolean).join(' · '),summary).className='rb-address-summary-title';
        if(place.address)node('p',place.address,summary);
      }else node('p','نشانی را انتخاب کنید.',summary);
    }
    node('strong','خدمات انتخاب‌شده',summary);
    entries.forEach(o=>{const line=node('p',null,summary);node('b',o.name,line);if(!onsite)node('small',fa(o.duration_minutes)+' دقیقه · '+money(o.price_irr),line)});
    if(step>0&&needsModels){node('strong','مدل‌های انتخاب‌شده',summary);entries.forEach(o=>node('p',o.name+' · '+(choices.get(o.id)?.label||(models.get(o.id)?.required?'انتخاب نشده':'بدون مدل')),summary))}

    if(slot){
      node('strong','زمان نوبت',summary);
      node('p',dayLabel(date)+' · '+displayTime(slot.starts_at)+' تا '+displayTime(slot.ends_at),summary);
    }
    const totals=node('div',null,summary);totals.className='rb-totals';
    for(const [label,value] of [['مدت کل',fa(entries.reduce((n,o)=>n+Number(o.duration_minutes),0))+' دقیقه'],['مبلغ کل',money(entries.reduce((n,o)=>n+Number(o.price_irr),0))]]){
      if(onsite&&label==='مبلغ کل')continue;
      const line=node('p',null,totals);node('span',label,line);node('b',value,line)
    }
    if(onsite){
      node('p','مبلغ: پس از اعلام آرایشگر',totals);
      if(!slot)node('p',previousStart?'زمان قبلی: '+new Intl.DateTimeFormat('fa-IR',{dateStyle:'long',timeZone:zone}).format(new Date(previousStart))+'، '+displayTime(previousStart):'زمان: پیشنهادی شما در مرحله بعد',totals);
    }
    next.disabled=busy||finished||!entries.length||(onsite&&!place)||(step===1&&entries.some(o=>!choices.has(o.id)))||(step===2&&!slot)||(step===3&&!quote?.can_reserve);
    back.disabled=busy||finished;back.hidden=step===0&&!editId;
    next.textContent=finished?(onsite?'درخواست ارسال شد':'نوبت ثبت شد'):[entries.some(o=>Number(o.model_count)>0)?'ادامه: انتخاب مدل':'ادامه: انتخاب زمان','ادامه: انتخاب زمان','ادامه: تأیید نوبت',quote?.payment_required?'پرداخت آنلاین در دسترس نیست':onsite?(editId?'ذخیره تغییرات':'ارسال درخواست خدمت در محل'):'ثبت نهایی نوبت'][step];
    document.querySelectorAll('.rb-steps li').forEach((e,i)=>(e.classList.toggle('done',i<step),e.classList.toggle('current',i===step)));$('#rb-title').textContent=names[step];
    $('.rb > h1').textContent=editId?'ویرایش درخواست خدمات در محل':onsite&&step!==0?'درخواست خدمات در محل':'رزرو نوبت';
    const labels=onsite&&step!==0?['محل و خدمات','مدل','زمان پیشنهادی','بررسی و ارسال']:['خدمات','مدل','زمان','تأیید و پرداخت'];
    document.querySelectorAll('.rb-steps li').forEach((el,i)=>el.textContent=labels[i]);
  }
  function explainOnsiteRestriction(){
    if($('#rb-onsite-restriction'))return;
    const dialog=node('dialog',null,$('.rb'));
    dialog.id='rb-onsite-restriction';
    dialog.setAttribute('aria-labelledby','rb-onsite-restriction-title');
    dialog.setAttribute('aria-describedby','rb-onsite-restriction-text');
    const close=action(dialog,'×',()=>dialog.close());
    close.className='rb-restriction-close';
    close.setAttribute('aria-label','بستن');
    const icon=node('span',null,dialog);
    icon.className='rb-restriction-icon';
    icon.setAttribute('aria-hidden','true');
    node('span','✓',icon);
    node('h2','خدمات در محل فعال نیست',dialog).id='rb-onsite-restriction-title';
    const details=node('div',null,dialog);
    details.id='rb-onsite-restriction-text';
    node('p','این خدمت فقط برای آرایشگران دارای تیک آبی فعال است.',details);
    node('p','می‌توانید نوبت خود را در سالن رزرو کنید.',details);
    const confirm=action(dialog,'متوجه شدم',()=>dialog.close());
    confirm.className='rb-restriction-confirm';
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});
    dialog.showModal();
    confirm.focus();
  }
  function services(){
    const modes=node('div',null,view);
    modes.className='rb-fulfillment';
    modes.setAttribute('role','tablist');
    modes.setAttribute('aria-label','محل دریافت خدمت');
    for(const [value,label,glyph] of [[false,'در سالن','store'],[true,'در محل شما','admin-home']]){
      const lockedSalon=Boolean(editId)&&!value;
      const button=action(modes,label,()=>{
        if(lockedSalon)return;
        if(value&&!c.onsiteAllowed){explainOnsiteRestriction();return}
        if(onsite===value)return;
        onsite=value;
        selected=onsite?onsiteSelection:salonSelection;
        choices.clear();
        slot=null;
        quote=null;
        for(const tab of modes.querySelectorAll('[role=tab]')){
          tab.setAttribute('aria-selected',String(tab===button));
          tab.tabIndex=tab===button?0:-1;
        }
        content.setAttribute('aria-labelledby',button.id);
        serviceOptions(content);
        sync();
      });
      button.id=value?'rb-onsite-tab':'rb-salon-tab';
      button.setAttribute('role','tab');
      button.disabled=lockedSalon;
      if(lockedSalon||(value&&!c.onsiteAllowed))button.setAttribute('aria-disabled','true');
      button.setAttribute('aria-selected',String(onsite===value));
      button.setAttribute('aria-controls','rb-fulfillment-panel');
      button.tabIndex=onsite===value?0:-1;
      button.addEventListener('keydown',event=>{
        if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;
        event.preventDefault();
        const tabs=[...modes.querySelectorAll('[role=tab]:not(:disabled)')];
        const target=event.key==='Home'?tabs[0]:event.key==='End'?tabs.at(-1):tabs.find(tab=>tab!==button);
        target?.click();
        target?.focus();
      });
      const icon=document.createElement('span');
      icon.className='dashicons dashicons-'+glyph;
      icon.setAttribute('aria-hidden','true');
      button.prepend(icon);
    }
    const content=node('div',null,view);
    content.id='rb-fulfillment-panel';
    content.setAttribute('role','tabpanel');
    content.setAttribute('aria-labelledby',onsite?'rb-onsite-tab':'rb-salon-tab');
    serviceOptions(content);
  }
  function serviceOptions(content){
    content.replaceChildren();
    if(onsite){
      addressPicker(content);
      node('p','تا پیش از تأیید درخواست، آرایشگر فقط شهر و محدودهٔ نشانی شما را می‌بیند.',content).className='rb-onsite-note rb-privacy-note';
    }
    if(unavailableItems.length)node('p','این خدمات قبلی در فهرست فعلی نیستند: '+unavailableItems.join('، ')+'؛ خدمات موجود را دوباره بررسی کنید.',content).className='rb-onsite-note';
    const searchBar=node('div',null,content);
    if(onsite){searchBar.className='rb-onsite-search';node('h3','انتخاب خدمات',searchBar)}
    const search=node('input',null,searchBar);search.type='search';search.placeholder=onsite?'جست‌وجوی خدمت یا تکنیک':'جست‌وجوی خدمت';search.setAttribute('aria-label',search.placeholder);
    const cards=grid(content);cards.classList.add('rb-services');for(const o of c.offerings){const b=action(cards,o.name,()=>{if(selected.has(o.id)){selected.delete(o.id);choices.delete(o.id)}else {if(onsite&&!editId){selected.clear();choices.clear();for(const button of cards.children)button.setAttribute('aria-pressed','false')}selected.set(o.id,o)}b.setAttribute('aria-pressed',String(selected.has(o.id)));slot=null;quote=null;sync()},selected.has(o.id));b.dataset.serviceName=o.name;
      const icon=node('span',null,b);
      icon.className='rb-service-icon';
      icon.setAttribute('aria-hidden','true');
      const image=node('img',null,icon);
      image.alt='';
      const key=/^[a-z-]+$/.test(o.booking_icon||'')?o.booking_icon:'service';
      image.src=new URL('service-icons/'+key+'.svg',c.assets);
      if(o.icon_url){
        const url=new URL(o.icon_url,base);
        if(url.origin===new URL(base).origin){
          const catalogImage=new Image();
          catalogImage.alt='';
          catalogImage.onload=()=>image.replaceWith(catalogImage);
          catalogImage.src=url;
        }
      }
      if(!onsite){node('small',fa(o.duration_minutes)+' دقیقه',b);node('b',money(o.price_irr),b)}}
    search.value=serviceQuery;
    function filterServices(){
      serviceQuery=search.value;
      const query=serviceQuery.trim();
      for(const button of cards.children)button.hidden=!button.dataset.serviceName.includes(query);
    }
    search.oninput=filterServices;
    filterServices();
    if(onsite)node('p','قیمت نهایی خدمات و ایاب‌وذهاب را آرایشگر پس از بررسی درخواست اعلام می‌کند.',content).className='rb-onsite-note';
    if(!c.offerings.length)node('p','خدمتی برای رزرو در این سالن دریافت نشد.',content);
  }
  async function prepare(){
    await access();const services=await list(salon+'services/');
    for(const o of selected.values()){if(models.has(o.id))continue;
      const service=services.find(s=>s.id===o.service_id);if(!service)throw Error('اطلاعات خدمت تغییر کرده است. صفحه را تازه کنید.');
      const path=professional+'services/'+o.service_id+'/';const combo=!!(o.component_service_ids?.length||service.component_service_ids?.length);
      const hasModels=Number(o.model_count)>0||o.requires_model_selection||service.supports_models;
      const groups=combo?(await api(path+'component-models/')).components.filter(g=>g.models.length):hasModels?[{service_id:o.service_id,name:o.name,models:await list(path+'models/')}]:[];
      models.set(o.id,{combo,groups,required:groups.some(group=>group.models.length>0)});
    }
    needsModels=[...selected.values()].some(o=>models.get(o.id).required);
    for(const o of selected.values()){
      const model=models.get(o.id),saved=savedItems.get(o.id);
      if(!model.required){choices.set(o.id,{selection:'none'});continue}
      if(!saved||choices.has(o.id))continue;
      if(saved.selection==='consultation'){
        choices.set(o.id,{selection:'consultation',label:'مشاوره با آرایشگر'});
      }else if(model.combo){
        model.picks={};
        const components=[];
        for(const group of model.groups){
          const id=saved.component_snapshot?.find(part=>part.service_id===group.service_id)?.style_model_id;
          const previous=group.models.find(item=>item.id===id);
          if(previous){model.picks[group.service_id]=previous;components.push({service_id:group.service_id,style_model_id:id})}
        }
        if(components.length===model.groups.length)choices.set(o.id,{
          selection:'none',component_models:components,label:Object.values(model.picks).map(item=>item.name).join('، ')
        });
      }else{
        const previous=model.groups[0]?.models.find(item=>item.id===saved.style_model_id);
        if(previous)choices.set(o.id,{selection:'model',style_model_id:previous.id,label:previous.name});
      }
    }
    savedItems.clear();
  }
  function modelView(){
    if(!selected.has(modelTab))modelTab=selected.keys().next().value;
    const tabs=node('div',null,view);tabs.className='rb-tabs';
    for(const item of selected.values())action(tabs,item.name,()=>{modelTab=item.id;render()},modelTab===item.id);
    for(const o of selected.values()){if(o.id!==modelTab)continue;const m=models.get(o.id);
      if(!m.required){node('p','این خدمت به انتخاب مدل نیاز ندارد.',view);continue}
      const choose=(v)=>{choices.set(o.id,v);const nextService=[...selected.keys()].find(id=>!choices.has(id));if(nextService)modelTab=nextService;render()};
      const consulting=choices.get(o.id)?.selection==='consultation';
      action(view,'انتخاب با مشاوره آرایشگر',()=>{
        if(consulting)choices.delete(o.id);
        else { delete m.picks; choices.set(o.id,{selection:'consultation',label:'مشاوره با آرایشگر'}); }
        render();
      },consulting);
      for(const group of m.groups){if(m.combo)node('h4',group.name,view);const cards=grid(view);cards.classList.add('rb-models');
        for(const model of group.models){const current=choices.get(o.id);const b=action(cards,model.name,()=>{
          if(!m.combo)return choose({selection:'model',style_model_id:model.id,label:model.name});
          m.picks={...m.picks,[group.service_id]:model};if(Object.keys(m.picks).length===m.groups.length)choose({selection:'none',component_models:m.groups.map(g=>({service_id:g.service_id,style_model_id:m.picks[g.service_id].id})),label:Object.values(m.picks).map(v=>v.name).join('، ')});
          else{choices.delete(o.id);render()}
        },m.combo?current?.selection!=='consultation'&&m.picks?.[group.service_id]?.id===model.id:current?.style_model_id===model.id);
        b.disabled=consulting;
        if(model.image_url){const url=new URL(model.image_url,base);if(url.origin===new URL(base).origin){const img=node('img',null,b);img.src=url;img.alt='';img.loading='lazy'}}
        }
      }
    }
  }
  function addressTitle(item){return item.label||item.title||({home:'خانه',work:'محل کار'}[item.kind])||'نشانی ذخیره‌شده'}
  function addressLabel(item){return [addressTitle(item),item.city,item.address].filter(Boolean).join(' · ')}
  function editAddress(item,reload){
    const dialog=node('dialog',null,$('.rb'));
    dialog.className='rb-address-dialog';
    node('h2','ویرایش نشانی',dialog);
    const form=node('form',null,dialog);
    const titleLabel=node('label','عنوان نشانی',form);
    const title=node('input',null,titleLabel);title.value=addressTitle(item);title.required=true;title.maxLength=100;
    const addressLabel=node('label','نشانی',form);
    const address=node('textarea',null,addressLabel);address.value=item.address||'';address.maxLength=2000;
    const status=node('p','',form);status.setAttribute('role','status');
    const save=node('button','ذخیره نشانی',form);save.type='submit';
    action(form,'انصراف',()=>dialog.close());
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});
    form.onsubmit=async event=>{
      event.preventDefault();save.disabled=true;
      try{
        await access();
        await api('accounts/'+account+'/locations/'+encodeURIComponent(item.id)+'/',{label:title.value.trim(),address:address.value.trim()},'PATCH');
        slot=null;quote=null;
        dialog.close();reload();
      }catch(error){status.textContent='ذخیره نشانی انجام نشد. دوباره تلاش کنید.';save.disabled=false}
    };
    dialog.showModal();
  }
  function addressPicker(content){
    const picker=node('section',null,content);
    picker.className='rb-address-picker';
    const heading=node('div',null,picker);heading.className='rb-address-heading';
    const text=node('div',null,heading);
    node('h3','خدمات را در کدام نشانی دریافت می‌کنید؟',text);
    node('p','یکی از نشانی‌های ذخیره‌شدهٔ خود را انتخاب کنید.',text);
    const add=node('a','＋ افزودن نشانی جدید',heading);
    add.href='/index.php?citano_account=1&account_view=profile';
    add.target='_blank';add.rel='noopener';
    add.addEventListener('click',()=>{
      window.addEventListener('focus',()=>{
        if(picker.isConnected)load();
      },{once:true});
    });
    const details=node('div',null,picker);
    async function load(){
      details.replaceChildren();
      node('p','در حال دریافت نشانی‌های ذخیره‌شده…',details);
      try{
        await access();
        places=await list('accounts/'+account+'/locations/');
        if(!picker.isConnected)return;
        place=places.find(item=>item.id===place?.id)||null;
        details.replaceChildren();
        const options=grid(details);options.classList.add('rb-address-cards');
        for(const item of places){
          const tile=node('div',null,options);tile.className='rb-address-tile';
          const card=action(tile,null,()=>{
            place=item;slot=null;quote=null;
            options.querySelectorAll('button[data-id]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.id===item.id)));
            sync();
          },item.id===place?.id);
          card.dataset.id=item.id;
          const icon=node('span',null,card);
          icon.className='dashicons '+(item.kind==='work'?'dashicons-building':'dashicons-admin-home');
          icon.setAttribute('aria-hidden','true');
          node('strong',addressTitle(item),card);
          if(item.city)node('small',item.city,card);
          if(item.address)node('span',item.address,card).className='rb-address-line';
          action(tile,'ویرایش نشانی',()=>editAddress(item,load)).className='rb-edit-address';
        }
        if(!places.length)node('p','نشانی ذخیره‌شده‌ای ندارید.',details);
        sync();
      }catch(error){
        if(!picker.isConnected)return;
        details.replaceChildren();
        node('p','دریافت نشانی‌ها ممکن نشد.',details);
        action(details,'تلاش دوباره',load);
      }
    }
    load();
  }
  function proposedInstant(date,time){
    const wall=Date.parse(date+'T'+time+':00Z');
    const format=new Intl.DateTimeFormat('en',{timeZone:zone,calendar:'gregory',numberingSystem:'latn',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'});
    const displayed=instant=>{
      const parts=Object.fromEntries(format.formatToParts(instant).map(p=>[p.type,p.value]));
      return Date.parse(parts.year+'-'+parts.month+'-'+parts.day+'T'+parts.hour+':'+parts.minute+':00Z');
    };
    const candidates=new Set([wall-86400000,wall,wall+86400000].map(sample=>wall-(displayed(sample)-sample)));
    const matches=[...candidates].filter(value=>displayed(value)===wall);
    return matches.length===1?matches[0]:NaN;
  }
  function dateView(){
    const layout=node('div',null,view);layout.className='rb-time';const cal=node('div',null,layout);cal.className='rb-calendar';const pane=node('div',null,layout);const timePanel=onsite?node('div',null,pane):pane;
    const timeTitle=node('h3',onsite?'ساعت پیشنهادی شما':'ساعت شروع نوبت',timePanel);
    if(onsite){
      timePanel.className='rb-proposed-panel';
      const clock=document.createElement('span');
      clock.className='dashicons dashicons-clock';
      clock.setAttribute('aria-hidden','true');
      timeTitle.prepend(clock);
    }
    const d=node('input',null,cal);d.type='date';d.hidden=true;d.setAttribute('aria-label','تاریخ نوبت');const today=localDay();d.min=today;d.value=date>=today?date:today;const label=node('small',dayLabel(d.value),timePanel);label.className=onsite?'rb-proposed-date':'';const times=grid(timePanel);
    const iso=t=>new Date(t).toISOString().slice(0,10);
    const day=86400000;
    const month=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{month:'long',year:'numeric',timeZone:'UTC'});
    const dayNum=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{day:'numeric',timeZone:'UTC'});
    let cursor=Date.parse(d.value+'T12:00:00Z');
    const calendar=node('div',null,cal);
    let freeDates=new Set();
    let serverToday=today;
    let coveredMonth='';
    if(onsite){
      label.textContent='یکی از روزهای قابل انتخاب را از تقویم انتخاب کنید.';
      const explanation=node('p','روزهای دارای نوبت منتشرشده یا رزرو فعال قابل انتخاب نیستند.',cal);
      explanation.className='rb-visit-calendar-note';
    }
    function monthBounds(){
      let start=cursor;while(month.format(start-day)===month.format(cursor))start-=day;
      let end=start;while(month.format(end)===month.format(cursor))end+=day;
      return [start,end];
    }
    function moveMonth(value){
      cursor=value;
      if(onsite){
        freeDates=new Set();coveredMonth='';slot=null;d.value='';date='';quote=null;
        times.replaceChildren();label.textContent='یک روز قابل انتخاب را انتخاب کنید.';sync();
      }
      draw();
      if(onsite)loadVisitCalendar();
    }
    async function loadVisitCalendar(){
      const rev=++scope;
      const [start,end]=monthBounds();
      const from=iso(start),to=iso(end);
      freeDates=new Set();coveredMonth='';slot=null;times.replaceChildren();draw();sync();
      status.textContent='در حال دریافت روزهای قابل انتخاب…';
      try{
        await access();
        if(rev!==scope||step!==2)return;
        const params=new URLSearchParams({account_id:account,salon_id:c.salon,date_from:from,date_to:to});
        const data=await api('stylists/'+c.id+'/home-visit-calendar/?'+params);
        if(rev!==scope||step!==2)return;
        if(data.complete!==true||data.account_id!==account||data.stylist_id!==c.id||data.salon_id!==c.salon||data.date_from!==from||data.date_to!==to||!Array.isArray(data.free_dates))throw Error('وضعیت کامل روزهای این ماه دریافت نشد.');
        serverToday=data.today;
        d.min=serverToday;
        zone=data.timezone;
        freeDates=new Set(data.free_dates);
        coveredMonth=from;
        if(!freeDates.has(d.value)){
          d.value='';date='';
          label.textContent='یک روز قابل انتخاب را انتخاب کنید.';
        }
        status.textContent=freeDates.size?'':'در این ماه روز قابل انتخابی برای خدمت در محل وجود ندارد.';
        draw();
        if(d.value)showProposedTime();
      }catch(error){if(rev===scope)message(error)}
    }
    function showProposedTime(){
      date=d.value;slot=null;quote=null;times.replaceChildren();
      label.textContent=new Intl.DateTimeFormat('fa-IR',{dateStyle:'full',timeZone:'UTC'}).format(new Date(date+'T12:00:00Z'));
      const controls=node('div',null,times);controls.className='rb-time-fields';controls.dir='ltr';
      const digits=value=>value.replace(/[۰-۹٠-٩]/g,digit=>String(digit.charCodeAt(0)%16));
      const persian=value=>value.replace(/[0-9]/g,digit=>'۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);
      function field(title,max){
        const group=node('div',null,controls);
        const caption=node('label',title,group);
        const box=node('span',null,group);box.className='rb-time-number';
        const arrows=node('span',null,box);arrows.className='rb-time-arrows';
        const input=document.createElement('input');
        input.type='text';input.inputMode='numeric';input.maxLength=2;
        input.id='rb-proposed-'+max;caption.htmlFor=input.id;
        input.placeholder='۰۰';
        function change(delta){
          const raw=digits(input.value);
          const value=raw?((Number(raw)+delta+max+1)%(max+1)):delta<0?max:0;
          input.value=persian(String(value).padStart(2,'0'));update();
        }
        action(arrows,'⌃',()=>change(1)).setAttribute('aria-label','افزایش '+title);
        action(arrows,'⌄',()=>change(-1)).setAttribute('aria-label','کاهش '+title);
        box.append(input);
        input.oninput=()=>{input.value=persian(digits(input.value).replace(/[^0-9]/g,''));update()};
        input.onblur=()=>{if(input.value)input.value=input.value.padStart(2,'۰');else if(max===59)input.value='۰۰';update()};
        input.onkeydown=event=>{
          if(event.key==='ArrowUp'||event.key==='ArrowDown'){event.preventDefault();change(event.key==='ArrowUp'?1:-1)}
        };
        return input;
      }
      const hour=field('ساعت',23);
      node('span',':',controls).setAttribute('aria-hidden','true');
      const minute=field('دقیقه',59);
      const draft=proposedTimes.get(date);
      hour.value=draft?.hour||'';
      minute.value=draft?.minute??'۰۰';
      node('small','قالب ۲۴ ساعته: ساعت ۰۰ تا ۲۳ و دقیقه ۰۰ تا ۵۹',times);
      const preview=node('strong',null,times);preview.className='rb-time-preview';preview.setAttribute('aria-live','polite');preview.hidden=true;
      const notes=node('div',null,times);notes.className='rb-time-notes';
      for(const [glyph,text] of [['location','زمان‌ها به وقت محل سالن هستند.'],['info-outline','این ساعت پیشنهادی است؛ زمان نهایی را آرایشگر اعلام می‌کند.']]){
        const line=node('small',null,notes);
        const icon=node('span',null,line);icon.className='dashicons dashicons-'+glyph;icon.setAttribute('aria-hidden','true');
        line.append(text);
      }
      function update(){
        proposedTimes.set(date,{hour:hour.value,minute:minute.value});
        const hh=digits(hour.value),mm=digits(minute.value||'۰۰');
        const valid=hh!==''&&mm!==''&&Number(hh)<=23&&Number(mm)<=59;
        const start=valid?proposedInstant(date,hh.padStart(2,'0')+':'+mm.padStart(2,'0')):NaN;
        slot=null;
        if(freeDates.has(date)&&Number.isFinite(start)&&start>Date.now()){
          const minutes=[...selected.values()].reduce((sum,o)=>sum+Number(o.duration_minutes),0);
          slot={starts_at:new Date(start).toISOString(),ends_at:new Date(start+minutes*60000).toISOString()};
        }
        preview.hidden=!slot;
        preview.textContent=slot?'زمان درخواستی: '+dayLabel(date)+'، ساعت '+displayTime(start):'';
        status.textContent=hh&&mm&&!slot?'یک ساعت معتبر در آینده وارد کنید.':'';
        sync();
      };
      update();
    }
    function draw(){
      const [start,end]=monthBounds();
      calendar.replaceChildren();const nav=node('div',null,calendar);nav.className='rb-month';
      action(nav,'ماه قبل',()=>moveMonth(start-day)).disabled=iso(start)<=serverToday;
      node('strong',month.format(cursor),nav);action(nav,'ماه بعد',()=>moveMonth(end));
      const cells=node('div',null,calendar);cells.className='rb-days';
      for(const w of ['ش','ی','د','س','چ','پ','ج'])node('small',w,cells);
      for(let i=0;i<(new Date(start).getUTCDay()+1)%7;i++)node('span','',cells);
      for(let t=start;t<end;t+=day){const value=iso(t);const btn=action(cells,dayNum.format(t),()=>{d.value=value;draw();if(onsite)showProposedTime();else load()},value===d.value);btn.disabled=value<serverToday||(onsite&&(coveredMonth!==iso(start)||!freeDates.has(value)));btn.setAttribute('aria-label',dayLabel(value))}
    }
    draw();
    async function load(){const rev=++scope;const previousStart=date===d.value?slot?.starts_at:null;slot=null;quote=null;date=d.value;times.replaceChildren();sync();if(!date||!d.validity.valid){status.textContent='یک تاریخ معتبر انتخاب کنید.';return;}
      label.textContent=dayLabel(date);status.textContent='در حال دریافت زمان‌های آزاد…';try{const entries=[...selected.values()];const q=new URLSearchParams({account_id:account,membership_id:entries[0].membership_id,local_date:date,offering_ids:entries.map(o=>o.id).join(',')});
        await access();if(rev!==scope||step!==2)return;
        const data=await api(salon+'availability/?'+q);if(rev!==scope||step!==2)return;zone=data.timezone;status.textContent=data.slots.length?'':'برای این تاریخ زمان آزادی ثبت نشده است.';
        slot=previousStart?data.slots.find(item=>item.starts_at===previousStart)||null:null;
        for(const t of data.slots){action(times,displayTime(t.starts_at),()=>{slot=t;[...times.children].forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.start===t.starts_at)));sync()},slot?.starts_at===t.starts_at).dataset.start=t.starts_at}
        sync();
        for(const t of data.reserved_slots||[])action(times,displayTime(t.starts_at)+' · رزرو شده',()=>{}).disabled=true
      }catch(e){if(rev===scope)message(e)}}
    if(onsite){
      times.classList.add('rb-proposed-time');loadVisitCalendar();
    }else{
      const refresh=action(pane,'تازه‌سازی زمان‌ها',load);
      const icon=node('span',null,refresh);
      icon.className='dashicons dashicons-update';
      icon.setAttribute('aria-hidden','true');
      load();
    }
  }
  function payload(){return {account_id:account,membership_id:[...selected.values()][0].membership_id,starts_at:slot.starts_at,items:[...selected.values()].map(o=>{const {label,...choice}=choices.get(o.id);return {offering_id:o.id,...choice}})}}
  function review(){const table=node('div',null,view);table.className='rb-review';
    function row(label,value,target){const line=node('div',null,table);node('b',label,line);node('span',value,line);action(line,'ویرایش',()=>{if(!busy&&!finished){step=target;quote=null;render()}})}
    for(const o of selected.values())row(o.name,choices.get(o.id)?.label||'بدون مدل',needsModels?1:0);
    row('تاریخ',dayLabel(date),2);row('ساعت',displayTime(quote.starts_at)+' تا '+displayTime(quote.ends_at),2);
    if(onsite){
      row('نشانی',addressLabel(place),0);
      if(editId){
        const label=node('label','پیام شما (اختیاری)',view);
        label.className='rb-onsite-edit-note';
        const note=node('textarea',null,label);note.value=onsiteNote;note.maxLength=1000;
        note.addEventListener('input',()=>{onsiteNote=note.value});
      }
      node('p','زمان و مبلغ نهایی پس از بررسی آرایشگر مشخص می‌شود.',view);return;
    }
    node('h3','جزئیات پرداخت',view);for(const o of selected.values())node('p',o.name+' · '+money(o.price_irr),view);
    node('strong',(onsite?'مبلغ خدمات انتخابی: ':'مبلغ نهایی: ')+money(quote.total_price_irr),view).className='rb-final-total';node('p',onsite?'درخواست برای آرایشگر ارسال می‌شود. مبلغ و زمان نهایی پس از پذیرش مشخص می‌شود.':quote.payment_required?'این نوبت نیازمند پرداخت است. درگاه رزرو آنلاین فعال نیست.':'این نوبت به پرداخت آنلاین نیاز ندارد.',view)}
  function recovery(error){
    const code=error.code||'';
    if(code==='onsite_request_not_pending')return [null,'آرایشگر پیشنهاد خود را ثبت کرده یا وضعیت درخواست تغییر کرده است. ویرایش امکان‌پذیر نیست.'];
    if(/model/.test(code))return [1,'مدل انتخابی تغییر کرده یا در دسترس نیست. مدل دیگری انتخاب کنید.','بازگشت به انتخاب مدل'];
    if(/time_unavailable|future_time|day_has_publication|local_date|capacity_conflict/.test(code)||error.fields?.starts_at)
      return [2,'زمان انتخاب‌شده دیگر قابل رزرو نیست. زمان دیگری انتخاب کنید.','انتخاب زمان دیگر'];
    if(/location|country_mismatch/.test(code))return [0,'نشانی انتخاب‌شده برای این درخواست قابل استفاده نیست. نشانی دیگری انتخاب کنید.','بازگشت به انتخاب نشانی'];
    if(/offering|booking_items|quote_changed|membership_not_found/.test(code)||error.fields?.items)
      return [0,'خدمات، تعرفه یا شرایط رزرو تغییر کرده‌اند. خدمات را دوباره بررسی کنید.','بازگشت به انتخاب خدمات'];
    if(code==='customer_blocked')return [null,'این آرایشگر امکان پذیرش درخواست از این حساب را ندارد.'];
    if(code==='onsite_verified_member_required')return [null,'برای درخواست خدمت در محل باید حساب شما تأیید شده باشد.'];
    if(code==='recipient_gender_mismatch')return [null,'این خدمت برای حساب انتخاب‌شده قابل ارائه نیست.'];
    if(code==='paid_booking_unavailable')return [null,'پرداخت آنلاین این نوبت در حال حاضر در دسترس نیست.'];
    if(code==='country_booking_disabled'||code==='demo_not_bookable')return [null,'رزرو آنلاین برای این آرایشگر در دسترس نیست.'];
    return [null,'پاسخ قطعی برای ثبت نوبت دریافت نشد. می‌توانید همین درخواست را دوباره بررسی کنید.','تلاش دوباره',true];
  }
  function result(receipt,error){
    const layout=document.querySelector('.rb-layout');
    layout.hidden=true;
    const card=node('section',null,layout.parentNode);
    card.className='rb-result '+(receipt?'rb-result-ok':'rb-result-error');
    const content=node('div',null,card);
    const sign=node('span',receipt?'✓':'×',content);sign.className='rb-result-sign';sign.setAttribute('aria-hidden','true');
    const title=node('h2',receipt?(onsite?(editId?'تغییرات درخواست ذخیره شد':'درخواست خدمت در محل ارسال شد'):'نوبت شما با موفقیت ثبت شد'):(editId?'تغییرات ذخیره نشد':'نوبت شما ثبت نشد'),content);
    title.tabIndex=-1;
    const [target,reason,label,retry]=error?recovery(error):[];
    node('p',receipt?(onsite?'در انتظار بررسی آرایشگر':'زمان نوبت تأیید شد.'):reason,content);
    const start=receipt?.starts_at||receipt?.requested_starts_at||slot?.starts_at;
    const end=receipt?.ends_at||slot?.ends_at;
    if(receipt&&start){
      const time=node('div',null,content);time.className='rb-result-time';
      node('strong',new Intl.DateTimeFormat('fa-IR',{dateStyle:'long',timeZone:zone}).format(new Date(start)),time);
      node('span',displayTime(start)+(end?' تا '+displayTime(end):''),time);
    }else if(!receipt){
      node('strong','رزرو تأیید نشده است',content).className='rb-result-time';
    }
    const links=node('div',null,content);links.className='rb-result-actions';
    function resume(stage){
      card.remove();layout.hidden=false;step=stage;
      if(stage<3)quote=null;
      render();$('#rb-title').tabIndex=-1;$('#rb-title').focus();
    }
    if(receipt||error?.code==='onsite_request_not_pending'){
      const link=node('a','مشاهده نوبت‌های من',links);link.href=bookingsUrl;
    }else if(target!==null){
      action(links,label,()=>{if(target===1){models.clear();choices.clear();resume(0);next.click()}else if(target===0&&!onsite){location.reload()}else resume(target)});
    }else if(retry){
      action(links,label,()=>{card.remove();layout.hidden=false;next.click()});
    }
    const profile=node('a','مشاهده پروفایل آرایشگر',links);profile.href=c.profileUrl;
    const summary=node('div',null,card);summary.className='rb-result-summary';
    if(!receipt){
      const badge=node('div',null,summary);badge.className='rb-result-summary-heading';
      node('strong','اطلاعات نوبت انتخابی',badge);
      node('span','ثبت‌نشده',badge);
    }
    summary.append(document.querySelector('.rb aside header').cloneNode(true),document.querySelector('.rb aside header+p').cloneNode(true));
    const details=node('dl',null,summary);
    function detail(label,value,className){
      const row=node('div',null,details);
      if(className)row.className=className;
      node('dt',label,row);node('dd',value,row);
    }
    const entries=[...selected.values()];
    detail('خدمت انتخاب‌شده',entries.map(o=>o.name).join('، '));
    const labels=entries.map(o=>choices.get(o.id)?.label).filter(Boolean);
    if(labels.length)detail('مدل انتخاب‌شده',labels.join('، '));
    const minutes=receipt?.total_duration_minutes??quote?.total_duration_minutes??entries.reduce((sum,o)=>sum+Number(o.duration_minutes),0);
    detail('مدت زمان',fa(minutes)+' دقیقه');
    if(!onsite)detail('مبلغ کل',money(receipt?.total_price_irr??quote?.total_price_irr??entries.reduce((sum,o)=>sum+Number(o.price_irr),0)));
    if(!receipt&&start)detail('زمان انتخاب‌شده',dayLabel(date)+' · '+displayTime(start)+(end?' تا '+displayTime(end):''));
    if(onsite&&place)detail('نشانی',addressLabel(place),'rb-result-address');
    if(receipt?.id)detail('شناسه پیگیری',receipt.id);
    title.focus();
  }
  function render(){scope++;view.replaceChildren();status.textContent='';view.dataset.step=String(step);node('p',['خدمات مورد نظر خود را انتخاب کنید.','برای هر خدمت، یک مدل انتخاب کنید.','تاریخ و ساعت مورد نظر خود را انتخاب کنید.','اطلاعات نوبت را بررسی و تأیید کنید.'][step],view).className='rb-intro';[services,modelView,dateView,review][step]();sync()}
  back.onclick=()=>{
    if(busy||finished)return;
    if(step===0){
      if(editId)location.replace(bookingsUrl);
      return;
    }
    step=step===2&&!needsModels?0:step-1;
    quote=null;
    render();
  };
  next.onclick=async()=>{if(next.disabled)return;busy=true;sync();view.inert=true;status.textContent='لطفاً صبر کنید…';
    try{if(step===0){await prepare();step=needsModels?1:2}else if(step===1){await access();step++}else if(step===2){await access();quote=onsite?{...slot,can_reserve:true}:await api('stylists/'+c.id+'/booking-quote/',payload());requestId=crypto.randomUUID();step++}else{
      await access();
      if(onsite){
        const response=editId
          ? await api('accounts/'+account+'/onsite-requests/'+encodeURIComponent(editId)+'/',{
            starts_at:slot.starts_at,items:payload().items,saved_location_id:place.id,note:onsiteNote.trim()
          },'PATCH')
          : await api('stylists/'+c.id+'/onsite-requests/',{...payload(),request_id:requestId,saved_location_id:place.id,note:''});
        if(editId&&response.id!==editId)throw Error('وضعیت ذخیره درخواست مشخص نیست.');
        if(response.fulfillment!=='onsite'||response.account_id!==account||response.stylist_id!==c.id||!response.id)throw Error('وضعیت درخواست مشخص نیست. حساب کاربری را بررسی کنید.');
        if(editId){
          finished=true;
          location.replace(bookingsUrl+'&'+new URLSearchParams({updated_onsite:response.id}));
          return;
        }
        finished=true;result(response);return
      }
      const receipt=await api('stylists/'+c.id+'/bookings/',{...payload(),request_id:requestId,expected_total_price_irr:quote.total_price_irr,expected_total_duration_minutes:quote.total_duration_minutes});
      if(receipt.status!=='confirmed'||receipt.account_id!==account||receipt.stylist_id!==c.id)throw Error('وضعیت ثبت نوبت تأیید نشد. نوبت‌های حساب را بررسی کنید.');
      finished=true;result(receipt);return}
      render()
    }catch(e){if(step>=2)result(null,e);else message(e)}finally{busy=false;view.inert=false;sync()}};
  async function editStart(){
    busy=true;sync();
    status.textContent='در حال بازیابی انتخاب‌های قبلی…';
    try{
      const request=await api('accounts/'+account+'/onsite-requests/'+encodeURIComponent(editId)+'/');
      if(request.id!==editId||request.fulfillment!=='onsite'||request.account_id!==account||
        request.stylist_id!==c.id||request.catalog_salon_id!==c.salon)throw Error('این درخواست در این صفحه قابل ویرایش نیست.');
      if(request.can_edit!==true)throw Error('این درخواست دیگر قابل ویرایش نیست.');
      zone=request.timezone||zone;
      place=request.saved_location_id?{id:request.saved_location_id,...request.location}:null;
      onsiteNote=request.note||'';
      savedItems=new Map(request.items.map(item=>[item.offering_id,item]));
      for(const [id,item] of savedItems){
        const offering=c.offerings.find(candidate=>candidate.id===id);
        if(offering)selected.set(id,offering);else unavailableItems.push(item.service_name);
      }
      const format=new Intl.DateTimeFormat('en',{timeZone:zone,calendar:'gregory',numberingSystem:'latn',
        year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'});
      previousStart=request.requested_starts_at;
      const parts=Object.fromEntries(format.formatToParts(new Date(previousStart)).map(part=>[part.type,part.value]));
      date=parts.year+'-'+parts.month+'-'+parts.day;
      proposedTimes.set(date,{hour:parts.hour,minute:parts.minute});
      render();
    }catch(error){
      view.replaceChildren();message(error);
      node('a','بازگشت به نوبت‌های من',view).href=bookingsUrl;
    }finally{busy=false;sync()}
  }
  async function openBooking(initialize){
    layout.hidden=true;
    gate.hidden=false;
    gate.textContent='در حال بررسی ورود به حساب سیتانو…';
    try{
      await access();
      if(initialize){
        if(editId)await editStart();
        else render();
      }
      gate.hidden=true;
      layout.hidden=false;
    }catch(error){
      gate.textContent=error.message;
      action(gate,'تلاش دوباره',()=>openBooking(initialize));
    }
  }
  window.addEventListener('pagehide',()=>{layout.hidden=true;});
  window.addEventListener('pageshow',event=>{if(event.persisted)openBooking(false);});
  openBooking(true);
})();
