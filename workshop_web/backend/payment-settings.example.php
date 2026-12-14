<?php
// Copy thanh payment-settings.php tren may local; khong commit thong tin ngan hang that len repo public.
return [
    'bank_name'      => 'TEN NGAN HANG CUA CUA HANG',
    'bank_bin'       => '970418',            // BIN 6 so (BIDV=970418, VCB=970436, MB=970422, TCB=970407, ACB=970416)
    'account_number' => 'SO TAI KHOAN CUA CUA HANG',
    'account_name'   => 'TEN CHU TAI KHOAN',
    'sim_enabled'    => true,                // bat cong gia lap doi soat (CHI dung demo localhost)
    'webhook_key'    => 'doi-chuoi-bi-mat-nay', // API key cho webhook_ngan_hang.php
];
