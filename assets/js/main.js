// ── Helpers ──────────────────────────────────────────────
const $ = id => document.getElementById(id);
const API = '../api';

function fmt(n) {
  return Number(n).toLocaleString('vi-VN') + ' đ';
}

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[c]));
}

// ── Clock ─────────────────────────────────────────────────
(function tick() {
  const now = new Date();
  $('clock').textContent     = now.toLocaleTimeString('vi-VN', {hour12:false});
  $('clockDate').textContent = now.toLocaleDateString('vi-VN', {
    weekday:'short', day:'2-digit', month:'2-digit', year:'numeric'
  });
  setTimeout(tick, 1000);
})();

// ── State ─────────────────────────────────────────────────
let menu       = [];       // all items
let cats       = [];       // categories
let filterLoai = '';
let filterQ    = '';

// Modal state
let mMon    = null;        // current item detail
let mSize   = null;        // { MaSize, GiaMon }
let mTps    = [];          // selected toppings [{ MaTopping, TenTopping, GiaTopping, SoLuongToiDa, qty }]
let mQty    = 1;

// Cart
let cart          = [];    // [{ mon, size, toppings, qty, unitPrice }]
let promotions    = [];    // active promotions from DB
let orderNote     = '';    // order-level note
let payMethod     = 'TienMat';
let payingOrderId = null;  // non-null when paying a saved ChuaThanhToan order

// ── Load menu ─────────────────────────────────────────────
async function loadMenu() {
  try {
    const r    = await fetch(`${API}/menu.php`);
    const json = await r.json();
    if (!json.success) throw new Error(json.message);

    menu = json.data;
    cats = json.categories;

    renderCats();
    renderMenu();
  } catch(e) {
    $('menuGrid').innerHTML =
      `<div style="grid-column:1/-1;text-align:center;padding:50px;color:var(--text-muted)">
         Không thể tải thực đơn.<br><small style="color:var(--text-dim)">${e.message}</small>
       </div>`;
  }
}

// ── Category icons ─────────────────────────────────────────
const ICONS = {
  'Cà phê':'☕','Trà':'🍵','Bánh ngọt':'🧁','Bánh mì':'🥖',
  'Kem':'🍦','Đồ uống khác':'🥤','Đồ uống':'🧃',
};

function renderCats() {
  const list = $('catList');
  // Remove dynamic items
  list.querySelectorAll('[data-loai]:not([data-loai=""])').forEach(el => el.remove());

  $('bdgAll').textContent = menu.length;

  cats.forEach(c => {
    const el = document.createElement('div');
    el.className = 'cat-item';
    el.dataset.loai = c.LoaiMon;
    el.innerHTML = `
      <span class="cat-icon">${ICONS[c.LoaiMon] || '🍽'}</span>
      <span class="cat-name">${c.LoaiMon}</span>
      <span class="cat-badge">${c.SoLuong}</span>`;
    list.appendChild(el);
  });
}

$('catList').addEventListener('click', e => {
  const item = e.target.closest('.cat-item[data-loai]');
  if (item) setLoai(item.dataset.loai);
});

function setLoai(loai) {
  filterLoai = loai;
  document.querySelectorAll('.cat-item[data-loai]').forEach(el => {
    el.classList.toggle('active', el.dataset.loai === loai);
  });
  renderMenu();
}

// ── Render menu ────────────────────────────────────────────
function renderMenu() {
  let items = menu;
  if (filterLoai) items = items.filter(m => m.LoaiMon === filterLoai);
  if (filterQ)    {
    const q = filterQ.toLowerCase();
    items = items.filter(m =>
      m.TenMon.toLowerCase().includes(q) || m.MaMon.toLowerCase().includes(q));
  }

  $('ctTitle').textContent = filterLoai || 'Tất cả món';
  $('ctCount').textContent = items.length + ' món';

  const grid = $('menuGrid');
  if (!items.length) {
    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:50px;color:var(--text-muted)">
      Không tìm thấy món nào.</div>`;
    $('gridFoot').textContent = '';
    return;
  }

  grid.innerHTML = items.map(m => {
    const sizeLabel = m.SizeCoban === '0'
      ? 'Giá chuẩn'
      : 'Size ' + m.SizeCoban;
    return `
    <div class="mon-card" data-mamon="${esc(m.MaMon)}">
      <div class="mon-card-top">
        <span class="mon-cat">${esc(m.LoaiMon)}</span>
        <span class="mon-code">${esc(m.MaMon)}</span>
      </div>
      <div class="mon-name">${esc(m.TenMon)}</div>
      <div class="mon-meta">Giá cơ bản • ${esc(sizeLabel)}</div>
      <div class="mon-price">${fmt(m.GiaCoban)}</div>
      <button class="mon-add" data-mamon="${esc(m.MaMon)}" title="Thêm ${esc(m.TenMon)}">+</button>
    </div>`;
  }).join('');

  grid.querySelectorAll('.mon-card, .mon-add').forEach(el => {
    el.addEventListener('click', e => {
      e.stopPropagation();
      openModal(el.dataset.mamon);
    });
  });

  $('gridFoot').textContent =
    `Đơn vị: VND (đ)  •  Giá đã gồm thuế  •  Hiện thị ${items.length} / ${menu.length} món`;
}

// ── MODAL ──────────────────────────────────────────────────
async function openModal(maMon) {
  // Reset state
  mMon  = null; mSize = null; mTps = []; mQty = 1;

  $('backdrop').classList.add('open');
  $('mCode').textContent  = maMon;
  $('mName').textContent  = '...';
  $('mSub').textContent   = 'Đang tải...';
  $('sizeOpts').innerHTML = '<div class="spin" style="margin:6px auto 0"></div>';
  $('tpList').innerHTML   = '';
  $('qDisp').textContent  = '1';
  refreshModalPrice();

  try {
    const r    = await fetch(`${API}/menu.php?mamon=${encodeURIComponent(maMon)}`);
    const json = await r.json();
    if (!json.success) throw new Error(json.message);
    mMon = json.data;
    paintModal();
  } catch(e) {
    $('mSub').textContent = 'Lỗi: ' + e.message;
  }
}

function paintModal() {
  $('mCode').textContent = mMon.MaMon;
  $('mName').textContent = mMon.TenMon;

  paintSizes(mMon.sizes   || []);
  paintToppings(mMon.toppings || []);
  updateMSub();
  refreshModalPrice();
}

// Paint sizes
function paintSizes(sizes) {
  const sec = $('sizeSection');
  const box = $('sizeOpts');

  // Items with only size '0' → no size choice needed
  const realSizes = sizes.filter(s => s.MaSize !== '0');
  const showSizes = realSizes.length > 0 ? realSizes : [];

  if (showSizes.length === 0) {
    sec.style.display = 'none';
    // auto-select the first (and only) entry as base price
    mSize = sizes.length > 0 ? sizes[0] : { MaSize:'0', GiaMon:0 };
    return;
  }

  sec.style.display = '';
  $('sizeBadge').textContent = 'Bắt buộc • Chọn 1';

  box.innerHTML = showSizes.map(s => `
    <div class="size-opt" data-masize="${s.MaSize}" data-gia="${s.GiaMon}">
      <div class="sn">Size ${s.MaSize}</div>
      <div class="sp">${fmt(s.GiaMon)}</div>
    </div>`).join('');

  // Auto-select first
  const opts = box.querySelectorAll('.size-opt');
  doSelectSize(opts[0], showSizes[0]);

  opts.forEach((el, i) => {
    el.addEventListener('click', () => doSelectSize(el, showSizes[i]));
  });
}

function doSelectSize(el, sz) {
  document.querySelectorAll('.size-opt').forEach(o => o.classList.remove('sel'));
  el.classList.add('sel');
  mSize = sz;
  updateMSub();
  refreshModalPrice();
}

// Paint toppings (mỗi topping có số lượng 0..SoLuongToiDa theo DB)
function paintToppings(toppings) {
  const sec  = $('tpSection');
  const list = $('tpList');

  if (!toppings.length) { sec.style.display = 'none'; return; }
  sec.style.display = '';

  updateTpBadge();

  list.innerHTML = toppings.map(t => {
    const max = parseInt(t.SoLuongToiDa, 10) || 1;
    return `
    <div class="tp-item" data-matp="${t.MaTopping}">
      <div class="tp-chk"><div class="tp-chk-ico"></div></div>
      <div class="tp-info">
        <span class="tp-name">${t.TenTopping}</span>
        <span class="tp-max">Tối đa ${max} phần / món</span>
      </div>
      <span class="tp-price">+${fmt(t.GiaTopping)}</span>
      <div class="tp-qty-ctrl">
        <button type="button" class="tp-qty-btn tp-dec" data-matp="${t.MaTopping}" disabled>−</button>
        <span class="tp-qty-val">0</span>
        <button type="button" class="tp-qty-btn tp-inc" data-matp="${t.MaTopping}">+</button>
      </div>
    </div>`;
  }).join('');

  list.querySelectorAll('.tp-item').forEach(el => {
    el.addEventListener('click', e => {
      if (e.target.closest('.tp-qty-ctrl')) return;
      const matp = el.dataset.matp;
      const cur  = mTps.find(t => t.MaTopping === matp)?.qty || 0;
      setTpQty(matp, cur > 0 ? 0 : 1);
    });
  });

  list.querySelectorAll('.tp-dec').forEach(btn => {
    btn.addEventListener('click', e => {
      e.stopPropagation();
      const matp = btn.dataset.matp;
      const cur  = mTps.find(t => t.MaTopping === matp)?.qty || 0;
      setTpQty(matp, cur - 1);
    });
  });

  list.querySelectorAll('.tp-inc').forEach(btn => {
    btn.addEventListener('click', e => {
      e.stopPropagation();
      const matp = btn.dataset.matp;
      const cur  = mTps.find(t => t.MaTopping === matp)?.qty || 0;
      setTpQty(matp, cur + 1);
    });
  });
}

function setTpQty(matp, nextQty) {
  const tp = mMon.toppings.find(t => t.MaTopping === matp);
  if (!tp) return;
  const max = parseInt(tp.SoLuongToiDa, 10) || 1;
  const qty = Math.max(0, Math.min(max, nextQty));

  mTps = mTps.filter(t => t.MaTopping !== matp);
  if (qty > 0) {
    mTps.push({ ...tp, qty });
  }

  const row = $('tpList').querySelector(`.tp-item[data-matp="${matp}"]`);
  if (row) {
    row.classList.toggle('sel', qty > 0);
    row.querySelector('.tp-qty-val').textContent = qty;
    row.querySelector('.tp-dec').disabled = qty <= 0;
    row.querySelector('.tp-inc').disabled = qty >= max;
  }

  updateTpBadge();
  refreshModalPrice();
}

function updateTpBadge() {
  const badge = $('tpBadge');
  const totalParts = mTps.reduce((s, t) => s + t.qty, 0);
  badge.textContent = `Đã chọn ${totalParts} phần`;
  badge.className   = totalParts === 0 ? 'sec-badge' : 'sec-badge done';
}

function updateMSub() {
  if (!mMon) return;
  const sStr = mSize
    ? (mSize.MaSize === '0' ? `Giá cơ bản: ${fmt(mSize.GiaMon)}` : `Size ${mSize.MaSize}: ${fmt(mSize.GiaMon)}`)
    : '—';
  $('mSub').textContent = sStr + ' • Chưa thêm vào đơn';
}

// Price calc: (DonGia + SUM(GiaTopping * qty))
function calcUnit() {
  const base  = parseFloat(mSize?.GiaMon || 0);
  const tpSum = mTps.reduce((s, t) => s + parseFloat(t.GiaTopping) * t.qty, 0);
  return base + tpSum;
}

function refreshModalPrice() {
  const unit  = calcUnit();
  const total = unit * mQty;

  // Breakdown string
  const parts = [];
  if (mSize) parts.push(Number(mSize.GiaMon).toLocaleString('vi-VN'));
  mTps.forEach(t => {
    const p = Number(t.GiaTopping).toLocaleString('vi-VN');
    parts.push(t.qty > 1 ? `${p}×${t.qty}` : p);
  });

  const bd = $('mBreak');
  if (parts.length > 1) {
    bd.textContent = parts.join(' + ') + ' = '
      + Number(unit).toLocaleString('vi-VN') + ' đ / món'
      + (mQty > 1 ? `  ×  ${mQty} = ${Number(total).toLocaleString('vi-VN')} đ` : '');
  } else if (mQty > 1) {
    bd.textContent = `${Number(unit).toLocaleString('vi-VN')} đ / món  ×  ${mQty}`;
  } else {
    bd.textContent = '';
  }

  $('mPrice').innerHTML = Number(total).toLocaleString('vi-VN') + ' <span class="unit">đ</span>';
  $('btnAddLabel').textContent = `+ Thêm ${mQty} món vào đơn`;
  $('btnAddPrice').textContent = fmt(total);

  // Disable add btn if size required but not selected
  const needSize = $('sizeSection').style.display !== 'none';
  $('btnAdd').disabled = needSize && !mSize;
}

// Qty controls
$('qMinus').addEventListener('click', () => { if (mQty > 1)  { mQty--; syncQty(); } });
$('qPlus') .addEventListener('click', () => { if (mQty < 99) { mQty++; syncQty(); } });
function syncQty() { $('qDisp').textContent = mQty; refreshModalPrice(); }

// Close modal
$('mClose').addEventListener('click', closeModal);
$('backdrop').addEventListener('click', e => { if (e.target === $('backdrop')) closeModal(); });
function closeModal() { $('backdrop').classList.remove('open'); }

// ── Add to cart ────────────────────────────────────────────
$('btnAdd').addEventListener('click', () => {
  if (!mMon || !mSize) return;
  const unitPrice = calcUnit();

  // Merge if same mon + size + toppings (kèm số lượng từng topping)
  const tpKey = mTps.map(t => `${t.MaTopping}:${t.qty}`).sort().join(',');
  const idx   = cart.findIndex(c =>
    c.mon.MaMon === mMon.MaMon &&
    c.size.MaSize === mSize.MaSize &&
    c.toppings.map(t => `${t.MaTopping}:${t.qty}`).sort().join(',') === tpKey
  );

  if (idx >= 0) {
    cart[idx].qty += mQty;
  } else {
    cart.push({ mon:{...mMon}, size:{...mSize}, toppings:[...mTps], qty:mQty, unitPrice });
  }
  closeModal();
  renderCart();
});

// ── Render cart ────────────────────────────────────────────
function renderCart() {
  const items  = $('panelItems');
  const sumEl  = $('panelSum');
  const noteEl = $('panelNote');
  const total  = cart.reduce((s, c) => s + c.qty, 0);

  $('orderCnt').textContent = total;

  if (!cart.length) {
    items.innerHTML = `
      <div class="empty-cart">
        <div class="empty-ico">🛒</div>
        <div>Chưa có món nào</div>
        <div style="font-size:10px;margin-top:3px;color:var(--text-dim)">Chọn món từ thực đơn</div>
      </div>`;
    sumEl.style.display  = 'none';
    noteEl.style.display = 'none';
    return;
  }

  items.innerHTML = cart.map((c, i) => {
    const line = c.unitPrice * c.qty;
    return `
    <div class="order-item">
      <div class="oi-top">
        <span class="oi-name">${esc(c.mon.TenMon)}</span>
        <span class="oi-total">${fmt(line)}</span>
      </div>
      <div class="oi-desc">${esc(buildDesc(c))}</div>
      <div class="oi-ctrl">
        <div class="qty-row">
          <button class="qty-btn" data-i="${i}" data-d="-1">−</button>
          <span class="qty-n">${c.qty}</span>
          <button class="qty-btn" data-i="${i}" data-d="1">+</button>
        </div>
        <span class="oi-unit">${fmt(c.unitPrice)} / món</span>
        <button class="oi-del" data-i="${i}" title="Xóa">🗑</button>
      </div>
    </div>`;
  }).join('');

  items.querySelectorAll('.qty-btn').forEach(btn => {
    btn.addEventListener('click', () => changeQty(+btn.dataset.i, +btn.dataset.d));
  });
  items.querySelectorAll('.oi-del').forEach(btn => {
    btn.addEventListener('click', () => removeItem(+btn.dataset.i));
  });

  sumEl.style.display  = '';
  noteEl.style.display = '';

  const subtotal = cart.reduce((s, c) => s + c.unitPrice * c.qty, 0);
  const { discount, hint } = calcBestPromo(subtotal);
  $('sumSub').textContent   = fmt(subtotal);
  $('promoHint').textContent = hint;
  $('sumDis').textContent   = discount > 0 ? '−' + fmt(discount) : '0 đ';
  $('sumTotal').textContent = fmt(Math.max(0, subtotal - discount));
}

/**
 * Tự động chọn khuyến mại hợp lệ có số tiền giảm cao nhất
 */
function calcBestPromo(subtotal) {
  let bestDiscount = 0;
  let bestKm = null;

  for (const km of promotions) {
    const minOrd = parseFloat(km.DonToiThieu || 0);
    if (subtotal < minOrd) continue;

    let dis = 0;
    if (km.HinhThucGiam === 'PhanTram') {
      dis = Math.round((subtotal * parseFloat(km.GiaTriGiam) / 100) / 1000) * 1000;
      const maxDis = parseFloat(km.GiamToiDa || 0);
      if (maxDis > 0) dis = Math.min(dis, maxDis);
    } else {
      dis = parseFloat(km.GiaTriGiam);
    }
    dis = Math.min(dis, subtotal);

    if (dis > bestDiscount) {
      bestDiscount = dis;
      bestKm = km;
    }
  }

  if (!bestKm || bestDiscount <= 0) {
    return { discount: 0, hint: '(Chưa đạt ĐK)', maKM: '' };
  }
  const detail = bestKm.HinhThucGiam === 'PhanTram'
    ? `${bestKm.MaKM} • ${Number(bestKm.GiaTriGiam)}%`
    : `${bestKm.MaKM}`;
  return { discount: bestDiscount, hint: `(${detail})`, maKM: bestKm.MaKM };
}

function buildDesc(c) {
  const parts = [];
  if (c.size.MaSize !== '0')
    parts.push(`Size ${c.size.MaSize} (+${Number(c.size.GiaMon).toLocaleString('vi-VN')} đ)`);
  c.toppings.forEach(t => {
    const qtyLbl = t.qty > 1 ? ` (x${t.qty})` : '';
    parts.push(`${t.TenTopping}${qtyLbl} (+${Number(t.GiaTopping * t.qty).toLocaleString('vi-VN')} đ)`);
  });
  return parts.length ? parts.join(' • ') : 'Phần tiêu chuẩn';
}

function changeQty(i, d) {
  cart[i].qty += d;
  if (cart[i].qty <= 0) cart.splice(i, 1);
  renderCart();
}
function removeItem(i) { cart.splice(i, 1); renderCart(); }

// Cancel
$('btnCancel').addEventListener('click', () => {
  if (!cart.length) return;
  if (confirm('Xác nhận hủy đơn hàng hiện tại?')) {
    resetCart();
  }
});

function resetCart() {
  cart = [];
  orderNote = '';
  if ($('orderNoteLbl')) $('orderNoteLbl').textContent = 'Thêm ghi chú cho đơn hàng';
  renderCart();
}

// Order note
$('btnOrderNote').addEventListener('click', () => {
  const val = prompt('Nhập ghi chú cho đơn hàng:', orderNote);
  if (val !== null) {
    orderNote = val.trim();
    $('orderNoteLbl').textContent = orderNote ? `Ghi chú: ${orderNote}` : 'Thêm ghi chú cho đơn hàng';
  }
});

// Promotions (tải danh sách khuyến mại đang hoạt động để tự động áp dụng mức giảm cao nhất)
async function loadPromotions() {
  try {
    const r = await fetch(`${API}/promotion.php`);
    const j = await r.json();
    if (!j.success) return;
    promotions = j.data || [];
    if (cart.length) renderCart();
  } catch (e) {}
}

function buildOrderPayload(action = 'pay') {
  return {
    action,
    GhiChu: orderNote,
    PhuongThuc: payMethod,
    TienKhachTra: parseFloat($('cashInput').value || 0),
    items: cart.map(c => ({
      MaBienThe: c.size.MaBienThe,
      SoLuongMoiMon: c.qty,
      toppings: c.toppings.map(t => ({
        MaTopping: t.MaTopping,
        SoLuongToppingMoiMon: t.qty
      }))
    }))
  };
}

// Lưu tạm đơn chưa thanh toán
$('btnSaveOrder').addEventListener('click', async () => {
  if (!cart.length) return alert('Chưa có món nào trong đơn.');
  const r = await fetch(`${API}/order.php`, {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify(buildOrderPayload('save'))
  });
  const j = await r.json();
  if (!j.success) return alert(j.message);
  alert(`Đã lưu tạm đơn #${j.data.MaDon} (Chưa thanh toán).`);
  resetCart();
});

// Checkout modal
function openCheckoutModal(existingOrder = null) {
  if (existingOrder) {
    payingOrderId = existingOrder.MaDon;
    $('coTitle').textContent = `Thanh toán đơn #${existingOrder.MaDon}`;
    const sub = parseFloat(existingOrder.TongTienTruocGiam);
    const tot = parseFloat(existingOrder.TienThanhToan);
    $('coSub').textContent    = fmt(sub);
    $('coDis').textContent    = '−' + fmt(sub - tot);
    $('coTotal').textContent  = fmt(tot);
    $('coBtnAmt').textContent = fmt(tot);
    $('cashInput').value      = tot;
  } else {
    if (!cart.length) return alert('Chưa có món nào trong đơn.');
    payingOrderId = null;
    $('coTitle').textContent = 'Xác nhận thanh toán';
    const sub = cart.reduce((s, c) => s + c.unitPrice * c.qty, 0);
    const { discount } = calcBestPromo(sub);
    const tot = Math.max(0, sub - discount);
    $('coSub').textContent    = fmt(sub);
    $('coDis').textContent    = '−' + fmt(discount);
    $('coTotal').textContent  = fmt(tot);
    $('coBtnAmt').textContent = fmt(tot);
    $('cashInput').value      = tot;
  }
  setPayMethod('TienMat');
  $('checkoutBackdrop').classList.add('open');
}

function getCheckoutTotal() {
  if (payingOrderId !== null) {
    return parseFloat($('coTotal').textContent.replace(/[^\d]/g, '')) || 0;
  }
  const sub = cart.reduce((s, c) => s + c.unitPrice * c.qty, 0);
  const { discount } = calcBestPromo(sub);
  return Math.max(0, sub - discount);
}

function setPayMethod(pm) {
  payMethod = pm;
  document.querySelectorAll('.pm-opt').forEach(b => b.classList.toggle('sel', b.dataset.pm === pm));
  $('cashBox').style.display     = pm === 'TienMat' ? '' : 'none';
  $('coChangeRow').style.display = pm === 'TienMat' ? '' : 'none';
  updateChange();
}

function updateChange() {
  const tot = getCheckoutTotal();
  const given = parseFloat($('cashInput').value || 0);
  const change = given - tot;
  const el = $('coChange');
  el.textContent = (change >= 0 ? fmt(change) : 'Thiếu ' + fmt(-change));
  el.style.color = change >= 0 ? 'var(--green)' : 'var(--red)';
}

document.querySelectorAll('.pm-opt').forEach(b => b.addEventListener('click', () => setPayMethod(b.dataset.pm)));
$('cashInput').addEventListener('input', updateChange);
document.querySelectorAll('.qc-btn').forEach(b => {
  b.addEventListener('click', () => {
    $('cashInput').value = b.dataset.exact ? getCheckoutTotal() : Number(b.dataset.amt);
    updateChange();
  });
});

$('btnCheckout').addEventListener('click', () => openCheckoutModal(null));
$('coClose').addEventListener('click', () => $('checkoutBackdrop').classList.remove('open'));

$('btnConfirmPay').addEventListener('click', async () => {
  const tot = getCheckoutTotal();
  if (payMethod === 'TienMat' && parseFloat($('cashInput').value || 0) < tot) {
    return alert('Tiền khách đưa chưa đủ để thanh toán.');
  }

  let res;
  if (payingOrderId !== null) {
    res = await fetch(`${API}/order.php`, {
      method: 'PUT',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({
        action: 'pay',
        MaDon: payingOrderId,
        PhuongThuc: payMethod,
        TienKhachTra: parseFloat($('cashInput').value || 0)
      })
    });
  } else {
    res = await fetch(`${API}/order.php`, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(buildOrderPayload('pay'))
    });
  }

  const j = await res.json();
  if (!j.success) return alert(j.message);

  $('checkoutBackdrop').classList.remove('open');
  if (payingOrderId === null) resetCart();
  payingOrderId = null;
  showReceipt(j.data);
});

// Receipt modal
function showReceipt(ord) {
  const rows = (ord.items || []).map(it => {
    const sz = it.MaSize && it.MaSize !== '0' ? ` (${it.MaSize})` : '';
    const tps = (it.toppings || []).map(t =>
      `<div style="padding-left:10px;font-size:11px;color:#444">+ ${esc(t.TenTopping)} x${t.SoLuongToppingMoiMon} (${fmt(t.DonGia * t.SoLuongToppingMoiMon)})</div>`
    ).join('');
    return `
      <div class="rc-item">
        <div class="rc-row">
          <span><strong>${esc(it.TenMon)}${esc(sz)}</strong> x${it.SoLuongMoiMon}</span>
          <span>${fmt(it.ThanhTien)}</span>
        </div>
        ${tps}
      </div>`;
  }).join('');

  const promoHtml = ord.promotion
    ? `<div class="rc-row"><span>Khuyến mại (${ord.promotion.MaKM})</span><span>-${fmt(ord.promotion.SoTienDaGiam)}</span></div>`
    : '';

  $('receiptPaper').innerHTML = `
    <div class="rc-center">
      <div style="font-size:16px;font-weight:800">MỘC • CÀ PHÊ</div>
      <div>HÓA ĐƠN BÁN HÀNG #${ord.MaDon}</div>
      <div style="font-size:11px">Ca: ${ord.MaCaHienThi} • Thu ngân: ${ord.TenNV}</div>
      <div style="font-size:11px">${ord.ThoiDiemThanhToan || ord.ThoiDiemTao}</div>
    </div>
    <div class="rc-line"></div>
    ${rows}
    <div class="rc-line"></div>
    <div class="rc-row"><span>Tổng trước giảm</span><span>${fmt(ord.TongTienTruocGiam)}</span></div>
    ${promoHtml}
    <div class="rc-row" style="font-size:14px;font-weight:800;margin-top:4px">
      <span>THÀNH TIỀN</span><span>${fmt(ord.TienThanhToan)}</span>
    </div>
    <div class="rc-row"><span>Phương thức</span><span>${ord.PhuongThuc === 'ChuyenKhoan' ? 'Chuyển khoản' : 'Tiền mặt'}</span></div>
    ${ord.PhuongThuc === 'TienMat' ? `
      <div class="rc-row"><span>Khách đưa</span><span>${fmt(ord.TienKhachTra)}</span></div>
      <div class="rc-row"><span>Tiền thối</span><span>${fmt(ord.TienThoi)}</span></div>
    ` : ''}
    ${ord.GhiChu ? `<div class="rc-line"></div><div>Ghi chú: ${esc(ord.GhiChu)}</div>` : ''}
    <div class="rc-line"></div>
    <div class="rc-center" style="font-size:11px">Cảm ơn quý khách &amp; hẹn gặp lại!</div>
  `;
  $('receiptBackdrop').classList.add('open');
}

$('rcClose').addEventListener('click', () => $('receiptBackdrop').classList.remove('open'));
$('rcDone').addEventListener('click', () => $('receiptBackdrop').classList.remove('open'));

// Shift orders modal
async function openShiftOrders() {
  $('ordersBackdrop').classList.add('open');
  $('ordersList').innerHTML = '<div class="spin"></div>';
  const r = await fetch(`${API}/order.php`);
  const j = await r.json();
  if (!j.success) {
    $('ordersList').innerHTML = `<div style="color:var(--red)">${j.message}</div>`;
    return;
  }
  const list = j.data || [];
  if (!list.length) {
    $('ordersList').innerHTML = '<div style="text-align:center;color:var(--text-muted);padding:20px">Chưa có đơn hàng nào trong ca này.</div>';
    return;
  }
  $('ordersList').innerHTML = list.map(o => {
    const cls = o.TrangThai === 'DaThanhToan' ? 'ord-paid' : (o.TrangThai === 'ChuaThanhToan' ? 'ord-wait' : 'ord-cancel');
    const lbl = o.TrangThai === 'DaThanhToan' ? 'Đã TT' : (o.TrangThai === 'ChuaThanhToan' ? 'Chờ TT' : 'Đã hủy');
    const acts = o.TrangThai === 'ChuaThanhToan'
      ? `<button class="tb-btn" onclick="paySavedOrder(${o.MaDon})">Thanh toán</button>
         <button class="tb-btn" style="color:var(--red)" onclick="cancelSavedOrder(${o.MaDon})">Hủy</button>`
      : (o.TrangThai === 'DaThanhToan' ? `<button class="tb-btn" onclick="reprintOrder(${o.MaDon})">Xem/In</button>` : '');

    let pendingDetailHtml = '';
    if (o.TrangThai === 'ChuaThanhToan' && Array.isArray(o.items) && o.items.length) {
      const lines = o.items.map(it => {
        const sz = it.MaSize && it.MaSize !== '0' ? ` (${it.MaSize})` : '';
        const tpStr = (it.toppings || []).length
          ? ' + ' + it.toppings.map(tp => tp.SoLuongToppingMoiMon > 1 ? `${tp.TenTopping} ×${tp.SoLuongToppingMoiMon}` : tp.TenTopping).join(', ')
          : '';
        const noteStr = it.GhiChu ? ` <em style="color:var(--text-muted)">(${it.GhiChu})</em>` : '';
        return `<div>• <strong>${it.SoLuongMoiMon}×</strong> ${it.TenMon}${sz}${tpStr}${noteStr}</div>`;
      }).join('');
      const orderNoteHtml = o.GhiChu
        ? `<div style="margin-top:3px;color:var(--gold);font-style:italic">Ghi chú đơn: ${o.GhiChu}</div>`
        : '';
      pendingDetailHtml = `<div style="margin-top:6px;padding-top:6px;border-top:1px dashed var(--border2);font-size:11.5px;color:var(--text);line-height:1.45">${lines}${orderNoteHtml}</div>`;
    }

    return `
      <div class="ord-card" style="align-items:flex-start">
        <div style="flex:1;min-width:0;padding-right:10px">
          <div><strong>Đơn #${o.MaDon}</strong> <span class="ord-badge ${cls}">${lbl}</span></div>
          <div style="font-size:11px;color:var(--text-muted)">${o.ThoiDiemTao} • ${o.TongSoLy} ly • <strong>${fmt(o.TienThanhToan)}</strong></div>
          ${pendingDetailHtml}
        </div>
        <div style="display:flex;gap:6px;flex-shrink:0">${acts}</div>
      </div>`;
  }).join('');
}

window.paySavedOrder = async maDon => {
  const r = await fetch(`${API}/order.php?id=${maDon}`);
  const j = await r.json();
  if (!j.success) return alert(j.message);
  $('ordersBackdrop').classList.remove('open');
  openCheckoutModal(j.data);
};

window.cancelSavedOrder = async maDon => {
  if (!confirm(`Xác nhận hủy đơn #${maDon}?`)) return;
  const r = await fetch(`${API}/order.php`, {
    method: 'PUT',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ action: 'cancel', MaDon: maDon })
  });
  const j = await r.json();
  alert(j.message);
  if (j.success) openShiftOrders();
};

window.reprintOrder = async maDon => {
  const r = await fetch(`${API}/order.php?id=${maDon}`);
  const j = await r.json();
  if (!j.success) return alert(j.message);
  $('ordersBackdrop').classList.remove('open');
  showReceipt(j.data);
};

$('btnShiftOrders').addEventListener('click', openShiftOrders);
$('ordClose').addEventListener('click', () => $('ordersBackdrop').classList.remove('open'));

// Dropdown Tài khoản
$('btnAccountMenu').addEventListener('click', e => {
  e.stopPropagation();
  $('accountMenu').classList.toggle('open');
});
document.addEventListener('click', e => {
  if (!e.target.closest('#accountDropdown')) {
    $('accountMenu').classList.remove('open');
  }
});

// Đổi mật khẩu
$('btnChangePass').addEventListener('click', () => {
  $('accountMenu').classList.remove('open');
  $('passForm').reset();
  $('passMsg').style.display = 'none';
  $('passBackdrop').classList.add('open');
});
$('passClose').addEventListener('click', () => $('passBackdrop').classList.remove('open'));
$('passForm').addEventListener('submit', async e => {
  e.preventDefault();
  const msgEl = $('passMsg');
  const oldPass = $('passOld').value;
  const newPass = $('passNew').value;
  const confirmPass = $('passConfirm').value;

  if (newPass !== confirmPass) {
    msgEl.style.display = 'block';
    msgEl.style.background = 'rgba(224,82,82,.12)';
    msgEl.style.border = '1px solid rgba(224,82,82,.4)';
    msgEl.style.color = 'var(--red)';
    msgEl.textContent = 'Mật khẩu mới nhập lại không khớp.';
    return;
  }

  const r = await fetch(`${API}/password_change.php`, {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ MatKhauCu: oldPass, MatKhauMoi: newPass })
  });
  const j = await r.json();
  msgEl.style.display = 'block';
  msgEl.style.background = j.success ? 'rgba(82,201,122,.12)' : 'rgba(224,82,82,.12)';
  msgEl.style.border = j.success ? '1px solid rgba(82,201,122,.4)' : '1px solid rgba(224,82,82,.4)';
  msgEl.style.color = j.success ? 'var(--green)' : 'var(--red)';
  msgEl.textContent = j.message;

  if (j.success) {
    $('passForm').reset();
    setTimeout(() => $('passBackdrop').classList.remove('open'), 1000);
  }
});

// ── Keyboard shortcuts ─────────────────────────────────────
document.addEventListener('keydown', e => {
  if (e.key === 'F2')  { e.preventDefault(); $('searchInp').focus(); $('searchInp').select(); }
  if (e.key === 'Escape') {
    closeModal();
    $('checkoutBackdrop').classList.remove('open');
    $('receiptBackdrop').classList.remove('open');
    $('ordersBackdrop').classList.remove('open');
    $('passBackdrop').classList.remove('open');
    $('searchInp').blur();
  }
  if (e.key === 'F9')  { e.preventDefault(); if (cart.length) openCheckoutModal(); }
});

$('searchInp').addEventListener('input', e => { filterQ = e.target.value; renderMenu(); });

// ── Init ───────────────────────────────────────────────────
loadMenu();
loadPromotions();