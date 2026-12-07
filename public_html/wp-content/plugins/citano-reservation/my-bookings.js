(() => {
  const destination='/index.php?citano_account=1&account_view=bookings';
  function addMenuLinks(){
    for(const panel of document.querySelectorAll('.citano-user-panel')){
      if(panel.querySelector('[data-my-bookings]'))continue;
      const link=document.createElement('a');
      link.dataset.myBookings='';
      link.href=destination;
      link.textContent='نوبت‌های من';
      panel.insertBefore(link,panel.querySelector('button'));
    }
  }
  new MutationObserver(addMenuLinks).observe(document.body,{childList:true,subtree:true});
  addMenuLinks();
  const query=new URLSearchParams(location.search);
  if(query.get('citano_account')!=='1'||query.get('account_view')!=='bookings')return;
  let updatedOnsite=query.get('updated_onsite');
  const accountShell=document.querySelector('[data-citano-account]');
  const profile=accountShell?.querySelector('[data-profile]');
  if(!profile)return;

  const base='https://api.citano.ir/api/v1/';
  const headers={'X-Client-App':'citano','X-Client-Platform':'web','X-Client-Build':'2'};
  const number=new Intl.NumberFormat('fa-IR');
  const money=value=>number.format(value/10)+' تومان';
  const expiredCancellationText='درخواست خدمات در محل به دلیل پایان اعتبار پیشنهاد آرایشگر لغو شده است.';
  function cancelledAfterOfferExpiry(request,proposal){
    return request?.status==='cancelled'&&proposal?.status==='expired'&&
      !request.proposals.some(item=>item.accepted_at);
  }
  function onsiteProposal(request){
    const proposals=request?.proposals||[];
    const active=proposals.find(item=>['offered','accepted','completed'].includes(item.status));
    if(active)return active;
    if(!['open','offered','cancelled'].includes(request?.status))return;
    return proposals.filter(item=>item.status==='expired')
      .reduce((latest,item)=>!latest||Date.parse(item.created_at)>Date.parse(latest.created_at)?item:latest,undefined);
  }
  const onsiteRequestTags={
    stylist_cancelled:['لغو نوبت توسط آرایشگر','آرایشگر نوبت تأییدشدهٔ خدمات در محل را لغو کرده است.','cancelled'],
    stylist_rejected:['رد درخواست توسط آرایشگر','آرایشگر درخواست خدمات در محل را پیش از تأیید نهایی نوبت و پرداخت رد کرده است.','rejected'],
    customer_withdrew:['انصراف از درخواست','مشتری پیش از دریافت پیشنهاد آرایشگر، از درخواست خدمات در محل منصرف شده است.','withdrawn'],
    customer_declined:['رد پیشنهاد آرایشگر','مشتری پیشنهاد آرایشگر برای خدمات در محل را رد کرده است.','declined'],
    offer_expired:['منقضی شده','مشتری در مهلت اعتبار پیشنهاد اقدامی نکرده و درخواست خدمات در محل لغو شده است.','expired'],
    customer_cancelled:['لغو نوبت توسط مشتری','مشتری نوبت تأییدشدهٔ خدمات در محل را لغو کرده است.','cancelled']
  };
  function requestTagKey(row){
    if(row.fulfillment!=='onsite')return row.status;
    const proposals=row.proposals||[];
    const latest=proposals.reduce((last,item)=>!last||Date.parse(item.created_at)>Date.parse(last.created_at)?item:last,null);
    if(row.status==='cancelled'){
      if(row.cancelled_by==='stylist')return 'stylist_cancelled';
      if(row.cancelled_by==='customer')return 'customer_cancelled';
      if(cancelledAfterOfferExpiry(row,onsiteProposal(row)))return 'offer_expired';
    }
    if(row.status==='rejected')return 'stylist_rejected';
    if(row.status==='withdrawn'){
      if(proposals.some(item=>item.status==='declined'))return 'customer_declined';
      if(!proposals.length)return 'customer_withdrew';
    }
    if(row.status==='open'&&latest?.status==='declined')return 'customer_declined';
    return row.status;
  }
  function declinedOnsiteProposal(row){
    return (row.proposals||[]).filter(item=>item.status==='declined')
      .reduce((latest,item)=>!latest||Date.parse(item.created_at)>Date.parse(latest.created_at)?item:latest,null);
  }
  const timestamp=(value,zone='Asia/Tehran',dateStyle='long')=>{
    const d=new Date(value);
    return Number.isFinite(+d)?new Intl.DateTimeFormat('fa-IR',{timeZone:zone,...(dateStyle?{dateStyle}:{timeStyle:'short',hourCycle:'h23'})}).format(d):'—';
  };
  const statuses={confirmed:'تأییدشده',completed:'انجام‌شده',cancelled:'لغوشده',pending_payment:'در انتظار پرداخت',expired:'منقضی‌شده',pending:'در انتظار پاسخ تعویض',open:'در انتظار بررسی',offered:'پیشنهاد دریافت شده',accepted:'پذیرفته‌شده',rejected:'ردشده',declined:'ردشده',withdrawn:'پس‌گرفته‌شده',invalidated:'نامعتبر شده'};
  function el(parent,tag,text,className){
    const item=document.createElement(tag);
    if(text!=null)item.textContent=text;
    if(className)item.className=className;
    parent.append(item);
    return item;
  }
  function button(parent,label,click,className){
    const item=el(parent,'button',label,className);
    item.type='button';item.onclick=click;return item;
  }
  function icon(parent,name){
    const glyph=el(parent,'span',null,'dashicons dashicons-'+name);
    glyph.setAttribute('aria-hidden','true');
  }
  function labeled(parent,tag,text,glyph,className){
    const item=el(parent,tag,null,className);
    icon(item,glyph);
    el(item,'span',text);
    return item;
  }
  const section=document.createElement('section');
  section.className='mb-page';section.hidden=true;section.dir='rtl';
  accountShell.after(section);
  function statusSnackbar(parent){
    const message=el(parent,'div',null,'mb-request-snackbar');
    message.setAttribute('role','status');
    let timer;
    function clear(){
      clearTimeout(timer);
      message.textContent='';
    }
    function show(text){
      clear();
      message.textContent=text;
      timer=setTimeout(clear,5500);
    }
    return {clear,show};
  }
  const cardSnackbar=statusSnackbar(section);
  const head=el(section,'header',null,'mb-head');
  const intro=el(head,'div');
  el(intro,'h1','نوبت‌های من');
  el(intro,'p','نوبت‌های ثبت‌شده و درخواست‌های خود را مدیریت کنید.');
  const requestButton=button(head,'درخواست‌ها',()=>showRequests(),'mb-outline');
  const bar=el(section,'div',null,'mb-toolbar');
  const tabs=el(bar,'div',null,'mb-tabs');
  tabs.setAttribute('role','group');tabs.setAttribute('aria-label','وضعیت نوبت');
  const searchBox=el(bar,'label',null,'mb-search');icon(searchBox,'search');
  const search=el(searchBox,'input');search.type='search';search.placeholder='جست‌وجوی آرایشگر یا سالن';search.setAttribute('aria-label',search.placeholder);
  const status=el(section,'p',null,'mb-status');status.setAttribute('role','status');
  const list=el(section,'div',null,'mb-list');
  const profiles=new Map();
  let rows=[],swaps=[],visits=[],tab='upcoming',active=false,loaded=false;
  const modes=[['upcoming','پیش‌رو'],['past','گذشته'],['cancelled','لغوشده']];
  for(const [key,title] of modes){
    const item=button(tabs,title,()=>{tab=key;render()});item.dataset.group=key;
  }
  search.oninput=render;
  document.addEventListener('click',event=>{
    for(const menu of list.querySelectorAll('.mb-card-menu[open]')){
      if(!menu.contains(event.target))menu.open=false;
    }
  });
  async function api(path,body,method=body?'POST':'GET'){
    const session=await window.CitanoWebSession.call('access');
    const id=session.me?.personal_account_id;
    if(!id||!session.access_token)throw Error('نشست حساب پایان یافته است. دوباره وارد شوید.');
    const route=typeof path==='function'?path(id):'accounts/'+encodeURIComponent(id)+'/'+path;
    const response=await fetch(base+route,{method,cache:'no-store',signal:AbortSignal.timeout(15000),headers:{...headers,Authorization:'Bearer '+session.access_token,...(body?{'Content-Type':'application/json'}:{})},body:body?JSON.stringify(body):undefined});
    const data=await response.json().catch(()=>null);
    const code=data?.error?.code;
    if(!response.ok)throw Object.assign(Error(({booking_not_reschedulable:'فقط نوبت تأییدشده‌ای که هنوز شروع نشده قابل جابه‌جایی است.',booking_time_unavailable:'این ساعت دیگر آزاد نیست.',booking_cancellation_not_allowed:'لغو این نوبت در دسترس نیست.',swap_not_pending:'درخواست دیگر در انتظار پاسخ نیست.',onsite_request_not_pending:'وضعیت درخواست تغییر کرده و دیگر قابل ویرایش یا لغو نیست.',onsite_day_has_publication:'در تاریخ انتخابی نوبت منتشرشده وجود دارد. روز دیگری انتخاب کنید.',onsite_future_time_required:'زمان پیشنهادی باید در آینده باشد.',onsite_exact_location_required:'نشانی انتخاب‌شده باید آدرس و موقعیت دقیق داشته باشد.'})[code]||'انجام این درخواست ممکن نشد. دوباره تلاش کنید.'),{code});
    return data;
  }
  async function all(path){
    const items=[];
    while(true){
      const {results,count}=await api(path+'?limit=100&offset='+items.length);
      items.push(...results);
      if(!results.length||items.length>=count)return items;
    }
  }
  function publicProfile(kind,id){
    if(!id)return Promise.resolve({});
    const key=kind+'/'+id+'/';
    if(!profiles.has(key)){
      profiles.set(key,fetch(base+key,{headers,signal:AbortSignal.timeout(8000)}).then(r=>r.ok?r.json():{}).catch(()=>({})));
    }
    return profiles.get(key);
  }
  async function refresh(){
    loaded=false;status.textContent='در حال دریافت نوبت‌ها…';
    try{
      rows=await all('bookings/');
      const results=await Promise.allSettled([all('swap-requests/'),all('onsite-requests/'),all('onsite-bookings/')]);
      swaps=results[0].status==='fulfilled'?results[0].value:[];
      visits=results[1].status==='fulfilled'?results[1].value:[];
      const bookedVisits=new Set();
      if(results[2].status==='fulfilled'){
        for(const visit of results[2].value){
          bookedVisits.add(visit.onsite_request_id);
          const context=visits.find(row=>row.id===visit.onsite_request_id);
          const selectedItems=visit.selected_items?.length?visit.selected_items:context?.items;
          rows.push({...visit,id:visit.booking_id||visit.id,salon_id:context?.catalog_salon_id,
            items:selectedItems?.length?selectedItems:visit.items||[],
            total_duration_minutes:visit.duration_minutes,fulfillment:'onsite'});
        }
      }
      for(const visit of visits){
        if(bookedVisits.has(visit.id))continue;
        const items=visit.items||[];
        rows.push({...visit,visitRequest:visit,salon_id:visit.catalog_salon_id,starts_at:visit.requested_starts_at,items,
          total_duration_minutes:items.reduce((sum,item)=>sum+Number(item.duration_minutes||0),0)});
      }
      await Promise.all([...rows,...visits].map(async row=>{
        [row.stylist,row.salon]=await Promise.all([publicProfile('stylists',row.stylist_id),publicProfile('salons',row.salon_id||row.catalog_salon_id)]);
      }));
      const pending=swaps.filter(row=>row.direction==='incoming'&&row.status==='pending').length+visits.filter(row=>row.status==='offered').length;
      requestButton.replaceChildren();
      icon(requestButton,'bell');
      el(requestButton,'span','درخواست‌ها');
      if(pending)el(requestButton,'span',number.format(pending),'mb-count');
      loaded=true;render();
      const updatedVisit=updatedOnsite&&visits.find(visit=>visit.id===updatedOnsite);
      if(updatedVisit){
        updatedOnsite=null;
        query.delete('updated_onsite');
        history.replaceState(history.state,'',location.pathname+'?'+query+location.hash);
        showRequests(updatedVisit);
      }
      if(results.some(result=>result.status==='rejected'))status.textContent='بخشی از درخواست‌ها دریافت نشد.';
    }catch(error){status.textContent=error.message;button(status,'تلاش دوباره',refresh,'mb-outline')}
  }
  function render(){
    cardSnackbar.clear();
    for(const item of tabs.children)item.setAttribute('aria-pressed',String(item.dataset.group===tab));
    if(!loaded)return;
    list.replaceChildren();
    const searchTerm=search.value.trim().replaceAll('ي','ی').replaceAll('ك','ک');
    const filtered=rows.filter(row=>{
      const group=row.visitRequest
        ? (['open','offered','confirmed'].includes(row.status)?'upcoming':['cancelled','withdrawn'].includes(row.status)?'cancelled':'past')
        : row.status==='cancelled'?'cancelled':(+new Date(row.ends_at)<=Date.now()||['expired','completed'].includes(row.status))?'past':'upcoming';
      return group===tab&&[row.stylist.display_name,row.salon.name,...row.items.map(i=>i.service_name)].filter(Boolean).join(' ').replaceAll('ي','ی').replaceAll('ك','ک').includes(searchTerm);
    }).sort((a,b)=>(new Date(a.starts_at)-new Date(b.starts_at))*(tab==='upcoming'?1:-1));
    status.textContent=filtered.length?'':searchTerm?'نتیجه‌ای برای این جست‌وجو پیدا نشد.':'در این بخش نوبتی وجود ندارد.';
    filtered.forEach(card);
  }
  function artistProfileUrl(row){
    const id=row.stylist_id;
    return /^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(id||'')
      ? '/index.php?'+new URLSearchParams({citano_artist:id})
      : '';
  }
  function artistName(parent,row){
    const href=artistProfileUrl(row),name=row.stylist.display_name||'آرایشگر';
    if(!href){el(parent,'span',name);return}
    const link=el(parent,'a',name,'mb-artist-link');link.href=href;
  }
  function salonName(parent,row){
    const id=row.salon_id;
    if(!/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(id||'')){
      el(parent,'span',row.salon.name);return;
    }
    const link=el(parent,'a',row.salon.name,'mb-salon-link');
    link.href='/index.php?'+new URLSearchParams({citano_directory:'1',citano_salon:id});
  }
  function artistPhoto(parent,row){
    const photo=row.stylist.photo_url;
    if(!photo)return;
    const url=new URL(photo,base);
    if(url.origin!==new URL(base).origin)return;
    const href=artistProfileUrl(row);
    const container=href?el(parent,'a',null,'mb-artist-link mb-artist-photo'):parent;
    if(href){
      container.href=href;
      container.setAttribute('aria-label','پروفایل '+(row.stylist.display_name||'آرایشگر'));
    }
    const image=el(container,'img');image.src=url;image.alt='';image.loading='lazy';
    image.onerror=()=>{if(href)container.remove();else image.remove()};
  }
  function card(row){
    const article=el(list,'article',null,'mb-booking-card');
    const identity=el(article,'div',null,'mb-booking-identity');
    artistPhoto(identity,row);
    const text=el(identity,'div',null,'mb-booking-name');
    artistName(el(text,'h2'),row);
    if(row.salon.name)salonName(el(text,'p'),row);
    const badges=el(article,'div',null,'mb-booking-badges');
    labeled(badges,'span',row.fulfillment==='onsite'?'در محل شما':'در سالن','location','mb-location');
    const swap=swaps.find(item=>item.booking_id===row.id&&item.status==='pending');
    const visitDetails=row.visitRequest||visits.find(visit=>visit.id===row.onsite_request_id);
    const tag=visitDetails&&onsiteRequestTags[requestTagKey(visitDetails)];
    const proposal=onsiteProposal(row.visitRequest);
    const proposalExpired=proposal?.status==='expired'&&row.status!=='cancelled';
    if(tag){
      const badge=labeled(badges,'button',tag[0],tag[2]==='expired'?'clock':'info-outline','mb-state mb-request-badge mb-card-status-tag');
      badge.type='button';
      badge.dataset.state=tag[2];
      badge.onclick=()=>cardSnackbar.show(tag[1]);
    }else{
      labeled(badges,'strong',swap?statuses.pending:proposalExpired?'پیشنهاد منقضی شده':statuses[row.status]||'وضعیت ثبت‌شده',swap?'clock':row.status==='confirmed'?'yes-alt':'info-outline','mb-state '+(swap?'mb-pending':'mb-'+row.status));
    }
    const service=el(article,'div',null,'mb-booking-service');
    el(service,'strong',row.items.map(item=>item.service_name).filter(Boolean).join('، ')||'—');
    const models=row.items.flatMap(item=>[item.style_model_name,...(item.component_snapshot||[]).map(part=>part.style_model_name)]).filter(Boolean);
    const localizedModels=models.map(name=>/[آ-ی]/u.test(name)
      ? name.replace(/\s*(?:\|\s*[A-Za-z].*|\([A-Za-z][^)]*\))$/u,'').trim()
      :name);
    const model=el(service,'p','مدل: '+([...new Set(localizedModels)].join('، ')||'—'),'mb-booking-model');
    if(models.length)model.title=[...new Set(models)].join('، ');
    const zone=row.timezone||row.salon.timezone||'Asia/Tehran';
    const when=el(article,'div',null,'mb-booking-when');
    labeled(when,'strong',timestamp(row.starts_at,zone),'calendar-alt','mb-metric');
    const startTime=timestamp(row.starts_at,zone,null);
    labeled(when,'strong',row.visitRequest?startTime+' (پیشنهادی)':startTime+' تا '+timestamp(row.ends_at,zone,null),'clock','mb-metric');
    const costs=el(article,'div',null,'mb-booking-price');
    const pricedProposal=proposal||(row.visitRequest?.proposals||[])
      .filter(item=>Number.isFinite(item.total_price_irr))
      .reduce((latest,item)=>!latest||Date.parse(item.created_at)>Date.parse(latest.created_at)?item:latest,null);
    const price=row.visitRequest?pricedProposal?.total_price_irr:row.total_price_irr;
    if(row.visitRequest&&!Number.isFinite(price))el(costs,'span','مبلغ پس از اعلام آرایشگر');
    else{
      el(costs,'strong',number.format(price/10));
      el(costs,'span','تومان');
    }
    const menu=el(article,'details',null,'mb-card-menu');
    const trigger=el(menu,'summary');
    trigger.setAttribute('aria-label','گزینه‌های نوبت');
    const actions=el(menu,'div',null,'mb-card-options');
    function option(label,glyph,run,danger=false){
      const item=button(actions,null,()=>{
        menu.open=false;
        trigger.focus();
        run();
      },danger?'mb-card-option is-danger':'mb-card-option');
      icon(item,glyph);
      el(item,'span',label);
    }
    menu.addEventListener('keydown',event=>{
      if(event.key==='Escape'&&menu.open){
        event.stopPropagation();
        menu.open=false;
        trigger.focus();
      }
    });
    let cancelAction=null;
    if(tab==='upcoming'&&row.status==='confirmed'&&!swap&&row.fulfillment!=='onsite'){
      if(Date.parse(row.starts_at)>Date.now())option('جابه‌جایی نوبت','leftright',()=>move(row));
      cancelAction=()=>cancel(row);
    }
    if(tab==='upcoming'&&row.status==='confirmed'&&row.fulfillment==='onsite'&&
      row.onsite_request_id&&Date.parse(row.starts_at)>Date.now()){
      cancelAction=()=>cancel(row);
    }
    if(row.visitRequest?.can_edit===true)
      option('ویرایش درخواست','edit',()=>editVisit(row.visitRequest));
    const inSalon=row.fulfillment!=='onsite'&&!row.visitRequest&&!row.onsite_request_id;
    if(inSalon)option('مشاهده جزئیات نوبت','visibility',()=>salonBookingDetails(row,swap));
    else option(row.visitRequest?'مشاهده درخواست':'مشاهده جزئیات','visibility',()=>visitDetails?showRequests(visitDetails):details(row));
    if(row.visitRequest&&['open','offered'].includes(row.status))
      option('لغو درخواست','trash',()=>cancelVisit(row.visitRequest),true);
    if(cancelAction)option('لغو نوبت','trash',cancelAction,true);
    if(swap){
      const notice=el(article,'div',null,'mb-notice');
      labeled(notice,'span','نوبت فعلی شما همچنان برقرار است.','info-outline','mb-metric');
      button(notice,'مشاهده درخواست جابه‌جایی',()=>showRequests(swap),'mb-link');
    }
  }
  function modal(title){
    const dialog=el(section,'dialog',null,'mb-dialog');
    const h=el(dialog,'h2',title);
    h.id='mb-dialog-title';dialog.setAttribute('aria-labelledby',h.id);
    button(dialog,'بستن',()=>dialog.close(),'mb-close');
    const body=el(dialog,'div'),msg=el(dialog,'p');msg.setAttribute('role','status');
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});
    dialog.showModal();return {dialog,body,msg};
  }
  function guarded(control,msg,run){
    control.disabled=true;msg.textContent='لطفاً صبر کنید…';
    Promise.resolve().then(run).catch(error=>{msg.textContent=error.message;control.disabled=false});
  }
  function details(row){
    const {body}=modal('جزئیات نوبت');
    for(const item of row.items)el(body,'p',[item.service_name,item.style_model_name,number.format(item.duration_minutes)+' دقیقه'].filter(Boolean).join(' · '));
    el(body,'p','شناسهٔ پیگیری '+row.id);
  }
  async function loadBookingModelImage(stylistId,modelId,image){
    let objectUrl;
    function hide(){
      if(objectUrl)URL.revokeObjectURL(objectUrl);
      image.remove();
    }
    image.onload=()=>{
      if(objectUrl)URL.revokeObjectURL(objectUrl);
      image.hidden=false;
    };
    async function legacy(){
      image.onerror=hide;
      try{
        const session=await window.CitanoWebSession.call('access');
        if(!session.access_token||!image.isConnected)return hide();
        const response=await fetch(base+'style-models/'+modelId+'/image/',{
          headers:{...headers,Authorization:'Bearer '+session.access_token},
          signal:AbortSignal.timeout(8000)
        });
        if(!response.ok||!response.headers.get('Content-Type')?.startsWith('image/'))return hide();
        const blob=await response.blob();
        if(!image.isConnected)return hide();
        objectUrl=URL.createObjectURL(blob);
        image.src=objectUrl;
      }catch{hide();}
    }
    try{
      const model=await publicProfile('stylists/'+encodeURIComponent(stylistId)+'/models',modelId);
      if(!image.isConnected)return;
      const path=model.images?.find(photo=>photo.image_url)?.image_url;
      const url=path&&new URL(path,base);
      if(url&&url.origin===new URL(base).origin){
        image.onerror=legacy;
        image.src=url.href;
        return;
      }
    }catch{}
    if(image.isConnected)await legacy();
  }
  function salonBookingDetails(row,swap){
    const {dialog,body,msg}=modal('جزئیات نوبت');
    dialog.classList.add('mb-salon-detail');
    msg.hidden=true;
    const close=dialog.querySelector('.mb-close');
    close.textContent='×';
    close.setAttribute('aria-label','بستن جزئیات نوبت');
    const banner=el(body,'div',null,'mb-salon-detail-banner');
    const identity=el(banner,'div',null,'mb-salon-detail-identity');
    const portrait=labeled(identity,'span','','admin-users','mb-salon-detail-portrait');
    artistPhoto(portrait,row);
    const name=el(identity,'div');
    artistName(el(name,'h3'),row);
    if(row.salon.name)salonName(el(name,'p'),row);
    const badges=el(banner,'div',null,'mb-salon-detail-badges');
    labeled(badges,'span','در سالن','location','mb-location');
    const status=swap?'pending':row.status;
    labeled(badges,'strong',statuses[status]||'وضعیت ثبت‌شده',status==='confirmed'?'yes-alt':status==='pending'?'clock':'info-outline','mb-state mb-'+status);

    const columns=el(body,'div',null,'mb-salon-detail-columns');
    const schedule=el(columns,'section',null,'mb-salon-detail-panel');
    el(schedule,'h3','زمان و نشانی');
    const zone=row.timezone||row.salon.timezone||'Asia/Tehran';
    labeled(schedule,'p',timestamp(row.starts_at,zone),'calendar-alt','mb-salon-detail-line');
    labeled(schedule,'p',timestamp(row.starts_at,zone,null)+' تا '+timestamp(row.ends_at,zone,null),'clock','mb-salon-detail-line');
    const address=[row.salon.city,row.salon.address].filter(Boolean).join('، ');
    labeled(schedule,'p',row.salon.city||row.salon.address||'نشانی ثبت نشده است.','location','mb-salon-detail-line');
    const {latitude,longitude}=row.salon;
    const coordinates=latitude!=null&&longitude!=null&&latitude!==''&&longitude!==''&&
      Math.abs(Number(latitude))<=90&&Math.abs(Number(longitude))<=180;
    if(coordinates||row.salon.address){
      const link=labeled(schedule,'a','مسیریابی','location-alt','mb-salon-detail-map');
      link.href='https://www.google.com/maps/dir/?'+new URLSearchParams({
        api:'1',destination:coordinates?latitude+','+longitude:[row.salon.name,address].filter(Boolean).join('، ')
      });
      link.target='_blank';link.rel='noopener noreferrer';
    }

    const services=el(columns,'section',null,'mb-salon-detail-panel');
    el(services,'h3','خدمت و مدل');
    const carousel=el(services,'div',null,'mb-salon-detail-carousel');
    const items=(row.items||[]).flatMap(item=>{
      if(!item.component_snapshot?.length)return [item];
      return item.component_snapshot.map(part=>({
        service_name:part.name||part.service_name||item.service_name,
        style_model_id:part.style_model_id,
        style_model_name:part.style_model_name,
        selection:item.selection,
        package_name:item.service_name,
        package_duration:item.duration_minutes
      }));
    });
    const multiple=items.length>1;
    let index=0;
    function arrow(symbol,label,delta){
      const control=button(carousel,symbol,()=>{
        index=(index+delta+items.length)%items.length;
        renderItem();
      },'mb-salon-detail-arrow');
      control.dir='ltr';
      control.setAttribute('aria-label',label);
      return control;
    }
    if(multiple)arrow('›','خدمت قبلی',-1);
    const slide=el(carousel,'div',null,'mb-salon-detail-slide');
    slide.setAttribute('aria-live','polite');
    if(multiple)arrow('‹','خدمت بعدی',1);
    const count=multiple?el(services,'p',null,'mb-salon-detail-count'):null;
    function renderItem(){
      slide.replaceChildren();
      const item=items[index];
      if(!item){el(slide,'p','اطلاعات خدمت در دسترس نیست.');return;}
      const modelId=item.style_model_id;
      if(Number.isSafeInteger(Number(modelId))&&Number(modelId)>0){
        const image=el(slide,'img');
        image.alt='';
        image.hidden=true;
        loadBookingModelImage(row.stylist_id,Number(modelId),image);
      }
      const description=el(slide,'div');
      el(description,'h4',item.service_name||'خدمت');
      const modelLabel=item.style_model_name||(item.selection==='consultation'?'مشاوره با آرایشگر':'');
      if(modelLabel)el(description,'p',modelLabel);
      if(item.package_name)el(description,'p',item.package_name);
      if(Number.isFinite(item.duration_minutes))
        labeled(description,'p',number.format(item.duration_minutes)+' دقیقه','clock','mb-salon-detail-line');
      if(Number.isFinite(item.package_duration))
        labeled(description,'p','مدت پکیج '+number.format(item.package_duration)+' دقیقه','clock','mb-salon-detail-line');
      if(count)count.textContent=number.format(index+1)+' از '+number.format(items.length);
    }
    renderItem();
    const amount=el(services,'div',null,'mb-salon-detail-amount');
    el(amount,'strong','مبلغ نوبت');
    el(amount,'strong',Number.isFinite(row.total_price_irr)?money(row.total_price_irr):'—');
    close.focus();
  }
  async function cancel(row){
    const onsite=Boolean(row.onsite_request_id);
    const {dialog,body,msg}=modal('بررسی لغو نوبت');
    dialog.classList.add('mb-cancel-dialog');
    const close=dialog.querySelector('.mb-close');
    close.textContent='×';
    close.setAttribute('aria-label','بستن');
    const path=onsite?'onsite-requests/'+row.onsite_request_id+'/':'bookings/'+row.id+'/';
    const requestId=onsite?null:crypto.randomUUID();
    const summary=el(body,'div',null,'mb-cancel-summary');
    const person=el(summary,'div',null,'mb-cancel-person');
    const photo=row.salon.photo_url||row.stylist.photo_url;
    if(photo){
      const image=el(person,'img');
      image.src=photo;image.alt='';
      image.onerror=()=>image.remove();
    }
    const identity=el(person,'div');
    el(identity,'strong',row.stylist.display_name||'آرایشگر');
    el(identity,'span',row.salon.name);
    el(identity,'span',row.items.map(item=>item.service_name).filter(Boolean).join('، '));
    labeled(summary,'div',number.format(row.total_duration_minutes)+' دقیقه','clock','mb-cancel-metric');
    labeled(summary,'div',money(row.total_price_irr),'money-alt','mb-cancel-metric');
    const footer=el(body,'div',null,'mb-cancel-footer');
    const back=button(footer,'بازگشت',()=>dialog.close(),'mb-outline');
    msg.textContent='در حال بررسی شرایط لغو…';
    try{
      const preview=await api(path+'cancellation-preview/');
      if(!dialog.open)return;
      msg.textContent='';
      const minutes=Math.max(0,Math.ceil((Date.parse(row.starts_at)-Date.parse(preview.evaluated_at))/60000));
      const duration=value=>value>=60&&value%60===0?number.format(value/60)+' ساعت':number.format(value)+' دقیقه';
      const remaining=[minutes>=60?duration(Math.floor(minutes/60)*60):'',minutes%60?duration(minutes%60):''].filter(Boolean).join(' و ');
      if(remaining){
        const notice=labeled(body,'p',remaining+' تا نوبت باقی مانده است.','clock','mb-cancel-time');
        body.insertBefore(notice,footer);
      }
      const panels=el(body,'div',null,'mb-cancel-panels');
      body.insertBefore(panels,footer);
      const rulesPanel=el(panels,'section');
      el(rulesPanel,'h3','قوانین لغو این هنرور');
      const rules=preview.rules||[];
      if(rules.length){
        const table=el(rulesPanel,'table');
        table.setAttribute('aria-label','بازه‌های زمانی و جریمهٔ لغو');
        const tableBody=el(table,'tbody');
        for(const rule of rules){
          const min=rule.minimum_notice_minutes,max=rule.maximum_notice_minutes;
          const range=max==null?'بیش از '+duration(min):min===0?duration(max)+' یا کمتر':'بیش از '+duration(min)+' تا '+duration(max);
          const current=rule.id===preview.tier_id;
          const line=el(tableBody,'tr',null,current?'is-current':'');
          if(current)line.setAttribute('aria-current','true');
          el(line,'th',range).scope='row';
          el(line,'td',!rule.cancellation_allowed?'لغو غیرمجاز':rule.penalty_percent?number.format(rule.penalty_percent)+'٪ کسر':'بدون جریمه');
        }
        labeled(rulesPanel,'p',onsite&&!preview.policy_id?'قوانین پیش‌فرض سیتانو':'تنظیم‌شده توسط هنرور','info-outline','mb-cancel-policy-note');
      }else el(rulesPanel,'p','بازه‌ای برای جریمهٔ لغو ثبت نشده است.');
      const financial=el(panels,'section');
      el(financial,'h3','جمع‌بندی مالی در صورت لغو');
      const totals=el(financial,'dl');
      const tier=rules.find(rule=>rule.id===preview.tier_id);
      const penaltyLabel=tier&&preview.penalty_irr>0?'جریمهٔ فعلی ('+number.format(tier.penalty_percent)+'٪)':'جریمهٔ فعلی';
      for(const [label,amount,style] of [
        ['مبلغ پرداخت‌شده',preview.paid_amount_irr,''],
        [penaltyLabel,preview.penalty_irr,'is-penalty'],
        ['مبلغ قابل استرداد',preview.refundable_irr,'is-refund']
      ]){
        const line=el(totals,'div',null,style);
        el(line,'dt',label);
        el(line,'dd',Number.isFinite(amount)?money(amount):'—');
      }
      if(!preview.can_cancel){
        msg.textContent=preview.reason==='cancellation_notice_too_short'?'طبق قوانین هنرور، مهلت لغو این نوبت گذشته است.':'لغو آنلاین این نوبت در حال حاضر امکان‌پذیر نیست.';
        return;
      }
      if(onsite){
        const notice=labeled(body,'p','برای این نوبت پرداختی در سیتانو ثبت نشده است.','info-outline','mb-cancel-refund');
        body.insertBefore(notice,footer);
      }
      if(preview.refundable_irr>0){
        const notice=labeled(body,'p','مبلغ قابل استرداد پس از لغو به کیف پول سیتانو واریز می‌شود.','info-outline','mb-cancel-refund');
        body.insertBefore(notice,footer);
      }
      const confirm=button(footer,'تأیید لغو نوبت',()=>{
        close.disabled=back.disabled=true;
        guarded(confirm,msg,async()=>{
          try{
            if(onsite)await api(path+'close/',{pending_only:false});
            else await api(path+'cancel/',{request_id:requestId});
            dialog.close();
            if(onsite)tab='cancelled';
            await refresh();
          }finally{close.disabled=back.disabled=false}
        });
      },'mb-danger mb-cancel-confirm');
      footer.prepend(confirm);
      dialog.addEventListener('cancel',event=>{if(confirm.disabled)event.preventDefault()});
    }catch(error){msg.textContent=error.message}
  }
  function move(row){
    const {dialog,body,msg}=modal('جابه‌جایی نوبت');
    dialog.classList.add('mb-move-dialog');
    const heading=dialog.querySelector('h2');
    const close=dialog.querySelector('.mb-close');
    close.textContent='×';close.setAttribute('aria-label','بستن');
    const path='bookings/'+row.id+'/';
    const zone=row.timezone||row.salon.timezone||'Asia/Tehran';
    const services=row.items.map(item=>item.service_name).filter(Boolean).join('، ');
    const dayMs=86400000;
    const utcDay=instant=>Date.parse(visitWallTime(instant,zone).slice(0,10)+'T00:00:00Z');
    const today=utcDay(new Date());
    const dateKey=value=>new Date(value).toISOString().slice(0,10);
    const calendar=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{timeZone:'UTC',year:'numeric',month:'long'});
    const calendarDay=new Intl.DateTimeFormat('en-u-ca-persian',{timeZone:'UTC',day:'numeric'});
    const monthStart=value=>value-(Number(calendarDay.format(value))-1)*dayMs;
    const week=['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'];
    const dayLabel=new Intl.DateTimeFormat('fa-IR',{timeZone:'UTC',month:'long',day:'numeric'});
    const slotLabel=instant=>new Intl.DateTimeFormat('fa-IR',{timeZone:zone,month:'long',day:'numeric',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(new Date(instant));
    let selectedDay=Math.max(today,utcDay(new Date(row.starts_at)));
    let month=monthStart(selectedDay),selectedOption=null,options=[],revision=0;
    let submitting=false,reviewing=false;
    const publishedMonths=new Map(), observedDates=new Set();
    let calendarPanel,timePanel,continueButton;
    dialog.addEventListener('cancel',event=>{if(submitting)event.preventDefault()});
    function summary(parent,title,instant,style,identity=false){
      const card=el(parent,'div',null,'mb-move-summary '+style);
      if(identity)artistPhoto(card,row);
      const text=el(card,'div',null,'mb-move-summary-text');
      if(title)el(text,'strong',title);
      if(identity){
        const person=el(text,'div');
        artistName(person,row);
        if(row.salon.name){person.append(' · ');salonName(person,row);}
      }
      labeled(text,'div',slotLabel(instant),'calendar-alt','mb-metric');
      if(services)labeled(text,'div',services,'editor-cut','mb-metric');
    }
    function drawCalendar(){
      calendarPanel.replaceChildren();
      const controls=el(calendarPanel,'div',null,'mb-move-calendar-bar');
      const previous=button(controls,'‹',()=>{month=monthStart(month-dayMs);drawCalendar();loadPublishedDates()},'mb-move-month');
      previous.setAttribute('aria-label','ماه قبل');previous.disabled=month<=monthStart(today);
      el(controls,'strong',calendar.format(month));
      const nextMonth=monthStart(month+32*dayMs);
      const next=button(controls,'›',()=>{month=nextMonth;drawCalendar();loadPublishedDates()},'mb-move-month');
      next.setAttribute('aria-label','ماه بعد');
      const grid=el(calendarPanel,'div',null,'mb-move-days');
      for(const day of week){
        const label=el(grid,'span',day.slice(0,1));label.title=day;
      }
      const offset=(new Date(month).getUTCDay()+1)%7;
      for(let i=0;i<offset;i++)el(grid,'span');
      for(let date=month;date<nextMonth;date+=dayMs){
        const day=button(grid,number.format(Number(calendarDay.format(date))),()=>{
          if(date===selectedDay)return;
          selectedDay=date;drawCalendar();loadOptions();
        },'mb-move-day');
        day.disabled=date<today;
        const key=dateKey(date);
        const published=publishedMonths.get(month)?.has(key)||observedDates.has(key);
        day.classList.toggle('has-publication',Boolean(published));
        day.setAttribute('aria-label',dayLabel.format(date)+(published?'، نوبت منتشرشده':''));
        day.setAttribute('aria-pressed',String(date===selectedDay));
      }
    }
    async function loadPublishedDates(){
      const requestedMonth=month;
      if(publishedMonths.has(requestedMonth)||!row.stylist_id||!row.salon_id)return;
      publishedMonths.set(requestedMonth,null);
      const from=dateKey(requestedMonth),to=dateKey(monthStart(requestedMonth+32*dayMs));
      try{
        const result=await api(account=>'stylists/'+encodeURIComponent(row.stylist_id)+'/home-visit-calendar/?'+new URLSearchParams({
          account_id:account,salon_id:row.salon_id,date_from:from,date_to:to
        }));
        if(result.complete!==true||result.stylist_id!==row.stylist_id||result.salon_id!==row.salon_id||
          result.date_from!==from||result.date_to!==to||!Array.isArray(result.published_dates))return;
        publishedMonths.set(requestedMonth,new Set(result.published_dates));
        if(dialog.open&&month===requestedMonth&&calendarPanel.isConnected)drawCalendar();
      }catch{
        // The publication calendar is optional for this stylist. Daily slots remain usable.
      }
    }
    function drawOptions(loading=false){
      timePanel.replaceChildren();
      el(timePanel,'h3','ساعت‌های '+dayLabel.format(selectedDay));
      const times=el(timePanel,'div',null,'mb-move-times');
      if(loading)el(timePanel,'p','در حال دریافت ساعت‌ها…');
      else if(!options.length)el(timePanel,'p','برای این تاریخ زمانی در دسترس نیست.');
      for(const option of options){
        const swap=option.kind==='swap',reserved=option.kind==='reserved';
        const time=button(times,timestamp(option.starts_at,zone,null),()=>{
          selectedOption=option;
          for(const control of times.children)control.setAttribute('aria-pressed',String(control===time));
          continueButton.disabled=false;
        },swap?'mb-move-time is-swap':reserved?'mb-move-time is-reserved':'mb-move-time');
        time.disabled=reserved;
        let description=swap?(option.same_account?'نوبت خودتان، قابل تعویض':'رزروشده و قابل تعویض'):'آزاد';
        if(reserved){
          const overlapsOwn=rows.some(appointment=>appointment.status==='confirmed'&&
            appointment.stylist_id===row.stylist_id&&
            Date.parse(appointment.starts_at)<Date.parse(option.ends_at)&&
            Date.parse(appointment.ends_at)>Date.parse(option.starts_at));
          description=overlapsOwn?'با نوبت خودتان تداخل دارد':'رزروشده و غیرقابل تعویض';
          time.title=description;
        }
        time.setAttribute('aria-label',time.textContent+'، '+description);
        time.setAttribute('aria-pressed',String(option===selectedOption));
        if(swap||reserved)icon(time,'leftright');
      }
      const legend=el(timePanel,'div',null,'mb-move-legend');
      el(legend,'span','آزاد','mb-move-free-key');
      labeled(legend,'span','رزروشده، قابل تعویض','leftright','mb-move-swap-key');
      labeled(legend,'span','غیرقابل تعویض','leftright','mb-move-reserved-key');
      continueButton.disabled=!selectedOption;
    }
    async function loadOptions(){
      const request=++revision;
      selectedOption=null;options=[];msg.textContent='';drawOptions(true);
      try{
        const localDate=dateKey(selectedDay);
        const value=await api(path+'reschedule-options/?local_date='+encodeURIComponent(localDate));
        if(request!==revision||!dialog.open)return;
        options=value.options;drawOptions();
        if(options.length){observedDates.add(localDate);drawCalendar()}
        const offeringIds=row.items.map(item=>item.offering_id).filter(Boolean);
        if(!row.salon_id||!row.membership_id||!offeringIds.length)return;
        try{
          const availability=await api(account=>'salons/'+encodeURIComponent(row.salon_id)+'/availability/?'+new URLSearchParams({
            account_id:account,membership_id:row.membership_id,local_date:localDate,offering_ids:offeringIds.join(',')
          }));
          if(request!==revision||!dialog.open||!Array.isArray(availability.reserved_slots))return;
          const shown=new Set(options.map(option=>Date.parse(option.starts_at)));
          const reserved=availability.reserved_slots.filter(option=>!shown.has(Date.parse(option.starts_at)))
            .map(option=>({...option,kind:'reserved'}));
          options=[...options,...reserved].sort((left,right)=>Date.parse(left.starts_at)-Date.parse(right.starts_at));
          if(options.length){observedDates.add(localDate);if(calendarPanel.isConnected)drawCalendar()}
          if(timePanel.isConnected)drawOptions();
        }catch{
          // Keep the validated free and swap options if the supplemental request fails.
        }
      }catch(error){
        if(request!==revision||!dialog.open)return;
        timePanel.replaceChildren();
        el(timePanel,'p',error.message);
        if(error.code!=='booking_not_reschedulable')button(timePanel,'تلاش دوباره',loadOptions,'mb-outline');
      }
    }
    async function review(){
      if(!selectedOption||reviewing)return;
      const option=selectedOption,request=revision;
      if(option.kind==='swap'){showReview(option,null);return}
      reviewing=true;continueButton.disabled=true;msg.textContent='در حال دریافت جزئیات مبلغ…';
      try{
        const quote=await api(path+'reschedule-quote/',{starts_at:option.starts_at});
        if(request===revision&&option===selectedOption&&dialog.open)showReview(option,quote);
      }catch(error){
        if(request===revision&&option===selectedOption&&dialog.open)msg.textContent=error.message;
      }finally{
        reviewing=false;
        if(continueButton.isConnected)continueButton.disabled=!selectedOption;
      }
    }
    function choose(reload=false){
      dialog.classList.remove('mb-move-review');
      heading.textContent='جابه‌جایی نوبت';msg.textContent='';
      body.replaceChildren();
      summary(body,'نوبت فعلی',row.starts_at,'is-current',true);
      const layout=el(body,'div',null,'mb-move-layout');
      calendarPanel=el(layout,'div',null,'mb-move-panel');
      timePanel=el(layout,'div',null,'mb-move-panel');
      continueButton=button(body,'ادامه',review,'mb-primary mb-move-wide');
      drawCalendar();
      if(reload){loadOptions();loadPublishedDates()}else drawOptions();
    }
    function showReview(option,quote){
      const swap=!quote,ownSwap=swap&&option.same_account===true;
      dialog.classList.add('mb-move-review');
      heading.textContent=ownSwap?'تأیید تعویض نوبت‌های شما':swap?'تأیید درخواست تعویض':quote.payment_required?'تکمیل وجه نوبت جدید':'تأیید نوبت جدید';
      msg.textContent='';body.replaceChildren();
      if(swap){
        const comparison=el(body,'div',null,'mb-move-compare');
        summary(comparison,'نوبت فعلی',row.starts_at,'is-current');
        const arrow=el(comparison,'span',null,'mb-move-arrow');icon(arrow,'leftright');
        summary(comparison,'نوبت درخواستی',option.starts_at,'is-new');
        labeled(body,'div','بدون جریمه','yes-alt','mb-move-badge');
        el(body,'p',ownSwap?'پس از تأیید، زمان شروع دو نوبت شما جابه‌جا می‌شود و خدمات و مدت هر نوبت حفظ می‌شود.':'تا زمان موافقت طرف مقابل، نوبت فعلی شما محفوظ است.','mb-move-note');
      }else{
        summary(body,null,option.starts_at,'is-new');
        const amounts=el(body,'div',null,'mb-move-amounts');
        const amount=(label,value,style)=>{const line=el(amounts,'div',null,style);el(line,'span',label);el(line,'strong',money(value));};
        amount('هزینه نوبت جدید',quote.total_price_irr);
        amount('پرداخت نوبت قبلی',quote.cancellation.paid_amount_irr);
        if(quote.cancellation.penalty_irr)amount('جریمه لغو نوبت قبلی',quote.cancellation.penalty_irr);
        if(quote.cancellation.refundable_irr)amount('بازگشت به کیف پول',quote.cancellation.refundable_irr);
        if(quote.payment_required)labeled(body,'div','درگاه بانکی در دسترس نیست','credit-card','mb-move-gateway');
        else if(quote.can_move)amount('مبلغ قابل پرداخت آنلاین',0,'mb-move-total');
        if(!quote.can_move)el(body,'p','جابه‌جایی آنلاین برای این نوبت در دسترس نیست.','mb-move-note');
      }
      const request_id=crypto.randomUUID();
      const confirm=button(body,ownSwap?'تأیید تعویض':swap?'ارسال درخواست تعویض':quote.can_move?'تأیید جابه‌جایی':'پرداخت و جابه‌جایی',async()=>{
        submitting=true;confirm.disabled=back.disabled=close.disabled=true;msg.textContent='لطفاً صبر کنید…';
        try{
          if(quote)await api(path+'reschedule/',{request_id,starts_at:option.starts_at,expected_total_price_irr:quote.total_price_irr,expected_total_duration_minutes:quote.total_duration_minutes,expected_penalty_irr:quote.cancellation.penalty_irr});
          else {
            const result=await api(path+'swap-requests/',{request_id,swap_token:option.swap_token});
            if(ownSwap&&result?.status!=='accepted')throw Error('تعویض نوبت‌ها تأیید نشد.');
          }
          dialog.close();await refresh();
          if(ownSwap)status.textContent='زمان دو نوبت شما جابه‌جا شد.';
        }catch(error){
          msg.textContent=error.message;confirm.disabled=back.disabled=close.disabled=false;
        }finally{submitting=false}
      },'mb-primary mb-move-wide');
      confirm.disabled=!swap&&!quote.can_move;
      const back=button(body,'بازگشت',()=>choose(),'mb-outline mb-move-wide');
      back.focus();
    }
    choose(true);
  }
  function visitWallTime(instant,zone){
    const format=new Intl.DateTimeFormat('en',{timeZone:zone,calendar:'gregory',numberingSystem:'latn',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'});
    const parts=Object.fromEntries(format.formatToParts(instant).map(p=>[p.type,p.value]));
    return parts.year+'-'+parts.month+'-'+parts.day+'T'+parts.hour+':'+parts.minute;
  }
  function editVisit(row){
    const params=new URLSearchParams({citano_booking:row.stylist_id,
      artist_salon:row.catalog_salon_id,onsite_edit:row.id});
    location.assign('/index.php?'+params);
  }
  function cancelVisit(row,afterCancel){
    const {dialog,body,msg}=modal('لغو درخواست خدمات در محل');
    dialog.classList.add('mb-cancel-dialog','mb-visit-cancel-dialog');
    const close=dialog.querySelector('.mb-close');
    close.textContent='×';
    close.setAttribute('aria-label','بستن');
    el(body,'p','این درخواست را لغو می‌کنید؟','mb-visit-cancel-question');
    const summary=el(body,'div',null,'mb-visit-cancel-summary');
    const person=el(summary,'div',null,'mb-cancel-person');
    artistPhoto(person,row);
    const identity=el(person,'div');
    el(identity,'strong',row.stylist.display_name||'آرایشگر');
    const services=row.items.map(item=>item.service_name).filter(Boolean).join('، ');
    if(services)el(identity,'span',services);
    const time=row.requested_starts_at;
    const zone=row.timezone||'Asia/Tehran';
    if(time)labeled(identity,'div',timestamp(time,zone)+'، ساعت '+timestamp(time,zone,null),'calendar-alt','mb-visit-cancel-date');
    const state=el(summary,'div',null,'mb-visit-cancel-state');
    el(state,'span',row.status==='open'?'در انتظار پاسخ آرایشگر':statuses[row.status]);
    el(body,'p','هنوز نوبتی رزرو نشده است. پس از لغو، این درخواست بسته می‌شود.','mb-visit-cancel-notice');
    const footer=el(body,'div',null,'mb-cancel-footer');
    const back=button(footer,'انصراف',()=>dialog.close(),'mb-outline');
    const confirm=button(footer,'تأیید لغو درخواست',()=>{
      close.disabled=back.disabled=true;
      guarded(confirm,msg,async()=>{
        try{
          await api('onsite-requests/'+row.id+'/close/',{pending_only:true});
          dialog.close();
          await refresh();
          afterCancel?.();
        }finally{close.disabled=back.disabled=false}
      });
    },'mb-danger mb-cancel-confirm');
    dialog.addEventListener('cancel',event=>{if(confirm.disabled)event.preventDefault()});
    back.focus();
  }
  function showRequests(single){
    const {dialog,body,msg}=modal('درخواست‌ها');
    dialog.classList.add('mb-requests-dialog');
    const heading=dialog.querySelector('h2');
    const close=dialog.querySelector('.mb-close');
    close.replaceChildren();detailIcon(close,'close');close.setAttribute('aria-label','بستن');
    let direction=single?.direction==='incoming'?'incoming':'outgoing';
    let state='',submitting=false;
    dialog.addEventListener('cancel',event=>{if(submitting)event.preventDefault()});
    const requestState=value=>onsiteRequestTags[value]?.[0]||(value==='pending'?'در انتظار پاسخ':statuses[value]||'ثبت‌شده');
    const snackbar=statusSnackbar(dialog);
    dialog.addEventListener('close',snackbar.clear,{once:true});
    const requestKind=row=>row.fulfillment==='onsite'?'درخواست خدمات در محل':'درخواست تعویض نوبت';
    const dateTime=(value,zone)=>timestamp(value,zone)+'، ساعت '+timestamp(value,zone,null);
    const requestTime=row=>row.requested_starts_at||row.starts_at;
    function booking(row){
      return rows.find(item=>row.fulfillment==='onsite'?(item.visitRequest?.id===row.id||item.onsite_request_id===row.id):item.id===row.booking_id)||(row.fulfillment==='onsite'?{...row,salon_id:row.catalog_salon_id}:null);
    }
    function badge(parent,row,label){
      const key=requestTagKey(row), tag=onsiteRequestTags[key], status=tag?.[2]||row.status;
      const glyph={pending:'clock',open:'clock',offered:'info-outline',accepted:'yes-alt',confirmed:'yes-alt',declined:'dismiss',rejected:'dismiss',withdrawn:'backup',expired:'clock',invalidated:'warning'}[status]||'info-outline';
      const badge=labeled(parent,tag?'button':'span',tag?.[0]||label||requestState(key),glyph,'mb-request-badge');
      badge.dataset.state=status;
      if(tag){
        badge.type='button';
        badge.onclick=()=>snackbar.show(tag[1]);
      }
    }
    function identity(parent,row,item){
      if(item?.stylist?.display_name){
        const name=el(parent,'strong');artistName(name,item);
      }
      if(item?.salon?.name)salonName(el(parent,'span'),item);
    }
    function renderList(){
      snackbar.clear();
      dialog.classList.remove('mb-requests-detail','mb-requests-onsite');
      heading.textContent='درخواست‌ها';msg.textContent='';body.replaceChildren();
      const toolbar=el(body,'div',null,'mb-requests-toolbar');
      const tabs=el(toolbar,'div',null,'mb-requests-tabs');
      tabs.setAttribute('role','group');tabs.setAttribute('aria-label','جهت درخواست');
      for(const [key,label] of [['outgoing','ارسالی'],['incoming','دریافتی']]){
        const tab=button(tabs,label,()=>{direction=key;state='';renderList();body.querySelector('[aria-pressed="true"]')?.focus()},'mb-request-tab');
        tab.setAttribute('aria-pressed',String(direction===key));
      }
      const requests=[...swaps,...visits].filter(row=>(row.direction||'outgoing')===direction)
        .sort((a,b)=>(Date.parse(b.created_at)||0)-(Date.parse(a.created_at)||0));
      const filter=el(toolbar,'select',null,'mb-requests-filter');
      filter.setAttribute('aria-label','وضعیت درخواست');
      const entries=el(body,'div',null,'mb-requests-list');
      filter.add(new Option('همهٔ وضعیت‌ها',''));
      const availableStates=[...new Set(requests.map(requestTagKey))];
      for(const status of availableStates)filter.add(new Option(requestState(status),status));
      if(!availableStates.includes(state))state='';
      filter.value=state;
      function renderRows(){
        entries.replaceChildren();
        const visible=requests.filter(row=>!state||requestTagKey(row)===state);
        if(!visible.length){el(entries,'p','درخواستی برای نمایش وجود ندارد.','mb-requests-empty');return}
        for(const row of visible){
          const item=booking(row);
          const entry=el(entries,'article',null,'mb-requests-row');
          labeled(entry,'strong',requestKind(row),'calendar-alt','mb-request-kind');
          const info=el(entry,'div',null,'mb-request-identity');
          identity(info,row,item);
          if(requestTime(row))el(info,'span','زمان درخواستی: '+dateTime(requestTime(row),row.timezone),'mb-request-meta');
          badge(el(entry,'div',null,'mb-request-status'),row);
          const sent=el(entry,'div',null,'mb-request-sent mb-request-meta');
          if(row.created_at){el(sent,'span','تاریخ ارسال');el(sent,'time',timestamp(row.created_at,row.timezone)).dateTime=row.created_at}
          const details=button(entry,'مشاهده جزئیات',()=>renderDetail(row),'mb-request-detail-link');
          icon(details,'arrow-left-alt2');
        }
      }
      filter.addEventListener('change',()=>{state=filter.value;renderRows()});
      renderRows();
    }
    function detailIcon(parent,name){
      const paths={
        person:'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 22v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2',
        calendar:'M7 2v4m10-4v4M3 9h18M6 4h12a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3Z',
        swap:'M21 6H3m5-5L3 6l5 5M3 18h18m-5-5 5 5-5 5',
        info:'M22 12a10 10 0 1 0-20 0 10 10 0 0 0 20 0ZM12 11v6m0-10v.1',
        close:'M5 5l14 14M19 5 5 19',
        home:'M2 11l10-8 10 8M5 9v12h5v-6h4v6h5V9',
        pin:'M19 9c0 5-7 12-7 12S5 14 5 9a7 7 0 1 1 14 0Zm-4 0a3 3 0 1 0-6 0 3 3 0 0 0 6 0Z',
        scissors:'M6 6l14 14M14 10l6-6M6 18l4-4M8 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm0 14a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        money:'M2 5h17v12H2zM22 8v12H5m9-9a3.5 3.5 0 1 0-7 0 3.5 3.5 0 0 0 7 0Z',
        message:'M21 4H3v17l4-4h14Z',
      };
      const frame=el(parent,'span',null,'mb-detail-icon mb-detail-icon-'+name);
      frame.setAttribute('aria-hidden','true');
      const ns='http://www.w3.org/2000/svg';
      const svg=document.createElementNS(ns,'svg');
      svg.setAttribute('viewBox','0 0 24 24');
      svg.setAttribute('fill','none');
      svg.setAttribute('stroke','currentColor');
      svg.setAttribute('stroke-width','1.7');
      svg.setAttribute('stroke-linecap','round');
      svg.setAttribute('stroke-linejoin','round');
      const path=document.createElementNS(ns,'path');
      path.setAttribute('d',paths[name]);
      svg.append(path);frame.append(svg);
    }
    function renderOnsite(row){
      const declined=requestTagKey(row)==='customer_declined'?declinedOnsiteProposal(row):null;
      const proposal=declined||onsiteProposal(row)||(row.proposals||[]).find(item=>item.accepted_at);
      const activeOffer=row.status==='offered'&&proposal?.status==='offered';
      const accepted=Boolean(proposal?.accepted_at)||['confirmed','completed'].includes(row.status);
      const waiting=!declined&&(row.status==='open'||(row.status==='offered'&&!proposal));
      const expired=cancelledAfterOfferExpiry(row,proposal);
      const current=waiting?2:activeOffer?3:0;
      const complete=accepted?3:(activeOffer||declined||expired)?2:1;
      const steps=el(body,'ol',null,'mb-visit-progress');
      steps.setAttribute('aria-label','مراحل درخواست خدمات در محل');
      for(const [i,label] of ['ایجاد درخواست','پیشنهاد آرایشگر','تأیید مشتری'].entries()){
        const position=i+1;
        const state=position<=complete?'is-done':position===current?'is-current':'';
        const step=el(steps,'li',null,state);
        if(position===current)step.setAttribute('aria-current','step');
        const marker=el(step,'span',position<=complete?'✓':number.format(position),'mb-visit-progress-marker');
        marker.setAttribute('aria-hidden','true');
        el(step,'strong',number.format(position)+'. '+label);
      }
      const grid=el(body,'div',null,'mb-onsite-detail-grid mb-visit-summary-grid');
      function panel(title,style=''){
        const card=el(grid,'section',null,'mb-onsite-detail-card '+style);
        el(card,'h3',title);
        return card;
      }
      function line(card,glyph,value){
        const item=el(card,'p',null,'mb-visit-summary-line');
        detailIcon(item,glyph);
        el(item,'span',value);
      }
      const requested=panel('درخواست شما');
      for(const service of row.items||[]){
        line(requested,'scissors',service.service_name||'خدمت');
        const models=[service.style_model_name,...(service.component_snapshot||[]).map(item=>item.style_model_name)].filter(Boolean);
        if(models.length)line(requested,'person',models.join('، '));
      }
      if(requestTime(row))line(requested,'calendar','زمان درخواستی: '+dateTime(requestTime(row),row.timezone));
      line(requested,'pin','نشانی: '+(row.location?.address||row.location?.city||'نشانی ثبت نشده است.'));
      if(row.note?.trim())line(requested,'message','پیام شما: '+row.note.trim());
      const offer=panel('پیشنهاد آرایشگر','mb-visit-proposal');
      if(waiting){
        const status=el(offer,'div',null,'mb-visit-proposal-waiting');
        badge(status,row,'در انتظار پاسخ آرایشگر');
        el(status,'p','پیشنهاد هنوز ارسال نشده است.');
      }else{
        const label=expired||proposal?.status==='expired'?'پیشنهاد منقضی‌شده':activeOffer?'در انتظار تأیید مشتری':requestState(row.status);
        badge(offer,row,label);
        if(proposal?.starts_at)line(offer,'calendar','زمان پیشنهادی: '+dateTime(proposal.starts_at,row.timezone));
        if(Number.isFinite(proposal?.total_price_irr))line(offer,'money','مبلغ کل: '+money(proposal.total_price_irr));
        if(Number.isFinite(proposal?.travel_fee_irr))line(offer,'money','ایاب‌وذهاب: '+money(proposal.travel_fee_irr));
        if(proposal?.message?.trim())line(offer,'message',proposal.message.trim());
      }
      if(expired||['open','offered'].includes(row.status)){
        const notice=el(body,'p',null,'mb-request-notice mb-onsite-request-notice');
        detailIcon(notice,'info');
        el(notice,'span',expired?expiredCancellationText:'هنوز نوبتی رزرو نشده است.');
      }
    }
    function renderDetail(row){
      snackbar.clear();
      const item=booking(row),onsite=row.fulfillment==='onsite';
      dialog.classList.add('mb-requests-detail');
      dialog.classList.toggle('mb-requests-onsite',onsite);
      heading.textContent=onsite?'جزئیات درخواست خدمات در محل':'جزئیات درخواست تعویض';
      msg.textContent='';body.replaceChildren();
      if(!onsite){
        const meta=el(body,'div',null,'mb-request-detail-meta');
        const person=el(meta,'div',null,'mb-request-person');
        detailIcon(person,'person');
        identity(el(person,'div',null,'mb-request-identity'),row,item);
        const sent=el(meta,'div',null,'mb-request-detail-state');
        badge(sent,row);
        if(row.created_at)el(sent,'p','ارسال‌شده در '+timestamp(row.created_at,row.timezone),'mb-request-meta');
      }
      const services=(onsite?row.items:item?.items)?.map(service=>service.service_name).filter(Boolean).join('، ');
      function timeCard(parent,title,value,style){
        const card=el(parent,'div',null,'mb-request-time '+style);
        const titleLine=el(card,'strong',null,'mb-detail-card-title');
        detailIcon(titleLine,'calendar');
        el(titleLine,'span',title);
        if(value){
          const day=new Intl.DateTimeFormat('fa-IR',{month:'long',day:'numeric',timeZone:row.timezone||'Asia/Tehran'}).format(new Date(value));
          el(card,'b',day+'، ساعت '+timestamp(value,row.timezone,null));
        }
        if(services)el(card,'p',services,'mb-request-meta');
        return card;
      }
      if(onsite){
        renderOnsite(row);
      }else{
        const compare=el(body,'div',null,'mb-request-compare');
        timeCard(compare,row.status==='accepted'?'نوبت قبلی':'نوبت فعلی',row.starts_at,'is-current');
        detailIcon(el(compare,'span',null,'mb-request-arrow'),'swap');
        timeCard(compare,'نوبت درخواستی',row.requested_starts_at,'is-new');
        if(row.status==='pending'){
          const notice=el(body,'p',null,'mb-request-notice');
          detailIcon(notice,'info');
          el(notice,'span','تا زمان موافقت طرف مقابل، نوبت فعلی شما محفوظ است.');
        }
      }
      const footer=el(body,'div',null,'mb-request-footer');
      button(footer,'بازگشت به درخواست‌ها',()=>{renderList();body.querySelector('[aria-pressed="true"]')?.focus()},'mb-primary mb-request-back');
      async function respond(path,payload){
        if(submitting)return;
        const controls=[close,...footer.querySelectorAll('button')];
        submitting=true;controls.forEach(control=>control.disabled=true);
        msg.textContent='لطفاً صبر کنید…';
        try{
          await api(path,payload);
          await refresh();
          if(dialog.open)renderList();
        }catch(error){msg.textContent=error.message;controls.forEach(control=>control.disabled=control.dataset.confirming==='true')}
        finally{submitting=false;close.disabled=false}
      }
      if(onsite){
        if(['open','offered'].includes(row.status)){
          button(footer,'لغو درخواست',()=>cancelVisit(row,()=>{
            if(dialog.open)renderList();
          }),'mb-danger');
        }
        for(const proposal of row.proposals||[]){
          if(proposal.status!=='offered')continue;
          const path='onsite-requests/'+row.id+'/proposals/'+proposal.id+'/respond/';
          if(!proposal.payment_required)button(footer,'پذیرش پیشنهاد',()=>respond(path,{accept:true}),'mb-primary');
          button(footer,'رد پیشنهاد',()=>respond(path,{accept:false}),'mb-danger');
        }
      }else if(row.status==='pending'){
        const actions=row.direction==='incoming'?[['پذیرش درخواست','accept'],['رد درخواست','decline']]:[['پس گرفتن درخواست','withdraw']];
        for(const [label,action] of actions)button(footer,label,()=>respond('swap-requests/'+row.id+'/respond/',{action}),action==='accept'?'mb-primary':'mb-danger');
      }
      heading.tabIndex=-1;
      heading.focus({preventScroll:true});
    }
    if(single)renderDetail(single);else renderList();
  }
  function show(){
    if(active)return;
    active=true;
    accountShell.parentElement.querySelector('.mb-session-status')?.remove();
    accountShell.hidden=true;
    accountShell.removeAttribute('id');
    section.id='main';
    section.setAttribute('role','main');
    document.body.classList.add('citano-my-bookings-active');
    section.hidden=false;
    const sharedHeader=document.querySelector('header.cv2-header');
    if(sharedHeader){
      function alignWidth(){
        const width=sharedHeader.getBoundingClientRect().width;
        if(width>0)section.style.setProperty('--mb-header-width',width+'px');
      }
      alignWidth();
      new ResizeObserver(alignWidth).observe(sharedHeader,{box:'border-box'});
    }
    refresh();
  }
  function observeLogin(){
    if(!profile.hidden)show();
  }
  new MutationObserver(observeLogin).observe(profile,{attributes:true,attributeFilter:['hidden']});
  window.addEventListener('citano-session-changed',()=>{list.replaceChildren();section.hidden=true;location.reload()});
  const sessionStatus=document.createElement('div');
  sessionStatus.className='mb-session-status';
  sessionStatus.setAttribute('role','status');
  accountShell.before(sessionStatus);
  async function checkSession(){
    sessionStatus.textContent='در حال بررسی حساب…';
    try{
      const {me}=await window.CitanoWebSession.call('state');
      if(me?.personal_account_id)show();
      else if(!active)accountShell.classList.add('mb-needs-login');
      sessionStatus.remove();
    }catch{
      if(active){sessionStatus.remove();return}
      sessionStatus.textContent='ارتباط با حساب سیتانو برقرار نشد. ';
      button(sessionStatus,'تلاش دوباره',checkSession,'mb-outline');
    }
  }
  observeLogin();
  if(active)sessionStatus.remove();else checkSession();
})();
