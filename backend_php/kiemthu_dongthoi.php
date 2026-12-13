<?php
// Kiem thu dat lich / thanh toan DONG THOI (chay bang dong lenh, KHONG mo tren trinh duyet).
//
//   php kiemthu_dongthoi.php datlich  <MaLich> <soWorker> <soNguoiMoiLuot> [--giu]
//   php kiemthu_dongthoi.php thanhtoan <MaHD>  <soWorker>
//
// datlich : nhieu tien trinh cung dat 1 ca. Mong doi: tong cho giu KHONG vuot SoChoToiDa.
//           Cac luot dat thu duoc xoa sau khi kiem tra (tru khi co --giu).
// thanhtoan: nhieu tien trinh cung ghi nhan thanh toan DU TIEN cho 1 hoa don.
//           Mong doi: dung 1 giao dich thanh cong. LUU Y: hoa don se bi danh dau DA THANH TOAN,
//           chi chay tren hoa don thu nghiem (khong tu hoan tac).
//
// Vi du (XAMPP, PowerShell): C:\xampp\php\php.exe kiemthu_dongthoi.php datlich 6 10 2
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Chi chay bang dong lenh (CLI).'); }

require __DIR__ . '/db.php';   // tao $pdo (PDO, ERRMODE_EXCEPTION)

$mode = $argv[1] ?? '';

/* ===================== WORKER (tien trinh con) ===================== */
if ($mode === 'worker') {
    [, , $loai, $startAt] = $argv;
    // Doi toi cung thoi diem de cac worker bat dau gan nhu dong thoi
    while (microtime(true) < (float)$startAt) usleep(500);
    try {
        if ($loai === 'datlich') {
            [, , , , $maKH, $maLich, $soNguoi, $maXN] = $argv;
            $pdo->exec('SET @out_id = NULL');
            $pdo->prepare('CALL SP_DAT_WORKSHOP(?,?,?,?,@out_id)')->execute([(int)$maKH, (int)$maLich, (int)$soNguoi, $maXN]);
            $id = (int)$pdo->query('SELECT @out_id')->fetchColumn();
            echo json_encode(['ok' => $id > 0, 'id' => $id]);
        } else {
            [, , , , $maHD, $soTien, $maYC] = $argv;
            $pdo->exec('SET @out_id = NULL');
            $pdo->prepare('CALL SP_GHI_NHAN_THANH_TOAN(?,?,?,?,@out_id)')->execute([(int)$maHD, $maYC, (int)$soTien, 'TIEN_MAT']);
            echo json_encode(['ok' => true, 'id' => (int)$pdo->query('SELECT @out_id')->fetchColumn()]);
        }
    } catch (PDOException $e) {
        // 45000 = tu choi nghiep vu (het cho, da thanh toan...), 40001 = deadlock
        echo json_encode(['ok' => false, 'sqlstate' => $e->errorInfo[0] ?? '', 'err' => $e->errorInfo[2] ?? $e->getMessage()]);
    }
    exit(0);
}

/* ===================== PARENT ===================== */
function chay_workers(string $loai, array $argsList): array {
    $startAt = microtime(true) + 2.0;
    $procs = [];
    foreach ($argsList as $i => $a) {
        $cmd = array_merge([PHP_BINARY, __FILE__, 'worker', $loai, (string)$startAt], array_map('strval', $a));
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($p)) { fwrite(STDERR, "Khong tao duoc tien trinh con\n"); exit(2); }
        $procs[$i] = [$p, $pipes];
    }
    $kq = [];
    foreach ($procs as $i => [$p, $pipes]) {
        $o = stream_get_contents($pipes[1]); $e = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
        $j = json_decode(trim($o), true);
        $kq[$i] = $j ?: ['ok' => false, 'sqlstate' => 'CLI', 'err' => trim($e) ?: 'khong co ket qua'];
    }
    return $kq;
}
function tong_ket(array $kq): array {
    $ok = $tuChoi = $loiKhac = 0;
    foreach ($kq as $r) {
        if ($r['ok']) $ok++;
        elseif (($r['sqlstate'] ?? '') === '45000') $tuChoi++;
        else $loiKhac++;
    }
    return [$ok, $tuChoi, $loiKhac];
}

if ($mode === 'datlich') {
    $maLich = (int)($argv[2] ?? 0); $n = (int)($argv[3] ?? 0); $moi = (int)($argv[4] ?? 0);
    $giu = in_array('--giu', $argv, true);
    if ($maLich < 1 || $n < 2 || $moi < 1) { fwrite(STDERR, "Cach dung: php kiemthu_dongthoi.php datlich <MaLich> <soWorker>=2+ <soNguoiMoiLuot> [--giu]\n"); exit(2); }

    $lich = $pdo->prepare('SELECT SoChoToiDa, TrangThai FROM lich_workshop WHERE MaLich = ?');
    $lich->execute([$maLich]); $lich = $lich->fetch();
    if (!$lich || $lich['TrangThai'] !== 'MO_DANG_KY') { fwrite(STDERR, "Ca khong ton tai hoac khong o trang thai MO_DANG_KY\n"); exit(2); }
    $khach = $pdo->query('SELECT MaKH FROM khachhang ORDER BY MaKH LIMIT 50')->fetchAll(PDO::FETCH_COLUMN);
    if (!$khach) { fwrite(STDERR, "Chua co khach hang nao\n"); exit(2); }

    $dieuKienGiu = "(TrangThai IN ('DA_XAC_NHAN','HOAN_THANH') OR (TrangThai='CHO_THANH_TOAN' AND HanThanhToan > NOW()))";
    $truoc = (int)$pdo->query("SELECT COALESCE(SUM(SoNguoi),0) FROM dat_lich WHERE MaLich = $maLich AND $dieuKienGiu")->fetchColumn();
    $con = (int)$lich['SoChoToiDa'] - $truoc;
    $tag = bin2hex(random_bytes(4));
    echo "Ca #$maLich: toi da {$lich['SoChoToiDa']} cho, dang giu $truoc, con $con. Gui $n yeu cau x $moi nguoi = " . ($n * $moi) . " cho.\n";

    $args = [];
    for ($i = 0; $i < $n; $i++) $args[] = [$khach[$i % count($khach)], $maLich, $moi, "TEST-$tag-$i"];
    [$ok, $tuChoi, $loiKhac] = tong_ket($kq = chay_workers('datlich', $args));

    $sau = (int)$pdo->query("SELECT COALESCE(SUM(SoNguoi),0) FROM dat_lich WHERE MaLich = $maLich AND $dieuKienGiu")->fetchColumn();
    $thuc = (int)$pdo->query("SELECT COALESCE(SUM(SoNguoi),0) FROM dat_lich WHERE MaXacNhan LIKE 'TEST-$tag-%'")->fetchColumn();
    echo "Thanh cong: $ok | bi tu choi (het cho...): $tuChoi | loi khac: $loiKhac\n";
    echo "Cho giu sau test: $sau / {$lich['SoChoToiDa']} (test them $thuc cho)\n";
    foreach ($kq as $r) if (!$r['ok'] && ($r['sqlstate'] ?? '') !== '45000') echo '  loi: ' . ($r['sqlstate'] ?? '') . ' ' . ($r['err'] ?? '') . "\n";

    $dat = $sau <= (int)$lich['SoChoToiDa'] && $ok * $moi === $thuc && $ok === min($n, intdiv(max(0, $con), $moi));
    if (!$giu) {
        $x = $pdo->prepare("DELETE FROM dat_lich WHERE MaXacNhan LIKE ? AND NOT EXISTS (SELECT 1 FROM ct_hoadon c WHERE c.MaDatLich = dat_lich.MaDatLich)");
        $x->execute(["TEST-$tag-%"]);
        echo 'Da xoa ' . $x->rowCount() . " luot dat thu nghiem.\n";
    }
    echo $dat ? "KET QUA: DAT (khong overbooking, so luot thanh cong dung bang so cho con)\n" : "KET QUA: KHONG DAT - kiem tra lai\n";
    exit($dat ? 0 : 1);
}

if ($mode === 'thanhtoan') {
    $maHD = (int)($argv[2] ?? 0); $n = (int)($argv[3] ?? 0);
    if ($maHD < 1 || $n < 2) { fwrite(STDERR, "Cach dung: php kiemthu_dongthoi.php thanhtoan <MaHD> <soWorker>=2+\n"); exit(2); }
    $hd = $pdo->prepare('SELECT SoTienPhaiTra, TrangThaiThanhToan FROM hoadon WHERE MaHD = ?');
    $hd->execute([$maHD]); $hd = $hd->fetch();
    if (!$hd || $hd['TrangThaiThanhToan'] !== 'CHUA_THANH_TOAN') { fwrite(STDERR, "Hoa don khong ton tai hoac da thanh toan\n"); exit(2); }
    $tag = bin2hex(random_bytes(4));
    echo "Hoa don #$maHD can tra {$hd['SoTienPhaiTra']}. $n tien trinh cung ghi nhan dung so tien do.\n";

    $args = [];
    for ($i = 0; $i < $n; $i++) $args[] = [$maHD, $hd['SoTienPhaiTra'], "TEST-$tag-$i"];
    [$ok, $tuChoi, $loiKhac] = tong_ket($kq = chay_workers('thanhtoan', $args));

    $tong = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(SoTien),0) FROM lsthanhtoan WHERE MaHD = ? AND TrangThai='THANH_CONG' AND LoaiGiaoDich='THANH_TOAN'");
    $tong->execute([$maHD]); [$soGD, $tongTien] = $tong->fetch(PDO::FETCH_NUM);
    echo "Thanh cong: $ok | bi tu choi: $tuChoi | loi khac: $loiKhac\n";
    echo "Trong CSDL: $soGD giao dich, tong $tongTien / can tra {$hd['SoTienPhaiTra']}\n";
    foreach ($kq as $r) if (!$r['ok'] && ($r['sqlstate'] ?? '') !== '45000') echo '  loi: ' . ($r['sqlstate'] ?? '') . ' ' . ($r['err'] ?? '') . "\n";
    $dat = $ok === 1 && (int)$soGD === 1 && (float)$tongTien === (float)$hd['SoTienPhaiTra'];
    echo $dat ? "KET QUA: DAT (chi 1 giao dich duoc ghi nhan, khong thu trung)\n" : "KET QUA: KHONG DAT - kiem tra lai\n";
    exit($dat ? 0 : 1);
}

fwrite(STDERR, "Cach dung:\n  php kiemthu_dongthoi.php datlich <MaLich> <soWorker> <soNguoiMoiLuot> [--giu]\n  php kiemthu_dongthoi.php thanhtoan <MaHD> <soWorker>\n");
exit(2);
