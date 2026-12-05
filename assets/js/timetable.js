/* جدول الحصص — المحرر اليدوي والتوزيع الآلي (يجري كله في المتصفح؛ الخادم يتحقق ويحفظ فقط).
   البيانات من <script type="application/json" id="tt-data"> (Timetable::payload)، والنصوص من #i18n (مفاتيح js.tt.*).
   كل إدراج للنصوص عبر textContent. */
(function () {
  'use strict';
  var dataNode = document.getElementById('tt-data');
  if (!dataNode) return;
  var D = JSON.parse(dataNode.textContent);
  var T = (function () { var n = document.getElementById('i18n'); try { return n ? JSON.parse(n.textContent) : {}; } catch (e) { return {}; } })();
  function t(k, vars) {
    var s = T[k] !== undefined ? T[k] : k;
    if (vars) Object.keys(vars).forEach(function (v) { s = s.split('{' + v + '}').join(String(vars[v])); });
    return s;
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined && text !== null) e.textContent = text; return e; }
  var csrf = document.body.dataset.csrf || '';

  // ---------- نموذج مشترك ----------
  var SLOTS = [];
  D.days.forEach(function (d) { D.periods.forEach(function (p) { SLOTS.push({ key: d.day + '-' + p.num, day: d.day, num: p.num }); }); });
  var dayIndex = {}; D.days.forEach(function (d, i) { dayIndex[d.day] = i; });
  var className = {}; D.classes.forEach(function (c) { className[c.id] = c.name; });
  var lessonsBy = {};   // class_id → subject_id → lesson
  D.lessons.forEach(function (l) { (lessonsBy[l.class_id] = lessonsBy[l.class_id] || {})[l.subject_id] = l; });
  var unav = {};        // teacher_id → {slot: true}
  Object.keys(D.unavailable).forEach(function (tid) { unav[tid] = {}; D.unavailable[tid].forEach(function (k) { unav[tid][k] = true; }); });
  function teacherName(tid) { return tid ? (D.teachers[tid] || '') : ''; }
  function periodLabel(k) { var p = k.split('-'); var d = D.days[dayIndex[+p[0]]]; return (d ? d.name : '') + ' — ' + t('js.tt.period', { n: p[1] }); }

  function post(url, fields) {
    var fd = new FormData();
    fd.append('_token', csrf);
    Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, errors: [String(r.status)] }; }); });
  }

  /** شبكة فارغة: صف لكل حصة وعمود لكل يوم */
  function buildGrid(table, cellFn) {
    while (table.firstChild) table.removeChild(table.firstChild);
    var thead = el('thead'), hr = el('tr');
    hr.appendChild(el('th', 'tt-time'));
    D.days.forEach(function (d) { var th = el('th', null, d.name); th.dataset.short = d.short; hr.appendChild(th); });
    thead.appendChild(hr); table.appendChild(thead);
    var tb = el('tbody');
    D.periods.forEach(function (p) {
      var tr = el('tr'), th = el('th', 'tt-time');
      th.appendChild(el('b', null, t('js.tt.period', { n: p.num })));
      th.appendChild(el('small', 'ltr', p.start + '–' + p.end));
      tr.appendChild(th);
      D.days.forEach(function (d) { var td = el('td'); cellFn(td, d.day + '-' + p.num); tr.appendChild(td); });
      tb.appendChild(tr);
    });
    table.appendChild(tb);
  }

  // =====================================================================
  // المحرر اليدوي
  // =====================================================================
  var editor = document.querySelector('[data-tt-editor]');
  if (editor) (function () {
    var cid = +editor.dataset.class;
    var lessons = lessonsBy[cid] || {};
    var grid = editor.querySelector('[data-tt-grid]'), palette = editor.querySelector('[data-tt-palette]');
    var conflictsBox = editor.querySelector('[data-tt-conflicts]'), saveBtn = editor.querySelector('[data-tt-save]');
    var status = editor.querySelector('[data-tt-status]'), selbar = editor.querySelector('[data-tt-selbar]');
    var cells = {};        // slot → {subject_id, pinned}
    var busy = {};         // teacher → slot → اسم القسم الآخر
    var sel = null;        // {lesson: sid} | {cell: slot}
    var dirty = false;

    function loadFromEntries() {
      cells = {}; busy = {};
      D.entries.forEach(function (e) {
        if (e.class_id === cid) cells[e.day + '-' + e.num] = { subject_id: e.subject_id, pinned: !!e.pinned };
        else if (e.teacher_id) (busy[e.teacher_id] = busy[e.teacher_id] || {})[e.day + '-' + e.num] = className[e.class_id] || '';
      });
    }
    function placedCount(sid) { var n = 0; Object.keys(cells).forEach(function (k) { if (cells[k].subject_id === sid) n++; }); return n; }
    function cellProblems(k) {
      var c = cells[k]; if (!c) return [];
      var l = lessons[c.subject_id], out = [];
      if (!l) return [t('js.tt.unknown')];
      if (l.teacher_id) {
        if (busy[l.teacher_id] && busy[l.teacher_id][k]) out.push(t('js.tt.c_busy', { teacher: teacherName(l.teacher_id), class: busy[l.teacher_id][k] }));
        if (unav[l.teacher_id] && unav[l.teacher_id][k]) out.push(t('js.tt.c_unav', { teacher: teacherName(l.teacher_id) }));
      }
      return out;
    }

    function render() {
      // البطاقات
      while (palette.firstChild) palette.removeChild(palette.firstChild);
      var remainingTotal = 0;
      Object.keys(lessons).forEach(function (sid) {
        var l = lessons[sid], placed = placedCount(+sid), rem = l.hours - placed;
        remainingTotal += Math.max(rem, 0);
        var b = el('button', 'tt-card' + (rem === 0 ? ' done' : '') + (rem < 0 ? ' over' : '') + (sel && sel.lesson === +sid ? ' selected' : ''));
        b.type = 'button'; b.draggable = true; b.dataset.lesson = sid;
        b.appendChild(el('b', null, l.subject));
        b.appendChild(el('small', null, l.teacher_id ? teacherName(l.teacher_id) : t('js.tt.no_teacher')));
        b.appendChild(el('span', 'tt-count', placed + ' / ' + l.hours));
        b.setAttribute('aria-pressed', sel && sel.lesson === +sid ? 'true' : 'false');
        palette.appendChild(b);
      });
      editor.querySelector('[data-tt-remaining]').textContent = remainingTotal ? t('js.tt.remaining', { n: remainingTotal }) : t('js.tt.all_placed');
      // الشبكة
      var selTeacher = sel && sel.lesson ? lessons[sel.lesson].teacher_id : (sel && sel.cell && cells[sel.cell] ? (lessons[cells[sel.cell].subject_id] || {}).teacher_id : null);
      var problems = [];
      buildGrid(grid, function (td, k) {
        td.dataset.slot = k; td.tabIndex = 0;
        var c = cells[k];
        if (c) {
          var l = lessons[c.subject_id] || { subject: '?' };
          td.className = 'tt-full' + (c.pinned ? ' pinned' : '');
          td.draggable = true;
          td.appendChild(el('b', null, l.subject));
          td.appendChild(el('small', null, teacherName(l.teacher_id)));
          if (c.pinned) { var pi = el('i', 'bi bi-pin-angle-fill tt-pin'); pi.setAttribute('aria-hidden', 'true'); td.appendChild(pi); }
          var pr = cellProblems(k);
          if (pr.length) { td.classList.add('conflict'); td.title = pr.join('\n'); pr.forEach(function (m) { problems.push(periodLabel(k) + ': ' + m); }); }
        } else {
          td.className = 'tt-empty';
        }
        if (sel && sel.cell === k) td.classList.add('selected');
        // تلميح أثناء الاختيار: خانات لا يصلح فيها أستاذ الدرس المختار
        if (selTeacher && ((busy[selTeacher] && busy[selTeacher][k]) || (unav[selTeacher] && unav[selTeacher][k]))) td.classList.add('blocked');
        td.setAttribute('aria-label', periodLabel(k) + (c ? ': ' + (lessons[c.subject_id] || {}).subject : ''));
      });
      Object.keys(lessons).forEach(function (sid) {
        var l = lessons[sid], placed = placedCount(+sid);
        if (placed > l.hours) problems.push(t('js.tt.c_hours', { subject: l.subject, n: placed, h: l.hours }));
      });
      while (conflictsBox.firstChild) conflictsBox.removeChild(conflictsBox.firstChild);
      problems.forEach(function (m) { conflictsBox.appendChild(el('li', null, m)); });
      saveBtn.disabled = problems.length > 0;
      saveBtn.title = problems.length ? t('js.tt.fix_first') : '';
      // شريط الخانة المختارة
      selbar.hidden = !(sel && sel.cell && cells[sel.cell]);
      if (!selbar.hidden) {
        var cc = cells[sel.cell];
        selbar.querySelector('[data-tt-selname]').textContent = periodLabel(sel.cell) + ': ' + (lessons[cc.subject_id] || {}).subject;
        selbar.querySelector('[data-tt-pin] span').textContent = cc.pinned ? t('js.tt.unpin') : t('js.tt.pin');
      }
      if (dirty && !status.dataset.err) status.textContent = t('js.tt.unsaved');
    }

    function change() { dirty = true; delete status.dataset.err; render(); }
    function place(sid, k) { cells[k] = { subject_id: sid, pinned: false }; change(); }
    function move(from, to) {
      if (from === to) return;
      var tmp = cells[to]; cells[to] = cells[from];
      if (tmp) cells[from] = tmp; else delete cells[from];
      change();
    }

    palette.addEventListener('click', function (e) {
      var b = e.target.closest('[data-lesson]'); if (!b) return;
      var sid = +b.dataset.lesson;
      sel = sel && sel.lesson === sid ? null : { lesson: sid };
      render();
    });
    function cellClick(k) {
      if (sel && sel.lesson) {
        place(sel.lesson, k);
        if (placedCount(sel.lesson) >= lessons[sel.lesson].hours) { sel = null; render(); }
      } else if (sel && sel.cell) {
        var from = sel.cell; sel = null;
        if (from === k) render(); else move(from, k);
      } else if (cells[k]) {
        sel = { cell: k }; render();
      }
    }
    grid.addEventListener('click', function (e) { var td = e.target.closest('td[data-slot]'); if (td) cellClick(td.dataset.slot); });
    grid.addEventListener('keydown', function (e) {
      var td = e.target.closest('td[data-slot]'); if (!td) return;
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); cellClick(td.dataset.slot); }
      if ((e.key === 'Delete' || e.key === 'Backspace') && cells[td.dataset.slot]) { e.preventDefault(); delete cells[td.dataset.slot]; sel = null; change(); }
    });
    selbar.querySelector('[data-tt-pin]').addEventListener('click', function () { if (sel && sel.cell && cells[sel.cell]) { cells[sel.cell].pinned = !cells[sel.cell].pinned; change(); } });
    selbar.querySelector('[data-tt-remove]').addEventListener('click', function () { if (sel && sel.cell) { delete cells[sel.cell]; sel = null; change(); } });
    selbar.querySelector('[data-tt-cancel]').addEventListener('click', function () { sel = null; render(); });

    // السحب والإفلات (الحاسوب)
    editor.addEventListener('dragstart', function (e) {
      var b = e.target.closest('[data-lesson]'), td = e.target.closest('td[data-slot]');
      if (b) e.dataTransfer.setData('text/plain', 'L:' + b.dataset.lesson);
      else if (td && cells[td.dataset.slot]) e.dataTransfer.setData('text/plain', 'C:' + td.dataset.slot);
      else return;
      e.dataTransfer.effectAllowed = 'move';
    });
    editor.addEventListener('dragover', function (e) {
      if (e.target.closest('td[data-slot]') || e.target.closest('[data-tt-palette]')) { e.preventDefault(); }
    });
    editor.addEventListener('drop', function (e) {
      var v = e.dataTransfer.getData('text/plain') || '', td = e.target.closest('td[data-slot]');
      e.preventDefault(); sel = null;
      if (td && v.indexOf('L:') === 0) place(+v.slice(2), td.dataset.slot);
      else if (td && v.indexOf('C:') === 0) move(v.slice(2), td.dataset.slot);
      else if (!td && e.target.closest('[data-tt-palette]') && v.indexOf('C:') === 0) { delete cells[v.slice(2)]; change(); }
    });

    saveBtn.addEventListener('click', function () {
      var rows = Object.keys(cells).map(function (k) { var p = k.split('-'); return { day: +p[0], num: +p[1], subject_id: cells[k].subject_id, pinned: cells[k].pinned ? 1 : 0 }; });
      saveBtn.disabled = true; status.textContent = t('js.tt.saving');
      post(editor.dataset.save, { class_id: cid, data: JSON.stringify(rows) }).then(function (j) {
        if (j.ok) {
          D.entries = D.entries.filter(function (e) { return e.class_id !== cid; }).concat(rows.map(function (r) {
            return { class_id: cid, day: r.day, num: r.num, subject_id: r.subject_id, teacher_id: (lessons[r.subject_id] || {}).teacher_id || null, pinned: !!r.pinned };
          }));
          dirty = false; status.textContent = j.message; status.className = 'small text-success';
        } else {
          status.dataset.err = '1'; status.className = 'small text-danger'; status.textContent = (j.errors || []).join(' · ');
        }
        render();
      }).catch(function () { status.dataset.err = '1'; status.className = 'small text-danger'; status.textContent = t('js.tt.net'); saveBtn.disabled = false; });
    });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    loadFromEntries();
    render();
  })();

  // =====================================================================
  // التوزيع الآلي
  // =====================================================================
  /**
   * يوزع الحصص غير المثبتة على كل الأقسام.
   * القيود: لا يتعارض القسم ولا الأستاذ، يحترم عدم التفرغ، ولا تتجاوز المادة ceil(ساعاتها ÷ عدد الأيام) في اليوم (توزيع على أيام مختلفة).
   * طريقة: جشعة بترتيب «الأصعب أولاً» + إصلاح محلي بنقل حصة واحدة معيقة، مع إعادة المحاولة عشوائياً حتى نفاد الوقت.
   */
  function generate(budgetMs) {
    var t0 = performance.now(), nDays = D.days.length;
    var units = [], fixed = [];
    var pinnedCount = {};
    D.entries.forEach(function (e) {
      if (e.pinned && lessonsBy[e.class_id] && lessonsBy[e.class_id][e.subject_id]) {
        fixed.push({ c: e.class_id, s: e.subject_id, t: lessonsBy[e.class_id][e.subject_id].teacher_id, slot: e.day + '-' + e.num, pinned: true });
        var lk = e.class_id + ':' + e.subject_id; pinnedCount[lk] = (pinnedCount[lk] || 0) + 1;
      }
    });
    var teacherNeed = {}, classNeed = {};
    D.lessons.forEach(function (l) {
      var lk = l.class_id + ':' + l.subject_id, need = l.hours - (pinnedCount[lk] || 0);
      classNeed[l.class_id] = (classNeed[l.class_id] || 0) + l.hours;
      if (l.teacher_id) teacherNeed[l.teacher_id] = (teacherNeed[l.teacher_id] || 0) + l.hours;
      for (var i = 0; i < need; i++) units.push({ c: l.class_id, s: l.subject_id, t: l.teacher_id, lk: lk, max: Math.ceil(l.hours / nDays) });
    });
    var seed = 1;
    function rnd() { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; }

    function attempt() {
      var cls = {}, tch = {}, dayCnt = {}, dayLoad = {};   // cls[c][slot] = unit, tch[t][slot] = unit
      function occ(map, k) { return map[k] || (map[k] = {}); }
      function put(u, slot) {
        u.slot = slot; occ(cls, u.c)[slot] = u; if (u.t) occ(tch, u.t)[slot] = u;
        var d = dayIndex[+slot.split('-')[0]];
        (dayCnt[u.lk] = dayCnt[u.lk] || [])[d] = (dayCnt[u.lk][d] || 0) + 1;
        (dayLoad[u.c] = dayLoad[u.c] || [])[d] = (dayLoad[u.c][d] || 0) + 1;
      }
      function take(u) {
        var slot = u.slot, d = dayIndex[+slot.split('-')[0]];
        delete cls[u.c][slot]; if (u.t) delete tch[u.t][slot];
        dayCnt[u.lk][d]--; dayLoad[u.c][d]--; u.slot = null;
      }
      function ok(u, slot) {
        if (cls[u.c] && cls[u.c][slot]) return false;
        if (u.t && ((tch[u.t] && tch[u.t][slot]) || (unav[u.t] && unav[u.t][slot]))) return false;
        var d = dayIndex[+slot.split('-')[0]];
        return ((dayCnt[u.lk] || [])[d] || 0) < u.max;
      }
      fixed.forEach(function (f) { put({ c: f.c, s: f.s, t: f.t, lk: f.c + ':' + f.s, max: 99, pinned: true }, f.slot); });
      var list = units.map(function (u) { return { c: u.c, s: u.s, t: u.t, lk: u.lk, max: u.max, slot: null, w: (u.t ? teacherNeed[u.t] : 0) + u.max * 3 + rnd() * 4 }; });
      list.sort(function (a, b) { return b.w - a.w; });
      var left = [];
      list.forEach(function (u) {
        var best = null, bestScore = Infinity;
        SLOTS.forEach(function (s, i) {
          if (!ok(u, s.key)) return;
          var d = dayIndex[s.day];
          var score = ((dayCnt[u.lk] || [])[d] || 0) * 10 + ((dayLoad[u.c] || [])[d] || 0) * 0.6 + (i % D.periods.length) * 0.05 + rnd() * 0.5;
          if (score < bestScore) { bestScore = score; best = s.key; }
        });
        if (best) put(u, best); else left.push(u);
      });
      // إصلاح محلي: نقل حصة واحدة (من القسم نفسه أو من جدول الأستاذ) لتحرير خانة
      var stillLeft = [];
      left.forEach(function (u) {
        var done = SLOTS.some(function (s) {
          if (u.t && unav[u.t] && unav[u.t][s.key]) return false;
          var d = dayIndex[s.day];
          if (((dayCnt[u.lk] || [])[d] || 0) >= u.max) return false;
          var a = cls[u.c] && cls[u.c][s.key], b = u.t && tch[u.t] && tch[u.t][s.key];
          if (a && b && a !== b) return false;
          var blocker = a || b;
          if (!blocker || blocker.pinned) return false;
          take(blocker);
          var alt = null;
          SLOTS.some(function (s2) { if (s2.key !== s.key && ok(blocker, s2.key)) { alt = s2.key; return true; } return false; });
          if (alt && ok(u, s.key)) { put(blocker, alt); put(u, s.key); return true; }
          put(blocker, s.key);
          return false;
        });
        if (!done) stillLeft.push(u);
      });
      return { list: list, left: stillLeft, cls: cls, tch: tch, dayCnt: dayCnt };
    }

    var best = null, tries = 0;
    do {
      seed = 1 + tries * 7919;
      var r = attempt(); tries++;
      if (!best || r.left.length < best.left.length) best = r;
    } while (best.left.length > 0 && performance.now() - t0 < budgetMs && tries < 400);

    // أسباب ما لم يُوزَّع
    var slotsN = SLOTS.length, reasons = {};
    best.left.forEach(function (u) {
      var key = u.lk, why;
      if (classNeed[u.c] > slotsN) why = t('js.tt.r_class', { need: classNeed[u.c], slots: slotsN });
      else if (u.t && teacherNeed[u.t] > slotsN - Object.keys(unav[u.t] || {}).length) why = t('js.tt.r_teacher', { teacher: teacherName(u.t), need: teacherNeed[u.t], free: slotsN - Object.keys(unav[u.t] || {}).length });
      else {
        var classFree = SLOTS.filter(function (s) { return !(best.cls[u.c] && best.cls[u.c][s.key]); });
        var common = classFree.filter(function (s) { return !(u.t && ((best.tch[u.t] && best.tch[u.t][s.key]) || (unav[u.t] && unav[u.t][s.key]))); });
        why = common.length ? t('js.tt.r_day', { max: u.max }) : t('js.tt.r_common', { teacher: teacherName(u.t) });
      }
      reasons[key] = reasons[key] || { c: u.c, s: u.s, n: 0, why: why };
      reasons[key].n++;
    });
    var entries = fixed.map(function (f) { var p = f.slot.split('-'); return { class_id: f.c, day: +p[0], num: +p[1], subject_id: f.s, teacher_id: f.t, pinned: true }; });
    best.list.forEach(function (u) { if (u.slot) { var p = u.slot.split('-'); entries.push({ class_id: u.c, day: +p[0], num: +p[1], subject_id: u.s, teacher_id: u.t, pinned: false }); } });
    return { entries: entries, unplaced: Object.keys(reasons).map(function (k) { return reasons[k]; }), units: units.length, left: best.left.length,
      ms: Math.round(performance.now() - t0), tries: tries };
  }

  var gen = document.querySelector('[data-tt-generator]');
  if (gen) (function () {
    var runBtn = gen.querySelector('[data-tt-run]'), saveBtn = gen.querySelector('[data-tt-gsave]');
    var status = gen.querySelector('[data-tt-gstatus]'), report = gen.querySelector('[data-tt-report]');
    var preview = document.querySelector('[data-tt-preview]');
    var result = null;
    function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); }
    runBtn.addEventListener('click', function () {
      status.textContent = t('js.tt.running'); runBtn.disabled = true;
      setTimeout(function () {   // يسمح للمتصفح برسم الرسالة قبل الحساب
        result = generate(3000);
        runBtn.disabled = false;
        clear(report); clear(preview);
        report.dataset.ms = result.ms; report.dataset.left = result.left; report.dataset.units = result.units;
        var placed = result.units - result.left;
        status.textContent = t('js.tt.done', { placed: placed, total: result.units, ms: result.ms, tries: result.tries });
        if (result.unplaced.length) {
          var box = el('div', 'alert alert-warning');
          box.appendChild(el('strong', null, t('js.tt.unplaced_title', { n: result.left })));
          var ul = el('ul', 'mb-0 mt-2');
          result.unplaced.forEach(function (u) {
            ul.appendChild(el('li', null, className[u.c] + ' — ' + lessonsBy[u.c][u.s].subject + ' (' + u.n + '): ' + u.why));
          });
          box.appendChild(ul); report.appendChild(box);
        } else {
          report.appendChild(el('div', 'alert alert-success mb-0', t('js.tt.all_ok')));
        }
        saveBtn.hidden = false;
        // معاينة: جدول لكل قسم
        D.classes.forEach(function (c) {
          var sec = el('section', 'panel p-0 mb-3'), h = el('h2', 'h6 p-3 mb-0', c.name);
          sec.appendChild(h);
          var map = {};
          result.entries.forEach(function (e) { if (e.class_id === c.id) map[e.day + '-' + e.num] = e; });
          var wrap = el('div', 'tt-scroll'), table = el('table', 'tt-grid');
          buildGrid(table, function (td, k) {
            var e = map[k]; if (!e) { td.className = 'tt-empty'; return; }
            td.className = 'tt-full' + (e.pinned ? ' pinned' : '');
            td.appendChild(el('b', null, lessonsBy[c.id][e.subject_id].subject));
            td.appendChild(el('small', null, teacherName(e.teacher_id)));
          });
          wrap.appendChild(table); sec.appendChild(wrap); preview.appendChild(sec);
        });
      }, 30);
    });
    saveBtn.addEventListener('click', function () {
      if (!result) return;
      saveBtn.disabled = true; status.textContent = t('js.tt.saving');
      var rows = result.entries.map(function (e) { return { class_id: e.class_id, day: e.day, num: e.num, subject_id: e.subject_id, pinned: e.pinned ? 1 : 0 }; });
      post(gen.dataset.save, { data: JSON.stringify(rows) }).then(function (j) {
        saveBtn.disabled = false;
        status.textContent = j.ok ? j.message : (j.errors || []).join(' · ');
        status.className = 'small ' + (j.ok ? 'text-success' : 'text-danger');
        if (j.ok) { D.entries = result.entries; saveBtn.hidden = true; }
      }).catch(function () { saveBtn.disabled = false; status.textContent = t('js.tt.net'); });
    });
  })();
})();
