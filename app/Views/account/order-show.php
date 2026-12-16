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
$financing = is_array($payment['financing_request'] ?? null) ? $payment['financing_request'] : null;
$isFinancingOrder = $financing !== null && !empty($financing['requested']);
$carSpecLabels = [
    'engine' => 'Động cơ', 'displacement' => 'Dung tích', 'power' => 'Công suất',
    'torque' => 'Mô-men xoắn', 'consumption' => 'Mức tiêu hao', 'drive_type' => 'Dẫn động',
    'seats' => 'Số chỗ ngồi', 'origin' => 'Xuất xứ', 'mileage' => 'Số km đã đi',
];
$paymentReportedAt = trim((string) ($payment['customer_payment_reported_at'] ?? ''));
$isPaymentReported = $paymentReportedAt !== '';
$isPaid = !empty($order['payment_verified_at']) || $order['status'] === 'deposit_paid';
$hasDepositReceipt = $order['status'] === 'deposit_paid' && !$isFinancingOrder;
$isPreorder = ($payment['inventory_status'] ?? '') === 'preorder';
$isInventoryUnverified = ($payment['inventory_status'] ?? '') === 'unverified';
$isInStock = ($payment['inventory_status'] ?? '') === 'in_stock';
$hasBankDetails = trim((string) ($payment['bank_name'] ?? '')) !== ''
    && trim((string) ($payment['bank_account'] ?? '')) !== ''
    && trim((string) ($payment['bank_holder'] ?? '')) !== '';
$depositAmount = (int) ($order['deposit_amount'] ?? round((int) $order['total'] * 0.1));
$paymentContent = ($isFinancingOrder ? 'TTA TRA TRUOC DON #' : 'TTA DAT COC DON #') . (int) $order['id'];
if ($isFinancingOrder) {
    $statusLabels['deposit_pending'] = 'Chờ xác nhận khoản trả trước';
    $statusLabels['deposit_paid'] = 'Đã xác nhận khoản trả trước';
}
if ($isPaymentReported && !$isPaid && $order['status'] === 'deposit_pending') {
    $statusLabels['deposit_pending'] = 'Đã báo thanh toán · chờ showroom xác nhận';
}
$estimatedDeliveryDate = trim((string) ($payment['estimated_delivery_date'] ?? ''));
if ($estimatedDeliveryDate === '') {
    $leadTimeDays = max(1, (int) ($payment['lead_time_days'] ?? 21));
    $estimatedDeliveryDate = (new DateTimeImmutable($order['created_at']))
        ->modify('+' . $leadTimeDays . ' days')
        ->format('Y-m-d');
}
$deliveryDateLabel = !empty($order['delivery_at'])
    ? date('d/m/Y H:i', strtotime((string) $order['delivery_at']))
    : date('d/m/Y', strtotime($estimatedDeliveryDate));
$remainingBalance = max(0, (int) $order['total'] - $depositAmount);
$remainingLoan = max(0, (int) ($financing['loan_principal'] ?? ((int) $order['total'] - (int) ($financing['down_payment'] ?? $depositAmount))));
ob_start();
?>
<section class="admin-page order-detail-page"><div class="container">
    <div class="admin-heading">
        <div><span class="eyebrow"><span></span> TÀI KHOẢN CỦA BẠN</span><h1>Chi tiết đơn #<?= e($order['id']) ?></h1><p>Thông tin xe, khoản thanh toán trước, hướng dẫn thanh toán và lịch nhận xe.</p></div>
        <div class="order-actions">
            <?php if (!$isPaymentReported && empty($order['payment_verified_at']) && !in_array($order['status'], ['cancelled', 'refunded'], true)): ?>
                <a class="button button-dark" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/thanh-toan')) ?>">Tiếp tục thanh toán</a>
            <?php endif; ?>
            <?php if ($order['status'] === 'purchased' || $isFinancingOrder || $hasDepositReceipt): ?>
                <a class="button button-dark" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/hoa-don')) ?>"><?= $isFinancingOrder && $order['status'] !== 'purchased' ? 'Xem phiếu trả góp' : ($hasDepositReceipt ? 'Xem phiếu xác nhận đặt cọc' : 'Xem hóa đơn') ?></a>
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
        <?php if (!empty($order['refund_amount'])): ?><div class="profile-success" role="status">Showroom đã ghi nhận hoàn <?= money($order['refund_amount']) ?> <?= $isFinancingOrder ? 'khoản trả trước' : 'tiền cọc' ?><?= !empty($order['refunded_at']) ? ' vào ' . e(date('d/m/Y H:i', strtotime($order['refunded_at']))) : '' ?>.</div><?php endif; ?>
        <section class="order-customer-summary">
            <h2>Thông tin khách hàng</h2>
            <dl class="customer-info-grid">
                <div><dt>Họ tên</dt><dd><?= e($order['customer_name']) ?></dd></div>
                <div><dt>Số điện thoại</dt><dd><?= e($order['phone']) ?></dd></div>
                <div><dt>Email</dt><dd><?= e($order['email'] ?: '—') ?></dd></div>
                <div><dt>Địa chỉ</dt><dd><?= e(trim((string) ($order['customer_address'] ?? '')) ?: 'Chưa cung cấp') ?></dd></div>
                <div><dt>Mã đơn</dt><dd>#<?= e($order['id']) ?></dd></div>
                <div><dt>Ngày tạo</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd></div>
            </dl>
        </section>
        <?php foreach ($order['items'] as $item): ?>
            <div class="order-car order-detail-car"><img src="<?= e(image_src($item['image_url'])) ?>" alt=""><div><strong><?= e($item['name']) ?></strong>
                <?php
                $carSpecs = array_filter([
                    $item['brand'] ?? null,
                    !empty($item['year']) ? (string) $item['year'] : null,
                    $item['body_type'] ?? null,
                    $item['fuel'] ?? null,
                    $item['transmission'] ?? null,
                    ($item['condition_type'] ?? '') === 'used' ? 'Xe đã qua sử dụng' : (($item['condition_type'] ?? '') === 'new' ? 'Xe mới' : null),
                ], static fn ($value): bool => trim((string) $value) !== '');
                ?>
                <?php if ($carSpecs): ?><small><?= e(implode(' · ', $carSpecs)) ?></small><?php endif; ?>
                <?php if ($item['options']): ?><small><?= e(implode(' · ', $item['options'])) ?></small><?php endif; ?>
                <small><?= e($item['quantity']) ?> xe · <?= money($item['unit_price']) ?>/xe</small>
                <?php if (!empty($item['car_code'])): ?><small>Mã xe: <?= e($item['car_code']) ?></small><?php endif; ?>
            </div></div>
            <?php
            $shownSpecs = array_filter(
                $item['specs'] ?? [],
                static fn ($value, $key): bool => isset($carSpecLabels[$key]) && trim((string) $value) !== '',
                ARRAY_FILTER_USE_BOTH
            );
            ?>
            <?php if ($shownSpecs): ?><dl class="payment-car-specs"><?php foreach ($shownSpecs as $key => $value): ?><div><dt><?= e($carSpecLabels[$key]) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
        <?php endforeach; ?>
        <?php if ($isPaid && !in_array($order['status'], ['cancelled', 'refunded', 'purchased'], true)): ?>
            <section class="deposit-success-followup" role="status">
                <span class="deposit-success-followup-icon" aria-hidden="true">✓</span>
                <div><strong><?= $isFinancingOrder ? 'Khoản trả trước đã được xác nhận' : 'Đặt cọc thành công' ?></strong><p>Thời gian dự kiến đến nhận xe: <b><?= e($deliveryDateLabel) ?></b>. <?php if ($isFinancingOrder): ?>Khoản vay dự kiến còn lại: <b><?= money($remainingLoan) ?></b>; lịch thanh toán sẽ theo phương án ngân hàng xác nhận.<?php else: ?>Khi nhận xe, vui lòng thanh toán số tiền còn lại: <b><?= money($remainingBalance) ?></b>.<?php endif; ?></p></div>
            </section>
        <?php endif; ?>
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
                <span>Showroom sẽ kiểm tra số xe thực tế và liên hệ bạn trước khi xác nhận nhận <?= $isFinancingOrder ? 'khoản trả trước' : 'tiền cọc' ?>.</span>
            </div>
        <?php endif; ?>
        <div class="customer-deposit-details">
            <div><span>Giá xe sau ưu đãi</span><strong><?= money($order['total']) ?></strong></div>
            <div><span><?= $isFinancingOrder ? 'Khoản trả trước cần thanh toán ngay' : 'Tiền đặt cọc (10%)' ?></span><strong><?= $order['deposit_amount'] !== null ? money($order['deposit_amount']) : money((int) round((int) $order['total'] * 0.1)) ?></strong></div>
            <?php if (!$isFinancingOrder): ?>
                <div><span>Số tiền còn lại sau khi trừ cọc</span><strong><?= money($remainingBalance) ?></strong></div>
            <?php endif; ?>
            <div><span>Thời gian nhận xe</span><strong><?= !empty($order['delivery_at']) ? e(date('d/m/Y H:i', strtotime($order['delivery_at']))) : e(date('d/m/Y', strtotime($estimatedDeliveryDate))) . ' (dự kiến)' ?></strong></div>
            <div><span>Xác nhận tiền cọc</span><strong><?= $isPaid ? 'Showroom đã xác nhận · ' . e(date('d/m/Y H:i', strtotime($order['payment_verified_at'] ?? $order['updated_at']))) : ($isPaymentReported ? 'Khách đã báo · chờ showroom đối soát' : 'Chưa ghi nhận thanh toán') ?></strong></div>
            <div><span>Tham chiếu giao dịch</span><strong><?= !empty($order['payment_reference']) ? e($order['payment_reference']) : '—' ?></strong></div>
            <div><span>Ghi chú của showroom</span><strong><?= !empty($order['payment_note']) ? e($order['payment_note']) : '—' ?></strong></div>
        </div>
        <?php if ($isFinancingOrder): ?>
            <section class="financing-order-summary">
                <h2>Yêu cầu tư vấn mua trả góp</h2>
                <div class="customer-deposit-details">
                    <div><span>Trả trước (đã gồm tiền cọc)</span><strong><?= money($financing['down_payment'] ?? 0) ?></strong></div>
                    <div><span>Tiền cọc trong khoản trả trước</span><strong><?= money($financing['deposit_amount'] ?? $depositAmount) ?></strong></div>
                    <div><span>Trả thêm ngay ngoài tiền cọc</span><strong><?= money($financing['down_payment_after_deposit'] ?? 0) ?></strong></div>
                    <div><span>Khoản vay dự kiến</span><strong><?= money($financing['loan_principal'] ?? 0) ?></strong></div>
                    <div><span>Thời hạn vay</span><strong><?= (int) ($financing['term_months'] ?? 0) ?> tháng</strong></div>
                    <div><span>Lãi suất tham khảo</span><strong><?= e($financing['annual_rate_min'] ?? 0) ?>–<?= e($financing['annual_rate_max'] ?? 0) ?>%/năm</strong></div>
                    <div><span>Trả hàng tháng dự kiến</span><strong><?= money($financing['monthly_payment_min'] ?? 0) ?>–<?= money($financing['monthly_payment_max'] ?? 0) ?></strong></div>
                </div>
                <p>Đây là ước tính tham khảo. Showroom sẽ liên hệ để xác nhận phương án và điều kiện vay của ngân hàng.</p>
            </section>
        <?php endif; ?>
        <section class="payment-instructions">
            <h2><?= $isPaid ? 'Thanh toán đã xác nhận' : ($isPaymentReported ? 'Thông tin thanh toán' : ($isFinancingOrder ? 'Thanh toán khoản trả trước đã chọn' : 'Phương thức thanh toán tiền cọc')) ?></h2>
            <?php if ($isPaid || $isPaymentReported): ?>
                <div class="payment-report-confirmation <?= $isPaid ? 'is-confirmed' : '' ?>" role="status">
                    <span aria-hidden="true"><?= $isPaid ? '✓' : '◷' ?></span>
                    <strong><?= $isPaid ? 'Showroom đã xác nhận đã nhận tiền' : 'Bạn đã báo thanh toán thành công' ?></strong>
                    <p><?= $isPaid ? 'Thông tin dưới đây chỉ để xem lại đơn hàng.' : 'Đơn đang chờ showroom đối soát giao dịch.' ?></p>
                    <?php if ($isPaymentReported): ?><small>Thời gian báo thanh toán: <?= e(date('d/m/Y H:i', strtotime($paymentReportedAt))) ?></small><?php endif; ?>
                </div>
                <dl class="payment-reported-details">
                    <div><dt><?= e($isFinancingOrder ? 'Khoản trả trước' : 'Tiền đặt cọc') ?></dt><dd><?= money($depositAmount) ?></dd></div>
                    <div><dt>Phương thức</dt><dd><?= ($payment['method'] ?? 'bank') === 'bank' ? 'Chuyển khoản ngân hàng' : 'Nộp tại showroom' ?></dd></div>
                    <?php if (!empty($order['payment_verified_at'])): ?><div><dt>Showroom xác nhận lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['payment_verified_at']))) ?></dd></div><?php endif; ?>
                    <?php if (!empty($order['payment_reference'])): ?><div><dt>Mã giao dịch</dt><dd><?= e($order['payment_reference']) ?></dd></div><?php endif; ?>
                </dl>
            <?php endif; ?>
            <?php if (($payment['method'] ?? 'bank') === 'bank'): ?>
                <div class="payment-method bank-payment-details bank-transfer-panel">
                    <span class="payment-method-icon" aria-hidden="true">↗</span>
                    <div class="bank-payment-content">
                        <div class="bank-transfer-heading">
                            <div><h3>Thông tin chuyển khoản</h3><p>Vui lòng dùng đúng nội dung để showroom đối soát đơn hàng.</p></div>
                            <span>CHUYỂN KHOẢN</span>
                        </div>
                        <?php if ($hasBankDetails): ?>
                            <dl class="bank-transfer-grid">
                                <div><dt>Ngân hàng</dt><dd><?= e($payment['bank_name']) ?><?= !empty($payment['bank_code']) ? ' (' . e($payment['bank_code']) . ')' : '' ?></dd></div>
                                <div><dt>Chi nhánh</dt><dd><?= e(trim((string) ($payment['bank_branch'] ?? '')) ?: '—') ?></dd></div>
                                <div class="bank-transfer-account"><dt>Số tài khoản</dt><dd><?= e($payment['bank_account']) ?></dd></div>
                                <div><dt>Chủ tài khoản</dt><dd><?= e($payment['bank_holder']) ?></dd></div>
                                <div class="bank-transfer-highlight"><dt><?= e($isFinancingOrder ? 'Khoản trả trước' : 'Tiền đặt cọc') ?></dt><dd><?= money($depositAmount) ?></dd></div>
                                <div class="bank-transfer-highlight bank-transfer-memo"><dt>Nội dung chuyển khoản</dt><dd><?= e($paymentContent) ?></dd></div>
                            </dl>
                            <p class="bank-transfer-note"><?= $isPaid ? 'Thông tin chuyển khoản được lưu để bạn xem lại giao dịch.' : 'Showroom sẽ xác nhận khoản thanh toán sau khi đối soát giao dịch.' ?></p>
                        <?php else: ?>
                            <p>Showroom chưa cấu hình thông tin tài khoản. Vui lòng liên hệ showroom để được hướng dẫn thanh toán.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
            <div class="payment-method">
                <span class="payment-method-icon">₫</span>
                <div><h3>Nộp tiền mặt tại showroom</h3><p>Vui lòng đến showroom để nộp tiền và nhận phiếu thu. Chỉ nhân viên showroom mới xác nhận khoản <?= $isFinancingOrder ? 'trả trước' : 'đặt cọc' ?>.</p><strong>Showroom: Trịnh Văn Bô, Nam Từ Liêm, Hà Nội</strong></div>
            </div>
            <?php endif; ?>
            <?php if (!$isPaid && !$isPaymentReported): ?><p class="payment-disclaimer"><?= $isFinancingOrder ? 'Vui lòng thanh toán toàn bộ khoản trả trước đã chọn. Website không tự động trừ tiền; showroom sẽ đối soát khoản tiền nhận được.' : 'Đây là yêu cầu đặt cọc, không phải xác nhận thanh toán tự động. Showroom sẽ đối soát và xác nhận khi tiền cọc được ghi nhận.' ?></p><?php endif; ?>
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
