/* ВодаДім — інтерактивність сайту (ЛР4) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const LANG = document.body.dataset.lang || 'ua';
  const T = (ua, en) => (LANG === 'ua' ? ua : en);
  const money = (v) => v.toLocaleString('uk-UA').replace(/ /g, ' ') + ' ₴';
  const VD = window.VD || { products: {}, districts: {}, zones: {}, streets: {} };

  /* ---------- сховище (localStorage може бути недоступним) ---------- */
  const store = {
    get(k, d) { try { const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* ignore */ } },
    del(k) { try { localStorage.removeItem(k); } catch (e) { /* ignore */ } }
  };

  /* ---------- toast ---------- */
  const toastEl = $('[data-toast]');
  let toastTimer;
  function toast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2600);
  }

  /* ---------- кошик ---------- */
  const cart = {
    items() { return store.get('vd_cart', {}); },
    save(c) { store.set('vd_cart', c); cart.badge(); },
    add(id, qty = 1) { const c = cart.items(); c[id] = (c[id] || 0) + qty; cart.save(c); },
    setQty(id, q) { const c = cart.items(); if (q <= 0) delete c[id]; else c[id] = q; cart.save(c); },
    count() { return Object.values(cart.items()).reduce((a, b) => a + b, 0); },
    badge() { $$('[data-cart-count]').forEach((b) => { const n = cart.count(); b.textContent = n; b.style.display = n ? 'flex' : 'none'; }); }
  };
  cart.badge();
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-add]');
    if (!btn) return;
    e.preventDefault();
    const p = VD.products[btn.dataset.add];
    cart.add(btn.dataset.add, 1);
    toast(T('Додано в кошик: ', 'Added to cart: ') + (p ? p[LANG] : ''));
  });

  /* ---------- шапка: бургер, шрифт, кнопка вгору ---------- */
  const drawer = $('[data-drawer]');
  $$('[data-burger]').forEach((b) => b.addEventListener('click', () => drawer.classList.add('open')));
  if (drawer) {
    drawer.addEventListener('click', (e) => { if (e.target === drawer || e.target.closest('[data-close]')) drawer.classList.remove('open'); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') drawer.classList.remove('open'); });
  }
  if (store.get('vd_big', false)) document.documentElement.classList.add('big-font');
  $$('[data-font]').forEach((b) => b.addEventListener('click', () => {
    const on = document.documentElement.classList.toggle('big-font');
    store.set('vd_big', on);
  }));
  const top = $('[data-top]');
  if (top) {
    window.addEventListener('scroll', () => top.classList.toggle('show', window.scrollY > 600), { passive: true });
    top.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }
  // активна вкладка мобільної панелі
  const page = document.body.dataset.page;
  $$('.m-tab').forEach((a) => { if (a.getAttribute('href') === page + '.html') { a.classList.add('on'); const s = a.querySelector('svg'); if (s) s.setAttribute('stroke', '#0A6CFF'); } });

  /* ---------- допоміжні елементи форм ---------- */
  function single(container, sel, onChange) {   // вибір одного з групи (чіпи, інтервали, radio-картки)
    if (!container) return;
    container.addEventListener('click', (e) => {
      const el = e.target.closest(sel);
      if (!el || el.disabled || el.classList.contains('off')) return;
      $$(sel, container).forEach((x) => { x.classList.remove('on'); const r = x.querySelector('.rd'); if (r) r.classList.remove('on'); });
      el.classList.add('on');
      const rd = el.querySelector('.rd'); if (rd) rd.classList.add('on');
      if (onChange) onChange(el);
    });
  }
  $$('[data-toggle]').forEach((t) => t.addEventListener('click', () => t.classList.toggle('off')));
  $$('[data-eye]').forEach((b) => b.addEventListener('click', () => { const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }));

  const RX = {
    phone: /^\+?380\d{9}$/,
    email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/
  };
  const clean = (v) => v.replace(/[\s()-]/g, '');
  function validate(form) {
    let ok = true;
    $$('input,textarea,select', form).forEach((inp) => {
      const field = inp.closest('.field');
      if (!field) return;
      let valid = true;
      const v = inp.value.trim();
      if (inp.required && !v) valid = false;
      if (valid && inp.matches('[data-phone]')) valid = RX.phone.test(clean(v));
      if (valid && inp.matches('[data-login-id]')) valid = RX.phone.test(clean(v)) || RX.email.test(v);
      if (valid && inp.minLength > 0 && v.length < inp.minLength) valid = false;
      if (valid && inp.matches('[data-pass]') && form.matches('[data-auth="register"]')) valid = /[a-zA-Zа-яА-ЯіІїЇєЄ]/.test(v) && /\d/.test(v);
      field.classList.toggle('invalid', !valid);
      if (!valid && ok) { inp.focus(); }
      if (!valid) ok = false;
    });
    return ok;
  }
  $$('form[novalidate]').forEach((f) => f.addEventListener('input', (e) => {
    const field = e.target.closest('.field');
    if (field) field.classList.remove('invalid');
  }));

  /* ---------- адреса → район → зона ---------- */
  function findDistrict(text) {
    const s = ' ' + text.toLowerCase().replace(/\b(вул|вулиця|просп|проспект|пл|площа|st|street|ave)\.?/g, ' ') + ' ';
    let best = null;
    Object.keys(VD.streets).forEach((k) => { if (s.includes(k) && (!best || k.length > best.length)) best = k; });
    return best ? VD.streets[best] : null;
  }
  function zoneInfo(district) {
    const d = VD.districts[district]; if (!d) return null;
    const z = VD.zones[d.zone];
    return { name: LANG === 'ua' ? district : d.en, zone: d.zone, time: z.t, min: z.min, slots: z.slots };
  }
  function zoneText(info) {
    return T(`Зона ${info.zone} · ${info.name} район · доставка до ${info.time} год · мін. сума ${info.min} ₴`,
      `Zone ${info.zone} · ${info.name} district · delivery up to ${info.time} h · min. order ₴${info.min}`);
  }
  $$('[data-addr]').forEach((inp) => {
    const box = inp.closest('form').querySelector('[data-addr-zone]');
    const upd = () => {
      const d = findDistrict(inp.value);
      if (!box) return;
      if (!inp.value.trim()) { box.classList.add('hidden'); return; }
      box.classList.remove('hidden');
      if (d) { const i = zoneInfo(d); box.className = 'notice'; box.textContent = '✓ ' + zoneText(i); box.dataset.zone = i.zone; }
      else { box.className = 'notice blue'; box.textContent = T('Зону визначить оператор після оформлення', 'The operator will confirm your zone after checkout'); box.dataset.zone = ''; }
      if (window.__recalc) window.__recalc();
    };
    inp.addEventListener('change', upd); inp.addEventListener('blur', upd);
  });

  /* ---------- каталог ---------- */
  const grid = $('[data-grid]');
  if (grid) {
    const cards = $$('.prod', grid);
    const range = $('[data-price-range]'), out = $('[data-price-out]');
    let vol = null;
    function apply() {
      const cats = $$('[data-filter-cat]').filter((c) => c.checked).map((c) => c.value);
      const max = +range.value;
      out.textContent = max.toLocaleString('uk-UA').replace(/ /g, ' ');
      let n = 0;
      cards.forEach((c) => {
        const show = (!cats.length || cats.includes(c.dataset.cat)) && (!vol || +c.dataset.vol === vol) && +c.dataset.price <= max;
        c.classList.toggle('hidden', !show); if (show) n++;
      });
      $('[data-found]').textContent = n;
      $('[data-empty]').classList.toggle('hidden', n > 0);
    }
    $$('[data-filter-cat]').forEach((c) => c.addEventListener('change', () => { c.nextElementSibling.classList.toggle('on', c.checked); apply(); }));
    $$('[data-vol-chip]').forEach((ch) => ch.addEventListener('click', () => {
      const v = +ch.dataset.volChip; vol = vol === v ? null : v;
      $$('[data-vol-chip]').forEach((x) => x.classList.toggle('on', +x.dataset.volChip === vol));
      apply();
    }));
    range.addEventListener('input', apply);
    $('[data-sort]').addEventListener('change', (e) => {
      const m = e.target.value;
      const sorted = cards.slice().sort((a, b) => m === 'asc' ? a.dataset.price - b.dataset.price : m === 'desc' ? b.dataset.price - a.dataset.price : cards.indexOf(a) - cards.indexOf(b));
      sorted.forEach((c) => grid.appendChild(c));
    });
    apply();
  }

  /* ---------- сторінка товару ---------- */
  if (page === 'product') {
    const id = new URLSearchParams(location.search).get('id') || '19';
    const p = VD.products[id] || VD.products['19'];
    const pid = VD.products[id] ? id : '19';
    const descs = { '19': T("Артезіанська, негазована. Оптимально для сім'ї та офісу.", 'Artesian, still. Best for families and offices.') };
    $$('[data-p-name]').forEach((e) => (e.textContent = p[LANG]));
    $('[data-p-title]').textContent = p[LANG];
    document.title = p[LANG] + ' — ' + T('ВодаДім', 'VodaDim');
    const src = $(`[data-img="${pid}"]`);
    if (src) $('[data-p-img]').innerHTML = src.innerHTML;
    if (descs[pid]) $('[data-p-desc]').textContent = descs[pid];
    let qty = 1, mode = 'once';
    const unit = () => (mode === 'sub' ? Math.round(p.price * 0.9) : p.price);
    const upd = () => {
      $('[data-p-price]').textContent = money(p.price);
      $('[data-once-price]').textContent = money(p.price);
      $('[data-sub-price]').textContent = money(Math.round(p.price * 0.9));
      $('[data-qty-val]').textContent = qty;
      $('[data-total]').textContent = money(unit() * qty);
    };
    $$('[data-qty]').forEach((b) => b.addEventListener('click', () => { qty = Math.max(1, Math.min(20, qty + +b.dataset.qty)); upd(); }));
    single($('[data-mode]'), '[data-mode-opt]', (el) => { mode = el.dataset.modeOpt; upd(); });
    $('[data-add-product]').addEventListener('click', () => {
      if (mode === 'sub') { location.href = 'subscriptions.html?plan=week#setup'; return; }
      cart.add(pid, qty); toast(T('Додано в кошик: ', 'Added to cart: ') + p[LANG] + ' × ' + qty);
    });
    upd();
  }

  /* ---------- підписки ---------- */
  const subForm = $('[data-sub-form]');
  if (subForm) {
    const plan = new URLSearchParams(location.search).get('plan');
    const setPlan = (el) => { $('[data-sum-plan]').textContent = el.dataset.label; $('[data-sum-price]').textContent = money(+el.dataset.price); };
    single($('[data-plan-chips]'), '[data-plan]', setPlan);
    if (plan) { const el = $(`[data-plan="${plan}"]`); if (el) el.click(); }
    single($('[data-day-chips]'), '.chip', (el) => ($('[data-sum-day]').textContent = el.textContent));
    single($('[data-slots]', subForm), '.slot', (el) => ($('[data-sum-slot]').textContent = el.childNodes[0].textContent));
    subForm.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(subForm)) return;
      store.set('vd_sub', { plan: $('[data-sum-plan]').textContent, day: $('[data-sum-day]').textContent, slot: $('[data-sum-slot]').textContent });
      toast(T('Підписку оформлено! Деталі — в особистому кабінеті.', 'Subscription created! See details in your account.'));
      subForm.reset();
    });
  }

  /* ---------- зони доставки ---------- */
  const map = $('[data-map]');
  if (map) {
    const polys = $$('polygon[data-district]', map);
    const panel = $('[data-zone-panel]');
    function select(district) {
      const i = zoneInfo(district); if (!i) return;
      polys.forEach((p) => {
        const on = p.dataset.district === district;
        p.setAttribute('stroke', on ? '#0B1F3A' : '#FFFFFF'); p.setAttribute('fill-opacity', on ? '0.95' : '0.75');
        if (on) p.parentNode.appendChild(p);  // поверх інших
      });
      $$('text', map).forEach((t) => t.parentNode.appendChild(t));
      const c = { 1: '#0A6CFF', 2: '#4FA3FF', 3: '#A8D2FF' }[i.zone];
      const zp = $('[data-zp-zone]', panel); zp.textContent = T('Зона ', 'Zone ') + i.zone; zp.style.background = c; zp.style.color = i.zone < 3 ? '#fff' : '#0B1F3A';
      $('[data-zp-name]', panel).textContent = i.name + T(' район', ' district');
      $('[data-zp-time]', panel).textContent = T('до ', 'up to ') + i.time + T(' год', ' h');
      $('[data-zp-slots]', panel).textContent = i.slots;
      $('[data-zp-min]', panel).textContent = money(i.min);
      $$('[data-zone]').forEach((z) => z.classList.toggle('sel', +z.dataset.zone === i.zone));
    }
    polys.forEach((p) => p.addEventListener('click', () => select(p.dataset.district)));
    $$('.zone[data-zone]').forEach((z) => {
      const go = () => { const d = Object.keys(VD.districts).find((k) => VD.districts[k].zone === +z.dataset.zone); select(d); };
      z.addEventListener('click', go); z.addEventListener('keydown', (e) => { if (e.key === 'Enter') go(); });
    });
    const form = $('[data-zone-check]'), res = $('[data-check-result]');
    const check = (val) => {
      const d = findDistrict(val);
      res.classList.remove('hidden');
      if (d) { select(d); res.className = 'notice'; res.textContent = '✓ ' + zoneText(zoneInfo(d)); }
      else { res.className = 'notice blue'; res.textContent = T('Адресу не знайдено в довіднику. Оберіть район на карті або зателефонуйте нам: +38 (032) 200-20-20', 'Address not found. Choose your district on the map or call us: +38 (032) 200-20-20'); }
    };
    form.addEventListener('submit', (e) => { e.preventDefault(); check(form.address.value); });
    const q = new URLSearchParams(location.search).get('address');
    if (q) { form.address.value = q; check(q); }
  }

  /* ---------- оформлення замовлення ---------- */
  const co = $('[data-checkout]');
  if (co) {
    const DEPOSIT = { '19': 200, '19k': 200, '11': 150, '6': 100 };
    let promo = false;
    const list = $('[data-cart-items]');
    function render() {
      const c = cart.items(); const ids = Object.keys(c);
      $('[data-cart-empty]').classList.toggle('hidden', ids.length > 0);
      list.innerHTML = ids.map((id) => {
        const p = VD.products[id]; if (!p) return '';
        return `<div class="line-item"><div class="li-img">${p.img}</div><div style="flex:1"><b style="font-weight:600">${p[LANG]}</b><div class="muted" style="font-size:13px">${money(p.price)}</div></div>
<div class="qty" style="height:40px"><button type="button" data-cq="${id}" data-d="-1" aria-label="−">−</button><span>${c[id]}</span><button type="button" data-cq="${id}" data-d="1" aria-label="+">+</button></div><b style="width:90px;text-align:right">${money(p.price * c[id])}</b></div>`;
      }).join('');
      recalc();
    }
    function recalc() {
      const c = cart.items();
      let items = 0, dep = 0;
      Object.keys(c).forEach((id) => { const p = VD.products[id]; if (p) { items += p.price * c[id]; dep += (DEPOSIT[id] || 0) * c[id]; } });
      const zoneBox = $('[data-addr-zone]');
      const zone = zoneBox && zoneBox.dataset.zone ? +zoneBox.dataset.zone : 0;
      const minSum = zone ? VD.zones[zone].min : 0;
      const delivery = items === 0 || items >= 300 ? 0 : (items >= minSum ? 0 : 50);
      const disc = promo ? Math.round(items * 0.15) : 0;
      $('[data-sum-items]').textContent = money(items);
      $('[data-sum-deposit]').textContent = money(dep);
      $('[data-sum-delivery]').textContent = delivery ? money(delivery) : T('безкоштовно', 'free');
      $('[data-promo-row]').classList.toggle('hidden', !promo);
      $('[data-sum-promo]').textContent = '−' + money(disc);
      $('[data-sum-total]').textContent = money(items + dep + delivery - disc);
    }
    window.__recalc = recalc;
    list.addEventListener('click', (e) => {
      const b = e.target.closest('[data-cq]'); if (!b) return;
      const c = cart.items(); cart.setQty(b.dataset.cq, (c[b.dataset.cq] || 0) + +b.dataset.d); render();
    });
    $('[data-promo-apply]').addEventListener('click', () => {
      const v = $('[data-promo]').value.trim().toUpperCase();
      promo = v === 'ПЕРША' || v === 'FIRST';
      toast(promo ? T('Промокод застосовано: −15%', 'Promo code applied: −15%') : T('Промокод не знайдено', 'Promo code not found'));
      recalc();
    });
    const date = $('[data-date]');
    const today = new Date(); const iso = today.toISOString().slice(0, 10);
    date.min = iso; date.value = iso;
    single($('[data-slots]', co), '.slot');
    single($('[data-pay]'), '.radio-card');
    co.addEventListener('submit', (e) => {
      e.preventDefault();
      if (cart.count() === 0) { toast(T('Кошик порожній — додайте воду з каталогу', 'Your cart is empty — add water from the catalog')); return; }
      if (!validate(co)) return;
      const no = 10483 + Math.floor(Math.random() * 400);
      const orders = store.get('vd_orders', []); orders.unshift({ no, date: iso, total: $('[data-sum-total]').textContent }); store.set('vd_orders', orders);
      cart.save({});
      co.classList.add('hidden');
      $('[data-order-no]').textContent = '№ ' + no;
      $('[data-order-done]').classList.remove('hidden');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    render();
  }

  /* ---------- вхід / реєстрація ---------- */
  const tabs = $$('[data-auth-tab]');
  if (tabs.length) {
    tabs.forEach((t) => t.addEventListener('click', () => {
      tabs.forEach((x) => x.classList.toggle('on', x === t));
      $$('[data-auth]').forEach((f) => f.classList.toggle('hidden', f.dataset.auth !== t.dataset.authTab));
    }));
    $$('[data-auth]').forEach((f) => f.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(f)) return;
      const nameInput = $('[data-name]', f);
      const name = nameInput ? nameInput.value.trim() : (LANG === 'ua' ? 'Богдан Р.' : 'Bohdan R.');
      store.set('vd_user', { name });
      location.href = 'cabinet.html';
    }));
  }

  /* ---------- кабінет ---------- */
  if (page === 'cabinet') {
    const u = store.get('vd_user', null);
    if (u && u.name) {
      $$('[data-user-name]').forEach((e) => (e.textContent = u.name));
      $$('[data-user-first]').forEach((e) => (e.textContent = u.name.split(' ')[0]));
      $('[data-ava]').textContent = u.name.split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase();
    }
    const show = (k) => {
      if (!$(`[data-cab-panel="${k}"]`)) k = 'overview';
      $$('[data-cab-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.cabPanel !== k));
      $$('[data-cab-tab]').forEach((t) => { const on = t.dataset.cabTab === k; t.classList.toggle('on', on); t.querySelector('svg').setAttribute('stroke', on ? '#0A6CFF' : '#5B6B82'); });
    };
    window.addEventListener('hashchange', () => show(location.hash.slice(1)));
    show(location.hash.slice(1) || 'overview');
    $$('[data-sub-card]').forEach((card) => {
      const status = $('[data-sub-status]', card);
      $('[data-sub-skip]', card).addEventListener('click', () => toast(T('Доставку 9 грудня пропущено. Наступна — 16 грудня.', 'Delivery on 9 December skipped. Next: 16 December.')));
      $('[data-sub-pause]', card).addEventListener('click', (e) => {
        const paused = status.classList.toggle('pill-orange');
        status.classList.toggle('pill-green', !paused);
        status.textContent = paused ? T('Призупинена', 'Paused') : T('Активна', 'Active');
        e.currentTarget.querySelector('span').textContent = paused ? T('Відновити', 'Resume') : T('Призупинити', 'Pause');
        toast(paused ? T('Підписку призупинено', 'Subscription paused') : T('Підписку відновлено', 'Subscription resumed'));
      });
    });
    const save = $('[data-save-settings]'); if (save) save.addEventListener('click', () => toast(T('Налаштування збережено', 'Settings saved')));
    const lo = $('[data-logout]'); if (lo) lo.addEventListener('click', () => store.del('vd_user'));
  }

  /* ---------- контакти ---------- */
  const cf = $('[data-contact]');
  if (cf) {
    cf.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(cf)) return;
      toast(T("Дякуємо! Повідомлення надіслано, ми зв'яжемося з вами.", 'Thank you! Your message has been sent.'));
      cf.reset();
    });
    cf.addEventListener('reset', () => $$('.field', cf).forEach((f) => f.classList.remove('invalid')));
  }

  /* ---------- адмін-панель ---------- */
  const otabs = $('[data-order-tabs]');
  if (otabs) {
    const rows = $$('[data-orders] tbody tr');
    const filter = () => {
      const st = $('.tab.on', otabs).dataset.statusTab;
      const q = ($('[data-adm-search]').value || '').toLowerCase();
      rows.forEach((r) => r.classList.toggle('hidden', !((st === 'all' || r.dataset.status === st) && r.textContent.toLowerCase().includes(q))));
    };
    single(otabs, '[data-status-tab]', filter);
    $('[data-adm-search]').addEventListener('input', filter);
    const cls = { new: 'pill-orange', conf: 'pill-gray', way: 'pill-blue', done: 'pill-green', cancel: 'pill-red' };
    $$('[data-status-select]').forEach((s) => s.addEventListener('change', () => {
      s.className = 'pill ' + cls[s.value]; s.closest('tr').dataset.status = s.value;
      toast(T('Статус замовлення змінено', 'Order status updated'));
    }));
  }
  const zf = $('[data-zone-form]');
  if (zf) {
    single($('[data-swatches]'), '[data-color]');
    zf.addEventListener('submit', (e) => { e.preventDefault(); if (validate(zf)) toast(T('Зміни збережено', 'Changes saved')); });
  }
})();
