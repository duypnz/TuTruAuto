<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';

$title = $title ?? 'Thanh toán đơn hàng';
$order = $order ?? [];
$payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
$financing = is_array($payment['financing_request'] ?? null) ? $payment['financing_request'] : null;
$isFinancingOrder = $financing !== null && !empty($financing['requested']);
$paymentAmount = (int) ($order['deposit_amount'] ?? round((int) ($order['total'] ?? 0) * 0.1));
$isPaid = !empty($order['payment_verified_at']);
$paymentReportedAt = trim((string) ($payment['customer_payment_reported_at'] ?? ''));
$carSpecLabels = [
    'engine' => 'Động cơ', 'displacement' => 'Dung tích', 'power' => 'Công suất',
    'torque' => 'Mô-men xoắn', 'consumption' => 'Mức tiêu hao', 'drive_type' => 'Dẫn động',
    'seats' => 'Số chỗ ngồi', 'origin' => 'Xuất xứ', 'mileage' => 'Số km đã đi',
];
$paymentLabel = $isFinancingOrder ? 'Khoản trả trước cần thanh toán' : 'Tiền cọc cần thanh toán';
$paymentContent = ($isFinancingOrder ? 'TTA TRA TRUOC DON #' : 'TTA DAT COC DON #') . (int) ($order['id'] ?? 0);
$hasBankDetails = trim((string) ($payment['bank_code'] ?? '')) !== ''
    && trim((string) ($payment['bank_account'] ?? '')) !== ''
    && trim((string) ($payment['bank_name'] ?? '')) !== ''
    && trim((string) ($payment['bank_holder'] ?? '')) !== '';
$estimatedDeliveryDate = trim((string) ($payment['estimated_delivery_date'] ?? ''));
if ($estimatedDeliveryDate === '') {
    $leadTimeDays = max(1, (int) ($payment['lead_time_days'] ?? 21));
    $estimatedDeliveryDate = (new DateTimeImmutable((string) $order['created_at']))
        ->modify('+' . $leadTimeDays . ' days')
        ->format('Y-m-d');
}
$deliveryDateLabel = !empty($order['delivery_at'])
    ? date('d/m/Y H:i', strtotime((string) $order['delivery_at']))
    : date('d/m/Y', strtotime($estimatedDeliveryDate));
$remainingBalance = max(0, (int) ($order['total'] ?? 0) - (int) ($order['deposit_amount'] ?? round((int) ($order['total'] ?? 0) * 0.1)));
$qrCodeUrl = '';
if ($hasBankDetails) {
    $bankCode = preg_replace('/[^0-9]/', '', (string) $payment['bank_code']);
    $accountNumber = preg_replace('/[^0-9]/', '', (string) $payment['bank_account']);
    if ($bankCode !== '' && $accountNumber !== '') {
        $query = http_build_query([
            'amount' => $paymentAmount,
            'addInfo' => $paymentContent,
            'accountName' => (string) $payment['bank_holder'],
        ], '', '&', PHP_QUERY_RFC3986);
        $qrCodeUrl = 'https://img.vietqr.io/image/' . rawurlencode($bankCode) . '-'
            . rawurlencode($accountNumber) . '-compact2.png?' . $query;
    }
}
ob_start();
?>
<section class="payment-checkout-page">
    <div class="container">
        <div class="payment-checkout-heading">
            <div>
                <span class="eyebrow"><span></span> THANH TOÁN ĐƠN HÀNG</span>
                <h1><?= $isPaid ? 'Đã xác nhận thanh toán' : ($paymentReportedAt !== '' ? 'Chờ xác nhận thanh toán' : 'Hoàn tất thanh toán') ?></h1>
                <p>Đơn #<?= e($order['id']) ?> · <?= $isFinancingOrder ? 'Yêu cầu mua xe trả góp' : 'Yêu cầu đặt cọc xe' ?></p>
            </div>
            <a class="button button-outline" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'])) ?>">Chi tiết đơn hàng</a>
        </div>
        <?php if ($isPaid): ?>
            <div class="profile-success payment-confirmed-banner" role="status">Showroom đã xác nhận nhận <?= e(mb_strtolower($paymentLabel)) ?> <?= money($paymentAmount) ?>.</div>
            <?php if (!$isFinancingOrder): ?>
                <div class="deposit-success-followup" role="status">
                    <span class="deposit-success-followup-icon" aria-hidden="true">✓</span>
                    <div><strong>Đặt cọc thành công</strong><p>Thời gian dự kiến đến nhận xe: <b><?= e($deliveryDateLabel) ?></b>. Khi nhận xe, vui lòng thanh toán số tiền còn lại: <b><?= money($remainingBalance) ?></b>.</p></div>
                </div>
            <?php endif; ?>
        <?php elseif (is_string($success) && $success !== ''): ?>
            <div class="profile-success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <div class="payment-checkout-grid">
            <section class="payment-checkout-card payment-checkout-method">
                <div class="payment-checkout-card-heading">
                    <span class="payment-checkout-icon" aria-hidden="true">↗</span>
                    <div><h2><?= ($payment['method'] ?? 'bank') === 'bank' ? 'Quét mã QR để chuyển khoản' : 'Thanh toán tại showroom' ?></h2>
                        <p><?= e($paymentLabel) ?>: <strong><?= money($paymentAmount) ?></strong></p></div>
                </div>
                <?php if ($isPaid || $paymentReportedAt !== ''): ?>
                    <div class="payment-report-confirmation <?= $isPaid ? 'is-confirmed' : '' ?>" role="status">
                        <span aria-hidden="true"><?= $isPaid ? '✓' : '◷' ?></span>
                        <strong><?= $isPaid ? 'Showroom đã xác nhận thanh toán' : 'Đã gửi thông báo thanh toán' ?></strong>
                        <p><?= $isPaid ? 'Khoản tiền đã được đối soát trên đơn hàng.' : 'Showroom sẽ đối soát giao dịch và cập nhật trạng thái đơn.' ?></p>
                        <?php if ($paymentReportedAt !== ''): ?><small>Khách báo đã thanh toán lúc <?= e(date('d/m/Y H:i', strtotime($paymentReportedAt))) ?></small><?php endif; ?>
                    </div>
                <?php elseif (($payment['method'] ?? 'bank') === 'bank'): ?>
                    <?php if ($qrCodeUrl !== ''): ?>
                        <div class="payment-checkout-qr">
                            <img src="<?= e($qrCodeUrl) ?>" alt="Mã QR thanh toán đơn hàng <?= e($order['id']) ?>">
                            <strong><?= money($paymentAmount) ?></strong>
                            <span>Quét bằng ứng dụng ngân hàng</span>
                        </div>
                        <dl class="payment-checkout-bank-details">
                            <div><dt>Ngân hàng</dt><dd><?= e($payment['bank_name']) ?><?= !empty($payment['bank_code']) ? ' (' . e($payment['bank_code']) . ')' : '' ?></dd></div>
                            <div><dt>Số tài khoản</dt><dd><?= e($payment['bank_account']) ?></dd></div>
                            <div><dt>Chủ tài khoản</dt><dd><?= e($payment['bank_holder']) ?></dd></div>
                            <?php if (!empty($payment['bank_branch'])): ?><div><dt>Chi nhánh</dt><dd><?= e($payment['bank_branch']) ?></dd></div><?php endif; ?>
                            <div><dt>Số tiền</dt><dd><strong><?= money($paymentAmount) ?></strong></dd></div>
                            <div><dt>Nội dung</dt><dd><strong><?= e($paymentContent) ?></strong></dd></div>
                        </dl>
                        <p class="payment-checkout-note">Vui lòng chuyển đúng số tiền và nội dung trên. Showroom sẽ xác nhận sau khi đối soát giao dịch.</p>
                    <?php else: ?>
                        <div class="payment-qr payment-qr-placeholder" role="status"><span class="payment-qr-placeholder-icon" aria-hidden="true">▦</span><strong>Chưa cấu hình mã QR ngân hàng</strong></div>
                        <p class="payment-checkout-note">Vui lòng gọi showroom để nhận thông tin chuyển khoản trước khi thanh toán.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="payment-checkout-cash"><span aria-hidden="true">₫</span><strong><?= money($paymentAmount) ?></strong><p>Đến showroom nộp khoản thanh toán và nhận phiếu thu. Nhân viên sẽ xác nhận giao dịch trên đơn hàng.</p><address>Trịnh Văn Bô, Nam Từ Liêm, Hà Nội</address></div>
                <?php endif; ?>
                <?php if (!$isPaid && $paymentReportedAt === '' && $order['status'] === 'deposit_pending'): ?>
                    <form class="payment-confirm-form" method="post" action="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/bao-da-thanh-toan')) ?>">
                        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                        <button class="button button-dark" type="submit">Thanh toán</button>
                        <small>Chỉ bấm sau khi đã chuyển khoản hoặc nộp tiền tại showroom.</small>
                    </form>
                <?php endif; ?>
                <p class="payment-checkout-disclaimer">Website không tự động trừ tiền. Trạng thái đơn sẽ được cập nhật sau khi showroom xác nhận đã nhận thanh toán.</p>
            </section>

            <aside class="payment-checkout-summary">
                <section class="payment-checkout-card">
                    <div class="payment-checkout-section-heading"><span>01</span><h2>Thông tin khách hàng</h2></div>
                    <dl class="payment-checkout-customer">
                        <div><dt>Họ tên</dt><dd><?= e($order['customer_name']) ?></dd></div>
                        <div><dt>Điện thoại</dt><dd><?= e($order['phone']) ?></dd></div>
                        <div><dt>Email</dt><dd><?= e($order['email'] ?: '—') ?></dd></div>
                        <div><dt>Địa chỉ</dt><dd><?= e(trim((string) ($order['customer_address'] ?? '')) ?: 'Chưa cung cấp') ?></dd></div>
                        <div><dt>Mã đơn</dt><dd>#<?= e($order['id']) ?></dd></div>
                        <div><dt>Ngày tạo đơn</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd></div>
                    </dl>
                </section>
                <section class="payment-checkout-card">
                    <div class="payment-checkout-section-heading"><span>02</span><h2>Thông tin xe</h2></div>
                    <?php foreach ($order['items'] as $item): ?>
                        <div class="payment-checkout-car">
                            <img src="<?= e(image_src($item['image_url'])) ?>" alt="<?= e($item['name']) ?>">
                            <div><strong><?= e($item['name']) ?></strong><small><?= (int) $item['quantity'] ?> xe · <?= money($item['unit_price']) ?>/xe</small>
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
                                <?php if (!empty($item['car_code'])): ?><small>Mã xe: <?= e($item['car_code']) ?></small><?php endif; ?>
                                <?php if (!empty($item['options'])): ?><small><?= e(implode(' · ', $item['options'])) ?></small><?php endif; ?>
                            </div>
                        </div>
                        <?php
                        $shownSpecs = array_filter(
                            $item['specs'] ?? [],
                            static fn ($value, $key): bool => isset($carSpecLabels[$key]) && trim((string) $value) !== '',
                            ARRAY_FILTER_USE_BOTH
                        );
                        ?>
                        <?php if ($shownSpecs): ?><dl class="payment-car-specs"><?php foreach ($shownSpecs as $key => $value): ?><div><dt><?= e($carSpecLabels[$key]) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
                    <?php endforeach; ?>
                    <div class="payment-checkout-totals">
                        <div><span>Tổng giá xe sau ưu đãi</span><strong><?= money($order['total']) ?></strong></div>
                        <?php if ($isFinancingOrder): ?>
                            <div><span>Trả trước đã chọn</span><strong><?= money($financing['down_payment'] ?? $paymentAmount) ?></strong></div>
                            <div><span>Trong đó tiền cọc</span><strong><?= money($financing['deposit_amount'] ?? 0) ?></strong></div>
                            <div><span>Trả thêm ngay ngoài cọc</span><strong><?= money($financing['down_payment_after_deposit'] ?? 0) ?></strong></div>
                            <div><span>Khoản vay dự kiến · <?= (int) ($financing['term_months'] ?? 0) ?> tháng</span><strong><?= money($financing['loan_principal'] ?? 0) ?></strong></div>
                            <div><span>Trả hàng tháng dự kiến</span><strong><?= money($financing['monthly_payment_min'] ?? 0) ?>–<?= money($financing['monthly_payment_max'] ?? 0) ?></strong></div>
                        <?php endif; ?>
                        <div class="payment-checkout-amount-due"><span><?= e($paymentLabel) ?></span><strong><?= money($paymentAmount) ?></strong></div>
                    </div>
                    <?php if ($isFinancingOrder): ?><a class="payment-checkout-document" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/hoa-don')) ?>">Xem / in phiếu trả góp dự kiến ↗</a><?php endif; ?>
                </section>
            </aside>
        </div>
    </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
