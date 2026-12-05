(function () {
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-action]');
    if (!el) return;
    if (el.dataset.action === 'print') { e.preventDefault(); window.print(); }
    if (el.dataset.action === 'back' && el.getAttribute('href') === '#') { e.preventDefault(); history.back(); }
  });
  if (document.body.dataset.autoprint === '1') {
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
  }
})();
