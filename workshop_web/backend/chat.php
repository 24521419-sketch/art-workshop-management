<?php
// Giao dien chatbox tu van (dung API chatbox.php). Khach vang lai cung dung duoc.
require_once __DIR__ . '/bootstrap.php';
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tư vấn</title><link rel="stylesheet" href="style.css">
<style>
main{max-width:640px;margin:24px auto;padding:0 16px}
#log{border:1px solid #ccd;border-radius:10px;height:380px;overflow-y:auto;padding:12px;background:#fafafa}
.m{margin:8px 0;display:flex}.m span{max-width:80%;padding:8px 12px;border-radius:12px;white-space:pre-wrap}
.KHACH_HANG{justify-content:flex-end}.KHACH_HANG span{background:#cfe8dd}
.BOT span{background:#fff;border:1px solid #ddd}.NHAN_VIEN span{background:#fff1c9}
form{display:flex;gap:8px;margin-top:10px}input[name=noidung]{flex:1;padding:9px}
.note{color:#666;font-size:.9rem}
</style></head>
<body><main>
<p><a href="../index.php">← Trang chủ</a></p>
<h1>Tư vấn</h1>
<div id="log" aria-live="polite"></div>
<p id="status" class="note"></p>
<form id="f"><input name="noidung" maxlength="1000" autocomplete="off" placeholder="Hỏi về giá, lịch, đặt lịch, thanh toán…" required>
<button type="submit">Gửi</button><button type="button" id="nv">Gặp nhân viên</button></form>
<script>
let csrf = '';
let last = 0;
const log = document.getElementById('log'), statusEl = document.getElementById('status');
function add(who, text){
  const d = document.createElement('div'); d.className = 'm ' + who;
  const s = document.createElement('span'); s.textContent = text;   // textContent: khong chen HTML
  d.appendChild(s); log.appendChild(d); log.scrollTop = log.scrollHeight;
}
async function post(data){
  data.csrf = csrf;
  const r = await fetch('chatbox.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams(data)});
  return r.json();
}
async function load(){
  const r = await (await fetch('chatbox.php?action=history')).json();
  if (!r.ok) return;
  csrf = r.csrf;
  for (const m of r.messages) if (+m.MaTinNhan > last) { add(m.NguoiGui, m.NoiDung); last = +m.MaTinNhan; }
  statusEl.textContent = r.cho_nhan_vien ? 'Đang chờ / trao đổi với nhân viên…' : '';
  if (!last) add('BOT', 'Xin chào! Bạn cần hỗ trợ gì về workshop, đặt lịch hay ký gửi?');
}
// Chi hien tin MOI khi tai lai lich su (tranh trung tin vua gui)
async function poll(){
  const r = await (await fetch('chatbox.php?action=history')).json();
  if (!r.ok) return;
  for (const m of r.messages) if (+m.MaTinNhan > last) { if (m.NguoiGui !== 'KHACH_HANG') add(m.NguoiGui, m.NoiDung); last = +m.MaTinNhan; }
  statusEl.textContent = r.cho_nhan_vien ? 'Đang chờ / trao đổi với nhân viên…' : '';
}
document.getElementById('f').addEventListener('submit', async e => {
  e.preventDefault();
  const i = e.target.noidung, text = i.value.trim(); if (!text) return;
  i.value = ''; add('KHACH_HANG', text);
  try { const r = await post({action:'send', noidung:text}); if (!r.ok) add('BOT', r.error || 'Có lỗi xảy ra'); await poll(); }
  catch { add('BOT', 'Không kết nối được máy chủ.'); }
});
document.getElementById('nv').addEventListener('click', async () => {
  try { const r = await post({action:'handoff'}); if (!r.ok) add('BOT', r.error || 'Có lỗi xảy ra'); await poll(); } catch {}
});
load(); setInterval(poll, 5000);
</script></main></body></html>
