<?php
// view/shift.php — Quản lý ca làm việc (Mở ca, Đóng ca, Đối chiếu tiền mặt, Đổi mật khẩu)
require_once __DIR__ . '/../core/auth.php';
$user = require_login();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>MỘC • Quản lý ca làm việc</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0d0d0d;--s1:#181818;--s2:#222;--s3:#2c2c2c;
  --border:#2a2a2a;--border2:#383838;--gold:#c8a86b;--gold-lt:#d4b87a;
  --gold-dim:rgba(200,168,107,.12);--gold-bdr:rgba(200,168,107,.45);
  --text:#ede9e0;--text-muted:#888;--text-dim:#555;
  --green:#52c97a;--red:#e05252;
}
html,body{min-height:100%;font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg);color:var(--text);font-size:13.5px;line-height:1.45}
.topbar{height:54px;background:var(--s1);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 20px}
.tb-left{display:flex;align-items:center;gap:12px}
.tb-logo-icon{width:34px;height:34px;background:var(--gold);border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:800;color:#111}
.tb-actions{display:flex;align-items:center;gap:8px}
.btn{padding:8px 14px;border-radius:8px;border:1px solid var(--border2);background:var(--s2);color:var(--text);cursor:pointer;font-size:12.5px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn:hover{background:var(--s3)}
.btn-gold{background:var(--gold);color:#111;border-color:var(--gold)}
.btn-gold:hover{background:var(--gold-lt)}
.btn-red{background:rgba(224,82,82,.15);color:var(--red);border-color:rgba(224,82,82,.4)}
.btn-red:hover{background:rgba(224,82,82,.25)}

.wrap{max-width:1040px;margin:24px auto;padding:0 18px;display:grid;gap:20px}
.card{background:var(--s1);border:1px solid var(--border);border-radius:12px;padding:20px}
.card-hdr{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)}
.card-title{font-size:16px;font-weight:700}
.badge{padding:4px 10px;border-radius:20px;font-size:11.5px;font-weight:600}
.badge-closed{background:var(--s2);color:var(--text-muted);border:1px solid var(--border2)}

.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
.stat{background:var(--s2);border:1px solid var(--border);border-radius:10px;padding:12px 14px}
.stat-lbl{font-size:11.5px;color:var(--text-muted);margin-bottom:4px}
.stat-val{font-size:17px;font-weight:700}
.stat-val.gold{color:var(--gold)}
.stat-val.green{color:var(--green)}
.stat-val.red{color:var(--red)}

.field{margin-bottom:14px}
.field label{display:block;font-size:12px;color:var(--text-muted);margin-bottom:6px;font-weight:600}
.field input,.field select{width:100%;padding:10px 12px;background:var(--s2);border:1px solid var(--border2);border-radius:8px;color:var(--text);font-size:13.5px;outline:none}
.field input:focus,.field select:focus{border-color:var(--gold)}

.alert{padding:10px 14px;border-radius:8px;font-size:12.5px;margin-bottom:14px;display:none}
.alert.err{display:block;background:rgba(224,82,82,.12);border:1px solid rgba(224,82,82,.4);color:var(--red)}
.alert.ok{display:block;background:rgba(82,201,122,.12);border:1px solid rgba(82,201,122,.4);color:var(--green)}

.reconcile-box{background:var(--s2);border:1px solid var(--border2);border-radius:10px;padding:14px;margin-bottom:14px}
.rec-row{display:flex;justify-content:space-between;padding:5px 0;font-size:13px}
.rec-row.total{border-top:1px solid var(--border2);margin-top:6px;padding-top:10px;font-weight:700;font-size:14.5px}

table{width:100%;border-collapse:collapse;font-size:12.5px}
th,td{padding:10px 10px;text-align:left;border-bottom:1px solid var(--border)}
th{color:var(--text-muted);font-weight:600;font-size:11.5px;text-transform:uppercase}
td.num,th.num{text-align:right}

.modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.7);display:none;align-items:center;justify-content:center;z-index:300}
.modal-bg.open{display:flex}
.modal-box{width:100%;max-width:380px;background:var(--s1);border:1px solid var(--border2);border-radius:12px;padding:22px}
.dd{position:relative}
.dd-menu{position:absolute;top:calc(100% + 6px);right:0;min-width:160px;background:var(--s1);border:1px solid var(--border2);border-radius:8px;box-shadow:0 10px 28px rgba(0,0,0,.6);padding:5px;display:none;z-index:250}
.dd-menu.open{display:block}
.dd-item{display:block;width:100%;text-align:left;padding:8px 10px;border:none;background:transparent;color:var(--text);font-size:12.5px;font-weight:600;border-radius:6px;cursor:pointer;text-decoration:none}
.dd-item:hover{background:var(--s2);color:var(--gold)}
.dd-item.danger{color:var(--red)}
.dd-item.danger:hover{background:rgba(224,82,82,.12);color:var(--red)}
</style>
</head>
<body>

<header class="topbar">
  <div class="tb-left">
    <div class="tb-logo-icon">M</div>
    <div>
      <div style="font-weight:700">MỘC • Quản lý ca làm việc</div>
      <div style="font-size:11.5px;color:var(--text-muted)">Đăng nhập: <?= e($user['TenNV']) ?> (<?= e($user['MaNV']) ?>)</div>
    </div>
  </div>
  <div class="tb-actions">
    <a href="main.php" class="btn btn-gold" id="btnGoPos" style="display:none">Vào màn hình Bán hàng</a>
    <a href="menu.php" class="btn">Quản lý thực đơn</a>
    <div class="dd" id="accDd">
      <button type="button" class="btn" id="btnAccMenu">Tài khoản ▾</button>
      <div class="dd-menu" id="accMenu">
        <button type="button" class="dd-item" id="btnPassModal">Đổi mật khẩu</button>
        <a href="login.php?logout=1" class="dd-item danger">Đăng xuất</a>
      </div>
    </div>
  </div>
</header>

<div class="wrap">
  <div id="alertBox" class="alert"></div>

  <!-- Ca hiện tại hoặc Form mở ca -->
  <div id="shiftContainer" class="card">
    <div style="color:var(--text-muted)">Đang tải thông tin ca làm việc...</div>
  </div>

  <!-- Lịch sử các ca đã đóng -->
  <div class="card">
    <div class="card-hdr">
      <div class="card-title">Lịch sử ca đã đóng (10 ca gần nhất)</div>
    </div>
    <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th>Mã ca</th>
            <th>Nhân viên</th>
            <th>Mở ca</th>
            <th>Đóng ca</th>
            <th class="num">Đầu ca</th>
            <th class="num">DT Tiền mặt</th>
            <th class="num">DT CK</th>
            <th class="num">Kỳ vọng két</th>
            <th class="num">Thực tế két</th>
            <th class="num">Chênh lệch</th>
          </tr>
        </thead>
        <tbody id="historyBody">
          <tr><td colspan="10" style="color:var(--text-muted);text-align:center">Đang tải...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal đổi mật khẩu -->
<div class="modal-bg" id="passModal">
  <div class="modal-box">
    <div class="card-hdr" style="margin-bottom:14px">
      <div class="card-title">Đổi mật khẩu</div>
      <button type="button" class="btn" id="closePassModal" style="padding:4px 9px">✕</button>
    </div>
    <div id="passAlert" class="alert"></div>
    <form id="passForm">
      <div class="field">
        <label>Mật khẩu hiện tại</label>
        <input type="password" id="oldPass" required>
      </div>
      <div class="field">
        <label>Mật khẩu mới (tối thiểu 4 ký tự)</label>
        <input type="password" id="newPass" required minlength="4">
      </div>
      <button type="submit" class="btn btn-gold" style="width:100%;justify-content:center">Cập nhật mật khẩu</button>
    </form>
  </div>
</div>

<script>
const $ = id => document.getElementById(id);
const fmt = n => Number(n || 0).toLocaleString('vi-VN') + ' đ';
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function showAlert(msg, ok = false) {
  const el = $('alertBox');
  el.textContent = msg;
  el.className = 'alert ' + (ok ? 'ok' : 'err');
}

async function loadShift() {
  const r = await fetch('../api/shift.php');
  const json = await r.json();
  if (!json.success) {
    if (r.status === 401) location.href = 'login.php';
    showAlert(json.message || 'Lỗi tải dữ liệu ca.');
    return;
  }
  renderShift(json);
  renderHistory(json.history || []);
}

function renderShift(data) {
  const s = data.open_shift;
  const box = $('shiftContainer');
  const btnPos = $('btnGoPos');

  if (!s) {
    btnPos.style.display = 'none';

    box.innerHTML = `
      <div class="card-hdr">
        <div class="card-title">Mở ca làm việc mới</div>
        <span class="badge badge-closed">Chưa có ca mở</span>
      </div>
      <form id="openShiftForm" class="grid-2">
        <div class="field">
          <label>Nhân viên phụ trách ca (đang đăng nhập)</label>
          <input type="text" value="${data.current_user.MaNV} — ${data.current_user.TenNV}" readonly style="opacity:.85;cursor:not-allowed">
        </div>
        <div class="field">
          <label>Tiền đầu ca trong két (đ)</label>
          <input type="number" id="openTienDauCa" value="500000" min="0" step="1000" required>
        </div>
        <div style="grid-column:1/-1;display:flex;justify-content:flex-end">
          <button type="submit" class="btn btn-gold">Mở ca &amp; Bắt đầu bán hàng</button>
        </div>
      </form>
    `;

    $('openShiftForm').addEventListener('submit', async e => {
      e.preventDefault();
      const res = await fetch('../api/shift.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({
          action: 'open',
          TienDauCa: $('openTienDauCa').value
        })
      });
      const j = await res.json();
      if (!j.success) return showAlert(j.message);
      location.href = 'main.php';
    });
    return;
  }

  btnPos.style.display = '';
  box.innerHTML = `
    <div class="card-hdr">
      <div>
        <div class="card-title">Ca đang mở: ${s.MaCaHienThi}</div>
        <div style="font-size:12px;color:var(--text-muted)">Phụ trách: ${s.TenNV} (${s.MaNV}) • Mở lúc: ${s.ThoiGianMo}</div>
      </div>
    </div>

    <div class="stats">
      <div class="stat">
        <div class="stat-lbl">Tiền đầu ca</div>
        <div class="stat-val">${fmt(s.TienDauCa)}</div>
      </div>
      <div class="stat">
        <div class="stat-lbl">Doanh thu tiền mặt (${s.DonDaThanhToan} đơn TT)</div>
        <div class="stat-val green">${fmt(s.DoanhThuTienMat)}</div>
      </div>
      <div class="stat">
        <div class="stat-lbl">Doanh thu chuyển khoản</div>
        <div class="stat-val">${fmt(s.DoanhThuChuyenKhoan)}</div>
      </div>
    </div>

    <div class="grid-2">
      <div class="reconcile-box">
        <div style="font-weight:700;margin-bottom:8px">Công thức đối chiếu tiền mặt</div>
        <div class="rec-row"><span>Tiền đầu ca</span><span>${fmt(s.TienDauCa)}</span></div>
        <div class="rec-row"><span>Doanh thu tiền mặt đã thanh toán</span><span>${fmt(s.DoanhThuTienMat)}</span></div>
        <div class="rec-row total"><span>Tiền kỳ vọng trong két</span><span style="color:var(--gold)">${fmt(s.TienKyVong)}</span></div>
        <div class="rec-row" style="font-size:12px;color:var(--text-muted);margin-top:6px">
          <span>Đơn chưa thanh toán: ${s.DonChuaThanhToan}</span>
          <span>Đơn đã hủy: ${s.DonDaHuy}</span>
        </div>
      </div>

      <form id="closeShiftForm">
        <div class="field">
          <label>Tiền mặt thực tế kiểm đếm cuối ca (đ)</label>
          <input type="number" id="closeTienCuoiCa" value="${s.TienKyVong}" min="0" step="1000" required>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;font-size:13px">
          <span style="color:var(--text-muted)">Chênh lệch (Thực tế − Kỳ vọng):</span>
          <strong id="diffPreview">0 đ</strong>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <a href="main.php" class="btn btn-gold">Tiếp tục bán hàng</a>
          <button type="submit" class="btn btn-red">Đóng ca &amp; Chốt sổ</button>
        </div>
      </form>
    </div>
  `;

  const inp = $('closeTienCuoiCa');
  const updateDiff = () => {
    const val = parseFloat(inp.value || 0);
    const diff = val - s.TienKyVong;
    const el = $('diffPreview');
    el.textContent = (diff > 0 ? '+' : '') + fmt(diff);
    el.style.color = diff === 0 ? 'var(--green)' : (diff > 0 ? 'var(--gold)' : 'var(--red)');
  };
  inp.addEventListener('input', updateDiff);
  updateDiff();

  $('closeShiftForm').addEventListener('submit', async e => {
    e.preventDefault();
    if (!confirm('Xác nhận đóng ca, chốt tiền mặt cuối ca và đăng xuất?')) return;
    const res = await fetch('../api/shift.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({
        action: 'close',
        TienCuoiCa: inp.value
      })
    });
    const j = await res.json();
    if (!j.success) return showAlert(j.message);
    alert(j.message);
    location.href = 'login.php';
  });
}

function renderHistory(list) {
  const body = $('historyBody');
  if (!list.length) {
    body.innerHTML = '<tr><td colspan="10" style="color:var(--text-muted);text-align:center">Chưa có ca nào đã đóng.</td></tr>';
    return;
  }
  body.innerHTML = list.map(s => {
    const diff = Number(s.ChenhLech || 0);
    const diffColor = diff === 0 ? 'var(--green)' : (diff > 0 ? 'var(--gold)' : 'var(--red)');
    return `
      <tr>
        <td><strong>${esc(s.MaCaHienThi)}</strong></td>
        <td>${esc(s.TenNV)}</td>
        <td>${s.ThoiGianMo}</td>
        <td>${s.ThoiGianDong || '—'}</td>
        <td class="num">${fmt(s.TienDauCa)}</td>
        <td class="num">${fmt(s.DoanhThuTienMat)}</td>
        <td class="num">${fmt(s.DoanhThuChuyenKhoan)}</td>
        <td class="num">${fmt(s.TienKyVong)}</td>
        <td class="num">${fmt(s.TienCuoiCa)}</td>
        <td class="num" style="color:${diffColor};font-weight:700">${(diff > 0 ? '+' : '') + fmt(diff)}</td>
      </tr>
    `;
  }).join('');
}

// Dropdown Tài khoản & Đổi mật khẩu
$('btnAccMenu').onclick = e => { e.stopPropagation(); $('accMenu').classList.toggle('open'); };
document.addEventListener('click', e => { if (!e.target.closest('#accDd')) $('accMenu').classList.remove('open'); });
$('btnPassModal').onclick = () => { $('accMenu').classList.remove('open'); $('passModal').classList.add('open'); };
$('closePassModal').onclick = () => $('passModal').classList.remove('open');
$('passForm').addEventListener('submit', async e => {
  e.preventDefault();
  const r = await fetch('../api/password_change.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      MatKhauCu: $('oldPass').value,
      MatKhauMoi: $('newPass').value
    })
  });
  const j = await r.json();
  const el = $('passAlert');
  el.textContent = j.message;
  el.className = 'alert ' + (j.success ? 'ok' : 'err');
  if (j.success) {
    $('passForm').reset();
    setTimeout(() => $('passModal').classList.remove('open'), 1000);
  }
});

loadShift();
</script>
</body>
</html>
