<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';
$title = $title ?? 'Đơn hàng của tôi';
$orders = $orders ?? [];
$success = $success ?? null;
$error = $error ?? null;
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'deposit_pending' => 'Chờ xác nhận đặt cọc',
    'deposit_paid' => 'Đã đặt cọc',
    'purchased' => 'Đã mua xe',
    'cancelled' => 'Đã hủy',
    'refunded' => 'Đã hoàn cọc',
];
$typeLabels = ['purchase' => 'Đơn mua lịch sử', 'deposit' => 'Đặt cọc'];
$cancellableStatuses = ['pending', 'deposit_pending', 'deposit_paid'];
ob_start();
?>
<section class="admin-page orders-page"><div class="container">
    <div class="admin-heading"><div><span class="eyebrow"><span></span> TÀI KHOẢN CỦA BẠN</span><h1>Đơn hàng của tôi</h1><p>Theo dõi trạng thái, khoản thanh toán trước và lịch nhận xe đã hẹn.</p></div><a class="button button-dark" href="<?= e(url('/xe')) ?>">Chọn xe</a></div>
    <?php if (is_string($success) && $success !== ''): ?><div class="profile-success" role="status"><?= e($success) ?></div><?php endif; ?>
    <?php if (is_string($error) && $error !== ''): ?><div class="auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($orders): ?>
        <div class="order-list">
            <?php foreach ($orders as $order): ?>
                <article class="customer-order">
                    <?php
                    $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
                    $paymentReportedAt = trim((string) ($paymentInfo['customer_payment_reported_at'] ?? ''));
                    $financing = is_array($paymentInfo['financing_request'] ?? null) ? $paymentInfo['financing_request'] : null;
                    $isFinancingOrder = $financing !== null && !empty($financing['requested']);
                    $isDepositConfirmed = !empty($order['payment_verified_at']) || $order['status'] === 'deposit_paid';
                    $hasDepositReceipt = $order['status'] === 'deposit_paid' && !$isFinancingOrder;
                    $orderStatusLabel = $paymentReportedAt !== '' && $order['status'] === 'deposit_pending'
                        ? 'Đã báo thanh toán · chờ xác nhận'
                        : ($isFinancingOrder && $order['status'] === 'deposit_pending'
                        ? 'Chờ xác nhận khoản trả trước'
                        : ($isFinancingOrder && $order['status'] === 'deposit_paid'
                            ? 'Đã xác nhận khoản trả trước'
                            : ($statusLabels[$order['status']] ?? $order['status'])));
                    ?>
                    <header><div><strong>Đơn #<?= e($order['id']) ?></strong><span><?= e($typeLabels[$order['order_type']] ?? $order['order_type']) ?></span></div>
                        <span class="order-status status-<?= e($order['status']) ?> <?= $paymentReportedAt !== '' && $order['status'] === 'deposit_pending' ? 'status-payment-reported' : '' ?>"><?= e($orderStatusLabel) ?></span>
                    </header>
                    <p class="order-date">Ngày tạo: <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
                    <?php foreach ($order['items'] as $item): ?>
                        <div class="order-car"><img src="<?= e(image_src($item['image_url'])) ?>" alt=""><div><strong><?= e($item['name']) ?></strong>
                            <?php if ($item['options']): ?><small><?= e(implode(' · ', $item['options'])) ?></small><?php endif; ?>
                            <small><?= e($item['quantity']) ?> xe · <?= money($item['unit_price']) ?>/xe</small></div>
                        </div>
                    <?php endforeach; ?>
                    <div class="customer-deposit-details">
                        <div><span>Giá xe dự kiến</span><strong><?= money($order['total']) ?></strong></div>
                        <div><span><?= $isFinancingOrder ? 'Trả trước cần thanh toán ngay' : 'Tiền đặt cọc' ?></span><strong><?= $order['deposit_amount'] !== null ? money($order['deposit_amount']) : 'Chưa được xác nhận' ?></strong></div>
                        <?php if (!$isFinancingOrder): ?>
                            <?php $orderRemainingBalance = max(0, (int) $order['total'] - (int) ($order['deposit_amount'] ?? round((int) $order['total'] * 0.1))); ?>
                            <div><span>Số tiền còn lại sau khi trừ cọc</span><strong><?= money($orderRemainingBalance) ?></strong></div>
                        <?php endif; ?>
                        <?php
                        $estimatedDate = trim((string) ($paymentInfo['estimated_delivery_date'] ?? ''));
                        if ($estimatedDate === '') {
                            $leadTime = max(1, (int) ($paymentInfo['lead_time_days'] ?? 21));
                            $estimatedDate = (new DateTimeImmutable($order['created_at']))
                                ->modify('+' . $leadTime . ' days')
                                ->format('Y-m-d');
                        }
                        ?>
                        <div><span>Ngày nhận xe dự kiến</span><strong><?= !empty($order['delivery_at']) ? e(date('d/m/Y H:i', strtotime($order['delivery_at']))) : e(date('d/m/Y', strtotime($estimatedDate))) ?></strong></div>
                    </div>
                    <?php if ($isDepositConfirmed && !in_array($order['status'], ['cancelled', 'refunded', 'purchased'], true)): ?>
                        <?php
                        $recordedDownPayment = (int) ($order['deposit_amount'] ?? round((int) $order['total'] * 0.1));
                        $remainingBalance = max(0, (int) $order['total'] - $recordedDownPayment);
                        $remainingLoan = max(0, (int) ($financing['loan_principal'] ?? ((int) $order['total'] - (int) ($financing['down_payment'] ?? $recordedDownPayment))));
                        ?>
                        <div class="deposit-success-followup deposit-success-followup-compact" role="status">
                            <span class="deposit-success-followup-icon" aria-hidden="true">✓</span>
                            <div><strong><?= $isFinancingOrder ? 'Khoản trả trước đã được xác nhận' : 'Đặt cọc đã được xác nhận' ?></strong><p>Dự kiến nhận xe <?= !empty($order['delivery_at']) ? e(date('d/m/Y H:i', strtotime($order['delivery_at']))) : e(date('d/m/Y', strtotime($estimatedDate))) ?> · <?php if ($isFinancingOrder): ?>Khoản vay dự kiến <b><?= money($remainingLoan) ?></b>, lịch trả theo ngân hàng.<?php else: ?>Còn thanh toán <b><?= money($remainingBalance) ?></b> khi nhận xe.<?php endif; ?></p></div>
                        </div>
                    <?php endif; ?>
                    <?php if ((int) $order['discount_total'] > 0): ?><p class="order-message">Đã áp dụng ưu đãi: <?= money($order['discount_total']) ?></p><?php endif; ?>
                    <?php if (!empty($order['refund_amount'])): ?><p class="order-message">Đã hoàn <?= $isFinancingOrder ? 'khoản trả trước' : 'cọc' ?>: <?= money($order['refund_amount']) ?></p><?php endif; ?>
                    <?php if (!empty($order['message'])): ?><p class="order-message"><?= e($order['message']) ?></p><?php endif; ?>
                    <div class="order-actions">
                        <?php if (empty($order['payment_verified_at']) && $paymentReportedAt === '' && !in_array($order['status'], ['cancelled', 'refunded'], true)): ?>
                            <a class="button button-dark" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/thanh-toan')) ?>">Thanh toán</a>
                        <?php elseif ($paymentReportedAt !== '' && empty($order['payment_verified_at'])): ?>
                            <span class="order-message">Bạn đã báo thanh toán; showroom đang đối soát.</span>
                        <?php endif; ?>
                        <a class="button button-outline order-detail-link" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'])) ?>">Xem chi tiết đơn ↗</a>
                        <?php if ($order['status'] === 'purchased' || $isFinancingOrder || $hasDepositReceipt): ?>
                            <a class="button button-dark" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/hoa-don')) ?>"><?= $isFinancingOrder && $order['status'] !== 'purchased' ? 'Xem phiếu trả góp' : ($hasDepositReceipt ? 'Xem phiếu xác nhận đặt cọc' : 'Xem hóa đơn') ?></a>
                        <?php endif; ?>
                        <?php if (in_array($order['status'], $cancellableStatuses, true)): ?>
                            <form method="post" action="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/huy')) ?>"
                                onsubmit="return confirm('Bạn có chắc muốn hủy đơn này? Nếu đã đặt cọc, showroom sẽ liên hệ về việc hoàn tiền.');">
                                <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                                <button class="button button-outline order-cancel-button" type="submit">Hủy đơn</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span>◇</span><h2>Bạn chưa có đơn đặt cọc</h2><p>Các yêu cầu đặt cọc đã gửi tới showroom sẽ xuất hiện tại đây.</p><a class="button button-dark" href="<?= e(url('/xe')) ?>">Xem danh sách xe</a></div>
    <?php endif; ?>
</div></section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
