<?php
if (!defined('SECURE_CHECK')) exit('Access denied');

$pdo = db();
$uid = (int)$_SESSION['user']['user_id'];

$lines    = get_cart_lines(get_or_create_cart_id($uid));
$subtotal = cart_subtotal($lines);

// Voucher đang áp dụng
$voucher = null;
$discount = 0.0;
$code = (string)($_SESSION['voucher_code'] ?? '');
if ($code !== '') {
    $v = find_voucher($code);
    [$ok, $msg] = voucher_check($v, $subtotal, $uid);
    if ($ok) {
        $voucher = $v;
        $discount = voucher_discount($v, $subtotal);
    } else {
        unset($_SESSION['voucher_code']);
    }
}
$totals = calc_totals($subtotal, $discount);

$has_problem = false;
foreach ($lines as $l) {
    if (!$l['available']) $has_problem = true;
}

// Điền sẵn form: ưu tiên dữ liệu vừa nhập (khi có lỗi), sau đó địa chỉ mặc định, cuối cùng là thông tin tài khoản
$form = pull_old('checkout_old');
$has_default_address = false;
if (!$form) {
    $s = $pdo->prepare('SELECT recipient_name, phone, address FROM user_address WHERE user_id = ? ORDER BY is_default DESC, address_id DESC LIMIT 1');
    $s->execute([$uid]);
    $addr = $s->fetch();
    if ($addr && !empty($addr['address'])) {
        $form = ['recipient_name' => $addr['recipient_name'], 'phone' => $addr['phone'], 'shipping_address' => $addr['address']];
        $has_default_address = true;
    } else {
        $s = $pdo->prepare('SELECT name, phone, address FROM users WHERE user_id = ?');
        $s->execute([$uid]);
        $u = $s->fetch();
        $form = ['recipient_name' => $u['name'] ?? '', 'phone' => $u['phone'] ?? '', 'shipping_address' => $u['address'] ?? ''];
        if (!empty($u['address'])) {
            $has_default_address = true;
        }
    }
}
$form += ['note' => '', 'payment_method' => 'COD'];
?>
<main class="page-wrap wide">
  <div class="breadcrumbs"><a href="index.php?page=cart">Giỏ hàng</a> / Thanh toán</div>
  <h1>Thanh toán</h1>

  <?php if (!$lines): ?>
    <div class="empty-state">
      <p>Giỏ hàng đang trống.</p>
      <a href="index.php?page=catalog" class="btn btn-dark">Tiếp tục mua sắm</a>
    </div>
  <?php else: ?>
  <div class="checkout-layout">
    <form method="post" action="index.php" class="form-card form-stack" id="checkoutForm">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="place_order">

      <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>Thông tin giao hàng</h2>
        <?php if ($has_default_address): ?>
          <span style="font-size:12px; color:#2e7d32; font-weight:600; display:inline-flex; align-items:center; gap:4px; background:#e8f5e9; padding:3px 8px; border-radius:4px;">
            <i class="fa-solid fa-check"></i> Nhận tự động từ tài khoản
          </span>
        <?php endif; ?>
      </div>
      <label>Họ tên người nhận
        <input type="text" name="recipient_name" required maxlength="100" value="<?php echo e($form['recipient_name']); ?>">
      </label>
      <label>Số điện thoại
        <input type="tel" name="phone" required maxlength="11" pattern="0[0-9]{9,10}" value="<?php echo e($form['phone']); ?>">
      </label>
      <label>Địa chỉ giao hàng (số nhà, đường, phường/xã, quận/huyện, tỉnh/thành)
        <textarea name="shipping_address" required minlength="10" maxlength="500" rows="3"><?php echo e($form['shipping_address']); ?></textarea>
      </label>
      <label>Ghi chú cho shop (không bắt buộc)
        <textarea name="note" maxlength="500" rows="2"><?php echo e($form['note']); ?></textarea>
      </label>

      <h2>Phương thức thanh toán</h2>
      <?php foreach (PAYMENT_METHODS as $key => $label): ?>
        <label class="radio-row">
          <input type="radio" name="payment_method" value="<?php echo e($key); ?>" <?php echo ($form['payment_method'] === $key) ? 'checked' : ''; ?> required>
          <?php echo e($label); ?>
        </label>
      <?php endforeach; ?>

      <?php if ($has_problem): ?>
        <div class="flash flash-error">Giỏ hàng có sản phẩm không còn đủ hàng. <a href="index.php?page=cart">Quay lại giỏ hàng</a> để chỉnh sửa.</div>
      <?php else: ?>
        <button type="submit" class="btn btn-dark btn-block" id="placeOrderBtn">Đặt hàng · <?php echo e(format_vnd($totals['final'])); ?></button>
      <?php endif; ?>
    </form>

    <aside class="form-card">
      <h2>Đơn hàng của bạn</h2>
      <?php foreach ($lines as $l): ?>
        <div class="mini-line">
          <img src="<?php echo e(img_url($l['thumbnail'])); ?>" alt="" onerror="this.onerror=null; this.src='public/assets/imgs/placeholder.svg';">
          <div>
            <strong><?php echo e($l['name']); ?></strong><br>
            <small class="muted">Size <?php echo e($l['size']); ?> · <?php echo e($l['color']); ?></small>
            <div style="display:flex; align-items:center; gap:6px; margin-top:6px;">
              <form method="post" action="index.php" style="display:inline-flex;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="cart_update">
                <input type="hidden" name="return" value="index.php?page=checkout">
                <input type="hidden" name="cart_item_id" value="<?php echo (int)$l['cart_item_id']; ?>">
                <input type="hidden" name="quantity" value="<?php echo (int)$l['quantity'] - 1; ?>">
                <button type="submit" aria-label="Giảm số lượng" style="width:26px; height:26px; border:1px solid #d0d0d0; background:#fff; border-radius:6px; cursor:pointer; font-weight:700;">−</button>
              </form>
              <span style="min-width:22px; text-align:center; font-size:13px; font-weight:600;"><?php echo (int)$l['quantity']; ?></span>
              <form method="post" action="index.php" style="display:inline-flex;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="cart_update">
                <input type="hidden" name="return" value="index.php?page=checkout">
                <input type="hidden" name="cart_item_id" value="<?php echo (int)$l['cart_item_id']; ?>">
                <input type="hidden" name="quantity" value="<?php echo (int)$l['quantity'] + 1; ?>">
                <button type="submit" aria-label="Tăng số lượng" style="width:26px; height:26px; border:1px solid #d0d0d0; background:#fff; border-radius:6px; cursor:pointer; font-weight:700;">+</button>
              </form>
              <form method="post" action="index.php" style="display:inline-flex; margin-left:4px;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="cart_remove">
                <input type="hidden" name="return" value="index.php?page=checkout">
                <input type="hidden" name="cart_item_id" value="<?php echo (int)$l['cart_item_id']; ?>">
                <button type="submit" aria-label="Xóa sản phẩm" title="Xóa" style="width:26px; height:26px; border:1px solid #f5c2c7; background:#fff; color:#c62828; border-radius:6px; cursor:pointer; font-size:12px;">✕</button>
              </form>
            </div>
          </div>
          <span><?php echo e(format_vnd($l['line_total'])); ?></span>
        </div>
      <?php endforeach; ?>

      <?php if ($voucher): ?>
        <form method="post" action="index.php" style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin:14px 0; padding:10px 14px; background:#e8f5e9; border:1px solid #a5d6a7; border-radius:10px;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="remove_voucher">
          <input type="hidden" name="return" value="index.php?page=checkout">
          <span style="font-size:14px; color:#1b5e20;">
            <i class="fa-solid fa-ticket" style="margin-right:6px;"></i>
            Đã áp dụng mã <strong><?php echo e($voucher['code']); ?></strong>
          </span>
          <button type="submit" style="padding:6px 14px; border:1px solid #c62828; background:#fff; color:#c62828; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">Bỏ</button>
        </form>
      <?php else: ?>
        <div style="margin:14px 0; padding:12px 14px; background:#fafafa; border:1px dashed #d0d0d0; border-radius:10px;">
          <div style="font-size:13px; font-weight:700; color:#111; margin-bottom:8px;">
            <i class="fa-solid fa-ticket" style="margin-right:6px;"></i>Mã giảm giá / Ưu đãi
          </div>
          <form method="post" action="index.php" style="display:flex; gap:8px; align-items:center;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="apply_voucher">
            <input type="hidden" name="return" value="index.php?page=checkout">
            <input type="text" name="voucher_code" maxlength="30" placeholder="Nhập mã ưu đãi (VD: FREESHIP30)" aria-label="Mã ưu đãi"
                   style="flex:1; padding:9px 12px; border:1px solid #ccc; border-radius:8px; font-size:14px; background:#fff; color:#111; text-transform:uppercase;">
            <button type="submit" class="btn btn-dark" style="padding:9px 16px; border-radius:8px; font-size:14px; font-weight:600; white-space:nowrap;">Áp dụng</button>
          </form>
        </div>
      <?php endif; ?>

      <div class="summary-row"><span>Tạm tính</span><strong><?php echo e(format_vnd($totals['subtotal'])); ?></strong></div>
      <div class="summary-row"><span>Phí vận chuyển</span><strong><?php echo $totals['shipping'] > 0 ? e(format_vnd($totals['shipping'])) : 'Miễn phí'; ?></strong></div>
      <div class="summary-row"><span>Giảm giá<?php echo $voucher ? ' (' . e($voucher['code']) . ')' : ''; ?></span><strong>−<?php echo e(format_vnd($totals['discount'])); ?></strong></div>
      <div class="summary-row total-row"><span>Tổng cộng</span><strong><?php echo e(format_vnd($totals['final'])); ?></strong></div>
    </aside>
  </div>
  <script>
    // Chống bấm "Đặt hàng" nhiều lần liên tiếp (server vẫn có transaction để bảo vệ, đây chỉ là tiện lợi cho người dùng)
    document.getElementById('checkoutForm').addEventListener('submit', function () {
      var b = document.getElementById('placeOrderBtn');
      if (b) { b.disabled = true; b.textContent = 'Đang xử lý...'; }
    });
  </script>
  <?php endif; ?>
</main>
