<?php
// Nhan vien tiep nhan va tra loi cac yeu cau ho tro tu chatbox.
require_once __DIR__ . '/auth.php';
$u = require_role('NHAN_VIEN');
$nv = (int)$u['MaNV'];
$maTK = (int)$u['MaTK'];

$thongBao = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ma = filter_var($_POST['ma'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $act = (string)($_POST['act'] ?? '');
    if (!$ma) { http_response_code(400); exit('Thieu ma yeu cau'); }

    try {
        if ($act === 'tiepnhan') {
            // UPDATE co dieu kien: neu 2 nhan vien bam cung luc, chi 1 nguoi thanh cong
            $st = $pdo->prepare("UPDATE yeucau_hotro SET MaNV = ?, NgayTiepNhan = NOW(), TrangThai = 'DANG_XU_LY'
                                  WHERE MaYeuCau = ? AND TrangThai = 'CHO_TIEP_NHAN'");
            $st->execute([$nv, $ma]);
            $thongBao = $st->rowCount() ? 'Đã tiếp nhận yêu cầu.' : 'Yêu cầu đã được người khác tiếp nhận hoặc không còn chờ.';
        } elseif ($act === 'traloi' || $act === 'hoantat') {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT MaCuocTroChuyen, MaNV, TrangThai FROM yeucau_hotro WHERE MaYeuCau = ? FOR UPDATE');
            $st->execute([$ma]);
            $yc = $st->fetch();
            if (!$yc || $yc['TrangThai'] !== 'DANG_XU_LY' || (int)$yc['MaNV'] !== $nv) {
                $pdo->rollBack();
                $thongBao = 'Bạn không phụ trách yêu cầu này hoặc yêu cầu đã đóng.';
            } else {
                if ($act === 'traloi') {
                    $nd = trim((string)($_POST['noidung'] ?? ''));
                    if ($nd === '' || mb_strlen($nd) > 1000) { $pdo->rollBack(); $thongBao = 'Nội dung trống hoặc quá dài.'; }
                    else {
                        $pdo->prepare("INSERT INTO tin_nhan (MaCuocTroChuyen, MaTK, NguoiGui, NoiDung) VALUES (?,?,'NHAN_VIEN',?)")
                            ->execute([$yc['MaCuocTroChuyen'], $maTK, $nd]);
                        $pdo->commit();
                        $thongBao = 'Đã gửi.';
                    }
                } else {
                    $pdo->prepare("UPDATE yeucau_hotro SET TrangThai = 'HOAN_THANH', NgayHoanTat = NOW() WHERE MaYeuCau = ?")->execute([$ma]);
                    $pdo->prepare("INSERT INTO tin_nhan (MaCuocTroChuyen, NguoiGui, NoiDung) VALUES (?, 'BOT', ?)")
                        ->execute([$yc['MaCuocTroChuyen'], 'Nhân viên đã hoàn tất hỗ trợ. Nếu cần thêm, bạn cứ nhắn tiếp nhé!']);
                    $pdo->commit();
                    $thongBao = 'Đã hoàn tất yêu cầu.';
                }
            }
        } else { http_response_code(400); exit('Hanh dong khong hop le'); }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Support error: ' . $e->getMessage());
        $thongBao = 'Có lỗi xảy ra, vui lòng thử lại.';
    }
}

$ds = $pdo->query(
    "SELECT y.MaYeuCau, y.MaCuocTroChuyen, y.MaNV, y.LyDo, y.NgayYeuCau, y.TrangThai, tk.HoTen
       FROM yeucau_hotro y
       JOIN cuoc_tro_chuyen c ON c.MaCuocTroChuyen = y.MaCuocTroChuyen
  LEFT JOIN khachhang kh ON kh.MaKH = c.MaKH
  LEFT JOIN taikhoan tk ON tk.MaTK = kh.MaTK
      WHERE y.TrangThai IN ('CHO_TIEP_NHAN','DANG_XU_LY')
      ORDER BY y.TrangThai = 'CHO_TIEP_NHAN' DESC, y.NgayYeuCau LIMIT 50")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'kiemtra') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => true,
        'csrf' => token(),
        'yeu_cau' => $ds
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$xem = filter_input(INPUT_GET, 'ma', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$tin = [];
if ($xem) {
    $st = $pdo->prepare('SELECT t.NguoiGui, t.NoiDung, t.ThoiGianGui FROM tin_nhan t JOIN yeucau_hotro y ON y.MaCuocTroChuyen = t.MaCuocTroChuyen
                          WHERE y.MaYeuCau = ? ORDER BY t.ThoiGianGui, t.MaTinNhan LIMIT 200');
    $st->execute([$xem]);
    $tin = $st->fetchAll();
}
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hỗ trợ khách hàng</title><link rel="stylesheet" href="style.css">
<style>main{max-width:1000px;margin:28px auto;padding:0 16px}table{border-collapse:collapse;width:100%}th,td{padding:9px;border-bottom:1px solid #ddd;text-align:left}th{background:#f3f6f5}
.msg{margin:6px 0;padding:8px 12px;border-radius:10px;background:#fff;border:1px solid #ddd;white-space:pre-wrap}.KHACH_HANG{background:#cfe8dd}.NHAN_VIEN{background:#fff1c9}.ok{background:#e6f4ea;padding:10px;border-radius:8px}</style></head>
<body><main>
<p><a href="bangdieukhien.php">← Bảng điều khiển</a></p>
<h1>Yêu cầu hỗ trợ từ chatbox</h1>
<?php if ($thongBao): ?><p class="ok"><?= h($thongBao) ?></p><?php endif; ?>
<section class="panel"><table>
<thead><tr><th>#</th><th>Khách</th><th>Nội dung</th><th>Lúc</th><th>Trạng thái</th><th></th></tr></thead><tbody id="yeu-cau-list">
<?php foreach ($ds as $r): ?>
<tr data-id="<?= (int)$r['MaYeuCau'] ?>"><td><?= (int)$r['MaYeuCau'] ?></td><td><?= h($r['HoTen'] ?? 'Khách vãng lai') ?></td><td><?= h($r['LyDo'] ?? '') ?></td><td><?= h($r['NgayYeuCau']) ?></td><td><?= h($r['TrangThai']) ?></td>
<td><a href="?ma=<?= (int)$r['MaYeuCau'] ?>">Xem chat</a>
<?php if ($r['TrangThai'] === 'CHO_TIEP_NHAN'): ?>
 <form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="ma" value="<?= (int)$r['MaYeuCau'] ?>"><input type="hidden" name="act" value="tiepnhan"><button>Tiếp nhận</button></form>
<?php endif; ?></td></tr>
<?php endforeach; if (!$ds): ?><tr><td colspan="6">Không có yêu cầu nào đang chờ.</td></tr><?php endif; ?>
</tbody></table></section>

<?php if ($xem): ?>
<section class="panel"><h2>Hội thoại yêu cầu #<?= (int)$xem ?></h2>
<?php foreach ($tin as $m): ?><div class="msg <?= h($m['NguoiGui']) ?>"><strong><?= h($m['NguoiGui']) ?></strong> <small><?= h($m['ThoiGianGui']) ?></small><br><?= h($m['NoiDung']) ?></div><?php endforeach; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="ma" value="<?= (int)$xem ?>"><input type="hidden" name="act" value="traloi">
<label>Trả lời khách<textarea name="noidung" maxlength="1000" required style="width:100%;box-sizing:border-box"></textarea></label><button>Gửi</button></form>
<form method="post" onsubmit="return confirm('Hoàn tất yêu cầu này?')"><input type="hidden" name="csrf" value="<?= h(token()) ?>"><input type="hidden" name="ma" value="<?= (int)$xem ?>"><input type="hidden" name="act" value="hoantat"><button>Hoàn tất</button></form>
</section>
<?php endif; ?>
</main>
<script>
(() => {
  const tbody = document.getElementById('yeu-cau-list');
  if (!tbody) return;

  let csrf = <?= json_encode(token()) ?>;
  let knownIds = new Set(
    Array.from(tbody.querySelectorAll('tr[data-id]'))
      .map(row => row.dataset.id)
  );

  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = 'Bật thông báo yêu cầu mới';
  button.style.marginBottom = '12px';
  document.querySelector('h1').after(button);

  button.addEventListener('click', async () => {
    if (!('Notification' in window)) {
      button.textContent = 'Trình duyệt không hỗ trợ thông báo';
      return;
    }

    const permission = await Notification.requestPermission();
    button.textContent = permission === 'granted'
      ? 'Đã bật thông báo yêu cầu mới'
      : 'Chưa cấp quyền thông báo';
  });

  function cell(text) {
    const td = document.createElement('td');
    td.textContent = text ?? '';
    return td;
  }

  function render(rows) {
    tbody.replaceChildren();

    if (!rows.length) {
      const tr = document.createElement('tr');
      const td = cell('Không có yêu cầu nào đang chờ.');
      td.colSpan = 6;
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    for (const item of rows) {
      const tr = document.createElement('tr');
      tr.dataset.id = item.MaYeuCau;

      tr.append(
        cell(item.MaYeuCau),
        cell(item.HoTen || 'Khách vãng lai'),
        cell(item.LyDo || ''),
        cell(item.NgayYeuCau),
        cell(item.TrangThai)
      );

      const actions = document.createElement('td');
      const link = document.createElement('a');
      link.href = '?ma=' + encodeURIComponent(item.MaYeuCau);
      link.textContent = 'Xem chat';
      actions.appendChild(link);

      if (item.TrangThai === 'CHO_TIEP_NHAN') {
        const form = document.createElement('form');
        form.method = 'post';
        form.style.display = 'inline';

        for (const [name, value] of Object.entries({
          csrf,
          ma: item.MaYeuCau,
          act: 'tiepnhan'
        })) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = name;
          input.value = value;
          form.appendChild(input);
        }

        const submit = document.createElement('button');
        submit.textContent = 'Tiếp nhận';
        form.appendChild(submit);
        actions.appendChild(form);
      }

      tr.appendChild(actions);
      tbody.appendChild(tr);
    }
  }

  async function checkRequests() {
    try {
      const response = await fetch('hotro_nv.php?action=kiemtra', {
        cache: 'no-store',
        credentials: 'same-origin'
      });
      const result = await response.json();
      if (!response.ok || !result.ok) return;

      csrf = result.csrf;
      const rows = result.yeu_cau || [];
      const newRequests = rows.filter(row => !knownIds.has(String(row.MaYeuCau)));

      if (newRequests.length) {
        document.title = '(' + newRequests.length + ') Yêu cầu hỗ trợ mới';

        if ('Notification' in window && Notification.permission === 'granted') {
          new Notification('Có yêu cầu tư vấn mới', {
            body: newRequests.map(row => row.LyDo || 'Khách cần hỗ trợ').join('\n')
          });
        }
      }

      knownIds = new Set(rows.map(row => String(row.MaYeuCau)));
      render(rows);
    } catch {
      // Tạm thời giữ danh sách hiện tại nếu mạng hoặc máy chủ lỗi.
    }
  }

  setInterval(checkRequests, 5000);
})();
</script>
</body></html>