/* No cookies, storage, IDs, URLs, referrers, browser fingerprints or third-party collector. */
(()=>{'use strict';
 const c=window.ctseoRum;
 if(!c||!window.webVitals||navigator.doNotTrack==='1'||navigator.globalPrivacyControl===true||navigator.webdriver||location.search.includes('ctseo_audit='))return;
 const device=matchMedia('(max-width: 767px)').matches?'mobile':'desktop';
 const sent=new Set();let pending={},timer;
 const flush=()=>{clearTimeout(timer);if(!Object.keys(pending).length)return;const metrics=pending;pending={};
  // Fetch with omitted credentials and referrer prevents transmitting account cookies or the profile URL.
  fetch(c.endpoint,{method:'POST',credentials:'omit',referrerPolicy:'no-referrer',keepalive:true,headers:{'Content-Type':'text/plain;charset=UTF-8'},body:JSON.stringify({page:c.page,device,metrics})}).catch(()=>{});
 };
 const record=m=>{if(sent.has(m.name)||!Number.isFinite(m.value))return;sent.add(m.name);pending[m.name]=m.name==='CLS'?Math.round(m.value*1000)/1000:Math.round(m.value);timer=setTimeout(flush,0);};
 // Default callbacks finalize on first hidden state; each metric is counted once per navigation.
 webVitals.onLCP(record);webVitals.onCLS(record);webVitals.onINP(record);
 addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')queueMicrotask(flush);});
 addEventListener('pagehide',flush);
})();
