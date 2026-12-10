// Il Torrente – unico script del sito (nessuna libreria esterna).
// Carica il player YouTube solo quando il lettore lo chiede (privacy: nessuna
// connessione a Google prima del clic) usando il dominio youtube-nocookie.com.
document.addEventListener('click', function (event) {
  var button = event.target.closest('.video__play');
  if (!button) return;
  var frame = button.closest('[data-yt]');
  var id = frame && frame.getAttribute('data-yt');
  if (!id || !/^[A-Za-z0-9_-]{11}$/.test(id)) return;
  var iframe = document.createElement('iframe');
  iframe.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0';
  iframe.title = frame.getAttribute('data-title') || 'Video';
  iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
  iframe.referrerPolicy = 'strict-origin-when-cross-origin';
  iframe.setAttribute('allowfullscreen', '');
  frame.replaceChildren(iframe);
});

// Chiude il menu lingue cliccando fuori.
document.addEventListener('click', function (event) {
  document.querySelectorAll('details.langs[open]').forEach(function (d) {
    if (!d.contains(event.target)) d.removeAttribute('open');
  });
});

// Traduzione dal vivo: i testi ancora in italiano (marcati con data-live-translate dal server)
// vengono tradotti dal traduttore integrato nel browser (Translator API di Chrome/Edge).
// Gira tutto sul dispositivo del lettore: nessun servizio esterno, nessuna chiave, nessun
// cambiamento alla Content-Security-Policy.
(function () {
  var banner = document.querySelector('[data-live-banner]');
  var targets = Array.prototype.slice.call(document.querySelectorAll('[data-live-translate]'));
  if (!banner || targets.length === 0) return;

  var target = (document.documentElement.lang || '').toLowerCase();
  var text = banner.querySelector('[data-live-text]');
  var button = banner.querySelector('button');
  var SKIP = { SCRIPT: 1, STYLE: 1, CODE: 1, PRE: 1, TEXTAREA: 1 };

  function show(message, withButton) {
    text.textContent = message;
    button.hidden = !withButton;
    banner.hidden = false;
  }

  if (!target || target === 'it' || !('Translator' in self)) {
    show(banner.dataset.unsupported, false);
    return;
  }

  function textNodes(root) {
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (node) {
        if (!node.nodeValue.trim() || SKIP[node.parentNode.nodeName]) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    return nodes;
  }

  function translateNode(translator, node) {
    var raw = node.nodeValue;
    var lead = raw.match(/^\s*/)[0];
    var tail = raw.match(/\s*$/)[0];
    return translator.translate(raw.trim()).then(function (out) {
      node.nodeValue = lead + out + tail;
    }).catch(function () {});
  }

  var running = false;
  function run() {
    if (running) return;
    running = true;
    show(banner.dataset.working, false);
    // create() va chiamato subito nel gesto dell'utente: se il modello va scaricato serve il clic.
    Translator.create({
      sourceLanguage: 'it',
      targetLanguage: target,
      monitor: function (m) {
        m.addEventListener('downloadprogress', function (e) {
          show(banner.dataset.working + ' ' + Math.round((e.loaded || 0) * 100) + '%', false);
        });
      }
    }).then(function (translator) {
      var queue = [];
      targets.forEach(function (el) { queue = queue.concat(textNodes(el)); });
      var i = 0;
      function worker() {
        if (i >= queue.length) return Promise.resolve();
        var node = queue[i++];
        return translateNode(translator, node).then(worker);
      }
      return Promise.all([worker(), worker(), worker(), worker()]).then(function () {
        targets.forEach(function (el) {
          el.setAttribute('lang', target);
          el.removeAttribute('data-live-translate');
        });
        document.querySelectorAll('[data-live-note]').forEach(function (n) { n.hidden = true; });
        show(banner.dataset.done, false);
        try { translator.destroy(); } catch (e) {}
      });
    }).catch(function () {
      running = false;
      show(banner.dataset.unsupported, false);
    });
  }

  button.addEventListener('click', run);
  show(banner.dataset.ask, true);

  // Se il modello per questa lingua è già sul dispositivo si traduce subito, senza clic.
  Translator.availability({ sourceLanguage: 'it', targetLanguage: target }).then(function (state) {
    if (state === 'available') run();
    else if (state === 'unavailable') show(banner.dataset.unsupported, false);
    else show(banner.dataset.ask, true);
  }).catch(function () { show(banner.dataset.unsupported, false); });
})();
