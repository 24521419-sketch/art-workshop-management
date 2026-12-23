$(function () {
  // Menu dropdown (mobile) + submenu
  $(".burger").on("click", function () {
    $(".menu").toggleClass("show");
  });
  $(".has-sub > a").on("click", function (e) {
    if ($(window).width() <= 800) {
      e.preventDefault();
      $(this).parent().toggleClass("open");
    }
  });

  // Hiệu ứng hiện dần khi cuộn
  var io = new IntersectionObserver(
    function (es) {
      es.forEach(function (x) {
        if (x.isIntersecting) {
          $(x.target).addClass("in");
          io.unobserve(x.target);
        }
      });
    },
    { threshold: 0.12 },
  );
  $(".reveal").each(function () {
    io.observe(this);
  });

  // Chatbot (trả lời theo từ khóa + kết nối nhân viên thật qua backend/chatbox.php)
  var API = "backend/chatbox.php";
  var csrf = "";
  var lastId = 0;
  var humanMode = false;
  var pollTimer = null;

  var faq = [
    [
      /gi[áa]|ti[eề]n|th[oờ]i l[uư][oợ]ng|ph[ií]/i,
      'Giá và thời lượng từng workshop hiển thị trong mục "Dịch vụ workshop" trên trang chủ (thường 90–150 phút).',
    ],
    [
      /l[iị]ch ho[aạ]t|gi[oờ]|m[oở] c[uử]a|[dđ][iị]a ch[iỉ]/i,
      "Cửa hàng mở cửa " +
        window.SHOP.gio +
        " mỗi ngày. Hotline: " +
        window.SHOP.sdt +
        ".",
    ],
    [
      /[dđ][aặ]t l[iị]ch|[dđ][aă]ng k[yý]|book/i,
      'Vào "Đặt lịch", chọn workshop, ngày giờ, số người rồi nhân viên sẽ hướng dẫn xác nhận thanh toán.',
    ],
    [
      /k[yý] g[uử]i|mua s[aả]n ph[aẩ]m|hoa h[oồ]ng/i,
      'Bạn đề xuất giá bán, cửa hàng trưng bày và bán hộ, áp dụng hoa hồng theo tỷ lệ quy định để ra giá công khai. Sản phẩm gốm phải "Hoàn thành" mới ký gửi được.',
    ],
  ];

  function say(cls, t) {
    $("#chat-log").append($("<p>").addClass(cls).text(t)).scrollTop(1e6);
  }

  async function apiPost(data) {
    if (!csrf) await loadHistory(false);
    data.csrf = csrf;
    var r = await fetch(API, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      credentials: "same-origin",
      body: new URLSearchParams(data),
    });
    return r.json();
  }

  async function loadHistory(showNew) {
    try {
      var r = await fetch(API + "?action=history", {
        cache: "no-store",
        credentials: "same-origin",
      });
      var data = await r.json();
      if (!data.ok) return;
      csrf = data.csrf;

      var msgs = data.messages || [];
      for (var i = 0; i < msgs.length; i++) {
        var m = msgs[i];
        var id = +m.MaTinNhan;
        if (id > lastId) {
          if (showNew && m.NguoiGui !== "KHACH_HANG") {
            say(m.NguoiGui === "NHAN_VIEN" ? "bot" : "bot", m.NoiDung);
          }
          lastId = id;
        }
      }

      if (data.cho_nhan_vien) {
        humanMode = true;
        startPolling();
      }
    } catch (e) {}
  }

  function startPolling() {
    if (pollTimer) return;
    pollTimer = setInterval(function () {
      loadHistory(true);
    }, 5000);
  }

  async function ask(q) {
    say("me", q);

    // Nếu đã kết nối nhân viên -> gửi thẳng tin nhắn lên server
    if (humanMode) {
      try {
        var res = await apiPost({ action: "send", noidung: q });
        if (!res.ok) say("bot", res.error || "Có lỗi xảy ra khi gửi tin nhắn.");
        await loadHistory(true);
      } catch (e) {
        say("bot", "Không kết nối được máy chủ.");
      }
      return;
    }

    // Nếu chưa kết nối nhân viên -> trả lời tự động theo từ khóa như cũ
    var a = null;
    faq.forEach(function (f) {
      if (!a && f[0].test(q)) a = f[1];
    });
    setTimeout(function () {
      say(
        "bot",
        a ||
          'Mình chưa chắc về câu này. Bạn bấm "Chuyển đến chuyên viên tư vấn" để nhân viên hỗ trợ trực tiếp nhé.',
      );
    }, 300);
  }
  $("#chat-human").on("click", async function () {
    var $btn = $(this).prop("disabled", true);
    try {
      await loadHistory(false);
      var res = await apiPost({ action: "handoff" });
      if (!res.ok) {
        say(
          "bot",
          res.error || "Không thể chuyển đến chuyên viên tư vấn lúc này.",
        );
      } else {
        humanMode = true;
        startPolling();
        await loadHistory(true);
      }
    } catch (e) {
      say("bot", "Không kết nối được máy chủ.");
    } finally {
      $btn.prop("disabled", false);
    }
  });

  // Tự động mở chatbox chế độ nhân viên & gửi sẵn tin nhắn "Mã HD..."
  var params = new URLSearchParams(window.location.search);
  if (params.get("open_chat") === "staff") {
    var failedMaHD = params.get("mahd");
    $("#chat").prop("hidden", false);

    (async function () {
      try {
        await loadHistory(false);
        var res = await apiPost({ action: "handoff" });
        if (res && res.ok) {
          humanMode = true;
          startPolling();
          await loadHistory(true);
          if (failedMaHD) {
            var autoMsg = "Mã HD" + failedMaHD;
            say("me", autoMsg);
            await apiPost({ action: "send", noidung: autoMsg });
            await loadHistory(true);
          }
        }
      } catch (e) {
        say("bot", "Không kết nối được máy chủ.");
      }
    })();

    if (window.history && window.history.replaceState) {
      window.history.replaceState({}, document.title, window.location.pathname);
    }
  }
});

// Mở chatbot từ link "Kết nối với chuyên gia"
$(function () {
  $("#chat-link").on("click", function (e) {
    e.preventDefault();
    $("#chat").prop("hidden", false);
  });
});
