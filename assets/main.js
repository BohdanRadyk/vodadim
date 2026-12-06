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

  /* ---------- «база даних» у браузері: користувачі, сесія, замовлення, підписки ----------
     Навчальна імітація серверної частини: усе зберігається в localStorage цього браузера.
     У реальному проєкті (ЛР5, WordPress) ці дані зберігаються в базі MySQL на сервері. */
  const hash = (str) => { let h = 5381; for (let i = 0; i < str.length; i++) h = ((h << 5) + h + str.charCodeAt(i)) >>> 0; return 'h' + h.toString(36); };
  const normPhone = (v) => { const d = v.replace(/\D/g, ''); return d.length === 12 ? '+' + d : d.length === 10 ? '+38' + d : '+' + d; };
  const db = {
    users() {
      const u = store.get('vd_users', []);
      if (!u.some((x) => x.role === 'admin')) {   // демо-адміністратор
        u.push({ id: 'admin', role: 'admin', name: T('Олена Коваль', 'Olena Koval'), phone: '+380322002020', email: 'admin@vodadim.ua', pass: hash('Admin2026'), addresses: [], remind: true, created: Date.now() });
        store.set('vd_users', u);
      }
      return u;
    },
    saveUsers(u) { store.set('vd_users', u); },
    find(id) { return db.users().find((x) => x.id === id) || null; },
    update(id, patch) { const u = db.users(); const i = u.findIndex((x) => x.id === id); if (i >= 0) { Object.assign(u[i], patch); db.saveUsers(u); return u[i]; } return null; },
    me() { const id = store.get('vd_session', null) || (function () { try { return JSON.parse(sessionStorage.getItem('vd_session')); } catch (e) { return null; } })(); return id ? db.find(id) : null; },
    login(id, remember) { if (remember) store.set('vd_session', id); else { store.del('vd_session'); try { sessionStorage.setItem('vd_session', JSON.stringify(id)); } catch (e) { /* ignore */ } } },
    logout() { store.del('vd_session'); try { sessionStorage.removeItem('vd_session'); } catch (e) { /* ignore */ } },
    orders() { return store.get('vd_orders2', []); },
    saveOrders(o) { store.set('vd_orders2', o); },
    subs() { return store.get('vd_subs', []); },
    saveSubs(s) { store.set('vd_subs', s); }
  };
  const ME = db.me();
  const fmtPhone = (p) => { const m = /^\+380(\d{2})(\d{3})(\d{2})(\d{2})$/.exec(p || ''); return m ? `+380 ${m[1]} ${m[2]} ${m[3]} ${m[4]}` : (p || ''); };
  const first = (n) => (n || '').trim().split(/\s+/)[0];
  const initials = (n) => (n || '?').trim().split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase();
  const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // налаштування зон, змінені в адмін-панелі, застосовуються на всьому сайті
  const zoneCfg = store.get('vd_zone_cfg', {});
  Object.keys(zoneCfg).forEach((z) => { if (VD.zones[z]) Object.assign(VD.zones[z], zoneCfg[z]); });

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

  // шапка: якщо користувач увійшов — кнопка веде в кабінет (або в адмінку) і показує ім'я
  if (ME) {
    const target = ME.role === 'admin' ? 'admin-dashboard.html' : 'cabinet.html';
    $$('a[href="login.html"]:not([data-logout])').forEach((a) => a.setAttribute('href', target));
    $$('[data-acc-label]').forEach((e) => (e.textContent = ME.role === 'admin' ? T('Адмін-панель', 'Admin panel') : first(ME.name)));
    $$('[data-acc]').forEach((e) => e.classList.add('acc-on'));
  }
  $$('[data-zt]').forEach((e) => { const z = VD.zones[e.dataset.zt]; if (z) e.textContent = z.t; });
  $$('[data-zmin]').forEach((e) => { const z = VD.zones[e.dataset.zmin]; if (z) e.textContent = money(z.min); });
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
      if (valid && v && inp.matches('[data-email]')) valid = RX.email.test(v);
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
    if (ME && ME.role !== 'admin') {
      $('[data-name]', subForm).value = ME.name; $('[data-phone]', subForm).value = fmtPhone(ME.phone);
      const a = (ME.addresses || [])[0]; if (a) { const ai = $('[data-addr]', subForm); ai.value = a.text; ai.dispatchEvent(new Event('change')); }
    }
    subForm.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(subForm)) return;
      const planEl = $('[data-plan].on', subForm);
      const zb = $('[data-addr-zone]', subForm);
      const sub = {
        id: 's' + Date.now(), userId: ME ? ME.id : null, plan: planEl ? planEl.dataset.plan : 'week',
        price: planEl ? +planEl.dataset.price : 540, day: $('[data-sum-day]').textContent, slot: $('[data-sum-slot]').textContent,
        addr: $('[data-addr]', subForm).value.trim(), zone: zb && zb.dataset.zone ? +zb.dataset.zone : null,
        name: $('[data-name]', subForm).value.trim(), phone: normPhone(clean($('[data-phone]', subForm).value)),
        status: 'active', skips: 0, created: Date.now()
      };
      const subs = db.subs(); subs.unshift(sub); db.saveSubs(subs);
      if (ME) {
        toast(T('Підписку оформлено! Керуйте нею в особистому кабінеті.', 'Subscription created! Manage it in your account.'));
        setTimeout(() => { location.href = 'cabinet.html#subs'; }, 1200);
      } else {
        store.set('vd_pending_sub', sub.id);   // прив'яжемо до акаунта після входу/реєстрації
        toast(T('Підписку оформлено! Увійдіть або зареєструйтесь, щоб керувати нею.', 'Subscription created! Sign in or register to manage it.'));
        setTimeout(() => { location.href = 'login.html'; }, 1600);
      }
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
      const fee = zone ? (VD.zones[zone].fee != null ? +VD.zones[zone].fee : 50) : 50;
      const delivery = items === 0 || items >= 300 ? 0 : (items >= minSum ? 0 : fee);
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
      const orders = db.orders();
      const no = orders.reduce((m, o) => Math.max(m, o.no), 10482) + 1;   // наступний номер після демо-замовлень
      const zb = $('[data-addr-zone]');
      const slotEl = $('[data-slots] .slot.on', co);
      const addr = $('[data-addr]', co).value.trim();
      const order = {
        no, userId: ME ? ME.id : null, created: Date.now(),
        name: $('[data-name]', co).value.trim(), phone: normPhone(clean($('[data-phone]', co).value)),
        addr, zone: zb && zb.dataset.zone ? +zb.dataset.zone : null,
        date: $('[data-date]', co).value, slot: slotEl ? slotEl.childNodes[0].textContent : '',
        items: cart.items(), total: parseInt($('[data-sum-total]').textContent.replace(/\D/g, ''), 10) || 0,
        pay: $('[data-pay] .radio-card.on b') ? $('[data-pay] .radio-card.on b').textContent : '',
        comment: $('#c-comment') ? $('#c-comment').value.trim() : '', status: 'new'
      };
      orders.unshift(order); db.saveOrders(orders);
      if (ME && addr && !(ME.addresses || []).some((a) => a.text.toLowerCase() === addr.toLowerCase())) {   // нова адреса → у кабінет
        db.update(ME.id, { addresses: (ME.addresses || []).concat([{ label: T('Адреса', 'Address') + ' ' + ((ME.addresses || []).length + 1), text: addr, zone: order.zone }]) });
      }
      cart.save({});
      if (!ME) { const l = $('[data-done-cab]'); if (l) { l.setAttribute('href', 'login.html'); l.textContent = T('Увійти, щоб відстежувати', 'Sign in to track'); } }
      co.classList.add('hidden');
      $('[data-order-no]').textContent = '№ ' + no;
      $('[data-order-done]').classList.remove('hidden');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    if (ME && ME.role !== 'admin') {   // підставляємо дані з профілю
      $('[data-name]', co).value = ME.name; $('[data-phone]', co).value = fmtPhone(ME.phone);
      const a = (ME.addresses || [])[0]; if (a) { const ai = $('[data-addr]', co); ai.value = a.text; ai.dispatchEvent(new Event('change')); }
      const h = $('[data-guest-hint]'); if (h) h.classList.add('hidden');
    }
    render();
  }

  /* ---------- вхід / реєстрація ---------- */
  const PLAN = { month: T('Раз на місяць', 'Monthly'), week: T('Раз на тиждень', 'Weekly'), office: T('Офіс', 'Office') };
  function claimPending(uid) {   // підписка, оформлена до входу, переходить у кабінет
    const pid = store.get('vd_pending_sub', null); if (!pid) return;
    const subs = db.subs(); const sb = subs.find((x) => x.id === pid);
    if (sb && !sb.userId) { sb.userId = uid; db.saveSubs(subs); }
    store.del('vd_pending_sub');
  }
  const tabs = $$('[data-auth-tab]');
  if (tabs.length) {
    if (ME) { location.replace(ME.role === 'admin' ? 'admin-dashboard.html' : 'cabinet.html'); }
    const showTab = (k) => {
      tabs.forEach((x) => x.classList.toggle('on', x.dataset.authTab === k));
      $$('[data-auth]').forEach((f) => f.classList.toggle('hidden', f.dataset.auth !== k));
      $$('[data-auth-err]').forEach((e) => e.classList.add('hidden'));
    };
    tabs.forEach((t) => t.addEventListener('click', () => showTab(t.dataset.authTab)));
    if (location.hash === '#register') showTab('register');
    const err = (f, msg) => { const e = $('[data-auth-err]', f); e.textContent = msg; e.classList.remove('hidden'); };
    const fill = $('[data-fill-admin]');
    if (fill) fill.addEventListener('click', () => { $('#l-id').value = 'admin@vodadim.ua'; $('#l-pass').value = 'Admin2026'; });
    const nx = new URLSearchParams(location.search).get('next');
    const next = ['orders', 'subs', 'addr', 'box', 'settings'].includes(nx) ? nx : '';

    $('[data-auth="login"]').addEventListener('submit', (e) => {
      e.preventDefault();
      const f = e.currentTarget;
      if (!validate(f)) return;
      const id = $('[data-login-id]', f).value.trim();
      const isMail = id.includes('@');
      const u = db.users().find((x) => (isMail ? (x.email || '').toLowerCase() === id.toLowerCase() : x.phone === normPhone(clean(id))));
      if (!u) { err(f, T('Акаунт не знайдено. Перевірте телефон / e-mail або зареєструйтесь.', 'Account not found. Check your phone / e-mail or register.')); return; }
      if (u.pass !== hash($('[data-pass]', f).value)) { err(f, T('Невірний пароль.', 'Wrong password.')); $('[data-pass]', f).closest('.field').classList.add('invalid'); return; }
      db.login(u.id, $('[data-remember]', f).checked);
      if (u.role === 'admin') { location.href = 'admin-dashboard.html'; return; }
      claimPending(u.id);
      location.href = 'cabinet.html' + (next ? '#' + next : '');
    });
    // чекбокс «Запам'ятати мене»
    $$('label.opt input[data-remember]').forEach((cb) => cb.closest('label').addEventListener('click', (e) => {
      e.preventDefault(); cb.checked = !cb.checked; cb.nextElementSibling.classList.toggle('on', cb.checked);
    }));

    $('[data-auth="register"]').addEventListener('submit', (e) => {
      e.preventDefault();
      const f = e.currentTarget;
      if (!validate(f)) return;
      const phone = normPhone(clean($('[data-phone]', f).value));
      const email = $('[data-email]', f).value.trim().toLowerCase();
      const users = db.users();
      if (users.some((x) => x.phone === phone)) { err(f, T('Цей телефон уже зареєстровано — увійдіть.', 'This phone is already registered — please sign in.')); return; }
      if (email && users.some((x) => (x.email || '').toLowerCase() === email)) { err(f, T('Цей e-mail уже зареєстровано.', 'This e-mail is already registered.')); return; }
      const u = { id: 'u' + Date.now(), role: 'client', name: $('[data-name]', f).value.trim(), phone, email, pass: hash($('[data-pass]', f).value), addresses: [], remind: true, created: Date.now() };
      users.push(u); db.saveUsers(users);
      // замовлення, зроблені раніше як гість з цим телефоном, прив'язуються до нового акаунта
      const orders = db.orders(); let n = 0;
      orders.forEach((o) => { if (!o.userId && o.phone === phone) { o.userId = u.id; n++; } });
      if (n) db.saveOrders(orders);
      db.login(u.id, true);
      claimPending(u.id);
      location.href = 'cabinet.html' + (next ? '#' + next : '');
    });
  }

  /* ---------- вихід ---------- */
  $$('[data-logout]').forEach((a) => a.addEventListener('click', () => db.logout()));

  /* ---------- спільне: статуси, склад замовлення ---------- */
  const STATUS = {
    new: [T('Нове', 'New'), 'pill-orange'], conf: [T('Підтверджене', 'Confirmed'), 'pill-gray'], way: [T('В дорозі', 'On the way'), 'pill-blue'],
    done: [T('Доставлено', 'Delivered'), 'pill-green'], cancel: [T('Скасоване', 'Cancelled'), 'pill-red']
  };
  const itemsText = (items) => Object.keys(items || {}).map((id) => { const p = VD.products[id]; return p ? items[id] + ' × ' + p[LANG] : ''; }).filter(Boolean).join(', ');
  const fmtDate = (d) => { if (!d) return ''; const [y, m, dd] = d.split('-'); return dd + '.' + m + '.' + y; };
  const BOTTLES = { '19': 1, '19k': 1, '11': 1, '6': 1 };
  const DEP = { '19': 200, '19k': 200, '11': 150, '6': 100 };

  /* ---------- кабінет ---------- */
  if (page === 'cabinet') {
    if (!ME || ME.role === 'admin') { location.replace(ME ? 'admin-dashboard.html' : 'login.html?next=' + (location.hash.slice(1) || 'overview')); return; }
    $('[data-cab]').hidden = false;
    const myOrders = () => db.orders().filter((o) => o.userId === ME.id);
    const mySubs = () => db.subs().filter((x) => x.userId === ME.id && x.status !== 'cancel');

    function renderUser() {
      const u = db.find(ME.id);
      $$('[data-user-name]').forEach((e) => (e.textContent = u.name));
      $$('[data-user-first]').forEach((e) => (e.textContent = first(u.name)));
      $$('[data-user-phone]').forEach((e) => (e.textContent = fmtPhone(u.phone)));
      $('[data-ava]').textContent = initials(u.name);
    }
    function orderRow(o) {
      const st = STATUS[o.status] || STATUS.new;
      return `<tr><td><b style="font-weight:600">№ ${o.no}</b></td><td>${fmtDate(o.date)}<div class="muted" style="font-size:12px">${esc(o.slot)}</div></td><td>${esc(itemsText(o.items))}</td><td><span class="pill ${st[1]}">${st[0]}</span></td><td style="font-weight:600">${money(o.total)}</td><td><button class="btn btn-ghost btn-sm" data-repeat="${o.no}">${T('Повторити', 'Repeat')}</button></td></tr>`;
    }
    function renderOrders() {
      const os = myOrders();
      $('[data-orders-recent]').innerHTML = os.slice(0, 3).map(orderRow).join('');
      $('[data-orders-all]').innerHTML = os.map(orderRow).join('');
      $$('[data-orders-empty]').forEach((e) => e.classList.toggle('hidden', os.length > 0));
      $$('[data-orders-recent],[data-orders-all]').forEach((tb) => tb.closest('.table-wrap').classList.toggle('hidden', !os.length));
      // головна картка: найближче активне замовлення
      const act = os.find((o) => ['new', 'conf', 'way'].includes(o.status));
      const hero = $('[data-hero]');
      if (act) {
        const st = STATUS[act.status];
        hero.innerHTML = `<div class="card resp" style="padding:28px;display:flex;gap:28px;align-items:center;background:linear-gradient(120deg,#0A6CFF 0%,#2EC5E6 100%);border:none;color:#fff">
<div class="fc-ico" style="width:64px;height:64px;background:rgba(255,255,255,.18);border-radius:18px"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg></div>
<div style="flex:1"><div style="font-size:14px;color:#E2F1FF">${T('Замовлення', 'Order')} № ${act.no} · ${st[0].toLowerCase()}</div><div style="font-size:24px;font-weight:800;margin-top:4px">${T('Доставка', 'Delivery')} ${fmtDate(act.date)}, ${esc(act.slot)}</div><div style="font-size:14px;color:#E2F1FF;margin-top:4px">${esc(act.addr)} · ${esc(itemsText(act.items))}</div></div>
<a class="btn btn-white" href="#orders">${T('Деталі', 'Details')}</a></div>`;
      } else {
        hero.innerHTML = `<div class="card hero-empty"><div class="strip-ico" style="background:#fff"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0A6CFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.5C8 7.5 5.5 11 5.5 14.5a6.5 6.5 0 0 0 13 0C18.5 11 16 7.5 12 2.5z"/></svg></div><div style="flex:1"><b>${os.length ? T('Активних доставок немає', 'No active deliveries') : T('Тут з’явиться ваша перша доставка', 'Your first delivery will appear here')}</b><div class="muted" style="font-size:14px;margin-top:2px">${T('Оберіть воду в каталозі — оформлення займе хвилину.', 'Choose water in the catalog — checkout takes a minute.')}</div></div><a class="btn btn-primary btn-sm" href="catalog.html">${T('До каталогу', 'Go to catalog')}</a></div>`;
      }
      // KPI та тара
      const delivered = os.filter((o) => o.status === 'done');
      let bottles = 0, litres = 0;
      delivered.forEach((o) => Object.keys(o.items || {}).forEach((id) => { if (BOTTLES[id]) { bottles += o.items[id]; litres += o.items[id] * (id === '19k' ? 19 : +id); } }));
      const dep = delivered.reduce((s, o) => s + Object.keys(o.items || {}).reduce((a, id) => a + (DEP[id] || 0) * o.items[id], 0), 0);
      const spent = os.filter((o) => o.status !== 'cancel').reduce((a, o) => a + o.total, 0);
      const sb = mySubs()[0];
      const k = (i, a, b, d) => `<div class="card kpi"><div class="kt">${a}</div><b>${b}</b><div class="kd muted">${d}</div></div>`;
      $('[data-kpis]').innerHTML =
        k('', T('Підписка', 'Subscription'), sb ? `<span style="font-size:22px;line-height:36px">${PLAN[sb.plan]}</span>` : '—', sb ? (sb.status === 'paused' ? T('призупинена', 'paused') : sb.day + ', ' + sb.slot) : `<a href="subscriptions.html#setup" style="color:#0A6CFF;font-weight:600">${T('оформити', 'subscribe')}</a>`) +
        k('', T('Замовлень', 'Orders'), os.length, T('активних: ', 'active: ') + os.filter((o) => ['new', 'conf', 'way'].includes(o.status)).length) +
        k('', T('Тара вдома', 'Bottles at home'), bottles, T('застава ', 'deposit ') + money(dep)) +
        k('', T('Витрачено', 'Spent'), money(spent), T('отримано ', 'received ') + litres + T(' л води', ' L of water'));
      $('[data-box]').innerHTML = k('', T('Бутлів у вас', 'Bottles you have'), bottles, T('за доставленими замовленнями', 'from delivered orders')) + k('', T('Застава', 'Deposit'), money(dep), T('повертається при відмові', 'refundable')) + k('', T('Отримано води', 'Water received'), litres + T(' л', ' L'), T('усього', 'in total'));
    }
    function renderSubs() {
      const list = mySubs();
      $('[data-subs]').innerHTML = list.length ? list.map((x) => `<div class="card resp" style="padding:24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap" data-sub="${x.id}"><div class="fc-ico" style="background:#EAF4FF;width:56px;height:56px"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0A6CFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 0 1 13.7-5.7L20 8.5M20 4v4.5h-4.5M20 12a8 8 0 0 1-13.7 5.7L4 15.5M4 20v-4.5h4.5"/></svg></div>
<div style="flex:1;min-width:220px"><b style="font-size:17px">${T('Підписка', 'Subscription')} «${PLAN[x.plan]}»</b> <span class="pill ${x.status === 'paused' ? 'pill-orange' : 'pill-green'}" style="margin-left:8px">${x.status === 'paused' ? T('Призупинена', 'Paused') : T('Активна', 'Active')}</span>
<div class="muted" style="font-size:14px;margin-top:4px">${esc(x.day)}, ${esc(x.slot)} · ${money(x.price)}/${T('міс', 'mo')} · ${esc(x.addr)}${x.skips ? ' · ' + T('пропущено доставок: ', 'skipped: ') + x.skips : ''}</div></div>
<div class="sub-actions"><button class="btn btn-ghost btn-sm" data-sub-act="skip">${T('Пропустити', 'Skip')}</button><button class="btn btn-ghost btn-sm" data-sub-act="pause">${x.status === 'paused' ? T('Відновити', 'Resume') : T('Призупинити', 'Pause')}</button><button class="btn btn-ghost btn-sm" data-sub-act="cancel">${T('Скасувати', 'Cancel')}</button></div></div>`).join('')
        : `<div class="card hero-empty"><div style="flex:1"><b>${T('Підписок поки немає', 'No subscriptions yet')}</b><div class="muted" style="font-size:14px;margin-top:2px">${T('З підпискою вода приходить за розкладом і дешевше на 7–13%.', 'With a subscription water arrives on schedule and costs 7–13% less.')}</div></div></div>`;
    }
    function renderAddrs() {
      const u = db.find(ME.id); const list = u.addresses || [];
      $('[data-addrs]').innerHTML = list.length ? list.map((a, i) => `<div class="card addr-card"><div class="strip-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0A6CFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></div><div style="flex:1"><b>${esc(a.label)}</b><div class="muted" style="font-size:14px">${esc(a.text)}</div></div>${a.zone ? `<span class="pill pill-blue">${T('Зона', 'Zone')} ${a.zone}</span>` : ''}<button class="del" data-addr-del="${i}">${T('Видалити', 'Delete')}</button></div>`).join('')
        : `<p class="muted" style="margin-bottom:12px">${T('Збережених адрес немає. Адреса з першого замовлення додасться автоматично.', 'No saved addresses. The address from your first order will be added automatically.')}</p>`;
    }
    function renderSettings() {
      const u = db.find(ME.id);
      $('[data-s-name]').value = u.name; $('[data-s-phone]').value = fmtPhone(u.phone); $('[data-s-email]').value = u.email || '';
      $('[data-s-remind]').classList.toggle('off', !u.remind);
    }
    const renderAll = () => { renderUser(); renderOrders(); renderSubs(); renderAddrs(); renderSettings(); };

    const show = (k) => {
      if (!$(`[data-cab-panel="${k}"]`)) k = 'overview';
      $$('[data-cab-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.cabPanel !== k));
      $$('[data-cab-tab]').forEach((t) => { const on = t.dataset.cabTab === k; t.classList.toggle('on', on); t.querySelector('svg').setAttribute('stroke', on ? '#0A6CFF' : '#5B6B82'); });
    };
    window.addEventListener('hashchange', () => { show(location.hash.slice(1)); window.scrollTo(0, 0); });
    window.addEventListener('storage', renderAll);   // зміни з інших вкладок (наприклад, статус з адмін-панелі)
    renderAll();
    show(location.hash.slice(1) || 'overview');

    document.addEventListener('click', (e) => {
      const rp = e.target.closest('[data-repeat]');
      if (rp) {
        const o = myOrders().find((x) => x.no === +rp.dataset.repeat);
        if (o) { Object.keys(o.items).forEach((id) => cart.add(id, o.items[id])); location.href = 'checkout.html'; }
        return;
      }
      const sa = e.target.closest('[data-sub-act]');
      if (sa) {
        const id = sa.closest('[data-sub]').dataset.sub; const subs = db.subs(); const x = subs.find((y) => y.id === id); if (!x) return;
        const act = sa.dataset.subAct;
        if (act === 'skip') { x.skips = (x.skips || 0) + 1; toast(T('Найближчу доставку пропущено', 'Next delivery skipped')); }
        if (act === 'pause') { x.status = x.status === 'paused' ? 'active' : 'paused'; toast(x.status === 'paused' ? T('Підписку призупинено', 'Subscription paused') : T('Підписку відновлено', 'Subscription resumed')); }
        if (act === 'cancel') { x.status = 'cancel'; toast(T('Підписку скасовано', 'Subscription cancelled')); }
        db.saveSubs(subs); renderSubs(); renderOrders();
        return;
      }
      const ad = e.target.closest('[data-addr-del]');
      if (ad) {
        const u = db.find(ME.id); const list = (u.addresses || []).slice(); list.splice(+ad.dataset.addrDel, 1);
        db.update(ME.id, { addresses: list }); renderAddrs(); toast(T('Адресу видалено', 'Address deleted'));
      }
    });
    const af = $('[data-addr-form]');
    af.addEventListener('submit', (e) => {
      e.preventDefault(); if (!validate(af)) return;
      const zb = $('[data-addr-zone]', af); const text = $('[data-a-text]', af).value.trim();
      const d = findDistrict(text);
      const u = db.find(ME.id);
      db.update(ME.id, { addresses: (u.addresses || []).concat([{ label: $('[data-a-label]', af).value.trim(), text, zone: d ? zoneInfo(d).zone : null }]) });
      af.reset(); if (zb) zb.classList.add('hidden'); renderAddrs(); toast(T('Адресу збережено', 'Address saved'));
    });
    const sf = $('[data-settings]');
    sf.addEventListener('submit', (e) => {
      e.preventDefault(); if (!validate(sf)) return;
      const phone = normPhone(clean($('[data-s-phone]').value));
      if (db.users().some((x) => x.id !== ME.id && x.phone === phone)) { $('[data-s-phone]').closest('.field').classList.add('invalid'); toast(T('Цей телефон уже використовується', 'This phone is already in use')); return; }
      db.update(ME.id, { name: $('[data-s-name]').value.trim(), phone, email: $('[data-s-email]').value.trim().toLowerCase(), remind: !$('[data-s-remind]').classList.contains('off') });
      renderUser(); renderSettings(); toast(T('Налаштування збережено', 'Settings saved'));
    });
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
  if (/^admin/.test(page || '')) {
    // доступ лише для адміністратора
    if (!ME || ME.role !== 'admin') { location.replace('login.html?next=admin'); return; }
    $$('[data-user-name]').forEach((e) => (e.textContent = ME.name));
    $$('[data-ava]').forEach((e) => (e.textContent = initials(ME.name)));
    $$('[data-soon]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); toast(T('Розділ буде доступний у CMS WordPress (ЛР5)', 'This section will be available in the WordPress CMS (lab 5)')); }));
    const real = db.orders();
    const demoSt = store.get('vd_demo_status', {});   // змінені статуси демо-замовлень
    const users = db.users();
    const zoneCell = (z) => z ? `<span class="pill" style="background:${{ 1: '#0A6CFF', 2: '#4FA3FF', 3: '#A8D2FF' }[z]}22;color:#0652CC">${T('Зона', 'Zone')} ${z}</span>` : '<span class="muted">—</span>';
    const today = new Date().toISOString().slice(0, 10);
    const todayN = real.filter((o) => new Date(o.created).toISOString().slice(0, 10) === today).length;
    $$('[data-today]').forEach((e) => (e.textContent = 86 + todayN));

    // дашборд: останні замовлення — спочатку реальні з сайту
    const recent = $('[data-dash-recent]');
    if (recent && real.length) {
      const rows = real.slice(0, 4).map((o) => { const st = STATUS[o.status]; return `<tr><td><b style="font-weight:600">№ ${o.no}</b></td><td>${esc(o.name)}</td><td>${esc(o.addr)}</td><td>${zoneCell(o.zone)}</td><td>${esc(o.slot)}</td><td><span class="pill ${st[1]}">${st[0]}</span></td><td style="font-weight:600">${money(o.total)}</td></tr>`; });
      const keep = $$('tr', recent).slice(0, Math.max(0, 4 - rows.length));
      recent.innerHTML = rows.join(''); keep.forEach((r) => recent.appendChild(r));
    }

    const otabs = $('[data-order-tabs]');
    if (otabs) {
      const tbody = $('[data-orders] tbody');
      $$('tr', tbody).forEach((r) => { r.dataset.demo = '1'; const st = demoSt[r.dataset.no]; if (st) { r.dataset.status = st; const sel = $('[data-status-select]', r); sel.value = st; sel.className = 'pill ' + STATUS[st][1]; } });
      const opts = (cur) => Object.keys(STATUS).map((k) => `<option value="${k}"${k === cur ? ' selected' : ''}>${STATUS[k][0]}</option>`).join('');
      tbody.insertAdjacentHTML('afterbegin', real.map((o) => {
        const u = o.userId ? users.find((x) => x.id === o.userId) : null;
        const d = new Date(o.created); const created = ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + ' ' + ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
        return `<tr data-status="${o.status}" data-no="${o.no}" data-real="1" style="background:#F5FAFF"><td><b style="font-weight:600">№ ${o.no}</b><div class="muted" style="font-size:12px">${created} · ${T('з сайту', 'web')}</div></td><td>${esc(o.name)}<div class="muted" style="font-size:12px">${esc(fmtPhone(o.phone))}${u ? '' : ' · ' + T('гість', 'guest')}</div></td><td>${esc(o.addr)}<div class="muted" style="font-size:12px">${fmtDate(o.date)}</div></td><td>${zoneCell(o.zone)}</td><td>${esc(o.slot)}</td><td>${esc(itemsText(o.items))}</td><td><select class="pill ${STATUS[o.status][1]}" data-status-select style="border:none;font-weight:600" aria-label="${T('Статус', 'Status')}">${opts(o.status)}</select></td><td style="font-weight:600">${money(o.total)}</td></tr>`;
      }).join(''));
      const rows = () => $$('tr', tbody);
      const counts = () => {
        const all = rows();
        $$('[data-status-tab]', otabs).forEach((t) => { const k = t.dataset.statusTab; $('[data-tab-count]', t).textContent = k === 'all' ? all.length : all.filter((r) => r.dataset.status === k).length; });
        $$('[data-new-count]').forEach((e) => (e.textContent = all.filter((r) => r.dataset.status === 'new').length));
      };
      const filter = () => {
        const st = $('.tab.on', otabs).dataset.statusTab;
        const q = ($('[data-adm-search]').value || '').toLowerCase();
        rows().forEach((r) => r.classList.toggle('hidden', !((st === 'all' || r.dataset.status === st) && r.textContent.toLowerCase().includes(q))));
      };
      single(otabs, '[data-status-tab]', filter);
      $('[data-adm-search]').addEventListener('input', filter);
      tbody.addEventListener('change', (e) => {
        const s = e.target.closest('[data-status-select]'); if (!s) return;
        const tr = s.closest('tr'); s.className = 'pill ' + STATUS[s.value][1]; tr.dataset.status = s.value;
        if (tr.dataset.real) { const all = db.orders(); const o = all.find((x) => x.no === +tr.dataset.no); if (o) { o.status = s.value; db.saveOrders(all); } }
        else { const m = store.get('vd_demo_status', {}); m[tr.dataset.no] = s.value; store.set('vd_demo_status', m); }
        counts(); toast(T('Статус замовлення змінено — клієнт бачить його в кабінеті', 'Order status updated — the customer sees it in their account'));
      });
      counts();
    } else {
      const demoNew = Object.keys(Object.assign({ 10481: 'new' }, demoSt)).filter((k) => (demoSt[k] || 'new') === 'new').length;
      $$('[data-new-count]').forEach((e) => (e.textContent = demoNew + real.filter((o) => o.status === 'new').length));
    }

    // редагування зони: значення зберігаються і застосовуються на сайті (зони, оформлення)
    const zf = $('[data-zone-form]');
    if (zf) {
      single($('[data-swatches]'), '[data-color]');
      const cfg = store.get('vd_zone_cfg', {});
      if (cfg[3]) $$('[data-zf]', zf).forEach((i) => { if (cfg[3][i.dataset.zf] != null) i.value = cfg[3][i.dataset.zf]; });
      if (cfg.edited) $('[data-zone-edited]').textContent = T('Змінено: ', 'Edited: ') + cfg.edited;
      zf.addEventListener('submit', (e) => {
        e.preventDefault(); if (!validate(zf)) return;
        const c = store.get('vd_zone_cfg', {}); c[3] = {};
        $$('[data-zf]', zf).forEach((i) => (c[3][i.dataset.zf] = +i.value));
        const d = new Date(); c.edited = ME.name + ', ' + d.toLocaleDateString('uk-UA') + ' ' + d.toTimeString().slice(0, 5);
        store.set('vd_zone_cfg', c); $('[data-zone-edited]').textContent = T('Змінено: ', 'Edited: ') + c.edited;
        toast(T('Зміни збережено — оновлено на сторінці «Зони доставки»', 'Changes saved — updated on the Delivery zones page'));
      });
      zf.addEventListener('reset', (e) => { e.preventDefault(); location.reload(); });   // «Скасувати» — повернути збережені значення
    }
  }
})();
