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
  function finish(result) {
    if (finished) return;
    finished = true;
    const message = JSON.stringify({nonce: config.nonce, ...result});
    if (isEmbedded) {
      window.parent.postMessage(message, config.parentOrigin);
    } else {
      window.CitanoCaptcha.postMessage(message);
    }
  }

  function fail() {
    finish({error: true});
  }

  const script = document.createElement('script');
  script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
  script.onerror = fail;
  script.onload = () => {
    try {
      window.turnstile.ready(() => {
        try {
          window.turnstile.render('#captcha', {
            sitekey: config.siteKey,
            action: config.action,
            cData: config.cdata,
            language: 'fa',
            size: 'compact',
            retry: 'never',
            'refresh-expired': 'never',
            'response-field': false,
            callback: token => finish({token}),
            'error-callback': fail,
            'expired-callback': fail,
            'timeout-callback': fail,
            'unsupported-callback': fail,
          });
        } catch {
          fail();
        }
      });
    } catch {
      fail();
    }
  };
  document.head.append(script);
})();
