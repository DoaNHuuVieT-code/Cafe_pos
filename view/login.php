<?php
// view/login.php — Đăng nhập hệ thống POS (có đếm số lần nhập sai & khóa tạm thời)
require_once __DIR__ . '/../core/auth.php';

// Cấu hình giới hạn đăng nhập sai
const LOGIN_MAX_ATTEMPTS = 5;   // Số lần nhập sai tối đa trước khi khóa
const LOGIN_LOCK_SECONDS = 300; // Thời gian khóa tạm thời (giây) — 5 phút

/**
 * Lấy đường dẫn chuyển hướng sau khi đăng nhập thành công
 */
function login_get_redirect_url(): string {
    return get_open_shift() ? 'main.php' : 'shift.php';
}

/**
 * Định dạng số giây còn lại sang chuỗi dễ đọc (vd: "4 phút 35 giây")
 */
function login_format_duration(int $seconds): string {
    $seconds = max(0, $seconds);
    $mins = intdiv($seconds, 60);
    $secs = $seconds % 60;
    if ($mins > 0 && $secs > 0) {
        return "{$mins} phút {$secs} giây";
    }
    if ($mins > 0) {
        return "{$mins} phút";
    }
    return "{$secs} giây";
}

/**
 * Lấy trạng thái số lần nhập sai & khóa của một mã nhân viên
 */
function login_get_attempt_state(string $maNV): array {
    if ($maNV === '' || empty($_SESSION['login_attempts'][$maNV])) {
        return [
            'count'          => 0,
            'locked_until'   => 0,
            'remaining_lock' => 0,
            'is_locked'      => false,
        ];
    }

    $record      = $_SESSION['login_attempts'][$maNV];
    $count       = (int)($record['count'] ?? 0);
    $lockedUntil = (int)($record['locked_until'] ?? 0);
    $now         = time();

    // Nếu đã hết thời gian khóa thì tự động mở khóa và reset bộ đếm
    if ($lockedUntil > 0 && $now >= $lockedUntil) {
        unset($_SESSION['login_attempts'][$maNV]);
        return [
            'count'          => 0,
            'locked_until'   => 0,
            'remaining_lock' => 0,
            'is_locked'      => false,
        ];
    }

    $remainingLock = $lockedUntil > $now ? ($lockedUntil - $now) : 0;

    return [
        'count'          => $count,
        'locked_until'   => $lockedUntil,
        'remaining_lock' => $remainingLock,
        'is_locked'      => $remainingLock > 0,
    ];
}

/**
 * Ghi nhận 1 lần đăng nhập sai cho mã nhân viên; tự động khóa nếu đạt ngưỡng tối đa
 */
function login_record_failed_attempt(string $maNV): array {
    $state = login_get_attempt_state($maNV);
    $count = $state['count'] + 1;
    $lockedUntil = 0;

    if ($count >= LOGIN_MAX_ATTEMPTS) {
        $lockedUntil = time() + LOGIN_LOCK_SECONDS;
    }

    $_SESSION['login_attempts'][$maNV] = [
        'count'        => $count,
        'locked_until' => $lockedUntil,
    ];

    return login_get_attempt_state($maNV);
}

/**
 * Xóa bộ đếm nhập sai sau khi đăng nhập thành công
 */
function login_reset_attempts(string $maNV): void {
    unset($_SESSION['login_attempts'][$maNV]);
}

/**
 * Xử lý đăng xuất nếu có tham số ?logout
 */
function login_handle_logout(): void {
    if (isset($_GET['logout'])) {
        logout_user();
        header('Location: login.php');
        exit;
    }
}

/**
 * Kiểm tra nếu đã đăng nhập thì chuyển hướng ngay
 */
function login_redirect_if_authenticated(): void {
    if (current_user()) {
        header('Location: ' . login_get_redirect_url());
        exit;
    }
}

/**
 * Lấy danh sách nhân viên đang hoạt động để hiển thị trên form đăng nhập
 */
function login_get_active_staff(): array {
    return db_fetch_all(
        "SELECT MaNV, TenNV FROM nhanvien WHERE TrangThai = 'DangLam' ORDER BY MaNV"
    );
}

/**
 * Xác thực thông tin đăng nhập (MaNV + MatKhau) kèm kiểm tra số lần sai & khóa
 * Trả về: ['success' => bool, 'error' => string, 'user' => ?array, 'attempt' => array]
 */
function login_authenticate(string $maNV, string $matKhau): array {
    if ($maNV === '' || $matKhau === '') {
        return [
            'success' => false,
            'error'   => 'Vui lòng nhập đầy đủ mã nhân viên và mật khẩu.',
            'user'    => null,
            'attempt' => login_get_attempt_state($maNV),
        ];
    }

    // Kiểm tra ràng buộc ca làm việc đang mở: chỉ người mở ca mới được đăng nhập tiếp vào ca đó
    $openShift = get_open_shift();
    if ($openShift && $openShift['MaNV'] !== $maNV) {
        return [
            'success' => false,
            'error'   => "Ca làm việc {$openShift['MaCaHienThi']} hiện đang do nhân viên {$openShift['MaNV']} — {$openShift['TenNV']} phụ trách. Vui lòng đăng nhập đúng tài khoản này hoặc đóng ca trước khi đổi nhân viên.",
            'user'    => null,
            'attempt' => login_get_attempt_state($maNV),
        ];
    }

    // Kiểm tra tài khoản có đang bị khóa không
    $state = login_get_attempt_state($maNV);
    if ($state['is_locked']) {
        $waitText = login_format_duration($state['remaining_lock']);
        return [
            'success' => false,
            'error'   => "Tài khoản đang tạm khóa do nhập sai " . LOGIN_MAX_ATTEMPTS . " lần. Vui lòng thử lại sau {$waitText}.",
            'user'    => null,
            'attempt' => $state,
        ];
    }

    $nv = db_fetch_one(
        "SELECT MaNV, TenNV, MatKhau, TrangThai FROM nhanvien WHERE MaNV = ?",
        [$maNV]
    );

    if (!$nv || !password_verify($matKhau, $nv['MatKhau'])) {
        $newState = login_record_failed_attempt($maNV);
        if ($newState['is_locked']) {
            $waitText = login_format_duration($newState['remaining_lock']);
            $msg = "Bạn đã nhập sai {$newState['count']}/" . LOGIN_MAX_ATTEMPTS . " lần. Tài khoản đã bị tạm khóa trong {$waitText}.";
        } else {
            $left = LOGIN_MAX_ATTEMPTS - $newState['count'];
            $msg = "Mã nhân viên hoặc mật khẩu không đúng. (Sai {$newState['count']}/" . LOGIN_MAX_ATTEMPTS . " lần — còn {$left} lần thử)";
        }

        return [
            'success' => false,
            'error'   => $msg,
            'user'    => null,
            'attempt' => $newState,
        ];
    }

    if ($nv['TrangThai'] !== 'DangLam') {
        return [
            'success' => false,
            'error'   => 'Tài khoản này đã ngừng hoạt động.',
            'user'    => null,
            'attempt' => $state,
        ];
    }

    login_reset_attempts($maNV);

    return [
        'success' => true,
        'error'   => '',
        'user'    => $nv,
        'attempt' => login_get_attempt_state($maNV),
    ];
}

// =========================================================================
// Luồng xử lý chính của module đăng nhập
// =========================================================================
login_handle_logout();
login_redirect_if_authenticated();

$openShift = get_open_shift();
$error     = '';
$maNV      = trim($_POST['MaNV'] ?? ($openShift['MaNV'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matKhau = $_POST['MatKhau'] ?? '';
    $result  = login_authenticate($maNV, $matKhau);

    if ($result['success']) {
        login_user($result['user']);
        header('Location: ' . login_get_redirect_url());
        exit;
    }

    $error = $result['error'];
}

$staffList = login_get_active_staff();

// Thu thập trạng thái nhập sai hiện tại cho từng nhân viên để hiển thị realtime trên UI
$attemptStates = [];
foreach ($staffList as $s) {
    $st = login_get_attempt_state($s['MaNV']);
    if ($st['count'] > 0 || $st['is_locked']) {
        $attemptStates[$s['MaNV']] = [
            'count'          => $st['count'],
            'remaining_lock' => $st['remaining_lock'],
            'is_locked'      => $st['is_locked'],
        ];
    }
}
$currentAttempt = login_get_attempt_state($maNV);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>MỘC • Đăng nhập hệ thống</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0d0d0d;--s1:#181818;--s2:#222;--s3:#2c2c2c;
  --border:#2a2a2a;--border2:#383838;--gold:#c8a86b;--gold-lt:#d4b87a;
  --text:#ede9e0;--text-muted:#888;--red:#e05252;--amber:#e5a93c;
}
html,body{height:100%;font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg);color:var(--text);display:flex;align-items:center;justify-content:center}
.login-card{width:100%;max-width:400px;background:var(--s1);border:1px solid var(--border);border-radius:12px;padding:28px;box-shadow:0 16px 48px rgba(0,0,0,.6)}
.brand{display:flex;align-items:center;gap:12px;margin-bottom:22px}
.brand-icon{width:42px;height:42px;background:var(--gold);border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;color:#111}
.brand-name{font-size:18px;font-weight:700;letter-spacing:.5px}
.brand-sub{font-size:12px;color:var(--text-muted)}
.alert-box{display:none;padding:10px 12px;border-radius:8px;font-size:12.5px;margin-bottom:16px;line-height:1.45}
.alert-box.warn{display:block;background:rgba(229,169,60,.12);border:1px solid rgba(229,169,60,.4);color:var(--amber)}
.alert-box.err{display:block;background:rgba(224,82,82,.12);border:1px solid rgba(224,82,82,.4);color:var(--red)}
.field{margin-bottom:14px}
.field label{display:block;font-size:12px;color:var(--text-muted);margin-bottom:6px;font-weight:600}
.field select,.field input{width:100%;padding:10px 12px;background:var(--s2);border:1px solid var(--border2);border-radius:8px;color:var(--text);font-size:13.5px;outline:none}
.field select:focus,.field input:focus{border-color:var(--gold)}
.field input:disabled{opacity:.5;cursor:not-allowed}
.btn-login{width:100%;padding:11px;background:var(--gold);color:#111;border:none;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;margin-top:6px;transition:background .15s}
.btn-login:hover:not(:disabled){background:var(--gold-lt)}
.btn-login:disabled{opacity:.45;cursor:not-allowed}
.hint{margin-top:16px;font-size:11.5px;color:var(--text-muted);text-align:center;line-height:1.5}
.shift-note{background:rgba(200,168,107,.1);border:1px solid rgba(200,168,107,.35);color:var(--gold-lt);padding:8px 11px;border-radius:8px;font-size:12px;margin-bottom:14px;line-height:1.45}
</style>
</head>
<body>
<div class="login-card">
  <div class="brand">
    <div>
      <div class="brand-name">Đăng nhập</div>
    </div>
  </div>

  <?php if ($openShift): ?>
    <div class="shift-note">
      Ca đang mở: <strong><?= e($openShift['MaCaHienThi']) ?></strong> — Phụ trách: <strong><?= e($openShift['MaNV'] . ' • ' . $openShift['TenNV']) ?></strong>
    </div>
  <?php endif; ?>

  <div id="alertBox" class="alert-box<?= $error !== '' ? ' err' : '' ?>"><?= $error !== '' ? e($error) : '' ?></div>

  <form method="POST" autocomplete="off">
    <div class="field">
      <label for="MaNV">Nhân viên</label>
      <select id="MaNV" name="MaNV" required>
        <option value="">-- Chọn nhân viên --</option>
        <?php foreach ($staffList as $s): ?>
          <option value="<?= e($s['MaNV']) ?>" <?= $maNV === $s['MaNV'] ? 'selected' : '' ?>>
            <?= e($s['MaNV'] . ' — ' . $s['TenNV']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="MatKhau">Mật khẩu</label>
      <input
        type="password"
        id="MatKhau"
        name="MatKhau"
        placeholder="Nhập mật khẩu..."
        required
        autofocus
        <?= $currentAttempt['is_locked'] ? 'disabled' : '' ?>
      >
    </div>

    <button type="submit" id="btnLogin" class="btn-login" <?= $currentAttempt['is_locked'] ? 'disabled' : '' ?>>
      Đăng nhập
    </button>
  </form>

  <div class="hint">
    Tối đa <?= LOGIN_MAX_ATTEMPTS ?> lần nhập sai liên tiếp.
  </div>
</div>

<script>
(function () {
  const MAX_ATTEMPTS = <?= LOGIN_MAX_ATTEMPTS ?>;
  const states = <?= json_encode($attemptStates, JSON_UNESCAPED_UNICODE) ?>;
  let serverError = <?= json_encode($error, JSON_UNESCAPED_UNICODE) ?>;
  const serverMaNV = <?= json_encode($maNV, JSON_UNESCAPED_UNICODE) ?>;

  // Quy đổi remaining_lock thành mốc thời gian client để đếm ngược mượt
  const nowSec = Math.floor(Date.now() / 1000);
  Object.keys(states).forEach((key) => {
    states[key].unlockAt = states[key].is_locked
      ? nowSec + Number(states[key].remaining_lock || 0)
      : 0;
  });

  const selectEl = document.getElementById('MaNV');
  const passEl   = document.getElementById('MatKhau');
  const btnEl    = document.getElementById('btnLogin');
  const boxEl    = document.getElementById('alertBox');

  function formatMMSS(sec) {
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
  }

  function renderStatus() {
    const maNV = selectEl.value;
    const st = states[maNV];
    const currentSec = Math.floor(Date.now() / 1000);

    // Ưu tiên 1: Tài khoản đang bị khóa -> hiển thị đếm ngược realtime
    if (st && st.is_locked) {
      const left = st.unlockAt - currentSec;
      if (left > 0) {
        boxEl.className = 'alert-box err';
        boxEl.textContent = `Tài khoản đang bị tạm khóa (sai ${st.count}/${MAX_ATTEMPTS} lần). Mở khóa sau ${formatMMSS(left)}.`;
        passEl.disabled = true;
        btnEl.disabled = true;
        return;
      } else {
        delete states[maNV];
        if (maNV === serverMaNV) serverError = '';
      }
    }

    passEl.disabled = false;
    btnEl.disabled = false;

    // Ưu tiên 2: Lỗi vừa trả về từ server cho nhân viên đang chọn
    if (serverError && maNV === serverMaNV) {
      boxEl.className = 'alert-box err';
      boxEl.textContent = serverError;
      return;
    }

    // Ưu tiên 3: Nhân viên khác có số lần nhập sai trước đó
    if (st && st.count > 0) {
      const triesLeft = MAX_ATTEMPTS - st.count;
      boxEl.className = 'alert-box warn';
      boxEl.textContent = `Số lần nhập sai: ${st.count}/${MAX_ATTEMPTS} (còn ${triesLeft} lần thử trước khi tạm khóa).`;
      return;
    }

    boxEl.className = 'alert-box';
    boxEl.textContent = '';
  }

  selectEl.addEventListener('change', () => {
    if (selectEl.value !== serverMaNV) {
      serverError = '';
    }
    renderStatus();
  });

  renderStatus();
  setInterval(renderStatus, 1000);
})();
</script>
</body>
</html>
