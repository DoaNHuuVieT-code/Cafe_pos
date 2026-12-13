<?php
// view/main.php — Màn hình Bán hàng chính (POS)
require_once __DIR__ . '/../core/auth.php';
$shift = require_open_shift();
$user  = current_user();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>MỘC • Bán hàng chính</title>
<link rel="stylesheet" href="../assets/css/main.css?v=<?= filemtime(__DIR__ . '/../assets/css/main.css') ?>">
</head>
<body>

<!-- ═══ TOPBAR ═══════════════════════════════════════════ -->
<header class="topbar">
  <div class="tb-logo">
    <div class="tb-logo-icon">M</div>
    <div class="tb-logo-text">
      <div class="name">MỘC</div>
      <div class="sub">Cà phê • Chi nhánh 01</div>
    </div>
  </div>
  <div class="tb-div"></div>
  <div class="tb-field">
    <label>Mã ca làm việc</label>
    <span id="tbCa"><?= e($shift['MaCaHienThi']) ?></span>
  </div>
  <div class="tb-div"></div>
  <div class="tb-field">
    <label>Thu ngân hiện tại</label>
    <span id="tbNV"><?= e($shift['TenNV']) ?></span>
  </div>
  <div class="tb-div"></div>
  <div class="tb-field">
    <label>Tiền đầu ca</label>
    <span id="tbTien"><?= number_format((float)$shift['TienDauCa'], 0, ',', '.') ?> đ</span>
  </div>
  <div class="tb-right">
    <nav class="tb-nav">
      <button type="button" class="tb-btn" id="btnShiftOrders">Đơn trong ca</button>
      <a href="menu.php" class="tb-btn">Thực đơn</a>
      <a href="shift.php" class="tb-btn">Ca làm việc</a>
      <div class="tb-dropdown" id="accountDropdown">
        <button type="button" class="tb-btn" id="btnAccountMenu">Tài khoản ▾</button>
        <div class="tb-dd-menu" id="accountMenu">
          <button type="button" class="tb-dd-item" id="btnChangePass">Đổi mật khẩu</button>
          <a href="login.php?logout=1" class="tb-dd-item danger">Đăng xuất</a>
        </div>
      </div>
    </nav>
    <div class="tb-time">
      <div class="h" id="clock">--:--:--</div>
      <div class="d" id="clockDate">--/--/----</div>
    </div>
  </div>
</header>

<!-- ═══ LAYOUT ══════════════════════════════════════════ -->
<div class="layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sb-sec">
      <div class="sb-title">Danh mục</div>
      <div id="catList">
        <div class="cat-item active" data-loai="">
          <span class="cat-icon">⊞</span>
          <span class="cat-name">Tất cả</span>
          <span class="cat-badge" id="bdgAll">0</span>
        </div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">
    <div class="searchbar">
      <div class="search-wrap">
        <span class="search-ico">🔍</span>
        <input type="text" class="search-inp" id="searchInp"
               placeholder="Tìm tên món hoặc mã món...">
        <span class="search-kbd">F2</span>
      </div>
    </div>
    <div class="content">
      <div class="content-hdr">
        <div class="content-title">
          <span id="ctTitle">Tất cả món</span>
          <span class="content-count" id="ctCount"></span>
        </div>
        <div class="content-hint">Chọn món để thêm vào đơn</div>
      </div>
      <div class="menu-grid" id="menuGrid"><div class="spin"></div></div>
      <div id="gridFoot" style="margin-top:14px;font-size:10px;color:var(--text-dim);text-align:center"></div>
    </div>
  </main>

  <!-- ORDER PANEL -->
  <aside class="panel">
    <div class="panel-hdr">
      <div class="panel-title-row">
        <div class="panel-title">Đơn hàng</div>
        <div class="panel-count"><span id="orderCnt">0</span> món</div>
      </div>
    </div>
    <div class="panel-items" id="panelItems">
      <div class="empty-cart">
        <div class="empty-ico">🛒</div>
        <div>Chưa có món nào</div>
        <div style="font-size:10px;margin-top:3px;color:var(--text-dim)">Chọn món từ thực đơn</div>
      </div>
    </div>
    <div class="panel-note" id="panelNote" style="display:none">
      <button type="button" class="note-btn" id="btnOrderNote">☑ &nbsp;<span id="orderNoteLbl">Thêm ghi chú cho đơn hàng</span></button>
    </div>
    <div class="panel-sum" id="panelSum" style="display:none">
      <div class="sum-row">
        <span class="sum-label">Tổng trước giảm</span>
        <span class="sum-val" id="sumSub">0 đ</span>
      </div>
      <div class="sum-row">
        <span class="sum-label">Khuyến mại <span id="promoHint" style="color:var(--gold);font-size:10.5px"></span></span>
        <span class="sum-val green" id="sumDis">0 đ</span>
      </div>
      <div class="sum-total">
        <div>
          <div class="sum-total-label">Cần thanh toán</div>
          <div class="sum-tax">Đã bao gồm thuế</div>
        </div>
        <div class="sum-total-val" id="sumTotal">0 đ</div>
      </div>
    </div>
    <div class="panel-acts">
      <button type="button" class="btn-cancel" id="btnCancel">Hủy</button>
      <button type="button" class="btn-save" id="btnSaveOrder">Lưu tạm</button>
      <button type="button" class="btn-checkout" id="btnCheckout">
        Thanh toán
        <kbd style="background:rgba(0,0,0,.2);border:none;border-radius:3px;padding:1px 5px;font-size:9px;color:#111">F9</kbd>
      </button>
    </div>
  </aside>

</div><!-- /layout -->

<!-- ═══ BOTBAR ════════════════════════════════════════════ -->
<footer class="botbar">
  <div class="bot-left">Thu ngân: <?= e($user['TenNV']) ?></div>
  <div class="bot-sc">
    <div class="sc"><kbd>F2</kbd> Tìm món</div>
    <div class="sc"><kbd>F9</kbd> Thanh toán</div>
    <div class="sc"><kbd>Esc</kbd> Đóng hộp thoại</div>
  </div>
  <div class="bot-right">Máy thu ngân 01 • v1.0</div>
</footer>

<!-- ═══ MODAL: TÙY CHỌN MÓN ═════════════════════════════ -->
<div class="backdrop" id="backdrop">
  <div class="modal">
    <div class="m-hdr">
      <div class="m-label">TÙY CHỌN MÓN • <span id="mCode"></span></div>
      <div class="m-title" id="mName">—</div>
      <div class="m-sub"  id="mSub">—</div>
      <button class="m-close" id="mClose">✕</button>
    </div>

    <div class="m-body">
      <div id="sizeSection">
        <div class="sec-hdr">
          <span class="sec-title">Chọn size</span>
          <span class="sec-badge req" id="sizeBadge">Bắt buộc • Chọn 1</span>
        </div>
        <div class="size-opts" id="sizeOpts"></div>
      </div>

      <div id="tpSection">
        <div class="sec-hdr">
          <span class="sec-title">Thêm topping</span>
          <span class="sec-badge" id="tpBadge">Đã chọn 0 phần</span>
        </div>
        <div class="tp-list" id="tpList"></div>
      </div>

      <div class="qty-sec">
        <span class="qty-label">Số lượng</span>
        <div class="qty-ctrl">
          <button class="qty-btn-lg" id="qMinus">−</button>
          <span class="qty-disp" id="qDisp">1</span>
          <button class="qty-btn-lg" id="qPlus">+</button>
        </div>
      </div>
    </div>

    <div class="m-foot">
      <div class="m-breakdown" id="mBreak"></div>
      <div class="m-price" id="mPrice">0 <span class="unit">đ</span></div>
      <button class="btn-add" id="btnAdd">
        <span id="btnAddLabel">+ Thêm vào đơn</span>
        <span id="btnAddPrice">0 đ</span>
      </button>
    </div>
  </div>
</div>

<!-- ═══ MODAL: THANH TOÁN ═════════════════════════════════ -->
<div class="backdrop" id="checkoutBackdrop">
  <div class="modal">
    <div class="m-hdr">
      <div class="m-label">THANH TOÁN ĐƠN HÀNG</div>
      <div class="m-title" id="coTitle">Xác nhận thanh toán</div>
      <button class="m-close" id="coClose">✕</button>
    </div>
    <div class="m-body">
      <div class="pm-methods">
        <button type="button" class="pm-opt sel" data-pm="TienMat">💵 Tiền mặt</button>
        <button type="button" class="pm-opt" data-pm="ChuyenKhoan">🏦 Chuyển khoản</button>
      </div>

      <div id="cashBox">
        <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:6px">Tiền khách đưa (đ)</label>
        <input type="number" class="cash-inp" id="cashInput" min="0" step="1000">
        <div class="quick-cash" id="quickCash">
          <button type="button" class="qc-btn" data-exact="1">Đủ tiền</button>
          <button type="button" class="qc-btn" data-amt="50000">50.000</button>
          <button type="button" class="qc-btn" data-amt="100000">100.000</button>
          <button type="button" class="qc-btn" data-amt="200000">200.000</button>
          <button type="button" class="qc-btn" data-amt="500000">500.000</button>
        </div>
      </div>

      <div style="background:var(--s2);border-radius:8px;padding:12px">
        <div class="co-row"><span>Tổng trước giảm</span><span id="coSub">0 đ</span></div>
        <div class="co-row"><span>Giảm giá</span><span id="coDis" style="color:var(--green)">0 đ</span></div>
        <div class="co-row big"><span>Cần thanh toán</span><span id="coTotal" style="color:var(--gold)">0 đ</span></div>
        <div class="co-row" id="coChangeRow" style="margin-top:6px">
          <span>Tiền thối lại</span><strong id="coChange" style="color:var(--green)">0 đ</strong>
        </div>
      </div>
    </div>
    <div class="m-foot">
      <button type="button" class="btn-add" id="btnConfirmPay">
        <span>Xác nhận thanh toán &amp; In hóa đơn</span>
        <span id="coBtnAmt">0 đ</span>
      </button>
    </div>
  </div>
</div>

<!-- ═══ MODAL: IN HÓA ĐƠN ═════════════════════════════════ -->
<div class="backdrop" id="receiptBackdrop">
  <div class="modal">
    <div class="m-hdr">
      <div class="m-label">HÓA ĐƠN BÁN HÀNG</div>
      <div class="m-title">Xem trước &amp; In hóa đơn</div>
      <button class="m-close" id="rcClose">✕</button>
    </div>
    <div class="m-body">
      <div class="receipt-paper" id="receiptPaper"></div>
    </div>
    <div class="m-foot" style="display:flex;gap:8px">
      <button type="button" class="btn-save" style="flex:1" id="rcDone">Đóng</button>
      <button type="button" class="btn-add" style="flex:2;justify-content:center" onclick="window.print()">🖨 In hóa đơn</button>
    </div>
  </div>
</div>

<!-- ═══ MODAL: ĐƠN TRONG CA ═══════════════════════════════ -->
<div class="backdrop" id="ordersBackdrop">
  <div class="modal" style="max-width:540px">
    <div class="m-hdr">
      <div class="m-label">DANH SÁCH ĐƠN TRONG CA</div>
      <div class="m-title">Quản lý đơn hàng ca hiện tại</div>
      <button class="m-close" id="ordClose">✕</button>
    </div>
    <div class="m-body" id="ordersList" style="max-height:65vh;overflow-y:auto"></div>
  </div>
</div>

<!-- ═══ MODAL: ĐỔI MẬT KHẨU ═══════════════════════════════ -->
<div class="backdrop" id="passBackdrop">
  <div class="modal" style="max-width:400px">
    <div class="m-hdr">
      <div class="m-label">TÀI KHOẢN • <?= e($user['MaNV']) ?></div>
      <div class="m-title">Đổi mật khẩu</div>
      <button class="m-close" id="passClose">✕</button>
    </div>
    <form id="passForm">
      <div class="m-body">
        <div id="passMsg" style="display:none;padding:9px 11px;border-radius:7px;font-size:12px;margin-bottom:12px"></div>
        <div style="margin-bottom:12px">
          <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:5px">Mật khẩu hiện tại</label>
          <input type="password" class="cash-inp" id="passOld" style="font-size:13.5px;font-weight:400;margin-bottom:0" required>
        </div>
        <div style="margin-bottom:12px">
          <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:5px">Mật khẩu mới (tối thiểu 4 ký tự)</label>
          <input type="password" class="cash-inp" id="passNew" style="font-size:13.5px;font-weight:400;margin-bottom:0" required minlength="4">
        </div>
        <div>
          <label style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:5px">Nhập lại mật khẩu mới</label>
          <input type="password" class="cash-inp" id="passConfirm" style="font-size:13.5px;font-weight:400;margin-bottom:0" required minlength="4">
        </div>
      </div>
      <div class="m-foot">
        <button type="submit" class="btn-add" style="justify-content:center">Cập nhật mật khẩu</button>
      </div>
    </form>
  </div>
</div>

<script src="../assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
