<?php
// Thu vien dung chung cho: trang thanh toan QR, cong gia lap ngan hang, webhook doi soat.
// Quy tac: KHONG tu UPDATE hoadon trong PHP. Chi duoc ghi nhan thanh toan qua stored procedure
// SP_THANH_TOAN_KY_GUI / SP_GHI_NHAN_THANH_TOAN (SP tu lock + kiem tra han giu hang).
require_once __DIR__ . '/bootstrap.php';

function pg_settings(): array {
    static $s = null;
    if ($s !== null) return $s;
    $f = __DIR__ . '/payment-settings.php';
    $c = is_file($f) ? (require $f) : [];
    if (!is_array($c)) $c = [];
    return $s = $c + [
        'bank_name' => '', 'bank_bin' => '', 'account_number' => '', 'account_name' => '',
        'sim_enabled' => false, 'webhook_key' => '',
    ];
}

function pg_bank_ready(): bool {
    $b = pg_settings();
    return preg_match('/^\d{6}$/D', (string)$b['bank_bin']) === 1
        && preg_match('/^\d{5,25}$/D', (string)$b['account_number']) === 1;
}

// Tao bang giao dich ngan hang gia lap neu chua co (khop voi database/04_payment_gateway_sim.sql).
function pg_ensure_tables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS `giaodich_nganhang` (
      `MaGDNH` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
      `MaGiaoDich` varchar(64) NOT NULL,
      `Nguon` varchar(20) NOT NULL DEFAULT 'GIA_LAP',
      `SoTien` decimal(15,0) NOT NULL,
      `NoiDung` varchar(255) NOT NULL,
      `ThoiGian` datetime NOT NULL DEFAULT current_timestamp(),
      `MaHD` bigint(20) UNSIGNED DEFAULT NULL,
      `KetQua` enum('KHOP','SAI_SO_TIEN','KHONG_TIM_THAY_HD','HD_KHONG_CON_HIEU_LUC','LOI') NOT NULL,
      `GhiChu` varchar(255) DEFAULT NULL,
      PRIMARY KEY (`MaGDNH`),
      UNIQUE KEY `uq_gdnh_magd` (`MaGiaoDich`),
      KEY `ix_gdnh_hd` (`MaHD`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

/* ---------- VietQR (chuan NAPAS 247 / EMVCo) ---------- */
function pg_crc16(string $s): string {          // CRC-16/CCITT-FALSE
    $crc = 0xFFFF;
    for ($i = 0, $n = strlen($s); $i < $n; $i++) {
        $crc ^= ord($s[$i]) << 8;
        for ($j = 0; $j < 8; $j++) $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
function pg_tlv(string $id, string $val): string { return $id . str_pad((string)strlen($val), 2, '0', STR_PAD_LEFT) . $val; }

function pg_transfer_content(int $maHD): string { return 'ATELIER HD' . $maHD; }

function pg_vietqr_payload(string $bin, string $account, int $amount, string $content): string {
    $bank = pg_tlv('00', $bin) . pg_tlv('01', $account);
    $merchant = pg_tlv('00', 'A000000727') . pg_tlv('01', $bank) . pg_tlv('02', 'QRIBFTTA');
    $p = pg_tlv('00', '01') . pg_tlv('01', '12') . pg_tlv('38', $merchant) . pg_tlv('53', '704');
    if ($amount > 0) $p .= pg_tlv('54', (string)$amount);
    $p .= pg_tlv('58', 'VN');
    $p .= pg_tlv('62', pg_tlv('08', substr($content, 0, 25)));
    $p .= '6304';
    return $p . pg_crc16($p);
}

/* ---------- Truy van hoa don ---------- */
// Tra ve dong hoa don + san pham dau tien (neu la don ky gui) + trang thai tong hop.
function pg_invoice(PDO $pdo, int $maHD): ?array {
    $st = $pdo->prepare("SELECT h.MaHD,h.MaKH,h.NgayLap,h.HanThanhToan,h.SoTienPhaiTra,h.TrangThaiThanhToan,h.TrangThaiDonHang,
        (h.HanThanhToan IS NOT NULL AND h.HanThanhToan<=NOW()) AS QuaHan,
        CASE WHEN h.HanThanhToan IS NULL THEN NULL ELSE GREATEST(TIMESTAMPDIFF(SECOND,NOW(),h.HanThanhToan),0) END AS ConLaiGiay,
        ct.MaKyGui,ct.TenHang,s.HinhAnh,
        CASE WHEN EXISTS(SELECT 1 FROM ct_hoadon x WHERE x.MaHD=h.MaHD AND x.MaKyGui IS NOT NULL) THEN 'KY_GUI' ELSE 'WORKSHOP' END AS Loai
      FROM hoadon h
      LEFT JOIN ct_hoadon ct ON ct.MaCTHD=(SELECT MIN(c.MaCTHD) FROM ct_hoadon c WHERE c.MaHD=h.MaHD)
      LEFT JOIN kygui k ON k.MaKyGui=ct.MaKyGui
      LEFT JOIN sanpham_khach s ON s.MaSPK=k.MaSPK
      WHERE h.MaHD=?");
    $st->execute([$maHD]);
    $r = $st->fetch();
    if (!$r) return null;
    if ($r['TrangThaiThanhToan'] === 'DA_THANH_TOAN') $r['TrangThai'] = 'PAID';
    elseif ($r['TrangThaiDonHang'] === 'DA_HUY') $r['TrangThai'] = 'CANCELLED';
    elseif ((int)$r['QuaHan'] === 1) $r['TrangThai'] = 'EXPIRED';
    else $r['TrangThai'] = 'PENDING';
    return $r;
}

/* ---------- Doi soat giao dich ngan hang ---------- */
// Nhan 1 giao dich "tien vao" (tu cong gia lap hoac webhook), doi soat voi hoa don.
// Khop khi: noi dung chua ma HD<so>, hoa don con han/chua thanh toan va SO TIEN BANG DUNG so tien phai tra.
function pg_receive_transaction(PDO $pdo, string $maGD, int $soTien, string $noiDung, string $nguon = 'GIA_LAP'): array {
    pg_ensure_tables($pdo);
    $maGD = substr(trim($maGD), 0, 64);
    $noiDung = mb_substr(trim($noiDung), 0, 255);
    if ($maGD === '' || $soTien <= 0) {
        return ['KetQua' => 'LOI', 'MaHD' => null, 'GhiChu' => 'Ma giao dich hoac so tien khong hop le', 'duplicate' => false];
    }
    // Ghi so cai truoc (idempotent theo MaGiaoDich: ngan hang/webhook co the gui lai).
    try {
        $ins = $pdo->prepare("INSERT INTO giaodich_nganhang(MaGiaoDich,Nguon,SoTien,NoiDung,KetQua,GhiChu) VALUES(?,?,?,?, 'LOI','Dang xu ly')");
        $ins->execute([$maGD, $nguon, $soTien, $noiDung]);
        $id = (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) == 1062) {
            $q = $pdo->prepare('SELECT KetQua,MaHD,GhiChu FROM giaodich_nganhang WHERE MaGiaoDich=?');
            $q->execute([$maGD]);
            return ($q->fetch() ?: ['KetQua' => 'LOI', 'MaHD' => null, 'GhiChu' => 'Trung giao dich']) + ['duplicate' => true];
        }
        throw $e;
    }

    $ketQua = 'LOI'; $maHD = null; $ghiChu = '';
    try {
        if (!preg_match('/HD\s*0*(\d{1,12})/i', $noiDung, $m)) {
            $ketQua = 'KHONG_TIM_THAY_HD'; $ghiChu = 'Noi dung khong chua ma hoa don (HDxx)';
        } else {
            $hd = pg_invoice($pdo, (int)$m[1]);
            if (!$hd) {
                $ketQua = 'KHONG_TIM_THAY_HD'; $ghiChu = 'Khong ton tai hoa don HD' . (int)$m[1];
            } else {
                $maHD = (int)$hd['MaHD'];
                $canTra = (int)$hd['SoTienPhaiTra'];
                if ($hd['TrangThai'] !== 'PENDING') {
                    $ketQua = 'HD_KHONG_CON_HIEU_LUC';
                    $ghiChu = 'Hoa don dang o trang thai ' . $hd['TrangThai'] . ' - can hoan tien neu da nhan tien';
                } elseif ($soTien !== $canTra) {
                    $ketQua = 'SAI_SO_TIEN';
                    $ghiChu = 'Nhan ' . number_format($soTien, 0, ',', '.') . 'd, can ' . number_format($canTra, 0, ',', '.') . 'd';
                } else {
                    $key = 'GATEWAY-' . $maGD;
                    $pdo->exec('SET @new_ma_tt=NULL');
                    if ($hd['Loai'] === 'KY_GUI') {
                        $sp = $pdo->prepare("CALL SP_THANH_TOAN_KY_GUI(?,?,'CHUYEN_KHOAN',@new_ma_tt)");
                        $sp->execute([$maHD, $key]);
                    } else {
                        $sp = $pdo->prepare("CALL SP_GHI_NHAN_THANH_TOAN(?,?,?,'CHUYEN_KHOAN',@new_ma_tt)");
                        $sp->execute([$maHD, $key, $canTra]);
                    }
                    $sp->closeCursor();
                    $ketQua = 'KHOP'; $ghiChu = 'So tien khop - da ghi nhan thanh toan';
                }
            }
        }
    } catch (Throwable $e) {
        error_log('pg_receive_transaction: ' . $e->getMessage());
        $ketQua = 'LOI'; $ghiChu = mb_substr('Loi ghi nhan: ' . $e->getMessage(), 0, 255);
    }
    $up = $pdo->prepare('UPDATE giaodich_nganhang SET MaHD=?,KetQua=?,GhiChu=? WHERE MaGDNH=?');
    $up->execute([$maHD, $ketQua, $ghiChu, $id]);
    return ['KetQua' => $ketQua, 'MaHD' => $maHD, 'GhiChu' => $ghiChu, 'duplicate' => false];
}

function pg_ketqua_label(string $k): string {
    return [
        'KHOP' => 'Khớp – đã ghi nhận', 'SAI_SO_TIEN' => 'Sai số tiền', 'KHONG_TIM_THAY_HD' => 'Không tìm thấy hóa đơn',
        'HD_KHONG_CON_HIEU_LUC' => 'Hóa đơn hết hạn / đã xử lý', 'LOI' => 'Lỗi xử lý',
    ][$k] ?? $k;
}
