$(function () {
  // Menu dropdown (mobile) + submenu
  $('.burger').on('click', function () { $('.menu').toggleClass('show'); });
  $('.has-sub > a').on('click', function (e) {
    if ($(window).width() <= 1150) { e.preventDefault(); $(this).parent().toggleClass('open'); }
  });

  // Hiệu ứng hiện dần khi cuộn
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (x) { if (x.isIntersecting) { $(x.target).addClass('in'); io.unobserve(x.target); } });
  }, { threshold: .12 });
  $('.reveal').each(function () { io.observe(this); });

  // Chatbot (trả lời theo từ khóa)
  var faq = [
    [/gi[áa]|ti[eề]n|th[oờ]i l[uư][oợ]ng|ph[ií]/i, 'Giá và thời lượng từng workshop hiển thị trong mục "Dịch vụ workshop" trên trang chủ (thường 90–150 phút).'],
    [/l[iị]ch ho[aạ]t|gi[oờ]|m[oở] c[uử]a|[dđ][iị]a ch[iỉ]/i, 'Cửa hàng mở cửa ' + window.SHOP.gio + ' mỗi ngày. Hotline: ' + window.SHOP.sdt + '.'],
    [/[dđ][aặ]t l[iị]ch|[dđ][aă]ng k[yý]|book/i, 'Vào "Đặt lịch", chọn workshop, ngày giờ, số người rồi nhân viên sẽ hướng dẫn xác nhận thanh toán.'],
    [/k[yý] g[uử]i|mua s[aả]n ph[aẩ]m|hoa h[oồ]ng/i, 'Bạn đề xuất giá bán, cửa hàng trưng bày và bán hộ, áp dụng hoa hồng theo tỷ lệ quy định để ra giá công khai. Sản phẩm gốm phải "Hoàn thành" mới ký gửi được.']
  ];
  function say(cls, t) { $('#chat-log').append($('<p>').addClass(cls).text(t)).scrollTop(1e6); }
  function ask(q) {
    say('me', q);
    var a = null;
    faq.forEach(function (f) { if (!a && f[0].test(q)) a = f[1]; });
    setTimeout(function () {
      say('bot', a || 'Mình chưa chắc về câu này. Bạn bấm "Chuyển đến chuyên viên tư vấn" để nhân viên hỗ trợ trực tiếp nhé.');
    }, 300);
  }
  $('#chat-open').on('click', function () { $('#chat').prop('hidden', function (i, v) { return !v; }); });
  $('#chat-x').on('click', function () { $('#chat').prop('hidden', true); });
  $('.chat-q button').on('click', function () { ask($(this).text()); });
  $('#chat-form').on('submit', function (e) {
    e.preventDefault();
    var q = $.trim($('#chat-in').val()); if (q) { ask(q); $('#chat-in').val(''); }
  });
  $('#chat-human').on('click', function () {
    say('bot', 'Đã ghi nhận yêu cầu. Chuyên viên tư vấn sẽ phản hồi bạn sớm nhất có thể.');
  });
});

// Mở chatbot từ link "Kết nối với chuyên gia"
$(function () {
  $('#chat-link').on('click', function (e) { e.preventDefault(); $('#chat').prop('hidden', false); });
});
