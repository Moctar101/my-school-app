/* يُحمَّل في <head> قبل الرسم لتفادي وميض الوضع الليلي */
(function () {
  var t = null;
  try { t = localStorage.getItem('theme'); } catch (e) { /* التخزين غير متاح */ }
  if (t !== 'dark' && t !== 'light') {
    t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  document.documentElement.setAttribute('data-theme', t);
  document.documentElement.setAttribute('data-bs-theme', t);
})();
