// Runs in <head> before the page paints, so the saved theme never flashes.
(function () {
  try {
    var t = localStorage.getItem('uniflow-theme');
    if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
  } catch (e) { /* storage blocked: fall back to the system theme */ }
})();
