<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/Helpers/view.php';
$order = $order ?? [];
$history = $history ?? [];
$payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
$financing = is_array($payment['financing_request'] ?? null) ? $payment['financing_request'] : null;
$isFinancing = $financing !== null && !empty($financing['requested']);
$paymentReportedAt = trim((string) ($payment['customer_payment_reported_at'] ?? ''));
$rawOrderMessage = trim((string) ($order['message'] ?? ''));
$customerNote = $rawOrderMessage;
if ($rawOrderMessage !== '' && preg_match('/Số lượng:\s*\d+;\s*giá dự kiến:/iu', $rawOrderMessage)) {
    $customerNote = preg_replace('/^.*?Số lượng:\s*\d+;\s*giá dự kiến:\s*[\d.,]+\s*VND\.?(?:;\s*voucher:\s*\S+)?\s*/iu', '', $rawOrderMessage) ?? '';
    $customerNote = ltrim(trim($customerNote), " .;:\t\n\r\0\x0B");
}
$isVerified = !empty($order['payment_verified_at']) || ($order['status'] ?? '') === 'deposit_paid';
$statusLabels = [
    'pending' => 'Chờ xác nhận mua xe',
    'deposit_pending' => 'Chờ xác nhận đặt cọc',
    'deposit_paid' => 'Đã xác nhận đặt cọc',
    'purchased' => 'Đã mua xe',
    'cancelled' => 'Đã hủy',
    'refunded' => 'Đã hoàn cọc',
];
$estimatedDate = trim((string) ($payment['estimated_delivery_date'] ?? ''));
if ($estimatedDate === '') {
    $leadTimeDays = max(1, (int) ($payment['lead_time_days'] ?? 21));
    $estimatedDate = (new DateTimeImmutable($order['created_at']))->modify('+' . $leadTimeDays . ' days')->format('Y-m-d');
}
$paymentMethods = ['bank' => 'Chuyển khoản ngân hàng', 'cash' => 'Nộp tại showroom'];
$inventoryLabels = ['unverified' => 'Chưa xác nhận', 'in_stock' => 'Còn hàng tại showroom', 'preorder' => 'Đặt cọc chờ xe về'];
$statusLabels['deposit_pending'] = $paymentReportedAt !== '' ? 'Khách đã báo thanh toán · chờ đối soát' : ($isFinancing ? 'Chờ xác nhận khoản trả trước' : 'Chờ xác nhận đặt cọc');
$statusLabels['deposit_paid'] = $isFinancing ? 'Đã xác nhận khoản trả trước' : 'Đã xác nhận đặt cọc';
ob_start();
?>
<section class="admin-page admin-order-detail-page">
    <div class="container">
        <div class="admin-heading">
            <div><span class="eyebrow"><span></span> QUẢN LÝ ĐƠN HÀNG</span><h1>Chi tiết đơn #<?= e($order['id']) ?></h1><p>Toàn bộ thông tin khách hàng, xe, thanh toán và xử lý đơn hàng.</p></div>
            <div class="admin-order-detail-actions"><a class="button button-outline" href="<?= e(url('/admin/don-hang')) ?>">← Danh sách đơn</a><a class="button button-dark" href="<?= e(url('/admin/don-hang?q=' . rawurlencode((string) $order['id']))) ?>">Mở thao tác đơn</a></div>
        </div>

        <article class="admin-order-detail-sheet">
            <header class="admin-order-detail-status">
                <div><span class="admin-detail-label">TRẠNG THÁI</span><strong>Đơn #<?= e($order['id']) ?></strong><small>Tạo <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?> · Cập nhật <?= e(date('d/m/Y H:i', strtotime($order['updated_at'] ?? $order['created_at']))) ?></small></div>
                <span class="order-status status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span>
            </header>

            <section class="admin-order-detail-section">
                <div class="admin-order-detail-section-heading"><span>01</span><div><h2>Khách hàng</h2><p>Thông tin liên hệ ghi nhận trên đơn.</p></div></div>
                <dl class="admin-order-detail-grid">
                    <div><dt>Họ tên</dt><dd><?= e($order['customer_name']) ?></dd></div>
                    <div><dt>Số điện thoại</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $order['phone'])) ?>"><?= e($order['phone']) ?></a></dd></div>
                    <div><dt>Email</dt><dd><?= e($order['email'] ?: '—') ?></dd></div>
                    <div><dt>Địa chỉ hồ sơ</dt><dd><?= e(trim((string) ($order['customer_address'] ?? '')) ?: 'Chưa cung cấp') ?></dd></div>
                    <div><dt>Tài khoản khách</dt><dd><?= !empty($order['user_id']) ? 'Khách đã đăng ký · #' . e($order['user_id']) : 'Khách chưa đăng nhập' ?></dd></div>
                    <div><dt>Loại yêu cầu</dt><dd><?= $isFinancing ? 'Đăng ký mua trả góp' : e($order['order_type'] === 'deposit' ? 'Đặt cọc xe' : 'Đơn mua xe') ?></dd></div>
                </dl>
            </section>

            <section class="admin-order-detail-section">
                <div class="admin-order-detail-section-heading"><span>02</span><div><h2>Xe trong đơn</h2><p>Phiên bản, màu sắc, số lượng và thông số xe.</p></div></div>
                <?php foreach ($order['items'] as $item): ?>
                    <div class="admin-order-detail-car">
                        <img src="<?= e(image_src($item['image_url'])) ?>" alt="<?= e($item['name']) ?>">
                        <div class="admin-order-detail-car-copy">
                            <h3><?= e($item['name']) ?></h3>
                            <p><?= e(implode(' · ', array_filter([$item['brand'] ?? '', $item['year'] ?? '', $item['body_type'] ?? '', $item['fuel'] ?? '', $item['transmission'] ?? '']))) ?></p>
                            <?php if (!empty($item['options'])): ?><div class="admin-order-detail-option-list" aria-label="Cấu hình xe đã chọn"><?php foreach ($item['options'] as $option): ?><span><?= e($option) ?></span><?php endforeach; ?></div><?php endif; ?>
                            <div class="admin-order-detail-car-facts"><span>Số lượng <strong><?= (int) $item['quantity'] ?> xe</strong></span><span>Đơn giá <strong><?= money($item['unit_price']) ?></strong></span><?php if (!empty($item['car_code'])): ?><span>Mã xe <strong><?= e($item['car_code']) ?></strong></span><?php endif; ?></div>
                        </div>
                    </div>
                    <?php
                    $specLabels = ['engine' => 'Động cơ', 'displacement' => 'Dung tích', 'power' => 'Công suất', 'torque' => 'Mô-men xoắn', 'consumption' => 'Mức tiêu hao', 'drive_type' => 'Dẫn động', 'seats' => 'Số chỗ', 'origin' => 'Xuất xứ', 'mileage' => 'Số km đã đi'];
                    $specs = array_filter($item['specs'] ?? [], static fn ($value, $key): bool => isset($specLabels[$key]) && trim((string) $value) !== '', ARRAY_FILTER_USE_BOTH);
                    ?>
                    <?php if ($specs): ?><dl class="admin-order-detail-grid admin-order-car-specs"><?php foreach ($specs as $key => $value): ?><div><dt><?= e($specLabels[$key]) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
                <?php endforeach; ?>
            </section>

            <section class="admin-order-detail-section">
                <div class="admin-order-detail-section-heading"><span>03</span><div><h2>Giá trị đơn hàng</h2><p>Các khoản tiền và ưu đãi.</p></div></div>
                <dl class="admin-order-detail-grid">
                    <div><dt>Tạm tính</dt><dd><?= money($order['subtotal']) ?></dd></div>
                    <div><dt>Giảm giá</dt><dd><?= money($order['discount_total']) ?></dd></div>
                    <div><dt>Mã ưu đãi</dt><dd><?= e($order['voucher_code'] ?: '—') ?></dd></div>
                    <div class="is-highlight"><dt>Tổng giá trị xe sau ưu đãi</dt><dd><?= money($order['total']) ?></dd></div>
                    <div class="is-highlight"><dt><?= $isFinancing ? 'Khoản trả trước cần thanh toán' : 'Tiền đặt cọc theo đơn' ?></dt><dd><?= $order['deposit_amount'] !== null ? money($order['deposit_amount']) : money(max(1, (int) round((int) $order['total'] * .1))) ?></dd></div>
                </dl>
            </section>

            <section class="admin-order-detail-section">
                <div class="admin-order-detail-section-heading"><span>04</span><div><h2>Thanh toán và đối soát</h2><p>Phương thức, tài khoản nhận tiền và xác nhận của showroom.</p></div></div>
                <dl class="admin-order-detail-grid">
                    <div><dt>Phương thức</dt><dd><?= e($paymentMethods[$payment['method'] ?? ''] ?? 'Chưa chọn') ?></dd></div>
                    <div><dt>Trạng thái thanh toán</dt><dd><?= $isVerified ? 'Đã xác nhận showroom' : ($paymentReportedAt !== '' ? 'Khách đã báo · chờ showroom đối soát' : 'Chưa xác nhận') ?></dd></div>
                    <?php if ($paymentReportedAt !== ''): ?><div><dt>Khách báo thanh toán lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime($paymentReportedAt))) ?></dd></div><?php endif; ?>
                    <?php if (!empty($order['payment_verified_at'])): ?><div><dt>Showroom xác nhận lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['payment_verified_at']))) ?></dd></div><?php endif; ?>
                    <div><dt>Tham chiếu giao dịch</dt><dd><?= e($order['payment_reference'] ?: '—') ?></dd></div>
                    <div><dt>Ghi chú đối soát</dt><dd><?= e($order['payment_note'] ?: '—') ?></dd></div>
                    <?php foreach (['bank_name' => 'Ngân hàng', 'bank_code' => 'Mã ngân hàng', 'bank_account' => 'Số tài khoản', 'bank_holder' => 'Chủ tài khoản', 'bank_branch' => 'Chi nhánh'] as $key => $label): ?>
                        <?php if (!empty($payment[$key])): ?><div><dt><?= e($label) ?></dt><dd><?= e($payment[$key]) ?></dd></div><?php endif; ?>
                    <?php endforeach; ?>
                </dl>
            </section>

            <?php if ($financing): ?>
                <section class="admin-order-detail-section">
                    <div class="admin-order-detail-section-heading"><span>05</span><div><h2>Thông tin trả góp</h2><p>Phương án tham khảo khách đã chọn.</p></div></div>
                    <dl class="admin-order-detail-grid">
                        <div><dt>Tổng trả trước</dt><dd><?= money($financing['down_payment'] ?? 0) ?></dd></div>
                        <div><dt>Tiền cọc trong khoản trả trước</dt><dd><?= money($financing['deposit_amount'] ?? 0) ?></dd></div>
                        <div><dt>Trả thêm ngoài tiền cọc</dt><dd><?= money($financing['down_payment_after_deposit'] ?? 0) ?></dd></div>
                        <div><dt>Khoản vay dự kiến</dt><dd><?= money($financing['loan_principal'] ?? 0) ?></dd></div>
                        <div><dt>Thời hạn vay</dt><dd><?= (int) ($financing['term_months'] ?? 0) ?> tháng</dd></div>
                        <div><dt>Lãi suất tham khảo</dt><dd><?= e($financing['annual_rate_min'] ?? 0) ?>–<?= e($financing['annual_rate_max'] ?? 0) ?>%/năm</dd></div>
                        <div><dt>Trả hàng tháng dự kiến</dt><dd><?= money($financing['monthly_payment_min'] ?? 0) ?>–<?= money($financing['monthly_payment_max'] ?? 0) ?></dd></div>
                    </dl>
                </section>
            <?php endif; ?>

            <section class="admin-order-detail-section">
                <div class="admin-order-detail-section-heading"><span>06</span><div><h2>Giao xe, hoàn tiền và ghi chú</h2><p>Thông tin tiến độ xử lý đơn.</p></div></div>
                <dl class="admin-order-detail-grid">
                    <div><dt>Tình trạng tồn kho</dt><dd><?= e($inventoryLabels[$payment['inventory_status'] ?? 'unverified'] ?? 'Chưa xác nhận') ?></dd></div>
                    <div><dt>Thời gian nhận xe</dt><dd><?= !empty($order['delivery_at']) ? e(date('d/m/Y H:i', strtotime($order['delivery_at']))) : e(date('d/m/Y', strtotime($estimatedDate))) . ' (dự kiến)' ?></dd></div>
                    <div><dt>Thời gian chuẩn bị</dt><dd><?= max(1, (int) ($payment['lead_time_days'] ?? 21)) ?> ngày</dd></div>
                    <div><dt>Số tiền đã hoàn</dt><dd><?= !empty($order['refund_amount']) ? money($order['refund_amount']) : '—' ?></dd></div>
                    <div><dt>Phương thức hoàn</dt><dd><?= ($order['refund_method'] ?? '') === 'bank' ? 'Chuyển khoản' : (($order['refund_method'] ?? '') === 'cash' ? 'Tiền mặt' : '—') ?></dd></div>
                    <div><dt>Thời điểm hoàn</dt><dd><?= !empty($order['refunded_at']) ? e(date('d/m/Y H:i', strtotime($order['refunded_at']))) : '—' ?></dd></div>
                    <div class="is-wide"><dt>Lý do hủy</dt><dd><?= e($order['cancel_reason'] ?: '—') ?></dd></div>
                    <?php if (!empty($order['refund_note'])): ?><div class="is-wide"><dt>Ghi chú hoàn tiền</dt><dd><?= e($order['refund_note']) ?></dd></div><?php endif; ?>
                </dl>
                <div class="admin-customer-note"><span>GHI CHÚ RIÊNG CỦA KHÁCH</span><p><?= e($customerNote !== '' ? $customerNote : 'Khách chưa để lại ghi chú riêng cho đơn hàng này.') ?></p></div>
            </section>

            <?php if ($history): ?>
                <section class="admin-order-detail-section">
                    <div class="admin-order-detail-section-heading"><span>07</span><div><h2>Lịch sử xử lý</h2><p>Các lần cập nhật đơn hàng đã lưu.</p></div></div>
                    <div class="admin-order-detail-history">
                        <?php foreach ($history as $entry): ?>
                            <article><time><?= e(date('d/m/Y H:i', strtotime($entry['created_at']))) ?></time><div><strong><?= e(str_replace('_', ' ', $entry['action'])) ?></strong><span><?= e($statusLabels[$entry['to_status']] ?? $entry['to_status']) ?><?= !empty($entry['actor_name']) ? ' · ' . e($entry['actor_name']) : '' ?></span><?php if (!empty($entry['note'])): ?><p><?= e($entry['note']) ?></p><?php endif; ?><?php if (!empty($entry['details'])): ?><details><summary>Thông tin cập nhật</summary><pre><?= e(json_encode($entry['details'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '') ?></pre></details><?php endif; ?></div></article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__, 2) . '/layouts/main.php'; ?>
