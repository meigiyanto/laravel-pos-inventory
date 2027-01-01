(function () {
  var products = window.POS_PRODUCTS || [];
  var byId = {};
  products.forEach(function (p) { byId[p.id] = p; });
  var cart = {}; // product_id -> qty

  Object.keys(window.POS_OLD_CART || {}).forEach(function (id) {
    if (byId[id]) cart[id] = parseInt(window.POS_OLD_CART[id], 10) || 0;
  });

  var grid = document.getElementById('product-grid');
  var search = document.getElementById('search');
  var linesEl = document.getElementById('cart-lines');
  var emptyEl = document.getElementById('cart-empty');
  var inputsEl = document.getElementById('cart-inputs');
  var discountEl = document.getElementById('discount_percent');
  var cashEl = document.getElementById('cash_received');
  var checkoutBtn = document.getElementById('checkout-btn');

  function rupiah(n) {
    return 'Rp' + Math.round(n).toString()
      .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function renderProducts() {
    var term = search.value.trim().toLowerCase();
    grid.innerHTML = '';
    var shown = 0;
    products.forEach(function (p) {
      var hay = (p.name + ' ' + p.sku + ' ' + (p.barcode || '') + ' ' +
        (p.category || '')).toLowerCase();
      if (term && hay.indexOf(term) === -1) return;
      shown++;
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'product-btn';
      btn.disabled = p.stock <= 0;
      btn.innerHTML =
        '<div class="pname"></div><div class="psku"></div>' +
        '<div class="pprice"></div><div class="pstock"></div>';
      btn.querySelector('.pname').textContent = p.name;
      btn.querySelector('.psku').textContent = p.sku +
        (p.category ? ' · ' + p.category : '');
      btn.querySelector('.pprice').textContent = rupiah(p.price);
      btn.querySelector('.pstock').textContent =
        p.stock > 0 ? 'Stok ' + p.stock + ' ' + p.unit : 'Stok habis';
      btn.addEventListener('click', function () { add(p.id, 1); });
      grid.appendChild(btn);
    });
    document.getElementById('no-product').hidden = shown > 0;
  }

  function add(id, delta) {
    var p = byId[id];
    var next = (cart[id] || 0) + delta;
    if (next > p.stock) next = p.stock;
    if (next <= 0) delete cart[id]; else cart[id] = next;
    renderCart();
  }

  function setQty(id, qty) {
    var p = byId[id];
    if (qty > p.stock) qty = p.stock;
    if (qty <= 0) delete cart[id]; else cart[id] = qty;
    renderCart();
  }

  function totals() {
    var subtotal = 0;
    Object.keys(cart).forEach(function (id) {
      subtotal += byId[id].price * cart[id];
    });
    var pct = parseFloat(discountEl.value) || 0;
    if (pct < 0) pct = 0;
    if (pct > 100) pct = 100;
    var discount = Math.round(subtotal * pct / 100);
    return { subtotal: subtotal, discount: discount,
             total: subtotal - discount };
  }

  function paymentMethod() {
    var el = document.querySelector('input[name=payment_method]:checked');
    return el ? el.value : 'cash';
  }

  function renderCart() {
    linesEl.innerHTML = '';
    inputsEl.innerHTML = '';
    var ids = Object.keys(cart);
    emptyEl.hidden = ids.length > 0;

    ids.forEach(function (id) {
      var p = byId[id];
      var line = document.createElement('div');
      line.className = 'cart-line';
      line.innerHTML =
        '<div class="info"><div class="n"></div>' +
        '<div class="muted"></div></div>' +
        '<div class="qty-ctl"><button type="button" data-act="minus">−</button>' +
        '<input type="number" min="0"><button type="button" data-act="plus">+</button></div>' +
        '<div class="num" style="min-width:86px"></div>';
      line.querySelector('.n').textContent = p.name;
      line.querySelector('.muted').textContent =
        rupiah(p.price) + ' / ' + p.unit;
      var input = line.querySelector('input');
      input.value = cart[id];
      input.max = p.stock;
      input.addEventListener('change', function () {
        setQty(id, parseInt(input.value, 10) || 0);
      });
      line.querySelector('[data-act=minus]')
        .addEventListener('click', function () { add(id, -1); });
      line.querySelector('[data-act=plus]')
        .addEventListener('click', function () { add(id, 1); });
      line.querySelector('.num').textContent = rupiah(p.price * cart[id]);
      linesEl.appendChild(line);

      var hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = 'items[' + id + ']';
      hidden.value = cart[id];
      inputsEl.appendChild(hidden);
    });

    var t = totals();
    document.getElementById('t-subtotal').textContent = rupiah(t.subtotal);
    document.getElementById('t-discount').textContent =
      t.discount ? '−' + rupiah(t.discount) : 'Rp0';
    document.getElementById('t-total').textContent = rupiah(t.total);

    var isCash = paymentMethod() === 'cash';
    document.getElementById('cash-field').hidden = !isCash;
    document.getElementById('change-row').hidden = !isCash;
    document.getElementById('qris-note').hidden = isCash;

    var cash = parseInt(cashEl.value, 10) || 0;
    var change = cash - t.total;
    var changeEl = document.getElementById('t-change');
    changeEl.textContent = change >= 0 ? rupiah(change)
      : 'kurang ' + rupiah(-change);
    changeEl.style.color = change >= 0 ? '' : '#b91c1c';

    checkoutBtn.disabled = ids.length === 0 || (isCash && cash < t.total);
  }

  search.addEventListener('input', renderProducts);
  search.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var term = search.value.trim().toLowerCase();
    var exact = products.filter(function (p) {
      return p.sku.toLowerCase() === term ||
        (p.barcode && p.barcode.toLowerCase() === term);
    })[0];
    if (exact && exact.stock > 0) {
      add(exact.id, 1);
      search.value = '';
      renderProducts();
    }
  });
  discountEl.addEventListener('input', renderCart);
  cashEl.addEventListener('input', renderCart);
  document.querySelectorAll('input[name=payment_method]')
    .forEach(function (el) { el.addEventListener('change', renderCart); });

  document.getElementById('checkout-form')
    .addEventListener('submit', function () {
      checkoutBtn.disabled = true;
      checkoutBtn.textContent = 'Memproses…';
    });

  renderProducts();
  renderCart();
})();
