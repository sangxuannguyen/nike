<?php if (!defined('SECURE_CHECK')) exit('Access denied'); ?>
<footer class="site-footer">
  <div class="container footer-inner">
    <div class="footer-brand">
      <div class="brand footer-logo">NIKE</div>
      <p>Những đôi giày bạn yêu thích.<br />Cho mọi nhịp sống, mỗi ngày.</p>
      <div class="contact-info">
        Hỗ trợ: 1900 6868 · 9:00–18:00<br />
        nike-vietnam@gmail.com
      </div>
      
    </div>

    <div class="footer-links">
      <h4>Khám phá</h4>
      <a href="index.php?page=catalog">Tất cả giày</a>
      <a href="index.php?page=catalog">Giày nam</a>
      <a href="index.php?page=catalog">Giày nữ</a>
      <a href="index.php?page=catalog">Giày trẻ em</a>
      <a href="index.php?page=catalog">Bộ sưu tập</a>
    </div>

    <div class="footer-links">
      <h4>Hỗ trợ</h4>
      <a href="index.php?page=orders">Trạng thái đơn hàng</a>
      <a href="https://docs.google.com/forms/d/e/1FAIpQLScenq3j53w0ZO4l1bD0A8WrAWX0anuUuVeD_KiEXANTmy4Xhg/viewform?usp=publish-editor">Liên hệ</a>
    </div>

    <div class="footer-links">
      <h4>Về cửa hàng</h4>
      <a href="index.php?page=chinhsach">Chính sách bảo mật</a>

    </div>
  </div>

  <div class="container footer-bottom">
    <div class="footer-meta">
      <small>© 2026 Nike - Vietnam | Nhóm 4 Bảo lưu mọi quyền.

</small>
    
</footer>
<script>
document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form || !form.classList || !form.classList.contains('fav-form')) return;
  e.preventDefault();
  var btn = form.querySelector('.fav-btn');
  var fd = new FormData(form);
  fd.append('ajax', '1');
  if (btn) btn.disabled = true;
  fetch('index.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (res.need_login) {
        window.location.href = res.login_url || 'index.php?page=login';
        return;
      }
      if (!res.ok) {
        alert(res.message || 'Không thể cập nhật yêu thích.');
        return;
      }
      if (btn) {
        btn.classList.toggle('is-fav', !!res.favorited);
        var isDetailPage = btn.textContent.indexOf('yêu thích') !== -1 && btn.textContent.indexOf('Yêu thích') === -1;
        var label = isDetailPage
          ? (res.favorited ? 'Đã yêu thích' : 'Thêm vào yêu thích')
          : (res.favorited ? 'Đã thích' : 'Yêu thích');
        btn.innerHTML = '<i class="' + (res.favorited ? 'fa-solid' : 'fa-regular') + ' fa-heart"></i> ' + label;
      }
      if (!res.favorited && window.location.search.indexOf('page=favorites') !== -1) {
        var card = form.closest('.product_cards');
        if (card) card.remove();
      }
    })
    .catch(function () { form.submit(); })
    .finally(function () { if (btn) btn.disabled = false; });
});
</script>
