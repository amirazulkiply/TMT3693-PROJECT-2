/* ==========================================================================
   KrafBorneo — Editorial Storefront & Member 1-7 Standalone Prototype Engine
   Matches KrafBorneo-PROJECT visual design (Instrument Serif + DM Sans + 20 WebP)
   100% file:/// offline-compatible vanilla JavaScript
   ========================================================================== */
(function () {
  'use strict';

  var memoryStore = {};
  var store = {
    get: function (key, fallback) {
      try {
        var raw = window.localStorage.getItem('kb_editorial_' + key);
        return raw ? JSON.parse(raw) : fallback;
      } catch (e) {
        return Object.prototype.hasOwnProperty.call(memoryStore, key) ? memoryStore[key] : fallback;
      }
    },
    set: function (key, val) {
      memoryStore[key] = val;
      try { window.localStorage.setItem('kb_editorial_' + key, JSON.stringify(val)); } catch (e) { /* ignore */ }
    }
  };

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function rm(n) { return 'RM ' + Number(n || 0).toFixed(2); }

  var STATES = [
    'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
    'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
    'Kuala Lumpur', 'Labuan', 'Putrajaya'
  ];

  var CATEGORIES = [
    { id: 1, name: 'Heritage Textiles', short: 'Textiles' },
    { id: 2, name: 'Ethnic Beadwork', short: 'Beadwork' },
    { id: 3, name: 'Rattan, Bemban & Pandanus Weavings', short: 'Woven goods' },
    { id: 4, name: 'Borneo Wood Carvings & Home Decor', short: 'Wood carving' },
    { id: 5, name: 'Sarawak Pottery & Artisan Souvenirs', short: 'Pottery & gifts' }
  ];

  var TAGS = ['Woven', 'Gift', 'Home decor', 'Wearable', 'Wood', 'Ceramic'];

  var INITIAL_PRODUCTS = [
    { id: 1,  catId: 1, name: 'Iban Pua Kumbu Table Runner',                 price: 189.90, stock: 13, available: true, img: './assets/img/product-01.webp', tags: ['Woven', 'Home decor'],    desc: 'A narrow woven runner with repeating red and dark geometric forms, sized for a dining table.' },
    { id: 2,  catId: 1, name: 'Handwoven Cotton Pua Kumbu Wall Tapestry',    price: 420.00, stock: 14, available: true, img: './assets/img/product-02.webp', tags: ['Woven', 'Home decor'],    desc: 'A large cotton wall textile with an interlocking pattern and a soft fringed lower edge.' },
    { id: 3,  catId: 1, name: 'Sarawak Gold-Thread Songket Shawl',           price: 280.00, stock: 15, available: true, img: './assets/img/product-03.webp', tags: ['Woven', 'Wearable'],      desc: 'A draping shawl with fine gold-coloured threads running through the decorative borders.' },
    { id: 4,  catId: 1, name: 'Motif Engkeramba Cushion Cover Set',          price: 115.00, stock: 2,  available: true, img: './assets/img/product-04.webp', tags: ['Woven', 'Home decor'],    desc: 'Two removable cushion covers with a repeating motif for a sofa or reading corner.' },
    { id: 5,  catId: 2, name: 'Bidayuh Pangiah Ceremonial Bead Necklace',    price: 165.00, stock: 17, available: true, img: './assets/img/product-05.webp', tags: ['Gift', 'Wearable'],       desc: 'A layered bead necklace with contrasting bands and a fastening at the back.' },
    { id: 6,  catId: 2, name: 'Orang Ulu Tierra Beaded Collar',              price: 195.00, stock: 18, available: true, img: './assets/img/product-06.webp', tags: ['Gift', 'Wearable'],       desc: 'A broad beaded collar with a graduated edge and bands of colour around the neckline.' },
    { id: 7,  catId: 2, name: 'Rosette Multi-Strand Beaded Bracelet',        price: 45.00,  stock: 19, available: true, img: './assets/img/product-07.webp', tags: ['Gift', 'Wearable'],       desc: 'A light bracelet of multiple bead strands joined around a central rosette.' },
    { id: 8,  catId: 2, name: 'Hand-Stitched Beaded Lanyard & Cardholder',   price: 58.00,  stock: 20, available: true, img: './assets/img/product-08.webp', tags: ['Gift', 'Wearable'],       desc: 'A beaded strap paired with a compact card sleeve for daily use.' },
    { id: 9,  catId: 3, name: 'Penan Ajat Rattan Tote Basket',               price: 135.00, stock: 21, available: true, img: './assets/img/product-09.webp', tags: ['Woven', 'Gift'],          desc: 'A structured carry basket with contrasting bands of rattan and a pair of handles.' },
    { id: 10, catId: 3, name: 'Bemban Reed Geometric Floor Mat',             price: 210.00, stock: 22, available: true, img: './assets/img/product-10.webp', tags: ['Woven', 'Home decor'],    desc: 'A flat reed mat with geometric bands that rolls up for storage.' },
    { id: 11, catId: 3, name: 'Serikin Rattan Fruit & Bread Tray',           price: 68.00,  stock: 23, available: true, img: './assets/img/product-11.webp', tags: ['Woven', 'Home decor'],    desc: 'A shallow open tray with a reinforced woven rim for bread or whole fruit.' },
    { id: 12, catId: 3, name: 'Woven Mengkuang Laptop Sleeve',               price: 85.00,  stock: 24, available: true, img: './assets/img/product-12.webp', tags: ['Woven', 'Gift'],          desc: 'A slim woven sleeve with a folding top that covers and protects a laptop.' },
    { id: 13, catId: 4, name: 'Carved Rhinoceros Hornbill Figurine',         price: 245.00, stock: 25, available: true, img: './assets/img/product-13.webp', tags: ['Home decor', 'Wood'],     desc: 'A freestanding wooden bird carving with an arched bill and a polished base.' },
    { id: 14, catId: 4, name: 'Belian Hardwood Kenyalang Bookends',          price: 175.00, stock: 2,  available: true, img: './assets/img/product-14.webp', tags: ['Home decor', 'Wood'],     desc: 'Two wooden bookends with matching bird profiles for a small bookshelf.' },
    { id: 15, catId: 4, name: 'Orang Ulu Tree of Life Decorative Wall Plaque', price: 310.00, stock: 27, available: true, img: './assets/img/product-15.webp', tags: ['Home decor', 'Wood'],   desc: 'A carved wall panel with branching forms and a hanging point on the reverse.' },
    { id: 16, catId: 4, name: 'Engraved Belian Wood Coaster Set',            price: 62.00,  stock: 28, available: true, img: './assets/img/product-16.webp', tags: ['Gift', 'Wood'],           desc: 'A set of hardwood coasters with a shallow engraved border and smooth finish.' },
    { id: 17, catId: 5, name: 'Kuching Ethnic Motif Ceramic Vase',           price: 128.00, stock: 29, available: true, img: './assets/img/product-17.webp', tags: ['Home decor', 'Ceramic'],  desc: 'A rounded ceramic vase with a narrow neck and an incised decorative band.' },
    { id: 18, catId: 5, name: 'Terracotta Tribal Relief Coffee Mug Set',     price: 74.00,  stock: 30, available: true, img: './assets/img/product-18.webp', tags: ['Gift', 'Ceramic'],        desc: 'Two earth-toned ceramic mugs with raised patterns and comfortable handles.' },
    { id: 19, catId: 5, name: 'Miniature Sape Lutong Wooden Keepsake',       price: 149.00, stock: 31, available: true, img: './assets/img/product-19.webp', tags: ['Gift', 'Wood'],           desc: 'A display-sized miniature string instrument with a carved body and painted detail.' },
    { id: 20, catId: 5, name: 'Sarawak Heritage Corporate Gift Box',         price: 260.00, stock: 2,  available: true, img: './assets/img/product-20.webp', tags: ['Gift', 'Home decor'],     desc: 'A presentation box combining small craft objects for a corporate or personal gift.' }
  ];

  var INITIAL_ORDERS = [
    {
      id: 42, orderNumber: 'KB-000042', customerName: 'Siti Aminah binti Ali', email: 'member@krafborneo.test',
      address: 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak', postcode: '94300',
      paymentMethod: 'S Pay Global', status: 'Confirmed', createdAt: '2026-12-07 14:22',
      subtotal: 189.90, shipping: 8.00, total: 197.90,
      items: [{ productId: 1, catId: 1, name: 'Iban Pua Kumbu Table Runner', qty: 1, unitPriceSnapshot: 189.90 }],
      events: [{ status: 'Pending Payment', at: '2026-12-07 14:20' }, { status: 'Confirmed', at: '2026-12-07 14:22' }],
      emailLog: 'Order KB-000042 receipt dispatched to member@krafborneo.test (Status: Confirmed).'
    },
    {
      id: 41, orderNumber: 'KB-000041', customerName: 'Siti Aminah binti Ali', email: 'member@krafborneo.test',
      address: 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak', postcode: '94300',
      paymentMethod: 'FPX', status: 'Processing', createdAt: '2026-12-04 10:15',
      subtotal: 135.00, shipping: 8.00, total: 143.00,
      items: [{ productId: 9, catId: 3, name: 'Penan Ajat Rattan Tote Basket', qty: 1, unitPriceSnapshot: 135.00 }],
      events: [{ status: 'Pending Payment', at: '2026-12-04 10:12' }, { status: 'Confirmed', at: '2026-12-04 10:15' }, { status: 'Processing', at: '2026-12-05 09:00' }],
      emailLog: 'Status update (Processing) dispatched to member@krafborneo.test.'
    },
    {
      id: 38, orderNumber: 'KB-000038', customerName: 'Siti Aminah binti Ali', email: 'member@krafborneo.test',
      address: 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak', postcode: '94300',
      paymentMethod: 'FPX', status: 'Completed', createdAt: '2026-11-28 18:05',
      subtotal: 256.00, shipping: 8.00, total: 264.00,
      items: [{ productId: 17, catId: 5, name: 'Kuching Ethnic Motif Ceramic Vase', qty: 2, unitPriceSnapshot: 128.00 }],
      events: [{ status: 'Pending Payment', at: '2026-11-28 18:02' }, { status: 'Confirmed', at: '2026-11-28 18:05' }, { status: 'Processing', at: '2026-11-29 09:30' }, { status: 'Completed', at: '2026-12-01 16:40' }],
      emailLog: 'Order KB-000038 completed delivery confirmation sent.'
    },
    {
      id: 35, orderNumber: 'KB-000035', customerName: 'Siti Aminah binti Ali', email: 'member@krafborneo.test',
      address: 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak', postcode: '94300',
      paymentMethod: 'S Pay Global', status: 'Completed', createdAt: '2026-11-20 11:10',
      subtotal: 90.00, shipping: 8.00, total: 98.00,
      items: [{ productId: 7, catId: 2, name: 'Rosette Multi-Strand Beaded Bracelet', qty: 2, unitPriceSnapshot: 45.00 }],
      events: [{ status: 'Pending Payment', at: '2026-11-20 11:08' }, { status: 'Confirmed', at: '2026-11-20 11:10' }, { status: 'Processing', at: '2026-11-21 10:00' }, { status: 'Completed', at: '2026-11-23 15:10' }],
      emailLog: 'Order KB-000035 completed delivery confirmation sent.'
    }
  ];

  var INITIAL_AUDIT = [
    { id: 104, admin: 'admin@krafborneo.test', action: 'PRICE_CHANGE', target: 'Product #1 (Iban Pua Kumbu Table Runner)', oldVal: 'RM 199.00', newVal: 'RM 189.90', reason: 'Seasonal heritage launch adjustment', time: '2026-12-06 11:05' },
    { id: 103, admin: 'admin@krafborneo.test', action: 'STOCK_CHANGE', target: 'Product #14 (Belian Hardwood Bookends)', oldVal: '5', newVal: '2', reason: 'Exhibition stock count reconciliation', time: '2026-12-05 16:40' },
    { id: 102, admin: 'admin@krafborneo.test', action: 'ORDER_STATUS_CHANGE', target: 'Order KB-000041', oldVal: 'Confirmed', newVal: 'Processing', reason: 'Packed with protective craft wrapping', time: '2026-12-05 09:00' },
    { id: 101, admin: 'admin@krafborneo.test', action: 'ORDER_STATUS_CHANGE', target: 'Order KB-000038', oldVal: 'Processing', newVal: 'Completed', reason: 'Courier delivery confirmed', time: '2026-12-01 16:40' }
  ];

  var ALLOWED_TRANSITIONS = {
    'Pending Payment': ['Confirmed', 'Cancelled', 'Failed'],
    'Confirmed': ['Processing', 'Cancelled'],
    'Processing': ['Completed'],
    'Completed': [],
    'Cancelled': [],
    'Failed': []
  };

  var state = {
    role: store.get('role', 'guest'),
    user: store.get('user', {
      full_name: 'Siti Aminah binti Ali',
      email: 'member@krafborneo.test',
      contact_no: '0128765432',
      address: 'Lot 12, Jalan Muara Tuang, Kota Samarahan',
      postcode: '94300',
      city: 'Kota Samarahan',
      state: 'Sarawak',
      last_login_at: '2026-12-10 12:40'
    }),
    products: store.get('products', INITIAL_PRODUCTS),
    cart: store.get('cart', [{ productId: 1, qty: 1 }]),
    orders: store.get('orders', INITIAL_ORDERS),
    auditLogs: store.get('auditLogs', INITIAL_AUDIT)
  };

  function persist() {
    store.set('role', state.role);
    store.set('user', state.user);
    store.set('products', state.products);
    store.set('cart', state.cart);
    store.set('orders', state.orders);
    store.set('auditLogs', state.auditLogs);
  }

  function getProduct(id) { return state.products.find(function (p) { return p.id === Number(id); }); }
  function catShort(catId) { var c = CATEGORIES.find(function (x) { return x.id === Number(catId); }); return c ? c.short : 'Craft'; }
  function catFull(catId) { var c = CATEGORIES.find(function (x) { return x.id === Number(catId); }); return c ? c.name : 'Sarawak Craft'; }

  function showToast(msg) {
    var toast = document.querySelector('[data-cart-feedback]');
    if (!toast) return;
    toast.textContent = msg;
    toast.hidden = false;
    clearTimeout(showToast._t);
    showToast._t = setTimeout(function () { toast.hidden = true; }, 3200);
  }

  // ---- Field Validation (9-field brief rules) -------------------------------
  // Malaysian mobile: same steps as UserValidator::normalizePhone() in the PHP app
  function normalizePhone(v) {
    var d = v.trim().replace(/[ -]/g, '');
    d = d.replace(/^\+?60(?=1)/, '0');
    return /^01(1[0-9]{8}|[02-46-9][0-9]{7})$/.test(d) ? d : null;
  }

  var rules = {
    name: function (v) {
      v = v.trim();
      if (v.length < 3 || v.length > 100) return 'Full name must be 3 to 100 characters.';
      if (!/^[\p{L} '\-.@\/]+$/u.test(v)) return "Use letters, spaces and ' - . @ / only.";
      return '';
    },
    email: function (v) {
      v = v.trim();
      if (!v || v.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Enter a valid email address (up to 100 characters).';
      return '';
    },
    phone: function (v) {
      return normalizePhone(v) !== null ? '' : 'Enter a Malaysian mobile number, e.g. 012-876 5432, 011-2345 6789 or +60 12-876 5432.';
    },
    address: function (v) {
      v = v.trim();
      return (v.length >= 10 && v.length <= 200) ? '' : 'Address must be 10 to 200 characters.';
    },
    postcode: function (v) {
      return /^\d{5}$/.test(v.trim()) ? '' : 'Postcode must be exactly 5 digits.';
    },
    city: function (v) {
      return /^[\p{L} '\-.]{2,60}$/u.test(v.trim()) ? '' : 'Enter a city of 2 to 60 letters.';
    },
    state: function (v) {
      return STATES.indexOf(v) !== -1 ? '' : 'Select your state from the list.';
    },
    password: function (v) {
      if (v.length < 10 || v.length > 64) return 'Password must be 10 to 64 characters long.';
      if (!/[A-Z]/.test(v) || !/[a-z]/.test(v) || !/[0-9]/.test(v) || !/[^A-Za-z0-9\s]/.test(v)) {
        return 'Include uppercase, lowercase, a number and a special character.';
      }
      return '';
    },
    confirm: function (v, form) {
      var pw = form.querySelector('[data-rule="password"]');
      return pw && v === pw.value ? '' : 'The confirmation does not match the password.';
    },
    required: function (v) {
      return v.trim().length === 0 ? 'This field is required.' : '';
    }
  };

  function strength(v) {
    var s = 0;
    if (v.length >= 10) s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[a-z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9\s]/.test(v)) s++;
    return v.length === 0 ? 0 : s;
  }

  function validateField(input, form) {
    var rule = input.getAttribute('data-rule');
    if (!rule || !rules[rule]) return true;
    var msg = rules[rule](input.value, form);
    var box = input.closest('.field');
    var out = box ? box.querySelector('.error') : null;
    if (out) out.textContent = msg;
    if (msg) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
    return msg === '';
  }

  function validateForm(form) {
    var ok = true, first = null;
    form.querySelectorAll('[data-rule]').forEach(function (inp) {
      if (!validateField(inp, form)) { ok = false; if (!first) first = inp; }
    });
    if (first) first.focus();
    return ok;
  }

  function populateStates() {
    document.querySelectorAll('select[data-states]').forEach(function (sel) {
      if (sel.options.length > 1) return;
      var def = sel.getAttribute('data-default') || '';
      STATES.forEach(function (st) {
        var opt = document.createElement('option');
        opt.value = st; opt.textContent = st;
        if (st === def) opt.selected = true;
        sel.appendChild(opt);
      });
    });
  }

  // ---- Cart & Postcode Shipping Logic ---------------------------------------
  function cartCount() { return state.cart.reduce(function (s, i) { return s + i.qty; }, 0); }
  function cartSubtotal() {
    return state.cart.reduce(function (sum, item) {
      var p = getProduct(item.productId);
      return p ? sum + p.price * item.qty : sum;
    }, 0);
  }

  function updateCart(productId, delta) {
    var p = getProduct(productId);
    if (!p) return { ok: false, message: 'Piece not found.' };
    if (!p.available || p.stock <= 0) return { ok: false, message: 'HTTP 422: "' + p.name + '" is currently out of stock.' };
    var existing = state.cart.find(function (c) { return c.productId === p.id; });
    var nextQty = (existing ? existing.qty : 0) + delta;
    if (nextQty <= 0) {
      state.cart = state.cart.filter(function (c) { return c.productId !== p.id; });
      persist(); refreshAll();
      return { ok: true, message: 'Removed "' + p.name + '" from your bag.' };
    }
    if (nextQty > 10) return { ok: false, message: 'HTTP 422 (Rule #5): Maximum 10 units per craft piece in one order.' };
    if (nextQty > p.stock) return { ok: false, message: 'HTTP 422 (Stock cap): Only ' + p.stock + ' unit(s) left in stock.' };
    if (existing) existing.qty = nextQty;
    else state.cart.push({ productId: p.id, qty: nextQty });
    persist(); refreshAll();
    return { ok: true, message: 'Added "' + p.name + '" to your bag (' + nextQty + ').' };
  }

  function shippingFor(postcode, subtotal) {
    var clean = String(postcode || '').trim();
    if (subtotal > 350) return { fee: 0, label: 'Free delivery (order over RM 350)' };
    if (!/^\d{5}$/.test(clean)) return { fee: 8, label: 'Check 5-digit postcode' };
    var num = parseInt(clean, 10);
    if (num >= 93000 && num <= 98859) return { fee: 8, label: 'Within Sarawak' };
    if (num >= 87000 && num <= 91999) return { fee: 18, label: 'Sabah & Labuan' };
    return { fee: 25, label: 'Peninsular Malaysia' };
  }

  // ---- Shared Masthead, Account Menu & Slide-out Bag Drawer -----------------
  function productCardHtml(p) {
    return '<article class="product-card" data-product-id="' + p.id + '">'
      + '<a class="card-picture" href="./product.html?id=' + p.id + '" aria-label="View ' + esc(p.name) + '">'
      + '<img src="' + esc(p.img) + '" alt="' + esc(p.name) + '" loading="lazy" width="540" height="475">'
      + '</a>'
      + '<div class="product-card-body">'
      + '<a class="card-category" href="./catalog.html?category=' + p.catId + '">' + esc(catShort(p.catId)) + '</a>'
      + '<h3><a href="./product.html?id=' + p.id + '">' + esc(p.name) + '</a></h3>'
      + '<p class="card-price">' + rm(p.price) + '</p>'
      + '<div class="quick-add"><button type="button" data-quick-add="' + p.id + '" aria-label="Add ' + esc(p.name) + ' to bag"' + (!p.available || p.stock <= 0 ? ' disabled' : '') + '><span aria-hidden="true">+</span></button></div>'
      + '</div></article>';
  }

  function wireQuickAdd(root) {
    (root || document).querySelectorAll('[data-quick-add]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var res = updateCart(Number(btn.getAttribute('data-quick-add')), 1);
        showToast(res.message);
        if (res.ok) openBagDrawer();
      });
    });
  }

  function renderHeader() {
    document.querySelectorAll('[data-set-role]').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-set-role') === state.role);
    });
    var roleText = document.getElementById('proto-role-label');
    if (roleText) {
      roleText.textContent = state.role === 'admin' ? 'Admin (admin@krafborneo.test)' : state.role === 'member' ? 'Member (' + state.user.full_name + ')' : 'Public guest';
    }
    document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = String(cartCount()); });
    document.querySelectorAll('[data-admin-nav-link]').forEach(function (el) {
      el.hidden = (state.role !== 'admin');
    });

    var slot = document.getElementById('header-account-slot');
    if (slot) {
      if (state.role === 'guest') {
        slot.innerHTML = '<a href="./login.html" class="header-control login-link" aria-label="Sign in"><i class="icon-person" aria-hidden="true"></i><span class="control-label">Sign in</span></a>';
      } else {
        slot.innerHTML = '<details class="account-menu"><summary class="header-control" aria-label="Account menu"><i class="icon-person" aria-hidden="true"></i><span class="control-label">Account</span></summary>'
          + '<div class="account-drop"><a href="./dashboard.html">My dashboard</a><a href="./profile.html">My profile</a><a href="./orders.html">My orders</a>'
          + (state.role === 'admin' ? '<a href="./admin.html">Shop overview</a>' : '')
          + '<button type="button" id="btn-header-signout">Sign out</button></div></details>';
        var so = document.getElementById('btn-header-signout');
        if (so) so.addEventListener('click', function () { state.role = 'guest'; persist(); window.location.href = './index.html'; });
      }
    }
  }

  function renderBagDrawer() {
    var dlg = document.querySelector('[data-cart-drawer]');
    if (!dlg) return;
    var status = dlg.querySelector('[data-drawer-status]');
    var ul = dlg.querySelector('[data-drawer-lines]');
    var summary = dlg.querySelector('[data-drawer-summary]');
    var browse = dlg.querySelector('[data-drawer-browse]');
    var totalEl = dlg.querySelector('[data-drawer-total]');

    if (state.cart.length === 0) {
      status.textContent = 'Your bag is empty.';
      ul.innerHTML = '';
      summary.hidden = true;
      browse.hidden = false;
      return;
    }
    status.textContent = cartCount() + ' item' + (cartCount() === 1 ? '' : 's') + ' in your bag';
    browse.hidden = true;
    summary.hidden = false;
    totalEl.textContent = rm(cartSubtotal());
    ul.innerHTML = state.cart.map(function (it) {
      var p = getProduct(it.productId);
      if (!p) return '';
      return '<li><img src="' + esc(p.img) + '" alt="" width="56" height="64">'
        + '<div><strong>' + esc(p.name) + '</strong><small>Qty ' + it.qty + ' × ' + rm(p.price) + '</small></div>'
        + '<span>' + rm(p.price * it.qty) + '</span></li>';
    }).join('');
  }

  function openBagDrawer() {
    var dlg = document.querySelector('[data-cart-drawer]');
    if (!dlg) return;
    renderBagDrawer();
    if (typeof dlg.showModal === 'function' && !dlg.open) dlg.showModal();
  }

  // ---- Page Renderers -------------------------------------------------------
  function renderHome() {
    var grid = document.getElementById('home-picks-grid');
    if (!grid) return;
    var pickIds = [1, 5, 9, 13];
    grid.innerHTML = pickIds.map(function (id) {
      var p = getProduct(id);
      return p ? productCardHtml(p) : '';
    }).join('');
    wireQuickAdd(grid);
  }

  var catState = { q: '', category: '', min: '', max: '', tag: '', sort: 'featured', page: 1, perPage: 8 };

  function renderCatalog() {
    var grid = document.getElementById('catalog-grid');
    if (!grid) return;
    var filtered = state.products.filter(function (p) {
      if (catState.category && p.catId !== Number(catState.category)) return false;
      if (catState.q && (p.name + ' ' + p.desc + ' ' + catFull(p.catId)).toLowerCase().indexOf(catState.q.toLowerCase()) === -1) return false;
      if (catState.min !== '' && p.price < Number(catState.min)) return false;
      if (catState.max !== '' && p.price > Number(catState.max)) return false;
      if (catState.tag && p.tags.indexOf(catState.tag) === -1) return false;
      return true;
    });

    if (catState.sort === 'price_asc') filtered.sort(function (a, b) { return a.price - b.price; });
    else if (catState.sort === 'price_desc') filtered.sort(function (a, b) { return b.price - a.price; });
    else if (catState.sort === 'name') filtered.sort(function (a, b) { return a.name.localeCompare(b.name); });

    var total = filtered.length;
    var pages = Math.max(1, Math.ceil(total / catState.perPage));
    if (catState.page > pages) catState.page = pages;
    var startIdx = (catState.page - 1) * catState.perPage;
    var slice = filtered.slice(startIdx, startIdx + catState.perPage);

    var countEl = document.getElementById('catalog-result-count');
    if (countEl) {
      countEl.textContent = total
        ? 'Showing ' + (startIdx + 1) + '–' + (startIdx + slice.length) + ' of ' + total + ' pieces' + (catState.q ? ' for “' + catState.q + '”' : '')
        : '0 matching pieces';
    }
    var emptyEl = document.getElementById('catalog-empty');
    if (emptyEl) emptyEl.hidden = total > 0;
    grid.innerHTML = slice.map(productCardHtml).join('');
    wireQuickAdd(grid);

    var pagEl = document.getElementById('catalog-pagination');
    if (pagEl) {
      if (pages <= 1) { pagEl.innerHTML = ''; return; }
      var html = '';
      for (var i = 1; i <= pages; i++) {
        html += '<a href="#results" data-pg="' + i + '"' + (i === catState.page ? ' aria-current="page"' : '') + '>' + i + '</a>';
      }
      pagEl.innerHTML = html;
      pagEl.querySelectorAll('[data-pg]').forEach(function (a) {
        a.addEventListener('click', function (ev) {
          ev.preventDefault();
          catState.page = Number(a.getAttribute('data-pg'));
          renderCatalog();
        });
      });
    }
  }

  function initCatalog() {
    var form = document.getElementById('catalog-filter-form');
    if (!form) return;
    var params = new URLSearchParams(window.location.search);
    if (params.get('category')) { catState.category = params.get('category'); form.category.value = catState.category; }
    if (params.get('tag')) { catState.tag = params.get('tag'); form.tag.value = catState.tag; }

    function apply() {
      catState.q = form.q.value.trim();
      catState.category = form.category.value;
      catState.min = form.min.value;
      catState.max = form.max.value;
      catState.tag = form.tag.value;
      catState.sort = form.sort.value;
      catState.page = 1;
      renderCatalog();
    }
    form.addEventListener('submit', function (ev) { ev.preventDefault(); apply(); });
    form.addEventListener('change', apply);
    form.q.addEventListener('input', apply);
    var resetBtn = document.getElementById('catalog-reset-link');
    if (resetBtn) {
      resetBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        form.reset();
        catState = { q: '', category: '', min: '', max: '', tag: '', sort: 'featured', page: 1, perPage: 8 };
        renderCatalog();
      });
    }
    renderCatalog();
  }

  function renderProductDetail() {
    var root = document.getElementById('product-detail-root');
    if (!root) return;
    var params = new URLSearchParams(window.location.search);
    var p = getProduct(params.get('id') || 1) || state.products[0];
    document.title = p.name + ' · KrafBorneo';

    var crumbCat = document.getElementById('pd-crumb-cat');
    if (crumbCat) { crumbCat.textContent = catShort(p.catId); crumbCat.href = './catalog.html?category=' + p.catId; }

    root.innerHTML = '<div class="detail-picture"><img src="' + esc(p.img) + '" width="760" height="760" alt="' + esc(p.name) + '"></div>'
      + '<div class="detail-copy">'
      + '<p class="kicker"><span class="tiny-line"></span>' + esc(catShort(p.catId)) + '</p>'
      + '<h1>' + esc(p.name) + '</h1>'
      + '<p class="detail-price">' + rm(p.price) + '</p>'
      + '<p>' + esc(p.desc) + '</p>'
      + '<p class="availability">' + (p.available && p.stock > 0 ? p.stock + ' in stock' : 'Out of stock') + '</p>'
      + '<form id="pd-buy-form" class="buy-form">'
      + '<label>Quantity <input name="quantity" type="number" value="1" min="1" max="' + Math.min(10, Math.max(1, p.stock)) + '" step="1" required></label>'
      + '<button type="submit" class="btn"' + (!p.available || p.stock <= 0 ? ' disabled' : '') + '>Add to bag <i class="icon-bag" aria-hidden="true"></i></button>'
      + '</form>'
      + '<div class="tag-list">' + p.tags.map(function (t) { return '<a href="./catalog.html?tag=' + encodeURIComponent(t) + '">' + esc(t) + '</a>'; }).join('') + '</div>'
      + '<details class="delivery-note"><summary>Delivery &amp; shipping</summary><p>Within Sarawak RM 8, Sabah and Labuan RM 18, and Peninsular Malaysia RM 25. Orders over RM 350 qualify for free shipping.</p></details>'
      + '</div>';

    var buyForm = document.getElementById('pd-buy-form');
    if (buyForm) {
      buyForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var qty = parseInt(buyForm.quantity.value, 10) || 1;
        var res = updateCart(p.id, qty);
        showToast(res.message);
        if (res.ok) openBagDrawer();
      });
    }

    var relGrid = document.getElementById('related-grid');
    if (relGrid) {
      var relTitle = document.getElementById('related-title');
      var relLink = document.getElementById('related-link');
      if (relTitle) relTitle.textContent = 'More ' + catShort(p.catId).toLowerCase();
      if (relLink) relLink.href = './catalog.html?category=' + p.catId;
      var related = state.products.filter(function (x) { return x.catId === p.catId && x.id !== p.id; }).slice(0, 3);
      relGrid.innerHTML = related.map(productCardHtml).join('');
      wireQuickAdd(relGrid);
    }
  }

  function renderCartPage() {
    var page = document.querySelector('[data-cart-page]');
    if (!page) return;
    var emptyEl = page.querySelector('[data-empty-bag]');
    var filledEl = page.querySelector('[data-filled-bag]');
    var linesEl = document.getElementById('bag-lines-list');
    var errEl = page.querySelector('[data-cart-error]');

    if (state.cart.length === 0) {
      emptyEl.hidden = false; filledEl.hidden = true; return;
    }
    emptyEl.hidden = true; filledEl.hidden = false;
    document.querySelector('[data-bag-count]').textContent = String(cartCount());
    document.querySelector('[data-bag-total]').textContent = rm(cartSubtotal());
    var guestNote = document.getElementById('cart-guest-note');
    if (guestNote) guestNote.hidden = (state.role !== 'guest');

    linesEl.innerHTML = state.cart.map(function (it) {
      var p = getProduct(it.productId);
      if (!p) return '';
      var maxQ = Math.min(10, p.stock);
      return '<article class="bag-line">'
        + '<img src="' + esc(p.img) + '" alt="" width="100" height="110">'
        + '<div class="bag-description">'
        + '<span class="small-label">' + esc(catFull(p.catId)) + '</span>'
        + '<h2>' + esc(p.name) + '</h2>'
        + '<p>' + rm(p.price) + ' each · ' + p.stock + ' in stock</p>'
        + '<div class="bag-actions">'
        + '<div class="quantity-stepper">'
        + '<button type="button" data-bag-delta="-1" data-pid="' + p.id + '"' + (it.qty <= 1 ? ' disabled' : '') + '>−</button>'
        + '<span>' + it.qty + '</span>'
        + '<button type="button" data-bag-delta="1" data-pid="' + p.id + '"' + (it.qty >= maxQ ? ' disabled' : '') + '>+</button>'
        + '</div>'
        + '<button type="button" class="text-action" data-bag-remove="' + p.id + '">Remove</button>'
        + '</div></div>'
        + '<strong>' + rm(p.price * it.qty) + '</strong></article>';
    }).join('');

    linesEl.querySelectorAll('[data-bag-delta]').forEach(function (b) {
      b.addEventListener('click', function () {
        var res = updateCart(Number(b.getAttribute('data-pid')), Number(b.getAttribute('data-bag-delta')));
        if (!res.ok && errEl) { errEl.textContent = res.message; errEl.hidden = false; }
        else if (errEl) { errEl.hidden = true; }
      });
    });
    linesEl.querySelectorAll('[data-bag-remove]').forEach(function (b) {
      b.addEventListener('click', function () {
        var pid = Number(b.getAttribute('data-bag-remove'));
        state.cart = state.cart.filter(function (c) { return c.productId !== pid; });
        persist(); refreshAll();
      });
    });

    var coLink = document.getElementById('cart-checkout-btn');
    if (coLink) {
      coLink.onclick = function (ev) {
        if (state.role === 'guest') {
          ev.preventDefault();
          showToast('Sign in or register before checking out.');
          setTimeout(function () { window.location.href = './login.html'; }, 700);
        }
      };
    }
  }

  function renderCheckoutPage() {
    var root = document.getElementById('checkout-root');
    if (!root) return;
    var guestBox = document.getElementById('co-guest-box');
    var emptyBox = document.getElementById('co-empty-box');
    var grid = document.getElementById('co-grid');
    if (state.role === 'guest') {
      guestBox.hidden = false; emptyBox.hidden = true; grid.hidden = true; return;
    }
    guestBox.hidden = true;
    if (state.cart.length === 0) {
      emptyBox.hidden = false; grid.hidden = true; return;
    }
    emptyBox.hidden = true; grid.hidden = false;

    document.getElementById('co-deliver-address').innerHTML =
      '<strong>' + esc(state.user.full_name) + '</strong><br>'
      + esc(state.user.address) + '<br>'
      + esc(state.user.postcode + ' ' + state.user.city + ', ' + state.user.state) + '<br>'
      + esc(state.user.contact_no);

    var sub = cartSubtotal();
    var ship = shippingFor(state.user.postcode, sub);
    document.getElementById('co-lines').innerHTML = state.cart.map(function (it) {
      var p = getProduct(it.productId);
      return p ? '<li><span>' + it.qty + ' × ' + esc(p.name) + '</span><strong>' + rm(p.price * it.qty) + '</strong></li>' : '';
    }).join('');
    document.getElementById('co-subtotal').textContent = rm(sub);
    document.getElementById('co-shipping').textContent = rm(ship.fee);
    document.getElementById('co-total').textContent = rm(sub + ship.fee);

    var form = document.getElementById('checkout-pay-form');
    if (form && !form.dataset.wired) {
      form.dataset.wired = '1';
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var err = document.getElementById('co-error');
        var method = form.method.value;
        var outcome = form.payment.value;
        if (outcome === 'decline') {
          err.textContent = 'Simulated payment declined (Transaction rolled back cleanly — zero stock deducted and items remain in your bag).';
          err.hidden = false;
          return;
        }
        var curSub = cartSubtotal();
        var curShip = shippingFor(state.user.postcode, curSub);
        var items = state.cart.map(function (c) {
          var p = getProduct(c.productId);
          p.stock = Math.max(0, p.stock - c.qty);
          if (p.stock === 0) p.available = false;
          return { productId: p.id, catId: p.catId, name: p.name, qty: c.qty, unitPriceSnapshot: p.price };
        });
        var nextId = state.orders.reduce(function (m, o) { return Math.max(m, o.id); }, 42) + 1;
        var status = outcome === 'pending' ? 'Pending Payment' : 'Confirmed';
        state.orders.unshift({
          id: nextId,
          orderNumber: 'KB-' + String(nextId).padStart(6, '0'),
          customerName: state.user.full_name,
          email: state.user.email,
          address: state.user.address + ', ' + state.user.postcode + ' ' + state.user.city + ', ' + state.user.state,
          postcode: state.user.postcode,
          paymentMethod: method,
          status: status,
          createdAt: '2026-12-10 13:05',
          subtotal: curSub,
          shipping: curShip.fee,
          total: curSub + curShip.fee,
          items: items,
          events: [{ status: 'Pending Payment', at: '2026-12-10 13:05' }].concat(status === 'Confirmed' ? [{ status: 'Confirmed', at: '2026-12-10 13:05' }] : []),
          emailLog: 'Receipt KB-' + String(nextId).padStart(6, '0') + ' sent via ' + method + ' (' + status + ').'
        });
        state.cart = [];
        persist();
        window.location.href = './orders.html';
      });
    }
  }

  function renderOrdersPage() {
    var listEl = document.getElementById('orders-list');
    var recEl = document.getElementById('order-receipt-root');
    if (!listEl || !recEl) return;
    var selected = 0;

    function drawReceipt(idx) {
      selected = idx;
      var o = state.orders[idx];
      if (!o) return;
      recEl.innerHTML = '<div class="receipt-heading"><div><span class="small-label">KrafBorneo / Order record</span>'
        + '<h2 class="page-heading" style="margin:0;">' + esc(o.orderNumber) + '</h2></div>'
        + '<button type="button" class="btn btn-secondary no-print" id="btn-print-order">Print / Save PDF</button></div>'
        + '<p>' + esc(o.createdAt) + ' MYT · <strong>' + esc(o.status) + '</strong> · ' + esc(o.paymentMethod) + '</p>'
        + '<div class="purchase-grid">'
        + '<section class="panel checkout-card"><h2>Order receipt</h2>'
        + '<ul class="receipt-lines">' + o.items.map(function (it) {
            return '<li><span>' + esc(it.name) + '<br><small>' + it.qty + ' × ' + rm(it.unitPriceSnapshot) + '</small></span><strong>' + rm(it.qty * it.unitPriceSnapshot) + '</strong></li>';
          }).join('') + '</ul>'
        + '<dl class="money-list"><div><dt>Subtotal</dt><dd>' + rm(o.subtotal) + '</dd></div>'
        + '<div><dt>Delivery</dt><dd>' + rm(o.shipping) + '</dd></div>'
        + '<div class="total"><dt>Order total</dt><dd>' + rm(o.total) + '</dd></div></dl>'
        + '<h3>Delivery address</h3><p>' + esc(o.customerName) + '<br>' + esc(o.address) + '</p>'
        + '<small>Simulated transaction. All amounts in Malaysian ringgit.</small></section>'
        + '<aside class="panel checkout-card"><h2>Order timeline</h2>'
        + '<ol class="timeline">' + o.events.map(function (ev) { return '<li><strong>' + esc(ev.status) + '</strong><br><small>' + esc(ev.at) + '</small></li>'; }).join('') + '</ol>'
        + '<h3>Email notifications</h3>'
        + '<details class="notice-details no-print" open><summary>' + esc(o.orderNumber) + ' · Logged</summary><p>' + esc(o.email) + '</p><pre>' + esc(o.emailLog) + '</pre></details>'
        + '</aside></div>';
      var pb = document.getElementById('btn-print-order');
      if (pb) pb.onclick = function () { window.print(); };
    }

    function drawList() {
      listEl.innerHTML = state.orders.map(function (o, idx) {
        var unitCount = o.items.reduce(function (s, i) { return s + i.qty; }, 0);
        return '<li class="panel"><div><a href="#receipt" data-pick-ord="' + idx + '"><strong>Order ' + esc(o.orderNumber) + '</strong></a>'
          + '<p>' + esc(o.createdAt.slice(0, 10)) + ' · ' + unitCount + ' unit' + (unitCount === 1 ? '' : 's') + '</p></div>'
          + '<span class="order-status">' + esc(o.status) + '</span><strong>' + rm(o.total) + '</strong></li>';
      }).join('');
      listEl.querySelectorAll('[data-pick-ord]').forEach(function (a) {
        a.addEventListener('click', function (ev) {
          ev.preventDefault();
          drawReceipt(Number(a.getAttribute('data-pick-ord')));
        });
      });
    }
    drawList();
    drawReceipt(selected);
  }

  // ---- Auth, Dashboard & Profile Pages --------------------------------------
  function renderDashboard() {
    var box = document.getElementById('dash-details');
    var guard = document.getElementById('dash-guard');
    var card = document.getElementById('dash-card');
    if (!box) return;
    if (state.role === 'guest') { guard.hidden = false; card.hidden = true; return; }
    guard.hidden = true; card.hidden = false;
    document.getElementById('dash-name').textContent = 'Hello, ' + (state.role === 'admin' ? 'KrafBorneo Administrator' : state.user.full_name);
    box.innerHTML = '<dt>Email</dt><dd>' + esc(state.role === 'admin' ? 'admin@krafborneo.test' : state.user.email) + '</dd>'
      + '<dt>Mobile</dt><dd>' + esc(state.user.contact_no) + '</dd>'
      + '<dt>Delivery address</dt><dd>' + esc(state.user.address + ', ' + state.user.postcode + ' ' + state.user.city + ', ' + state.user.state) + '</dd>'
      + '<dt>Account type</dt><dd>' + esc(state.role === 'admin' ? 'Administrator' : 'Registered Member') + '</dd>'
      + '<dt>Last sign-in</dt><dd>' + esc(state.user.last_login_at) + '</dd>';
  }

  function renderProfile() {
    var form = document.getElementById('profile-form');
    var guard = document.getElementById('prof-guard');
    var card = document.getElementById('prof-card');
    if (!form) return;
    if (state.role === 'guest') { guard.hidden = false; card.hidden = true; return; }
    guard.hidden = true; card.hidden = false;
    var em = document.getElementById('prof-email-label');
    if (em) em.textContent = state.user.email;
    form.full_name.value = state.user.full_name;
    form.contact_no.value = state.user.contact_no;
    form.address.value = state.user.address;
    form.postcode.value = state.user.postcode;
    form.city.value = state.user.city;
    form.state.value = state.user.state;
  }

  // ---- View password: Show / Hide button inside every password box (same as public/assets/js/auth.js)
  function setPasswordVisible(wrap, visible) {
    var input = wrap.querySelector('input');
    var button = wrap.querySelector('.pw-toggle');
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'Hide' : 'Show';
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
  }

  function hidePasswords(root) {
    root.querySelectorAll('.pw-wrap').forEach(function (wrap) { setPasswordVisible(wrap, false); });
  }

  function initPasswordToggles() {
    document.querySelectorAll('form[data-validate] input[type="password"]').forEach(function (input) {
      var wrap = document.createElement('div');
      wrap.className = 'pw-wrap';
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'pw-toggle';
      button.setAttribute('aria-controls', input.id);
      wrap.appendChild(button);
      setPasswordVisible(wrap, false);
      button.addEventListener('click', function () { setPasswordVisible(wrap, input.type === 'password'); });
    });
  }

  function initAuthForms() {
    var loginFails = 0;
    initPasswordToggles();
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
      form.querySelectorAll('[data-rule]').forEach(function (inp) {
        inp.addEventListener('blur', function () { if (inp.value !== '') validateField(inp, form); });
        inp.addEventListener('input', function () { if (inp.getAttribute('aria-invalid') === 'true') validateField(inp, form); });
      });
      var meter = form.querySelector('[data-meter]');
      var pw = form.querySelector('[data-rule="password"]');
      if (meter && pw) {
        pw.addEventListener('input', function () {
          var s = strength(pw.value);
          meter.setAttribute('data-level', String(s));
        });
      }
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!validateForm(form)) return;
        hidePasswords(form);
        var mode = form.getAttribute('data-validate');
        if (mode === 'register') {
          state.user = {
            full_name: form.full_name.value.trim(),
            email: form.email.value.trim().toLowerCase(),
            contact_no: normalizePhone(form.contact_no.value),   // stored as 0128765432, like the server
            address: form.address.value.trim(),
            postcode: form.postcode.value.trim(),
            city: form.city.value.trim(),
            state: form.state.value,
            last_login_at: 'Just now'
          };
          state.role = 'member';
          persist();
          window.location.href = './dashboard.html';
        } else if (mode === 'login') {
          var errBox = document.getElementById('login-error-box');
          if (loginFails >= 5) {
            if (errBox) { errBox.textContent = 'HTTP 429 (LoginThrottle): Too many failed attempts. Please wait 15 minutes and try again.'; errBox.hidden = false; }
            return;
          }
          var email = form.email.value.trim().toLowerCase();
          state.role = email.indexOf('admin') !== -1 ? 'admin' : 'member';
          if (state.role === 'member') state.user.email = email;
          persist();
          window.location.href = state.role === 'admin' ? './admin.html' : './dashboard.html';
        } else if (mode === 'profile') {
          state.user.full_name = form.full_name.value.trim();
          state.user.contact_no = normalizePhone(form.contact_no.value);
          state.user.address = form.address.value.trim();
          state.user.postcode = form.postcode.value.trim();
          state.user.city = form.city.value.trim();
          state.user.state = form.state.value;
          persist();
          renderHeader();
          var pf = document.getElementById('prof-flash');
          if (pf) { pf.textContent = 'Your profile has been updated.'; pf.hidden = false; }
        } else if (mode === 'password') {
          form.reset();
          if (meter) meter.setAttribute('data-level', '0');
          var pf2 = document.getElementById('prof-flash');
          if (pf2) { pf2.textContent = 'Your password has been changed and your session ID was regenerated.'; pf2.hidden = false; }
        }
      });
    });

    document.querySelectorAll('[data-fill-login]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var f = document.getElementById('login-form');
        if (!f) return;
        if (btn.getAttribute('data-fill-login') === 'admin') { f.email.value = 'admin@krafborneo.test'; f.password.value = 'Kraf@Admin2026'; }
        else { f.email.value = 'member@krafborneo.test'; f.password.value = 'Kraf@Sarawak2026'; }
      });
    });
    var simLock = document.querySelector('[data-sim-lockout]');
    var resetLock = document.querySelector('[data-reset-lockout]');
    if (simLock) {
      simLock.addEventListener('click', function () {
        loginFails = 5;
        var errBox = document.getElementById('login-error-box');
        if (errBox) { errBox.textContent = 'HTTP 429 (LoginThrottle): 5 failed logins locked this email and IP for 15 minutes.'; errBox.hidden = false; }
      });
    }
    if (resetLock) {
      resetLock.addEventListener('click', function () {
        loginFails = 0;
        var errBox = document.getElementById('login-error-box');
        if (errBox) errBox.hidden = true;
      });
    }
  }

  // ---- Admin Dashboard (Matches KrafBorneo-PROJECT admin-dashboard.png) -----
  function renderAdmin() {
    var guard = document.getElementById('admin-403');
    var shell = document.getElementById('admin-shell');
    if (!guard || !shell) return;
    if (state.role !== 'admin') {
      guard.hidden = false; shell.hidden = true;
      var sw = document.getElementById('btn-admin-switch');
      if (sw) sw.onclick = function () { state.role = 'admin'; persist(); refreshAll(); };
      return;
    }
    guard.hidden = true; shell.hidden = false;

    var fCat = document.getElementById('adm-f-cat');
    var fSt = document.getElementById('adm-f-status');

    function paintAnalytics() {
      var cVal = fCat ? fCat.value : '';
      var sVal = fSt ? fSt.value : '';
      var matched = state.orders.filter(function (o) {
        if (sVal && o.status !== sVal) return false;
        if (cVal) return o.items.some(function (it) { return catFull(it.catId) === cVal; });
        return true;
      });

      var totalSales = 0;
      var byCatMap = {};
      var byDateMap = {};
      var byStatusMap = {};
      matched.forEach(function (o) {
        byStatusMap[o.status] = (byStatusMap[o.status] || 0) + 1;
        if (o.status === 'Cancelled' || o.status === 'Failed' || o.status === 'Pending Payment') return;
        var day = o.createdAt.slice(0, 10);
        o.items.forEach(function (it) {
          var cname = catFull(it.catId);
          if (cVal && cname !== cVal) return;
          var line = it.qty * it.unitPriceSnapshot;
          totalSales += line;
          byCatMap[cname] = (byCatMap[cname] || 0) + line;
          byDateMap[day] = (byDateMap[day] || 0) + line;
        });
      });

      var lowItems = state.products.filter(function (p) { return p.stock <= 5; }).sort(function (a, b) { return a.stock - b.stock; });
      document.querySelector('[data-kpi="sales"]').textContent = rm(totalSales);
      document.querySelector('[data-kpi="tx"]').textContent = String(matched.length);
      document.querySelector('[data-kpi="members"]').textContent = '14';
      document.querySelector('[data-kpi="products"]').textContent = String(state.products.length);
      document.querySelector('[data-kpi="low"]').textContent = String(lowItems.length);

      // 1. Horizontal green bars (Sales by category)
      var catRows = Object.keys(byCatMap).map(function (k) { return { label: k, val: byCatMap[k] }; }).sort(function (a, b) { return b.val - a.val; });
      var catTarget = document.querySelector('[data-chart="by_category"]');
      var catBody = document.querySelector('[data-series="by_category"]');
      catTarget.innerHTML = ''; catBody.innerHTML = '';
      if (!catRows.length) {
        catTarget.innerHTML = '<p>No matching orders.</p>';
        catBody.innerHTML = '<tr><td colspan="2">No matching orders.</td></tr>';
      } else {
        var maxCat = Math.max.apply(null, catRows.map(function (r) { return r.val; }));
        catRows.forEach(function (r) {
          catTarget.innerHTML += '<div class="adm-bar-row"><div class="adm-bar-label"><span>' + esc(r.label) + '</span><b>' + rm(r.val) + '</b></div>'
            + '<div class="adm-track"><span style="width:' + Math.round((r.val / maxCat) * 100) + '%"></span></div></div>';
          catBody.innerHTML += '<tr><td>' + esc(r.label) + '</td><td>' + rm(r.val) + '</td></tr>';
        });
      }

      // 2. Rust line chart (Sales over time)
      var dateRows = Object.keys(byDateMap).sort().map(function (k) { return { label: k, val: byDateMap[k] }; });
      var dateTarget = document.querySelector('[data-chart="by_date"]');
      var dateBody = document.querySelector('[data-series="by_date"]');
      dateTarget.innerHTML = ''; dateBody.innerHTML = '';
      if (!dateRows.length) {
        dateTarget.innerHTML = '<p>No matching orders.</p>';
        dateBody.innerHTML = '<tr><td colspan="2">No matching orders.</td></tr>';
      } else {
        var cv = document.createElement('canvas');
        cv.className = 'adm-chart-canvas';
        dateTarget.appendChild(cv);
        var w = Math.max(180, cv.clientWidth || 260), h = 155;
        cv.width = w; cv.height = h;
        var ctx = cv.getContext('2d');
        var maxD = Math.max.apply(null, dateRows.map(function (r) { return r.val; }).concat([1]));
        ctx.strokeStyle = '#cccdbf'; ctx.fillStyle = '#475b50'; ctx.font = '11px sans-serif';
        ctx.fillText(rm(maxD), 3, 14);
        ctx.beginPath(); ctx.moveTo(4, 135); ctx.lineTo(w - 4, 135); ctx.stroke();
        ctx.strokeStyle = '#975435'; ctx.lineWidth = 2.5; ctx.beginPath();
        dateRows.forEach(function (r, i) {
          var x = dateRows.length === 1 ? w / 2 : 10 + ((w - 20) * i) / (dateRows.length - 1);
          var y = 135 - (r.val / maxD) * 100;
          if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
        });
        ctx.stroke();
        ctx.fillStyle = '#975435';
        dateRows.forEach(function (r, i) {
          var x = dateRows.length === 1 ? w / 2 : 10 + ((w - 20) * i) / (dateRows.length - 1);
          var y = 135 - (r.val / maxD) * 100;
          ctx.beginPath(); ctx.arc(x, y, 3.5, 0, Math.PI * 2); ctx.fill();
          dateBody.innerHTML += '<tr><td>' + esc(r.label) + '</td><td>' + rm(r.val) + '</td></tr>';
        });
        var axis = document.createElement('div'); axis.className = 'adm-chart-dates';
        axis.innerHTML = '<span>' + esc(dateRows[0].label) + '</span>' + (dateRows.length > 1 ? '<span>' + esc(dateRows[dateRows.length - 1].label) + '</span>' : '');
        dateTarget.appendChild(axis);
      }

      // 3. Conic-gradient ring (Orders by status)
      var stRows = Object.keys(byStatusMap).map(function (k) { return { label: k, val: byStatusMap[k] }; });
      var stTarget = document.querySelector('[data-chart="by_status"]');
      var stBody = document.querySelector('[data-series="by_status"]');
      stTarget.innerHTML = ''; stBody.innerHTML = '';
      if (!stRows.length) {
        stTarget.innerHTML = '<p>No matching orders.</p>';
        stBody.innerHTML = '<tr><td colspan="2">No matching orders.</td></tr>';
      } else {
        var pal = ['#627851', '#aa663e', '#516c85', '#a58a40', '#7f5d70'];
        var sum = stRows.reduce(function (s, r) { return s + r.val; }, 0);
        var end = 0, stops = [], leg = '';
        stRows.forEach(function (r, i) {
          var stp = end; end += (100 * r.val) / sum;
          var col = pal[i % pal.length];
          stops.push(col + ' ' + stp + '% ' + end + '%');
          leg += '<span><i style="background:' + col + '"></i>' + esc(r.label) + ' · ' + r.val + '</span>';
          stBody.innerHTML += '<tr><td>' + esc(r.label) + '</td><td>' + r.val + '</td></tr>';
        });
        stTarget.innerHTML = '<div class="adm-ring" style="background-image:conic-gradient(' + stops.join(',') + ')"></div><div class="adm-legend">' + leg + '</div>';
      }

      // Low stock list
      var lowBox = document.getElementById('low-list');
      if (lowBox) {
        lowBox.innerHTML = lowItems.length
          ? '<ul>' + lowItems.slice(0, 10).map(function (p) { return '<li><a href="./product.html?id=' + p.id + '">' + esc(p.name) + '</a><span>' + p.stock + ' left</span></li>'; }).join('') + '</ul>'
          : '<p>All products have more than five units.</p>';
      }
    }

    if (fCat && !fCat.dataset.wired) {
      fCat.dataset.wired = '1';
      fCat.addEventListener('change', paintAnalytics);
      fSt.addEventListener('change', paintAnalytics);
      var rf = document.getElementById('analytics-filters');
      if (rf) rf.addEventListener('reset', function () { setTimeout(paintAnalytics, 0); });
    }
    paintAnalytics();

    // Products table
    var pBody = document.getElementById('adm-prod-rows');
    if (pBody) {
      pBody.innerHTML = state.products.map(function (p) {
        return '<tr><td>#' + p.id + '</td><td><strong>' + esc(p.name) + '</strong><small>' + esc(catFull(p.catId)) + '</small></td>'
          + '<td><input type="number" step="0.01" min="0.01" max="99999.99" value="' + p.price.toFixed(2) + '" id="ap-' + p.id + '" style="width:96px"></td>'
          + '<td><input type="number" min="0" max="9999" value="' + p.stock + '" id="as-' + p.id + '" style="width:72px"></td>'
          + '<td><input type="text" placeholder="Audit reason" id="ar-' + p.id + '" style="width:165px"></td>'
          + '<td><button type="button" class="adm-button" data-save-p="' + p.id + '">Save</button></td></tr>';
      }).join('');
      pBody.querySelectorAll('[data-save-p]').forEach(function (b) {
        b.addEventListener('click', function () {
          var id = Number(b.getAttribute('data-save-p'));
          var p = getProduct(id);
          var np = Number(document.getElementById('ap-' + id).value);
          var ns = parseInt(document.getElementById('as-' + id).value, 10);
          var rs = document.getElementById('ar-' + id).value.trim();
          var err = document.getElementById('adm-crud-msg');
          if (!rs) { err.className = 'adm-error'; err.textContent = 'Business Rule #4: Enter an audit reason before saving price/stock changes.'; err.hidden = false; return; }
          if (p.price !== np) {
            state.auditLogs.unshift({ id: Date.now() % 10000, admin: 'admin@krafborneo.test', action: 'PRICE_CHANGE', target: 'Product #' + p.id, oldVal: rm(p.price), newVal: rm(np), reason: rs, time: '2026-12-10 13:08' });
            p.price = np;
          }
          if (p.stock !== ns) {
            state.auditLogs.unshift({ id: (Date.now() + 1) % 10000, admin: 'admin@krafborneo.test', action: 'STOCK_CHANGE', target: 'Product #' + p.id, oldVal: String(p.stock), newVal: String(ns), reason: rs, time: '2026-12-10 13:08' });
            p.stock = ns; p.available = ns > 0;
          }
          persist();
          err.className = 'flash success'; err.textContent = 'Updated "' + p.name + '" and logged audit entry.'; err.hidden = false;
          renderAdmin();
        });
      });
    }

    // Orders state machine table
    var oBody = document.getElementById('adm-ord-rows');
    if (oBody) {
      var statuses = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
      oBody.innerHTML = state.orders.map(function (o, i) {
        return '<tr><td><strong>' + esc(o.orderNumber) + '</strong></td><td>' + esc(o.customerName) + '</td><td>' + rm(o.total) + '</td>'
          + '<td><span class="order-status">' + esc(o.status) + '</span></td>'
          + '<td><select id="aos-' + i + '">' + statuses.map(function (s) { return '<option' + (s === o.status ? ' selected' : '') + '>' + s + '</option>'; }).join('') + '</select></td>'
          + '<td><button type="button" class="adm-button" data-upd-o="' + i + '">Update</button></td></tr>';
      }).join('');
      oBody.querySelectorAll('[data-upd-o]').forEach(function (b) {
        b.addEventListener('click', function () {
          var i = Number(b.getAttribute('data-upd-o'));
          var o = state.orders[i];
          var next = document.getElementById('aos-' + i).value;
          var msg = document.getElementById('adm-ord-msg');
          if (next === o.status) return;
          var allowed = ALLOWED_TRANSITIONS[o.status] || [];
          if (allowed.indexOf(next) === -1) {
            msg.className = 'adm-error';
            msg.textContent = 'HTTP 422 Invalid transition: cannot move from ' + o.status + ' to ' + next + '. Allowed: ' + (allowed.join(', ') || 'none (terminal)') + '.';
            msg.hidden = false; return;
          }
          var oldSt = o.status;
          o.status = next;
          o.events.push({ status: next, at: '2026-12-10 13:10' });
          if (next === 'Cancelled' && (oldSt === 'Pending Payment' || oldSt === 'Confirmed')) {
            o.items.forEach(function (it) { var p = getProduct(it.productId); if (p) { p.stock += it.qty; p.available = true; } });
          }
          state.auditLogs.unshift({ id: Date.now() % 10000, admin: 'admin@krafborneo.test', action: 'ORDER_STATUS_CHANGE', target: 'Order ' + o.orderNumber, oldVal: oldSt, newVal: next, reason: 'Admin status update', time: '2026-12-10 13:10' });
          persist();
          msg.className = 'flash success'; msg.textContent = o.orderNumber + ' updated: ' + oldSt + ' → ' + next + '.'; msg.hidden = false;
          renderAdmin();
        });
      });
    }

    // Audit log table
    var aBody = document.getElementById('adm-audit-rows');
    if (aBody) {
      aBody.innerHTML = state.auditLogs.map(function (l) {
        return '<tr><td>#' + l.id + '</td><td><strong>' + esc(l.action) + '</strong></td><td>' + esc(l.target) + '</td>'
          + '<td>' + esc(l.oldVal) + ' → <strong>' + esc(l.newVal) + '</strong></td><td>' + esc(l.reason) + '</td><td>' + esc(l.time) + '</td></tr>';
      }).join('');
    }
  }

  function refreshAll() {
    renderHeader();
    renderBagDrawer();
    var p = document.body.getAttribute('data-page');
    if (p === 'home') renderHome();
    if (p === 'catalog') renderCatalog();
    if (p === 'product') renderProductDetail();
    if (p === 'cart') renderCartPage();
    if (p === 'checkout') renderCheckoutPage();
    if (p === 'dashboard') renderDashboard();
    if (p === 'profile') renderProfile();
    if (p === 'admin') renderAdmin();
  }

  document.addEventListener('DOMContentLoaded', function () {
    populateStates();
    document.querySelectorAll('[data-set-role]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        state.role = btn.getAttribute('data-set-role');
        persist();
        refreshAll();
      });
    });
    document.querySelectorAll('[data-open-drawer]').forEach(function (btn) {
      btn.addEventListener('click', function (ev) { ev.preventDefault(); openBagDrawer(); });
    });
    document.querySelectorAll('[data-close-drawer]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var d = document.querySelector('[data-cart-drawer]');
        if (d && d.open) d.close();
      });
    });

    // Mobile hamburger toggle
    var mBtn = document.querySelector('.menu-toggle');
    var nav = document.querySelector('#shop-nav');
    if (mBtn && nav) {
      mBtn.addEventListener('click', function () {
        var open = nav.classList.toggle('is-open');
        mBtn.setAttribute('aria-expanded', String(open));
      });
    }

    // Admin tabs
    document.querySelectorAll('[data-adm-tab]').forEach(function (a) {
      a.addEventListener('click', function (ev) {
        ev.preventDefault();
        var t = a.getAttribute('data-adm-tab');
        document.querySelectorAll('[data-adm-tab]').forEach(function (x) {
          if (x === a) x.setAttribute('aria-current', 'page'); else x.removeAttribute('aria-current');
        });
        document.querySelectorAll('[data-adm-panel]').forEach(function (pan) {
          pan.hidden = (pan.getAttribute('data-adm-panel') !== t);
        });
        if (t === 'overview') renderAdmin();
      });
    });

    initAuthForms();
    initCatalog();
    renderOrdersPage();
    refreshAll();
  });
})();
