<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';

$title = $title ?? 'Chi tiết đơn đặt cọc';
$order = $order ?? [];
$history = $history ?? [];
$success = $success ?? null;
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'deposit_pending' => 'Chờ xác nhận đặt cọc',
    'deposit_paid' => 'Đã đặt cọc',
    'purchased' => 'Đã hoàn tất',
    'cancelled' => 'Đã hủy',
    'refunded' => 'Đã hoàn cọc',
];
$actionLabels = [
    'status_update' => 'Cập nhật trạng thái',
    'payment_verify' => 'Đối soát thanh toán',
    'cancel' => 'Hủy đơn',
    'refund' => 'Hoàn cọc',
];
$payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
$isPreorder = ($payment['inventory_status'] ?? '') === 'preorder';
$isInventoryUnverified = ($payment['inventory_status'] ?? '') === 'unverified';
$isInStock = ($payment['inventory_status'] ?? '') === 'in_stock';
$hasBankDetails = ($payment['bank_name'] ?? '') !== ''
    && ($payment['bank_code'] ?? '') !== ''
    && ($payment['bank_account'] ?? '') !== ''
    && ($payment['bank_holder'] ?? '') !== '';
$depositAmount = (int) ($order['deposit_amount'] ?? round((int) $order['total'] * 0.1));
$paymentContent = 'TTA DAT COC DON #' . (int) $order['id'];
$estimatedDeliveryDate = trim((string) ($payment['estimated_delivery_date'] ?? ''));
if ($estimatedDeliveryDate === '') {
    $leadTimeDays = max(1, (int) ($payment['lead_time_days'] ?? 21));
    $estimatedDeliveryDate = (new DateTimeImmutable($order['created_at']))
        ->modify('+' . $leadTimeDays . ' days')
        ->format('Y-m-d');
}
$qrCodeUrl = '';
if (
    $hasBankDetails
    && trim((string) ($payment['bank_code'] ?? '')) !== ''
) {
    $bankCode = preg_replace('/[^0-9]/', '', (string) $payment['bank_code']);
    $accountNumber = preg_replace('/[^0-9]/', '', (string) $payment['bank_account']);
    if ($bankCode !== '' && $accountNumber !== '') {
        $query = http_build_query([
            'amount' => $depositAmount,
            'addInfo' => $paymentContent,
            'accountName' => (string) $payment['bank_holder'],
        ], '', '&', PHP_QUERY_RFC3986);
        $qrCodeUrl = 'https://img.vietqr.io/image/'
            . rawurlencode($bankCode) . '-'
            . rawurlencode($accountNumber)
            . '-compact2.png?' . $query;
    }
}
ob_start();
?>
<section class="admin-page"><div class="container">
    <div class="admin-heading">
        <div><span class="eyebrow"><span></span> TÀI KHOẢN CỦA BẠN</span><h1>Chi tiết đơn #<?= e($order['id']) ?></h1><p>Thông tin xe, tiền đặt cọc, hướng dẫn thanh toán và lịch nhận xe.</p></div>
        <div class="order-actions">
            <?php if ($order['status'] === 'purchased'): ?>
                <a class="button button-dark" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/hoa-don')) ?>">Xem hóa đơn</a>
            <?php endif; ?>
            <a class="button button-outline" href="<?= e(url('/tai-khoan/don-hang')) ?>">← Danh sách đơn</a>
        </div>
    </div>
    <?php if (is_string($success) && $success !== ''): ?><div class="profile-success" role="status"><?= e($success) ?></div><?php endif; ?>
    <article class="customer-order">
        <header><div><strong>Trạng thái đơn</strong><span>Ngày tạo <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></span></div>
            <span class="order-status status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span>
        </header>
        <?php if (!empty($order['cancel_reason'])): ?><div class="auth-alert" role="status">Lý do hủy: <?= e($order['cancel_reason']) ?></div><?php endif; ?>
        <?php if (!empty($order['refund_amount'])): ?><div class="profile-success" role="status">Showroom đã ghi nhận hoàn <?= money($order['refund_amount']) ?> tiền cọc<?= !empty($order['refunded_at']) ? ' vào ' . e(date('d/m/Y H:i', strtotime($order['refunded_at']))) : '' ?>.</div><?php endif; ?>
        <?php foreach ($order['items'] as $item): ?>
            <div class="order-car"><img src="<?= e(image_src($item['image_url'])) ?>" alt=""><div><strong><?= e($item['name']) ?></strong>
                <?php if ($item['options']): ?><small><?= e(implode(' · ', $item['options'])) ?></small><?php endif; ?>
                <small><?= e($item['quantity']) ?> xe · <?= money($item['unit_price']) ?>/xe</small>
            </div></div>
        <?php endforeach; ?>
        <?php if ($isPreorder): ?>
            <div class="preorder-notice" role="status">
                <strong>Đặt cọc chờ xe về</strong>
                <span>Ngày nhận xe dự kiến: <?= e(date('d/m/Y', strtotime($estimatedDeliveryDate))) ?> (khoảng <?= (int) ($payment['lead_time_days'] ?? 21) ?> ngày).</span>
            </div>
        <?php elseif ($isInStock): ?>
            <div class="profile-success" role="status">
                <strong>Đã xác nhận còn hàng</strong>
                <span>Showroom xác nhận xe có sẵn tại cửa hàng. Ngày nhận xe dự kiến: <?= e(date('d/m/Y', strtotime($estimatedDeliveryDate))) ?>.</span>
            </div>
        <?php elseif ($isInventoryUnverified): ?>
            <div class="preorder-notice" role="status">
                <strong>Đang xác nhận tồn kho</strong>
                <span>Showroom sẽ kiểm tra số xe thực tế và liên hệ bạn trước khi xác nhận nhận tiền cọc.</span>
            </div>
        <?php endif; ?>
        <div class="customer-deposit-details">
            <div><span>Giá xe sau ưu đãi</span><strong><?= money($order['total']) ?></strong></div>
            <div><span>Tiền đặt cọc (10%)</span><strong><?= $order['deposit_amount'] !== null ? money($order['deposit_amount']) : money((int) round((int) $order['total'] * 0.1)) ?></strong></div>
            <div><span>Thời gian nhận xe</span><strong><?= !empty($order['delivery_at']) ? e(date('d/m/Y H:i', strtotime($order['delivery_at']))) : e(date('d/m/Y', strtotime($estimatedDeliveryDate))) . ' (dự kiến)' ?></strong></div>
            <div><span>Xác nhận tiền cọc</span><strong><?= !empty($order['payment_verified_at']) ? 'Đã nhận · ' . e(date('d/m/Y H:i', strtotime($order['payment_verified_at']))) : 'Chưa xác nhận' ?></strong></div>
            <div><span>Tham chiếu giao dịch</span><strong><?= !empty($order['payment_reference']) ? e($order['payment_reference']) : '—' ?></strong></div>
            <div><span>Ghi chú của showroom</span><strong><?= !empty($order['payment_note']) ? e($order['payment_note']) : '—' ?></strong></div>
        </div>
        <section class="payment-instructions">
            <h2>Phương thức thanh toán tiền cọc</h2>
            <?php if (($payment['method'] ?? 'bank') === 'bank'): ?>
            <details class="payment-method bank-payment-details">
                <summary>
                    <span class="payment-method-icon">↗</span>
                    <h3>Chuyển khoản ngân hàng</h3>
                    <span class="bank-payment-toggle" aria-hidden="true"></span>
                </summary>
                <div class="bank-payment-content">
                    <?php if ($hasBankDetails): ?>
                        <?php if ($qrCodeUrl !== ''): ?>
                            <div class="payment-qr">
                                <img data-payment-qr-src="<?= e($qrCodeUrl) ?>" alt="Mã QR thanh toán đặt cọc <?= e(money($depositAmount)) ?>">
                                <strong>Quét QR để thanh toán <?= money($depositAmount) ?></strong>
                                <small>Mở ứng dụng ngân hàng rồi quét mã này</small>
                            </div>
                        <?php endif; ?>
                        <dl>
                            <div><dt>Ngân hàng</dt><dd><?= e($payment['bank_name']) ?><?= !empty($payment['bank_code']) ? ' (' . e($payment['bank_code']) . ')' : '' ?></dd></div>
                            <div><dt>Số tài khoản</dt><dd><?= e($payment['bank_account']) ?></dd></div>
                            <div><dt>Chủ tài khoản</dt><dd><?= e($payment['bank_holder']) ?></dd></div>
                            <?php if (!empty($payment['bank_branch'])): ?><div><dt>Chi nhánh</dt><dd><?= e($payment['bank_branch']) ?></dd></div><?php endif; ?>
                            <div><dt>Số tiền</dt><dd><?= money($depositAmount) ?></dd></div>
                            <div><dt>Nội dung</dt><dd><?= e($paymentContent) ?></dd></div>
                        </dl>
                        <p>Vui lòng ghi đúng nội dung chuyển khoản. Showroom sẽ xác nhận sau khi đối soát giao dịch.</p>
                        <?php if ($qrCodeUrl === ''): ?>
                            <p>Chưa có mã/BIN VietQR hợp lệ nên khách hàng vui lòng chuyển khoản thủ công theo thông tin bên trên.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="payment-qr payment-qr-placeholder" role="status">
                            <span class="payment-qr-placeholder-icon" aria-hidden="true">▦</span>
                            <strong>Mã QR chưa sẵn sàng</strong>
                            <small>Showroom chưa cấu hình tài khoản VietQR</small>
                        </div>
                        <p>Vui lòng liên hệ showroom trước khi thanh toán. Nhân viên sẽ cung cấp thông tin tài khoản nhận cọc.</p>
                    <?php endif; ?>
                </div>
            </details>
            <?php else: ?>
            <div class="payment-method">
                <span class="payment-method-icon">₫</span>
                <div><h3>Nộp tiền mặt tại showroom</h3><p>Vui lòng đến showroom để nộp tiền mặt và nhận phiếu thu. Chỉ nhân viên showroom mới xác nhận khoản đặt cọc.</p><strong>Showroom: Trịnh Văn Bô, Nam Từ Liêm, Hà Nội</strong></div>
            </div>
            <?php endif; ?>
            <p class="payment-disclaimer">Đây là yêu cầu đặt cọc, không phải xác nhận thanh toán tự động. Showroom sẽ đối soát và xác nhận khi tiền cọc được ghi nhận.</p>
        </section>
        <?php if ($history): ?>
            <section class="order-history">
                <strong>Lịch sử xử lý đơn hàng</strong>
                <?php foreach ($history as $entry): ?>
                    <div class="order-history-item">
                        <span><?= e(date('d/m/Y H:i', strtotime($entry['created_at']))) ?></span>
                        <span class="order-status status-<?= e($entry['to_status']) ?>"><?= e($statusLabels[$entry['to_status']] ?? $entry['to_status']) ?></span>
                        <p><?= e($actionLabels[$entry['action']] ?? $entry['action']) ?><?= !empty($entry['note']) ? ' · ' . e($entry['note']) : '' ?></p>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </article>
</div></section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
