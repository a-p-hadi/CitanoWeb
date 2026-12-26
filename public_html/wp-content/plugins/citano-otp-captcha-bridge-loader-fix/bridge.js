(() => {
  let config;
  try {
    config = JSON.parse(decodeURIComponent(location.hash.slice(1)));
  } catch {
    return;
  }
  if (!config || typeof config.nonce !== 'string') return;

  const isEmbedded = window.parent !== window;
  if (isEmbedded && !['https://app.citano.ir', 'https://barber.citano.ir'].includes(config.parentOrigin)) return;
  if (!isEmbedded && !window.CitanoCaptcha) return;

  let finished = false;
  function send(result) {
    const message = JSON.stringify({nonce: config.nonce, ...result});
    if (isEmbedded) {
      window.parent.postMessage(message, config.parentOrigin);
    } else {
      window.CitanoCaptcha.postMessage(message);
    }
  }

  function finish(result) {
    if (finished) return;
    finished = true;
    send(result);
  }

  function fail() {
    finish({error: true});
  }

  const script = document.createElement('script');
  // Dynamically loaded scripts must use Turnstile's onload callback.
  window.citanoOtpTurnstileLoaded = () => {
    delete window.citanoOtpTurnstileLoaded;
    try {
      const container = document.getElementById('captcha');
      document.body.style.margin = '0';
      const horizontal = container.clientWidth >= 300;
      if (!horizontal) {
        container.style.display = 'grid';
        container.style.justifyItems = 'center';
      }
      window.turnstile.render('#captcha', {
        sitekey: config.siteKey,
        action: config.action,
        cData: config.cdata,
        language: 'fa',
        size: horizontal ? 'flexible' : 'compact',
        retry: 'never',
        'refresh-expired': 'never',
        'response-field': false,
        callback: token => finish({token}),
        'error-callback': fail,
        'expired-callback': fail,
        'timeout-callback': fail,
        'unsupported-callback': fail,
      });
      if (!finished) send({layout: horizontal ? 'horizontal' : 'compact'});
    } catch {
      fail();
    }
  };
  script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=citanoOtpTurnstileLoaded';
  script.onerror = () => {
    delete window.citanoOtpTurnstileLoaded;
    fail();
  };
  document.head.append(script);
})();
