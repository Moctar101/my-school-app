/* تسيير المدرسة — سلوك الواجهة
   لا يوجد أي JavaScript مضمّن في الصفحات (متوافق مع سياسة CSP الصارمة)
   وكل إدراج للنصوص يتم عبر textContent (لا innerHTML) لمنع XSS. */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var base = document.body.dataset.base || '';
  var csrf = document.body.dataset.csrf || '';
  var fmt = function (n) { return Math.round(n).toLocaleString('en-US'); };
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined && text !== null) e.textContent = text;
    return e;
  }
  function getJSON(url) {
    return fetch(base + url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
  }

  // ---------------- القائمة الجانبية والوضع الليلي ----------------
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-action]');
    if (!t) return;
    var a = t.dataset.action;
    if (a === 'open-sidebar') { document.body.classList.add('sidebar-open'); var f = $('#sidebar .nav-item'); if (f) f.focus(); }
    if (a === 'close-sidebar') document.body.classList.remove('sidebar-open');
    if (a === 'toggle-theme') {
      var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      document.documentElement.setAttribute('data-bs-theme', next);
      try { localStorage.setItem('theme', next); } catch (err) { /* تجاهل */ }
    }
    if (a === 'toggle-password') {
      var inp = document.getElementById(t.dataset.target);
      if (inp) { inp.type = inp.type === 'password' ? 'text' : 'password'; t.querySelector('i').className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash'; }
    }
    if (a === 'gen-password') {
      var target = document.getElementById(t.dataset.target);
      if (target) {
        var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ', digits = '23456789', out = '';
        var rnd = new Uint32Array(12); crypto.getRandomValues(rnd);
        for (var i = 0; i < 12; i++) out += (i % 4 === 3 ? digits[rnd[i] % digits.length] : chars[rnd[i] % chars.length]);
        target.value = out; target.type = 'text';
      }
    }
    if (a === 'print') { e.preventDefault(); window.print(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.body.classList.remove('sidebar-open'); });

  // ---------------- إرسال تلقائي للفلاتر ----------------
  $$('[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { if (s.form) { var p = s.form.querySelector('[name="page"]'); if (p) p.remove(); s.form.submit(); } });
  });

  // ---------------- نافذة التأكيد ----------------
  var confirmModalEl = $('#confirmModal');
  var pendingForm = null;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches('form[data-confirm]') || f.dataset.confirmed === '1') return;
    e.preventDefault();
    if (!confirmModalEl || !window.bootstrap) { if (window.confirm(f.dataset.confirm)) { f.dataset.confirmed = '1'; f.submit(); } return; }
    pendingForm = f;
    $('#confirmText').textContent = f.dataset.confirm;
    bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
  });
  if (confirmModalEl) {
    $('#confirmOk').addEventListener('click', function () {
      if (pendingForm) { pendingForm.dataset.confirmed = '1'; this.disabled = true; pendingForm.submit(); }
    });
    confirmModalEl.addEventListener('hidden.bs.modal', function () { pendingForm = null; $('#confirmOk').disabled = false; });
  }
  // منع الإرسال المزدوج
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented || f.method.toLowerCase() !== 'post') return;
    setTimeout(function () { $$('button[type="submit"], button:not([type])', f).forEach(function (b) { b.disabled = true; }); }, 0);
  });

  // ---------------- نوافذ الإضافة/التعديل (تعبئة من data-fill) ----------------
  $$('form[data-modal-form]').forEach(function (form) {
    var modal = form.closest('.modal');
    modal.addEventListener('show.bs.modal', function (ev) {
      var trigger = ev.relatedTarget;
      var data = {};
      try { data = JSON.parse(trigger && trigger.getAttribute('data-fill') || '{}'); } catch (err) { data = {}; }
      form.reset();
      $$('button', form).forEach(function (b) { b.disabled = false; });
      if (data._action) form.setAttribute('action', data._action);
      var title = form.querySelector('[data-title]');
      if (title && data._title) title.textContent = data._title;
      var isNew = !!data._new;
      $$('[data-only-new]', form).forEach(function (x) { x.hidden = !isNew; });
      $$('[data-only-edit]', form).forEach(function (x) { x.hidden = isNew; });
      var pw = form.querySelector('input[name="password"]');
      if (pw) { pw.required = isNew; pw.type = 'password'; }
      Object.keys(data).forEach(function (k) {
        if (k.charAt(0) === '_') return;
        var input = form.elements[k];
        if (!input) return;
        if (input.type === 'checkbox') input.checked = !!Number(data[k]);
        else input.value = data[k] === null ? '' : data[k];
      });
      form.dispatchEvent(new Event('filled'));
    });
    modal.addEventListener('shown.bs.modal', function () {
      var first = form.querySelector('.modal-body input:not([type=hidden]), .modal-body select');
      if (first) first.focus();
    });
  });

  // الشعبة: تظهر فقط للمستويات التي لها شعب، وتُعرض شعب ذلك المستوى وحدها
  $$('[data-class-form]').forEach(function (box) {
    var lvl = box.querySelector('[name="level_code"]'), field = box.querySelector('[data-series-field]');
    if (!lvl || !field) return;
    var ser = field.querySelector('select');
    var sync = function () {
      var opt = lvl.options[lvl.selectedIndex];
      var allowed = opt && opt.dataset.series ? opt.dataset.series.split(',') : [];
      field.hidden = allowed.length === 0;
      ser.disabled = allowed.length === 0;
      Array.prototype.forEach.call(ser.options, function (o) { o.hidden = o.disabled = allowed.indexOf(o.value) === -1; });
      if (allowed.length && allowed.indexOf(ser.value) === -1) ser.value = allowed[0];
    };
    lvl.addEventListener('change', sync);
    var f = box.closest('form'); if (f) f.addEventListener('filled', sync);
    sync();
  });

  // حقول المدرس فقط
  $$('form[data-employee-form]').forEach(function (form) {
    var sync = function () { var t = form.elements.role.value === 'teacher'; $$('[data-teacher-only]', form).forEach(function (x) { x.hidden = !t; }); };
    form.elements.role.addEventListener('change', sync);
    form.addEventListener('filled', sync);
  });

  // تعبئة راتب الموظف تلقائياً
  $$('form[data-salary-form]').forEach(function (form) {
    var emps = {};
    try { emps = JSON.parse(form.dataset.employees || '{}'); } catch (err) { /* */ }
    form.elements.employee_id.addEventListener('change', function () {
      var e = emps[this.value];
      if (e) { form.elements.salary_type.value = e.type; if (!form.elements.amount.value) form.elements.amount.value = e.amount || ''; }
    });
  });

  // ---------------- عناصر عرض ----------------
  $$('.meter[data-value]').forEach(function (m) {
    var v = Math.max(0, Math.min(100, Number(m.dataset.value) || 0));
    requestAnimationFrame(function () { m.firstElementChild.style.width = v + '%'; });
  });

  $$('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var box = document.getElementById(inp.dataset.preview);
      if (!box || !inp.files || !inp.files[0]) return;
      var img = new Image();
      img.alt = '';
      img.src = URL.createObjectURL(inp.files[0]);
      box.textContent = '';
      box.appendChild(img);
    });
  });

  $$('input[data-digits]').forEach(function (inp) {
    inp.addEventListener('input', function () { var v = inp.value.replace(/[^\d]/g, ''); if (v !== inp.value) inp.value = v; });
  });

  $$('[data-table-filter]').forEach(function (inp) {
    var table = $(inp.dataset.tableFilter);
    if (!table) return;
    inp.addEventListener('input', function () {
      var q = inp.value.trim().toLowerCase();
      $$('tbody tr', table).forEach(function (tr) { tr.hidden = q !== '' && (tr.dataset.filterText || '').toLowerCase().indexOf(q) === -1; });
    });
  });

  // ---------------- المخطط (SVG بدون مكتبات خارجية) ----------------
  $$('.chart[data-chart]').forEach(function (box) {
    var d;
    try { d = JSON.parse(box.dataset.chart); } catch (err) { return; }
    if (!d.labels || !d.labels.length) return;
    var ns = 'http://www.w3.org/2000/svg';
    var W = 640, H = 240, padL = 8, padR = 52, padT = 10, padB = 28;
    var max = 0;
    d.series.forEach(function (s) { s.values.forEach(function (v) { if (v > max) max = v; }); });
    if (max <= 0) max = 1;
    var step = Math.pow(10, Math.floor(Math.log10(max)));
    var top = Math.ceil(max / step) * step;
    if (top < 4 && Number.isInteger(max)) top = 4;
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
    svg.setAttribute('direction', 'ltr');
    var mk = function (t, a) { var n = document.createElementNS(ns, t); Object.keys(a).forEach(function (k) { n.setAttribute(k, a[k]); }); return n; };
    var grid = mk('g', { class: 'grid' }), axis = mk('g', { class: 'axis' });
    for (var i = 0; i <= 4; i++) {
      var y = padT + (H - padT - padB) * (1 - i / 4);
      grid.appendChild(mk('line', { x1: padL, x2: W - padR, y1: y, y2: y }));
      var tx = mk('text', { x: W - padR + 6, y: y + 4, 'text-anchor': 'start' }); tx.textContent = fmt(top * i / 4); axis.appendChild(tx);
    }
    svg.appendChild(grid);
    var n = d.labels.length, groupW = (W - padL - padR) / n, barW = Math.min(18, groupW / (d.series.length + 1.2));
    var tip = el('div', 'chart-tip'); tip.hidden = true;
    box.style.position = 'relative';
    d.labels.forEach(function (lab, idx) {
      // اتجاه RTL: الشهر الأول على اليمين
      var gx = W - padR - groupW * (idx + 1);
      d.series.forEach(function (s, si) {
        var v = s.values[idx] || 0, h = (H - padT - padB) * v / top;
        var x = gx + (groupW - barW * d.series.length) / 2 + si * barW;
        var r = mk('rect', { x: x, y: H - padB - h, width: barW - 2, height: Math.max(h, 0.5), rx: 3, class: 's' + si, tabindex: 0 });
        var label = lab + ' — ' + s.name + ': ' + fmt(v);
        var t = document.createElementNS(ns, 'title'); t.textContent = label; r.appendChild(t);
        r.addEventListener('mouseenter', function () { tip.textContent = label; tip.hidden = false; var b = r.getBoundingClientRect(), pb = box.getBoundingClientRect(); tip.style.left = (b.left - pb.left) + 'px'; tip.style.top = (b.top - pb.top) + 'px'; });
        r.addEventListener('mouseleave', function () { tip.hidden = true; });
        svg.appendChild(r);
      });
      var lt = mk('text', { x: gx + groupW / 2, y: H - 8, 'text-anchor': 'middle' }); lt.textContent = lab; axis.appendChild(lt);
    });
    svg.appendChild(axis);
    box.appendChild(svg);
    box.appendChild(tip);
    var legend = el('div', 'chart-legend');
    d.series.forEach(function (s, si) { legend.appendChild(el('span', 'l' + si, s.name)); });
    box.appendChild(legend);
  });

  // ---------------- تسجيل الغياب (تلاميذ وموظفون) ----------------
  $$('form[data-roll]').forEach(function (form) {
    var sync = function () {
      var counts = { absent: 0, excused: 0, late: 0 };
      $$('.roll-list li', form).forEach(function (li) {
        var c = li.querySelector('input[type=radio]:checked');
        var v = c ? c.value : 'present';
        li.classList.remove('is-absent', 'is-excused', 'is-late');
        if (v !== 'present') { li.classList.add('is-' + v); counts[v]++; }
      });
      Object.keys(counts).forEach(function (k) { var b = form.querySelector('[data-count="' + k + '"]'); if (b) b.textContent = counts[k]; });
    };
    form.addEventListener('change', sync);
    var all = form.querySelector('[data-action="all-present"]');
    if (all) all.addEventListener('click', function () {
      $$('.roll-list input[type=radio][value="present"]', form).forEach(function (r) { r.checked = true; });
      sync();
    });
    sync();
  });

  // ---------------- إدخال الدرجات ----------------
  $$('form[data-grades]').forEach(function (form) {
    var inputs = $$('.grade-input', form);
    if (!inputs.length) return;
    var counter = form.querySelector('[data-filled-count]');
    var check = function (inp) {
      var v = inp.value.replace(',', '.').trim();
      var bad = v !== '' && (isNaN(v) || Number(v) < 0 || Number(v) > Number(inp.dataset.max));
      inp.classList.toggle('is-invalid', bad);
      return !bad;
    };
    var count = function () { if (counter) counter.textContent = inputs.filter(function (i) { return i.value.trim() !== ''; }).length; };
    inputs.forEach(function (inp, idx) {
      inp.addEventListener('input', function () { check(inp); count(); });
      inp.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === 'ArrowDown') { e.preventDefault(); if (inputs[idx + 1]) { inputs[idx + 1].focus(); inputs[idx + 1].select(); } }
        if (e.key === 'ArrowUp' && inputs[idx - 1]) { e.preventDefault(); inputs[idx - 1].focus(); inputs[idx - 1].select(); }
      });
    });
    form.addEventListener('submit', function (e) {
      var ok = inputs.every(check);
      if (!ok) { e.preventDefault(); e.stopImmediatePropagation(); var first = form.querySelector('.is-invalid'); if (first) first.focus(); }
    }, true);
  });

  // ---------------- نموذج الدفع ----------------
  $$('form[data-pay-form]').forEach(function (form) {
    var idInput = form.querySelector('[data-student-id]');
    var picked = form.querySelector('[data-student-picked]');
    var searchBox = form.querySelector('[data-student-search]');
    var q = form.querySelector('[data-search-input]');
    var cls = form.querySelector('[data-search-class]');
    var list = form.querySelector('[data-search-results]');
    var fee = form.querySelector('[data-fee]');
    var total = form.querySelector('[data-total]');
    var detail = form.querySelector('[data-total-detail]');
    var timer = null, items = [], active = -1;

    var typeSel = form.querySelector('[data-fee-type]');
    var amount = form.querySelector('[data-amount]');
    var dueLabel = form.querySelector('[data-due-label]');
    var isMonthly = function () { return !typeSel || typeSel.value === 'monthly'; };

    function recalc() {
      if (!isMonthly()) {
        total.textContent = fmt(Number(amount.value) || 0);
        detail.textContent = '';
        return;
      }
      var n = $$('[data-months] input:checked', form).length;
      var f = Number(fee.value) || 0;
      total.textContent = fmt(n * f);
      detail.textContent = n ? '(' + n + ' × ' + fmt(f) + ')' : '';
    }
    function syncType() {
      var m = isMonthly();
      $$('[data-monthly-only]', form).forEach(function (x) { x.hidden = !m; });
      $$('[data-other-only]', form).forEach(function (x) { x.hidden = m; });
      recalc();
    }
    if (typeSel) typeSel.addEventListener('change', syncType);
    if (amount) amount.addEventListener('input', recalc);
    form.addEventListener('change', function (e) {
      // شهر جزئي: اقتراح المبلغ المتبقي عند اختياره وحده
      var t = e.target;
      if (t.matches && t.matches('[data-months] input') && t.checked && t.dataset.remaining) {
        var checked = $$('[data-months] input:checked', form);
        if (checked.length === 1) fee.value = Math.round(Number(t.dataset.remaining));
      }
      recalc();
    });
    fee.addEventListener('input', recalc);
    syncType();

    // months: period => {status, remaining}
    function setState(months, due) {
      $$('[data-months] input', form).forEach(function (cb) {
        var st = (months && months[cb.value]) || { status: 'unpaid', remaining: null };
        var closed = st.status === 'paid' || st.status === 'exempt';
        cb.disabled = closed;
        if (closed) cb.checked = false;
        if (st.status === 'partial' && st.remaining !== null) cb.dataset.remaining = st.remaining; else delete cb.dataset.remaining;
        var lab = form.querySelector('label[for="' + cb.id + '"]');
        lab.classList.toggle('is-paid', closed);
        lab.classList.toggle('is-partial', st.status === 'partial');
        lab.querySelector('small').textContent = st.status === 'paid' ? 'مدفوع' : st.status === 'exempt' ? 'معفى'
          : st.status === 'partial' ? 'باقي ' + (st.remaining !== null ? fmt(st.remaining) : '') : (cb.dataset.year || '');
      });
      if (due !== undefined) {
        fee.dataset.due = due === null ? '' : due;
        fee.value = due ? Math.round(due) : '';
        if (dueLabel) dueLabel.textContent = due === null ? 'الرسوم غير محددة' : (due > 0 ? 'الرسوم: ' + fmt(due) + ' أوقية' : 'معفى من الرسوم');
      }
      recalc();
    }
    function choose(s) {
      idInput.value = s.id;
      picked.querySelector('[data-student-name]').textContent = s.name;
      picked.querySelector('[data-student-class]').textContent = s['class'] + (s.number ? ' · رقم ' + s.number : '');
      var parts = String(s.name).trim().split(/\s+/);
      picked.querySelector('.avatar').textContent = (parts[0] || '').charAt(0) + (parts[1] || '').charAt(0);
      picked.classList.remove('d-none');
      searchBox.classList.add('d-none');
      list.hidden = true;
      getJSON('/api/students/' + encodeURIComponent(s.id) + '/paid').then(function (r) { if (r.ok) setState(r.months || {}, r.due); }).catch(function () {});
    }
    function render() {
      list.textContent = '';
      items.forEach(function (s, i) {
        var li = el('li');
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', i === active ? 'true' : 'false');
        li.appendChild(el('strong', null, s.name));
        li.appendChild(el('small', null, s['class'] + ' · ' + s.number));
        li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(s); });
        list.appendChild(li);
      });
      if (!items.length && q.value.trim()) { var li = el('li', null, 'لا نتائج'); li.setAttribute('aria-disabled', 'true'); list.appendChild(li); }
      list.hidden = !q.value.trim() && !cls.value;
    }
    function search() {
      clearTimeout(timer);
      timer = setTimeout(function () {
        var params = new URLSearchParams({ q: q.value.trim(), class_id: cls.value });
        getJSON('/api/students?' + params.toString()).then(function (r) { items = r.items || []; active = -1; render(); }).catch(function () {});
      }, 220);
    }
    if (q) {
      q.addEventListener('input', search);
      cls.addEventListener('change', search);
      q.addEventListener('focus', function () { if (items.length) list.hidden = false; });
      q.addEventListener('blur', function () { setTimeout(function () { list.hidden = true; }, 150); });
      q.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(items.length - 1, active + 1); render(); }
        if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); render(); }
        if (e.key === 'Enter') { e.preventDefault(); if (items[active] || items.length === 1) choose(items[active] || items[0]); }
      });
    }
    var change = form.querySelector('[data-action="change-student"]');
    if (change) change.addEventListener('click', function () {
      idInput.value = ''; picked.classList.add('d-none'); searchBox.classList.remove('d-none'); setState({}); q.value = ''; q.focus();
    });
    form.addEventListener('submit', function (e) {
      var msg = null;
      if (!idInput.value || idInput.value === '0') msg = 'اختر التلميذ أولاً.';
      else if (!isMonthly()) { if (!(Number(amount.value) > 0)) msg = 'أدخل المبلغ المدفوع.'; }
      else if (!$$('[data-months] input:checked', form).length) msg = 'اختر شهراً واحداً على الأقل.';
      else if (!(Number(fee.value) > 0)) msg = 'أدخل مبلغ الرسوم الشهرية.';
      else {
        var over = $$('[data-months] input:checked', form).filter(function (cb) { return cb.dataset.remaining && Number(fee.value) > Number(cb.dataset.remaining) + 0.001; });
        if (over.length) msg = 'المبلغ يتجاوز المتبقي من شهر جزئي (' + fmt(Number(over[0].dataset.remaining)) + ' أوقية).';
      }
      if (msg) {
        e.preventDefault(); e.stopImmediatePropagation();
        var a = form.querySelector('.alert'); if (!a) { a = el('div', 'alert alert-danger'); a.setAttribute('role', 'alert'); form.prepend(a); }
        a.textContent = msg; a.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }, true);
  });
})();
