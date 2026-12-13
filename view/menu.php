<?php
// view/menu.php — Quản lý thực đơn (Món, Biến thể Size & Giá, Topping)
require_once __DIR__ . '/../core/auth.php';
$user = require_login();
$managerUnlocked = is_manager_unlocked();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>MỘC • Quản lý thực đơn</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0d0d0d;--s1:#181818;--s2:#222;--s3:#2c2c2c;
  --border:#2a2a2a;--border2:#383838;--gold:#c8a86b;--gold-lt:#d4b87a;
  --text:#ede9e0;--text-muted:#888;--green:#52c97a;--red:#e05252;
}
html,body{min-height:100%;font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg);color:var(--text);font-size:13px}
.topbar{height:54px;background:var(--s1);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 20px}
.tb-left{display:flex;align-items:center;gap:12px}
.tb-logo-icon{width:34px;height:34px;background:var(--gold);border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;color:#111}
.tb-actions{display:flex;gap:8px}
.btn{padding:8px 14px;border-radius:8px;border:1px solid var(--border2);background:var(--s2);color:var(--text);cursor:pointer;font-size:12.5px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn:hover{background:var(--s3)}
.btn-gold{background:var(--gold);color:#111;border-color:var(--gold)}
.btn-gold:hover{background:var(--gold-lt)}
.btn-sm{padding:5px 10px;font-size:11.5px}
.btn-red{background:rgba(224,82,82,.15);color:var(--red);border-color:rgba(224,82,82,.4)}
.btn-green{background:rgba(82,201,122,.15);color:var(--green);border-color:rgba(82,201,122,.4)}
.lock-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:var(--s1);border:1px solid var(--border);border-radius:10px;padding:10px 14px;margin-bottom:14px}
.lock-bar.unlocked{border-color:rgba(82,201,122,.45);background:rgba(82,201,122,.06)}
.lock-info{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--text-muted)}
.lock-bar.unlocked .lock-info{color:var(--green)}

.wrap{max-width:1180px;margin:20px auto;padding:0 18px}
.tabs{display:flex;gap:8px;margin-bottom:16px}
.tab{padding:9px 16px;border-radius:8px;background:var(--s1);border:1px solid var(--border);color:var(--text-muted);cursor:pointer;font-weight:600}
.tab.active{background:var(--gold);color:#111;border-color:var(--gold)}
.card{background:var(--s1);border:1px solid var(--border);border-radius:12px;padding:18px}
.card-hdr{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;border-bottom:1px solid var(--border);text-align:left}
th{color:var(--text-muted);font-size:11.5px;text-transform:uppercase}
.badge{padding:3px 9px;border-radius:14px;font-size:11px;font-weight:600}
.badge-on{background:rgba(82,201,122,.15);color:var(--green)}
.badge-off{background:rgba(224,82,82,.15);color:var(--red)}

.modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.72);display:none;align-items:center;justify-content:center;z-index:300;padding:16px}
.modal-bg.open{display:flex}
.modal-box{width:100%;max-width:540px;max-height:90vh;overflow-y:auto;background:var(--s1);border:1px solid var(--border2);border-radius:12px;padding:20px}
.field{margin-bottom:12px}
.field label{display:block;font-size:12px;color:var(--text-muted);margin-bottom:5px;font-weight:600}
.field input,.field select{width:100%;padding:9px 11px;background:var(--s2);border:1px solid var(--border2);border-radius:8px;color:var(--text);font-size:13px;outline:none}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.tp-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;max-height:180px;overflow-y:auto;padding:8px;background:var(--s2);border-radius:8px;border:1px solid var(--border)}
.tp-row{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:12px}
.alert{padding:9px 12px;border-radius:8px;margin-bottom:12px;display:none;font-size:12.5px}
.alert.err{display:block;background:rgba(224,82,82,.12);border:1px solid rgba(224,82,82,.4);color:var(--red)}
.alert.ok{display:block;background:rgba(82,201,122,.12);border:1px solid rgba(82,201,122,.4);color:var(--green)}
.diff-box{background:var(--s2);border:1px solid var(--border2);border-radius:8px;padding:10px 12px;margin-top:12px;font-size:12px}
.diff-title{font-weight:700;color:var(--gold);margin-bottom:6px;font-size:11.5px;text-transform:uppercase;letter-spacing:.3px}
.diff-list{list-style:none;display:grid;gap:4px;max-height:110px;overflow-y:auto}
.diff-list li{color:var(--text);line-height:1.4}
.diff-empty{color:var(--text-muted);font-style:italic}
.change-toast{
  position:fixed;top:50%;left:50%;z-index:450;min-width:320px;max-width:440px;
  background:var(--s1);border:1px solid var(--gold);border-radius:12px;
  padding:16px 20px;box-shadow:0 16px 48px rgba(0,0,0,.78);
  opacity:0;transform:translate(-50%,-50%) scale(.94);pointer-events:none;
  transition:opacity .45s ease, transform .45s ease;
}
.change-toast.show{opacity:1;transform:translate(-50%,-50%) scale(1);pointer-events:auto}
.change-toast-hdr{font-weight:700;color:var(--gold);margin-bottom:6px;font-size:12.5px}
.change-toast ul{list-style:none;display:grid;gap:3px;font-size:12px}
tr.row-changed{animation:rowGlow 2.4s ease forwards}
@keyframes rowGlow{
  0%{background:rgba(200,168,107,.04)}
  20%{background:rgba(200,168,107,.24)}
  80%{background:rgba(200,168,107,.16)}
  100%{background:transparent}
}
</style>
</head>
<body>

<header class="topbar">
  <div class="tb-left">
    <div class="tb-logo-icon">M</div>
    <div>
      <div style="font-weight:700">MỘC • Quản lý thực đơn</div>
      <div style="font-size:11.5px;color:var(--text-muted)">Nhân viên: <?= e($user['TenNV']) ?></div>
    </div>
  </div>
  <div class="tb-actions">
    <a href="main.php" class="btn btn-gold">Màn hình bán hàng </a>
    <a href="shift.php" class="btn">Ca làm việc</a>
    <a href="login.php?logout=1" class="btn btn-red">Đăng xuất</a>
  </div>
</header>

<div class="wrap">
  <div id="alertBox" class="alert"></div>
  <div id="changeToast" class="change-toast">
    <div class="change-toast-hdr" id="changeToastTitle">Đã cập nhật</div>
    <ul id="changeToastList"></ul>
  </div>

  <div id="lockBar" class="lock-bar">
    <div class="lock-info" id="lockInfo">Chế độ nhân viên: chỉ được đổi trạng thái Còn hàng / Hết hàng.</div>
    <div style="display:flex;gap:8px">
      <button type="button" class="btn btn-gold btn-sm" id="btnOpenPin">Mở khóa quản lý (PIN)</button>
      <button type="button" class="btn btn-sm" id="btnLockAgain" style="display:none">Khóa lại</button>
    </div>
  </div>

  <div class="tabs">
    <button class="tab active" data-tab="mon">Danh sách Món &amp; Size</button>
    <button class="tab" data-tab="topping">Danh sách Topping</button>
    <button class="tab" data-tab="promo">Danh sách Khuyến mại</button>
  </div>

  <!-- TAB MÓN -->
  <div id="tabMon" class="card">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700">Thực đơn hiện tại</div>
      <button class="btn btn-gold" id="btnNewMon">+ Thêm món mới</button>
    </div>
    <table>
      <thead>
        <tr>
          <th>Mã</th>
          <th>Tên món</th>
          <th>Loại</th>
          <th>Size &amp; Giá bán</th>
          <th>Trạng thái</th>
          <th style="text-align:right">Thao tác</th>
        </tr>
      </thead>
      <tbody id="monBody"></tbody>
    </table>
  </div>

  <!-- TAB TOPPING -->
  <div id="tabTopping" class="card" style="display:none">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700">Danh sách Topping</div>
      <button class="btn btn-gold" id="btnNewTp">+ Thêm topping</button>
    </div>
    <table>
      <thead>
        <tr>
          <th>Mã</th>
          <th>Tên topping</th>
          <th>Giá (đ)</th>
          <th>Trạng thái</th>
          <th style="text-align:right">Thao tác</th>
        </tr>
      </thead>
      <tbody id="tpBody"></tbody>
    </table>
  </div>

  <!-- TAB KHUYẾN MẠI -->
  <div id="tabPromo" class="card" style="display:none">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700">Danh sách Khuyến mại</div>
      <button class="btn btn-gold" id="btnNewPromo">+ Thêm khuyến mại</button>
    </div>
    <table>
      <thead>
        <tr>
          <th>Mã KM</th>
          <th>Tên khuyến mại</th>
          <th>Mức giảm</th>
          <th>Đơn tối thiểu</th>
          <th>Thời gian áp dụng</th>
          <th>Trạng thái</th>
          <th style="text-align:right">Thao tác</th>
        </tr>
      </thead>
      <tbody id="promoBody"></tbody>
    </table>
  </div>
</div>

<!-- MODAL MÓN -->
<div class="modal-bg" id="monModal">
  <div class="modal-box">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700" id="monModalTitle">Thêm món</div>
      <button class="btn btn-sm" onclick="closeModal('monModal')">✕</button>
    </div>
    <form id="monForm">
      <div id="monModalErr" class="alert"></div>
      <input type="hidden" id="monMode" value="create">
      <div class="grid-2">
        <div class="field">
          <label>Mã món</label>
          <input type="text" id="fMaMon" required placeholder="VD: CF10">
        </div>
        <div class="field">
          <label>Loại món</label>
          <input type="text" id="fLoaiMon" required placeholder="VD: Cà phê, Trà, Bánh ngọt">
        </div>
      </div>
      <div class="grid-2">
        <div class="field">
          <label>Tên món</label>
          <input type="text" id="fTenMon" required>
        </div>
        <div class="field">
          <label>Trạng thái</label>
          <select id="fTrangThai">
            <option value="DangBan">Đang bán</option>
            <option value="NgungBan">Ngừng bán</option>
          </select>
        </div>
      </div>
      <div class="field" id="sizeConfigBox">
        <label>Cấu hình giá theo Size (để trống nếu món không có size đó)</label>
        <div class="grid-2" id="sizeInputs"></div>
      </div>
      <div class="field">
        <label>Topping đi kèm &amp; Số lượng tối đa / món</label>
        <div class="tp-grid" id="monTpInputs"></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">
        <button type="button" class="btn" onclick="closeModal('monModal')">Hủy</button>
        <button type="submit" class="btn btn-gold">Xác nhận</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL TOPPING -->
<div class="modal-bg" id="tpModal">
  <div class="modal-box" style="max-width:400px">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700" id="tpModalTitle">Thêm topping</div>
      <button class="btn btn-sm" onclick="closeModal('tpModal')">✕</button>
    </div>
    <form id="tpForm">
      <div id="tpModalErr" class="alert"></div>
      <input type="hidden" id="tpMode" value="create">
      <div class="field">
        <label>Mã topping</label>
        <input type="text" id="fMaTp" required placeholder="VD: TP13">
      </div>
      <div class="field">
        <label>Tên topping</label>
        <input type="text" id="fTenTp" required>
      </div>
      <div class="field">
        <label>Giá topping (đ)</label>
        <input type="number" id="fGiaTp" required min="0" step="1000" value="5000">
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">
        <button type="button" class="btn" onclick="closeModal('tpModal')">Hủy</button>
        <button type="submit" class="btn btn-gold">Xác nhận</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL KHUYẾN MẠI -->
<div class="modal-bg" id="promoModal">
  <div class="modal-box" style="max-width:520px">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700" id="promoModalTitle">Thêm khuyến mại</div>
      <button class="btn btn-sm" onclick="closeModal('promoModal')">✕</button>
    </div>
    <form id="promoForm">
      <div id="promoModalErr" class="alert"></div>
      <input type="hidden" id="promoMode" value="create">
      <div class="grid-2">
        <div class="field">
          <label>Mã khuyến mại</label>
          <input type="text" id="fMaKM" required maxlength="30" placeholder="VD: KM20">
        </div>
        <div class="field">
          <label>Trạng thái</label>
          <select id="fTrangThaiKM">
            <option value="HoatDong">Đang hoạt động</option>
            <option value="Ngung">Ngừng áp dụng</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label>Tên khuyến mại</label>
        <input type="text" id="fTenKM" required maxlength="150" placeholder="VD: Giảm 20% đơn từ 150k (tối đa 40k)">
      </div>
      <div class="grid-2">
        <div class="field">
          <label>Hình thức giảm</label>
          <select id="fHinhThucGiam">
            <option value="PhanTram">Phần trăm (%)</option>
            <option value="CoDinh">Giảm cố định (đ)</option>
          </select>
        </div>
        <div class="field">
          <label id="lblGiaTriGiam">Giá trị giảm (%)</label>
          <input type="number" id="fGiaTriGiam" required min="1" step="1" placeholder="VD: 10">
        </div>
      </div>
      <div class="grid-2">
        <div class="field">
          <label>Đơn tối thiểu (đ)</label>
          <input type="number" id="fDonToiThieu" required min="0" step="1000" value="0">
        </div>
        <div class="field" id="giamToiDaField">
          <label>Giảm tối đa (đ) <span style="font-weight:400">(0 = không giới hạn)</span></label>
          <input type="number" id="fGiamToiDa" required min="0" step="1000" value="0">
        </div>
      </div>
      <div class="grid-2">
        <div class="field">
          <label>Thời gian mở</label>
          <input type="datetime-local" id="fThoiGianMo" required>
        </div>
        <div class="field">
          <label>Thời gian đóng</label>
          <input type="datetime-local" id="fThoiGianDong" required>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">
        <button type="button" class="btn" onclick="closeModal('promoModal')">Hủy</button>
        <button type="submit" class="btn btn-gold">Xác nhận</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL MỞ KHÓA QUẢN LÝ (PIN) -->
<div class="modal-bg" id="pinModal" style="z-index:360">
  <div class="modal-box" style="max-width:360px">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700;color:var(--gold)">Mở khóa chỉnh sửa thực đơn</div>
      <button type="button" class="btn btn-sm" onclick="closeModal('pinModal')">✕</button>
    </div>
    <form id="pinForm" autocomplete="off">
      <div id="pinModalErr" class="alert"></div>
      <div class="field">
        <label for="fManagerPin">Nhập mã PIN chủ quán</label>
        <input type="password" id="fManagerPin" required placeholder="Nhập mã PIN..." inputmode="numeric">
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">
        <button type="button" class="btn" onclick="closeModal('pinModal')">Hủy</button>
        <button type="submit" class="btn btn-gold">Mở khóa</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL XÁC NHẬN CHỈNH SỬA -->
<div class="modal-bg" id="confirmModal" style="z-index:350">
  <div class="modal-box" style="max-width:440px">
    <div class="card-hdr">
      <div style="font-size:15px;font-weight:700;color:var(--gold)" id="confirmTitle">Bạn có chắc chắn muốn lưu thay đổi?</div>
      <button type="button" class="btn btn-sm" id="btnConfirmCancelX">✕</button>
    </div>
    <div class="diff-box" style="margin-top:0">
      <div class="diff-title">Chi tiết các chỉnh sửa</div>
      <ul class="diff-list" id="confirmDiffList"></ul>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px">
      <button type="button" class="btn" id="btnConfirmCancel">Tiếp tục chỉnh sửa</button>
      <button type="button" class="btn btn-gold" id="btnConfirmOk">Xác nhận chỉnh sửa</button>
    </div>
  </div>
</div>

<script>
const $ = id => document.getElementById(id);
const fmt = n => Number(n || 0).toLocaleString('vi-VN') + ' đ';
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let state = { items: [], sizes: [], variants: [], toppings: [], mon_toppings: [], promos: [] };
let isUnlocked = <?= $managerUnlocked ? 'true' : 'false' ?>;

function applyLockUI() {
  const bar = $('lockBar');
  const info = $('lockInfo');
  const btnOpen = $('btnOpenPin');
  const btnLock = $('btnLockAgain');

  if (isUnlocked) {
    bar.classList.add('unlocked');
    info.innerHTML = '<strong>Đã mở khóa quản lý:</strong> có thể thêm, sửa giá và xóa món, topping, khuyến mại trong phiên này.';
    btnOpen.style.display = 'none';
    btnLock.style.display = '';
  } else {
    bar.classList.remove('unlocked');
    info.innerHTML = '<strong>Chế độ nhân viên:</strong> chỉ được đổi trạng thái <em>Còn hàng / Hết hàng</em> cho món &amp; topping. Cần mã PIN chủ quán để thêm, sửa hoặc xóa.';
    btnOpen.style.display = '';
    btnLock.style.display = 'none';
  }

  $('btnNewMon').style.display   = isUnlocked ? '' : 'none';
  $('btnNewTp').style.display    = isUnlocked ? '' : 'none';
  $('btnNewPromo').style.display = isUnlocked ? '' : 'none';
}

$('btnOpenPin').onclick = () => {
  showModalErr('pinModalErr', '');
  $('fManagerPin').value = '';
  $('pinModal').classList.add('open');
  setTimeout(() => $('fManagerPin').focus(), 50);
};

$('btnLockAgain').onclick = async () => {
  const r = await fetch('../api/manager_unlock.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'lock' })
  });
  const j = await r.json();
  isUnlocked = !!j.unlocked;
  applyLockUI();
  renderMons();
  renderToppings();
  renderPromos();
  showAlert(j.message || 'Đã khóa lại chế độ chỉnh sửa.', true);
};

$('pinForm').onsubmit = async e => {
  e.preventDefault();
  showModalErr('pinModalErr', '');
  const pin = $('fManagerPin').value.trim();
  const r = await fetch('../api/manager_unlock.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'unlock', pin })
  });
  const j = await r.json();
  if (!j.success) {
    return showModalErr('pinModalErr', j.message || 'Mã PIN không đúng.');
  }
  isUnlocked = true;
  closeModal('pinModal');
  applyLockUI();
  renderMons();
  renderToppings();
  renderPromos();
  showAlert(j.message || 'Đã mở khóa chỉnh sửa thực đơn.', true);
};

function showModalErr(id, msg) {
  const el = $(id);
  if (!el) return;
  if (!msg) { el.className = 'alert'; el.textContent = ''; }
  else { el.className = 'alert err'; el.textContent = msg; }
}
let origMon = null;
let origTp  = null;
let toastTimer = null;

function showChangeToast(title, items) {
  const toast = $('changeToast');
  $('changeToastTitle').textContent = title;
  $('changeToastList').innerHTML = (items.length ? items : ['Không có thay đổi']).map(x => `<li>• ${x}</li>`).join('');
  clearTimeout(toastTimer);
  toast.classList.remove('show');
  requestAnimationFrame(() => toast.classList.add('show'));
  toastTimer = setTimeout(() => toast.classList.remove('show'), 2200);
}

function renderDiffList(ulId, diffs) {
  const el = $(ulId);
  if (!el) return;
  el.innerHTML = diffs.length
    ? diffs.map(d => `<li>• ${d}</li>`).join('')
    : '<li class="diff-empty">Chưa có thay đổi nào.</li>';
}

let pendingConfirm = null;
function openConfirmModal(title, diffs, onConfirm, onCancel) {
  $('confirmTitle').textContent = title;
  renderDiffList('confirmDiffList', diffs);
  pendingConfirm = { onConfirm, onCancel };
  $('confirmModal').classList.add('open');
}
$('btnConfirmOk').onclick = async () => {
  const cb = pendingConfirm?.onConfirm;
  pendingConfirm = null;
  $('confirmModal').classList.remove('open');
  if (cb) await cb();
};
function cancelConfirmModal() {
  const cb = pendingConfirm?.onCancel;
  pendingConfirm = null;
  $('confirmModal').classList.remove('open');
  if (cb) cb();
}
$('btnConfirmCancel').onclick = cancelConfirmModal;
$('btnConfirmCancelX').onclick = cancelConfirmModal;

function showAlert(msg, ok = false) {
  const el = $('alertBox');
  el.textContent = msg;
  el.className = 'alert ' + (ok ? 'ok' : 'err');
}
function closeModal(id) { $(id).classList.remove('open'); }

document.querySelectorAll('.tab').forEach(t => {
  t.onclick = () => {
    document.querySelectorAll('.tab').forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    $('tabMon').style.display     = t.dataset.tab === 'mon' ? '' : 'none';
    $('tabTopping').style.display = t.dataset.tab === 'topping' ? '' : 'none';
    $('tabPromo').style.display   = t.dataset.tab === 'promo' ? '' : 'none';
  };
});

async function loadAll() {
  try {
    const [rMenu, rPromo] = await Promise.all([
      fetch('../api/menu.php?all=1'),
      fetch('../api/promotion.php?all=1')
    ]);
    const jMenu  = await rMenu.json();
    const jPromo = await rPromo.json();
    if (!jMenu.success) {
      if (rMenu.status === 401) location.href = 'login.php';
      return showAlert(jMenu.message);
    }
    state = { ...jMenu, items: jMenu.data || [], promos: jPromo.success ? (jPromo.data || []) : [] };
    renderMons();
    renderToppings();
    renderPromos();
  } catch (e) {
    showAlert('Lỗi tải dữ liệu thực đơn: ' + e.message);
  }
}

function renderMons() {
  $('monBody').innerHTML = state.items.map(m => {
    const vars = state.variants.filter(v => v.MaMon === m.MaMon);
    const vStr = vars.map(v => `${v.MaSize === '0' ? 'Chuẩn' : v.MaSize}: <strong>${fmt(v.GiaMon)}</strong>`).join(' • ');
    const isOn = m.TrangThai === 'DangBan';
    const st = isOn
      ? '<span class="badge badge-on">Đang bán</span>'
      : '<span class="badge badge-off">Hết hàng</span>';
    const toggleBtn = isOn
      ? `<button class="btn btn-sm btn-red" onclick="toggleMonStatus('${esc(m.MaMon)}','NgungBan')">Báo hết hàng</button>`
      : `<button class="btn btn-sm btn-green" onclick="toggleMonStatus('${esc(m.MaMon)}','DangBan')">Mở bán lại</button>`;
    const mgrBtns = isUnlocked
      ? ` <button class="btn btn-sm" onclick="editMon('${esc(m.MaMon)}')">Sửa</button>
          <button class="btn btn-sm btn-red" onclick="delMon('${esc(m.MaMon)}')">Xóa</button>`
      : '';
    return `
      <tr data-mamon="${esc(m.MaMon)}">
        <td><strong>${esc(m.MaMon)}</strong></td>
        <td>${esc(m.TenMon)}</td>
        <td>${esc(m.LoaiMon)}</td>
        <td>${vStr || '<span style="color:var(--text-muted)">Chưa có giá</span>'}</td>
        <td>${st}</td>
        <td style="text-align:right;white-space:nowrap">
          ${toggleBtn}${mgrBtns}
        </td>
      </tr>
    `;
  }).join('');
}

function renderToppings() {
  $('tpBody').innerHTML = state.toppings.map(t => {
    const isOn = (t.TrangThai || 'DangBan') === 'DangBan';
    const st = isOn
      ? '<span class="badge badge-on">Đang bán</span>'
      : '<span class="badge badge-off">Hết hàng</span>';
    const toggleBtn = isOn
      ? `<button class="btn btn-sm btn-red" onclick="toggleTpStatus('${esc(t.MaTopping)}','NgungBan')">Báo hết hàng</button>`
      : `<button class="btn btn-sm btn-green" onclick="toggleTpStatus('${esc(t.MaTopping)}','DangBan')">Mở bán lại</button>`;
    const mgrBtns = isUnlocked
      ? ` <button class="btn btn-sm" onclick="editTp('${esc(t.MaTopping)}')">Sửa</button>
          <button class="btn btn-sm btn-red" onclick="delTp('${esc(t.MaTopping)}')">Xóa</button>`
      : '';
    return `
      <tr data-matp="${esc(t.MaTopping)}">
        <td><strong>${esc(t.MaTopping)}</strong></td>
        <td>${esc(t.TenTopping)}</td>
        <td>${fmt(t.GiaTopping)}</td>
        <td>${st}</td>
        <td style="text-align:right;white-space:nowrap">
          ${toggleBtn}${mgrBtns}
        </td>
      </tr>
    `;
  }).join('');
}

window.toggleMonStatus = async (ma, trangThai) => {
  const r = await fetch('../api/menu.php', {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ MaMon: ma, TrangThai: trangThai })
  });
  const j = await r.json();
  showAlert(j.message, j.success);
  if (j.success) {
    await loadAll();
    const row = document.querySelector(`#monBody tr[data-mamon="${CSS.escape(ma)}"]`);
    if (row) row.classList.add('row-changed');
  }
};

window.toggleTpStatus = async (ma, trangThai) => {
  const r = await fetch('../api/topping.php', {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ MaTopping: ma, TrangThai: trangThai })
  });
  const j = await r.json();
  showAlert(j.message, j.success);
  if (j.success) {
    await loadAll();
    const row = document.querySelector(`#tpBody tr[data-matp="${CSS.escape(ma)}"]`);
    if (row) row.classList.add('row-changed');
  }
};

function buildMonModal(mon = null) {
  showModalErr('monModalErr', '');
  $('monMode').value = mon ? 'edit' : 'create';
  $('monModalTitle').textContent = mon ? `Sửa món: ${mon.MaMon}` : 'Thêm món mới';
  $('fMaMon').value = mon ? mon.MaMon : '';
  $('fMaMon').disabled = !!mon;
  $('fTenMon').value = mon ? mon.TenMon : '';
  $('fLoaiMon').value = mon ? mon.LoaiMon : '';
  $('fTrangThai').value = mon ? mon.TrangThai : 'DangBan';

  const curVars = mon ? state.variants.filter(v => v.MaMon === mon.MaMon) : [];
  $('sizeInputs').innerHTML = state.sizes.map(s => {
    const found = curVars.find(v => v.MaSize === s.MaSize);
    return `
      <div style="display:flex;align-items:center;gap:6px">
        <span style="min-width:58px;font-size:12px">${s.MaSize === '0' ? 'Chuẩn' : 'Size ' + s.MaSize}</span>
        <input type="number" class="sz-price" data-masize="${s.MaSize}" data-mabienthe="${found ? found.MaBienThe : ''}"
               value="${found ? Number(found.GiaMon) : ''}" min="0" step="1000" placeholder="Không dùng">
      </div>
    `;
  }).join('');

  const curTps = mon ? state.mon_toppings.filter(mt => mt.MaMon === mon.MaMon) : [];
  origMon = mon ? {
    TenMon: mon.TenMon,
    LoaiMon: mon.LoaiMon,
    TrangThai: mon.TrangThai,
    variants: Object.fromEntries(curVars.map(v => [v.MaSize, Number(v.GiaMon)])),
    toppings: Object.fromEntries(curTps.map(mt => [mt.MaTopping, Number(mt.SoLuongToiDa)]))
  } : null;

  $('monTpInputs').innerHTML = state.toppings.map(t => {
    const found = curTps.find(mt => mt.MaTopping === t.MaTopping);
    return `
      <div class="tp-row">
        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer">
          <input type="checkbox" class="tp-chk" value="${t.MaTopping}" ${found ? 'checked' : ''} style="width:auto">
          <span>${t.TenTopping}</span>
        </label>
        <input type="number" class="tp-max" data-matp="${t.MaTopping}" value="${found ? found.SoLuongToiDa : 2}"
               min="1" max="10" style="width:52px;padding:4px 6px" title="Số lượng tối đa">
      </div>
    `;
  }).join('');

  $('monModal').classList.add('open');
}

function computeMonDiffs() {
  const diffs = [];
  const maMon = $('fMaMon').value.trim();
  const ten   = $('fTenMon').value.trim();
  const loai  = $('fLoaiMon').value.trim();
  const tt    = $('fTrangThai').value;
  const ttLbl = v => v === 'DangBan' ? 'Đang bán' : 'Ngừng bán';

  if (!origMon) {
    if (maMon) diffs.push(`Thêm món mới: <strong>${esc(maMon)}</strong> — ${esc(ten) || '(chưa nhập tên)'}`);
    if (loai)  diffs.push(`Loại: ${esc(loai)} (${ttLbl(tt)})`);
  } else {
    if (ten !== origMon.TenMon)       diffs.push(`Tên món: ${esc(origMon.TenMon)} → <strong>${esc(ten)}</strong>`);
    if (loai !== origMon.LoaiMon)     diffs.push(`Loại món: ${esc(origMon.LoaiMon)} → <strong>${esc(loai)}</strong>`);
    if (tt !== origMon.TrangThai)     diffs.push(`Trạng thái: ${ttLbl(origMon.TrangThai)} → <strong>${ttLbl(tt)}</strong>`);
  }

  document.querySelectorAll('.sz-price').forEach(inp => {
    const sz = inp.dataset.masize;
    const szLbl = sz === '0' ? 'Chuẩn' : `Size ${sz}`;
    const hasVal = inp.value !== '';
    const newGia = hasVal ? Number(inp.value) : null;
    const oldGia = origMon ? (origMon.variants[sz] ?? null) : null;

    if (!origMon && hasVal) {
      diffs.push(`${szLbl}: <strong>${fmt(newGia)}</strong>`);
    } else if (origMon) {
      if (oldGia === null && newGia !== null) diffs.push(`Thêm ${szLbl}: <strong>${fmt(newGia)}</strong>`);
      else if (oldGia !== null && newGia === null) diffs.push(`− Bỏ ${szLbl}`);
      else if (oldGia !== null && newGia !== null && oldGia !== newGia) diffs.push(`Giá ${szLbl}: ${fmt(oldGia)} → <strong>${fmt(newGia)}</strong>`);
    }
  });

  const tpMap = Object.fromEntries(state.toppings.map(t => [t.MaTopping, t.TenTopping]));
  document.querySelectorAll('.tp-chk').forEach(chk => {
    const code = chk.value;
    const maxInp = document.querySelector(`.tp-max[data-matp="${code}"]`);
    const newMax = Number(maxInp?.value || 1);
    const oldMax = origMon ? (origMon.toppings[code] ?? null) : null;
    const name = tpMap[code] || code;

    if (!origMon && chk.checked) {
      diffs.push(`+ Topping: ${name} (tối đa ${newMax})`);
    } else if (origMon) {
      if (oldMax === null && chk.checked) diffs.push(`+ Thêm topping: ${name} (tối đa ${newMax})`);
      else if (oldMax !== null && !chk.checked) diffs.push(`− Bỏ topping: ${name}`);
      else if (oldMax !== null && chk.checked && oldMax !== newMax) diffs.push(`Topping ${name}: tối đa ${oldMax} → <strong>${newMax}</strong>`);
    }
  });

  return diffs;
}

$('btnNewMon').onclick = () => buildMonModal(null);
window.editMon = ma => buildMonModal(state.items.find(m => m.MaMon === ma));

window.delMon = async ma => {
  if (!confirm(`Xóa món ${ma}?`)) return;
  const r = await fetch(`../api/menu.php?mamon=${encodeURIComponent(ma)}`, { method: 'DELETE' });
  const j = await r.json();
  showAlert(j.message, j.success);
  if (j.success) loadAll();
};

$('monForm').onsubmit = e => {
  e.preventDefault();
  showModalErr('monModalErr', '');
  const mode  = $('monMode').value;
  const maMon = $('fMaMon').value.trim();

  const sizes = [];
  const removedSizes = [];
  document.querySelectorAll('.sz-price').forEach(inp => {
    if (inp.value !== '') {
      sizes.push({ MaSize: inp.dataset.masize, MaBienThe: inp.dataset.mabienthe, GiaMon: Number(inp.value) });
    } else if (inp.dataset.mabienthe) {
      removedSizes.push({ MaSize: inp.dataset.masize, MaBienThe: Number(inp.dataset.mabienthe) });
    }
  });

  if (!sizes.length) {
    return showModalErr('monModalErr', 'Vui lòng nhập giá cho ít nhất 1 size.');
  }

  const diffs = computeMonDiffs();
  if (mode === 'edit' && !diffs.length) {
    return showModalErr('monModalErr', 'Chưa có thay đổi nào để lưu.');
  }

  const toppings = [];
  document.querySelectorAll('.tp-chk:checked').forEach(chk => {
    const maxInp = document.querySelector(`.tp-max[data-matp="${chk.value}"]`);
    toppings.push({ MaTopping: chk.value, SoLuongToiDa: Number(maxInp?.value || 1) });
  });

  const payload = {
    MaMon: maMon,
    TenMon: $('fTenMon').value.trim(),
    LoaiMon: $('fLoaiMon').value.trim(),
    TrangThai: $('fTrangThai').value,
    sizes,
    toppings
  };

  openConfirmModal(
    mode === 'create' ? `Bạn có chắc chắn muốn thêm món ${maMon}?` : `Bạn có chắc chắn muốn cập nhật món ${maMon}?`,
    diffs,
    async () => {
      const r = await fetch('../api/menu.php', {
        method: mode === 'create' ? 'POST' : 'PUT',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(payload)
      });
      const j = await r.json();
      if (!j.success) return showModalErr('monModalErr', j.message);

      if (mode === 'edit') {
        for (const sz of sizes) {
          const resBt = await fetch('../api/bienthemon.php', {
            method: sz.MaBienThe ? 'PUT' : 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify(sz.MaBienThe
              ? { MaBienThe: Number(sz.MaBienThe), GiaMon: sz.GiaMon }
              : { MaMon: maMon, MaSize: sz.MaSize, GiaMon: sz.GiaMon })
          });
          const jBt = await resBt.json();
          if (!jBt.success) return showModalErr('monModalErr', jBt.message);
        }
        for (const rem of removedSizes) {
          const resDel = await fetch(`../api/bienthemon.php?id=${rem.MaBienThe}`, { method: 'DELETE' });
          const jDel = await resDel.json();
          if (!jDel.success) return showModalErr('monModalErr', jDel.message);
        }
      }

      closeModal('monModal');
      await loadAll();
      const row = document.querySelector(`#monBody tr[data-mamon="${CSS.escape(maMon)}"]`);
      if (row) row.classList.add('row-changed');
      showChangeToast(mode === 'create' ? `Đã thêm món ${maMon}` : `Đã thay đổi món ${maMon}`, diffs);
    }
  );
};

// Topping CRUD
$('btnNewTp').onclick = () => {
  showModalErr('tpModalErr', '');
  origTp = null;
  $('tpMode').value = 'create';
  $('tpModalTitle').textContent = 'Thêm topping';
  $('fMaTp').value = ''; $('fMaTp').disabled = false;
  $('fTenTp').value = ''; $('fGiaTp').value = 5000;
  $('tpModal').classList.add('open');
};
window.editTp = ma => {
  showModalErr('tpModalErr', '');
  const t = state.toppings.find(x => x.MaTopping === ma);
  origTp = { TenTopping: t.TenTopping, GiaTopping: Number(t.GiaTopping) };
  $('tpMode').value = 'edit';
  $('tpModalTitle').textContent = `Sửa topping: ${ma}`;
  $('fMaTp').value = t.MaTopping; $('fMaTp').disabled = true;
  $('fTenTp').value = t.TenTopping; $('fGiaTp').value = Number(t.GiaTopping);
  $('tpModal').classList.add('open');
};
function computeTpDiffs() {
  const diffs = [];
  const ma  = $('fMaTp').value.trim();
  const ten = $('fTenTp').value.trim();
  const gia = Number($('fGiaTp').value || 0);
  if (!origTp) {
    if (ma) diffs.push(`Thêm topping: <strong>${ma}</strong> — ${ten || '(chưa nhập tên)'} (${fmt(gia)})`);
  } else {
    if (ten !== origTp.TenTopping) diffs.push(`Tên topping: ${origTp.TenTopping} → <strong>${ten}</strong>`);
    if (gia !== origTp.GiaTopping) diffs.push(`Giá: ${fmt(origTp.GiaTopping)} → <strong>${fmt(gia)}</strong>`);
  }
  return diffs;
}

window.delTp = async ma => {
  if (!confirm(`Xóa topping ${ma}?`)) return;
  const r = await fetch(`../api/topping.php?id=${encodeURIComponent(ma)}`, { method: 'DELETE' });
  const j = await r.json();
  showAlert(j.message, j.success);
  if (j.success) loadAll();
};
$('tpForm').onsubmit = e => {
  e.preventDefault();
  showModalErr('tpModalErr', '');
  const mode = $('tpMode').value;
  const maTp = $('fMaTp').value.trim();
  const diffs = computeTpDiffs();
  if (mode === 'edit' && !diffs.length) {
    return showModalErr('tpModalErr', 'Chưa có thay đổi nào để lưu.');
  }

  const payload = {
    MaTopping: maTp,
    TenTopping: $('fTenTp').value.trim(),
    GiaTopping: Number($('fGiaTp').value)
  };

  openConfirmModal(
    mode === 'create' ? `Bạn có chắc chắn muốn thêm topping ${maTp}?` : `Bạn có chắc chắn muốn cập nhật topping ${maTp}?`,
    diffs,
    async () => {
      const r = await fetch('../api/topping.php', {
        method: mode === 'create' ? 'POST' : 'PUT',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(payload)
      });
      const j = await r.json();
      if (!j.success) return showModalErr('tpModalErr', j.message);
      closeModal('tpModal');
      await loadAll();
      const row = document.querySelector(`#tpBody tr[data-matp="${CSS.escape(maTp)}"]`);
      if (row) row.classList.add('row-changed');
      showChangeToast(mode === 'create' ? `Đã thêm topping ${maTp}` : `Đã thay đổi topping ${maTp}`, diffs);
    }
  );
};

// Khuyến mại CRUD
let origPromo = null;

function toDatetimeLocal(sqlDt) {
  if (!sqlDt) return '';
  return String(sqlDt).replace(' ', 'T').slice(0, 16);
}
function fmtDateTime(sqlDt) {
  if (!sqlDt) return '';
  const d = new Date(String(sqlDt).replace(' ', 'T'));
  if (isNaN(d.getTime())) return sqlDt;
  const pad = n => String(n).padStart(2, '0');
  return `${pad(d.getDate())}/${pad(d.getMonth()+1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
}
function updatePromoTypeUI() {
  const isPct = $('fHinhThucGiam').value === 'PhanTram';
  $('lblGiaTriGiam').textContent = isPct ? 'Giá trị giảm (%)' : 'Số tiền giảm cố định (đ)';
  $('fGiaTriGiam').min  = isPct ? '1' : '1000';
  $('fGiaTriGiam').max  = isPct ? '100' : '';
  $('fGiaTriGiam').step = isPct ? '1' : '1000';
  $('giamToiDaField').style.display = isPct ? '' : 'none';
  $('fGiamToiDa').required = isPct;
}
$('fHinhThucGiam').onchange = updatePromoTypeUI;

function renderPromos() {
  if (!state.promos.length) {
    $('promoBody').innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">Chưa có chương trình khuyến mại nào.</td></tr>';
    return;
  }
  $('promoBody').innerHTML = state.promos.map(p => {
    const isOn = p.TrangThai === 'HoatDong';
    const st = isOn
      ? '<span class="badge badge-on">Hoạt động</span>'
      : '<span class="badge badge-off">Ngừng</span>';
    const valStr = p.HinhThucGiam === 'PhanTram'
      ? `<strong>${Number(p.GiaTriGiam)}%</strong>${Number(p.GiamToiDa) > 0 ? `<div style="font-size:11px;color:var(--text-muted)">Tối đa ${fmt(p.GiamToiDa)}</div>` : ''}`
      : `<strong>${fmt(p.GiaTriGiam)}</strong>`;
    const actions = isUnlocked
      ? `${isOn
            ? `<button class="btn btn-sm btn-red" onclick="togglePromoStatus('${esc(p.MaKM)}','Ngung')">Ngừng</button>`
            : `<button class="btn btn-sm btn-green" onclick="togglePromoStatus('${esc(p.MaKM)}','HoatDong')">Kích hoạt</button>`}
         <button class="btn btn-sm" onclick="editPromo('${esc(p.MaKM)}')">Sửa</button>
         <button class="btn btn-sm btn-red" onclick="delPromo('${esc(p.MaKM)}')">Xóa</button>`
      : '<span style="color:var(--text-muted);font-size:11.5px">Cần PIN quản lý</span>';
    return `
      <tr data-makm="${esc(p.MaKM)}">
        <td><strong>${esc(p.MaKM)}</strong></td>
        <td>${esc(p.TenKM)}</td>
        <td>${valStr}</td>
        <td>${fmt(p.DonToiThieu)}</td>
        <td style="font-size:11.5px;color:var(--text-muted)">${esc(fmtDateTime(p.ThoiGianMo))}<br>→ ${esc(fmtDateTime(p.ThoiGianDong))}</td>
        <td>${st}</td>
        <td style="text-align:right;white-space:nowrap">${actions}</td>
      </tr>
    `;
  }).join('');
}

function buildPromoModal(p = null) {
  showModalErr('promoModalErr', '');
  $('promoMode').value = p ? 'edit' : 'create';
  $('promoModalTitle').textContent = p ? `Sửa khuyến mại: ${p.MaKM}` : 'Thêm khuyến mại mới';
  $('fMaKM').value = p ? p.MaKM : '';
  $('fMaKM').disabled = !!p;
  $('fTenKM').value = p ? p.TenKM : '';
  $('fHinhThucGiam').value = p ? p.HinhThucGiam : 'PhanTram';
  $('fGiaTriGiam').value = p ? Number(p.GiaTriGiam) : 10;
  $('fDonToiThieu').value = p ? Number(p.DonToiThieu) : 0;
  $('fGiamToiDa').value = p ? Number(p.GiamToiDa) : 0;
  $('fTrangThaiKM').value = p ? p.TrangThai : 'HoatDong';

  const now = new Date();
  const nextMonth = new Date(now.getTime() + 30 * 86400000);
  const pad = n => String(n).padStart(2, '0');
  const fmtLocal = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;

  $('fThoiGianMo').value   = p ? toDatetimeLocal(p.ThoiGianMo)   : fmtLocal(now);
  $('fThoiGianDong').value = p ? toDatetimeLocal(p.ThoiGianDong) : fmtLocal(nextMonth);

  origPromo = p ? {
    TenKM: p.TenKM,
    HinhThucGiam: p.HinhThucGiam,
    GiaTriGiam: Number(p.GiaTriGiam),
    DonToiThieu: Number(p.DonToiThieu),
    GiamToiDa: Number(p.GiamToiDa),
    ThoiGianMo: toDatetimeLocal(p.ThoiGianMo),
    ThoiGianDong: toDatetimeLocal(p.ThoiGianDong),
    TrangThai: p.TrangThai
  } : null;

  updatePromoTypeUI();
  $('promoModal').classList.add('open');
}

$('btnNewPromo').onclick = () => buildPromoModal(null);
window.editPromo = ma => buildPromoModal(state.promos.find(x => x.MaKM === ma));

window.togglePromoStatus = async (ma, trangThai) => {
  const r = await fetch('../api/promotion.php', {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ MaKM: ma, TrangThai: trangThai })
  });
  const j = await r.json();
  showAlert(j.message, j.success);
  if (j.success) {
    await loadAll();
    const row = document.querySelector(`#promoBody tr[data-makm="${CSS.escape(ma)}"]`);
    if (row) row.classList.add('row-changed');
  }
};

window.delPromo = async ma => {
  if (!confirm(`Xóa khuyến mại ${ma}?`)) return;
  const r = await fetch(`../api/promotion.php?makm=${encodeURIComponent(ma)}`, { method: 'DELETE' });
  const j = await r.json();
  showAlert(j.message, j.success);
  if (j.success) loadAll();
};

$('promoForm').onsubmit = e => {
  e.preventDefault();
  showModalErr('promoModalErr', '');
  const mode = $('promoMode').value;
  const isPct = $('fHinhThucGiam').value === 'PhanTram';
  const giaTri = Number($('fGiaTriGiam').value);
  const payload = {
    MaKM: $('fMaKM').value.trim().toUpperCase(),
    TenKM: $('fTenKM').value.trim(),
    HinhThucGiam: $('fHinhThucGiam').value,
    GiaTriGiam: giaTri,
    DonToiThieu: Number($('fDonToiThieu').value || 0),
    GiamToiDa: isPct ? Number($('fGiamToiDa').value || 0) : giaTri,
    ThoiGianMo: $('fThoiGianMo').value,
    ThoiGianDong: $('fThoiGianDong').value,
    TrangThai: $('fTrangThaiKM').value
  };

  if (payload.ThoiGianDong <= payload.ThoiGianMo) {
    return showModalErr('promoModalErr', 'Thời gian đóng phải lớn hơn thời gian mở.');
  }

  const htLbl = v => v === 'PhanTram' ? 'Phần trăm (%)' : 'Giảm cố định (đ)';
  const diffs = [];
  if (!origPromo) {
    const valLbl = isPct ? `${payload.GiaTriGiam}%` : fmt(payload.GiaTriGiam);
    diffs.push(`Thêm khuyến mại: <strong>${esc(payload.MaKM)}</strong> — ${esc(payload.TenKM)}`);
    diffs.push(`Giảm: <strong>${valLbl}</strong> (đơn tối thiểu ${fmt(payload.DonToiThieu)})`);
  } else {
    if (payload.TenKM !== origPromo.TenKM) diffs.push(`Tên KM: ${esc(origPromo.TenKM)} → <strong>${esc(payload.TenKM)}</strong>`);
    if (payload.HinhThucGiam !== origPromo.HinhThucGiam) diffs.push(`Hình thức: ${htLbl(origPromo.HinhThucGiam)} → <strong>${htLbl(payload.HinhThucGiam)}</strong>`);
    if (payload.GiaTriGiam !== origPromo.GiaTriGiam) diffs.push(`Giá trị giảm: ${origPromo.GiaTriGiam} → <strong>${payload.GiaTriGiam}</strong>`);
    if (payload.DonToiThieu !== origPromo.DonToiThieu) diffs.push(`Đơn tối thiểu: ${fmt(origPromo.DonToiThieu)} → <strong>${fmt(payload.DonToiThieu)}</strong>`);
    if (isPct && payload.GiamToiDa !== origPromo.GiamToiDa) diffs.push(`Giảm tối đa: ${fmt(origPromo.GiamToiDa)} → <strong>${fmt(payload.GiamToiDa)}</strong>`);
    if (payload.ThoiGianMo !== origPromo.ThoiGianMo) diffs.push(`Thời gian mở: ${origPromo.ThoiGianMo} → <strong>${payload.ThoiGianMo}</strong>`);
    if (payload.ThoiGianDong !== origPromo.ThoiGianDong) diffs.push(`Thời gian đóng: ${origPromo.ThoiGianDong} → <strong>${payload.ThoiGianDong}</strong>`);
    if (payload.TrangThai !== origPromo.TrangThai) diffs.push(`Trạng thái: ${origPromo.TrangThai} → <strong>${payload.TrangThai}</strong>`);
    if (!diffs.length) return showModalErr('promoModalErr', 'Chưa có thay đổi nào để lưu.');
  }

  openConfirmModal(
    mode === 'create' ? `Bạn có chắc chắn muốn thêm khuyến mại ${payload.MaKM}?` : `Bạn có chắc chắn muốn cập nhật khuyến mại ${payload.MaKM}?`,
    diffs,
    async () => {
      const r = await fetch('../api/promotion.php', {
        method: mode === 'create' ? 'POST' : 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const j = await r.json();
      if (!j.success) return showModalErr('promoModalErr', j.message);
      closeModal('promoModal');
      await loadAll();
      const row = document.querySelector(`#promoBody tr[data-makm="${CSS.escape(payload.MaKM)}"]`);
      if (row) row.classList.add('row-changed');
      showChangeToast(mode === 'create' ? `Đã thêm khuyến mại ${payload.MaKM}` : `Đã cập nhật khuyến mại ${payload.MaKM}`, diffs);
    }
  );
};

applyLockUI();
loadAll();
</script>
</body>
</html>
