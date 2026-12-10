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
