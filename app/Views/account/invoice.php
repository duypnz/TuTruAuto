<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';

$title = $title ?? 'Hóa đơn đơn hàng';
$order = $order ?? [];
$payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
$financing = is_array($payment['financing_request'] ?? null) ? $payment['financing_request'] : null;
$isFinancingDocument = $financing !== null && !empty($financing['requested']) && $order['status'] !== 'purchased';
$isDepositReceipt = !$isFinancingDocument && $order['status'] === 'deposit_paid';
$title = $isFinancingDocument
    ? 'Phiếu trả góp đơn #' . (int) $order['id']
    : ($isDepositReceipt ? 'Phiếu xác nhận đặt cọc đơn #' . (int) $order['id'] : 'Hóa đơn đơn hàng #' . (int) $order['id']);
$invoicePrefix = $isFinancingDocument ? 'TTA-TG-' : ($isDepositReceipt ? 'TTA-PC-' : 'TTA-HD-');
$invoiceNumber = $invoicePrefix . str_pad((string) (int) $order['id'], 6, '0', STR_PAD_LEFT);
$issuedAt = $issuedAt ?? $order['updated_at'] ?? $order['created_at'];
$issuedTimestamp = strtotime((string) $issuedAt);
$verifiedDeposit = !empty($order['payment_verified_at']) || ($order['status'] ?? '') === 'deposit_paid';
$verifiedAt = trim((string) ($order['payment_verified_at'] ?? ''));
if ($verifiedAt === '' && ($order['status'] ?? '') === 'deposit_paid') {
    $verifiedAt = trim((string) ($order['updated_at'] ?? ''));
}
$recordedDepositAmount = (int) ($order['deposit_amount'] ?? max(1, (int) round((int) ($order['total'] ?? 0) * 0.1)));
$remainingBalance = max(0, (int) ($order['total'] ?? 0) - $recordedDepositAmount);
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
$paymentMethods = ['bank' => 'Chuyển khoản ngân hàng', 'cash' => 'Tiền mặt tại showroom'];
$paymentMethod = $paymentMethods[$payment['method'] ?? ''] ?? '—';
ob_start();
?>
<section class="invoice-page">
    <div class="invoice-toolbar">
        <a class="button button-outline" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'])) ?>">← Quay lại đơn hàng</a>
        <button class="button button-dark" type="button" onclick="window.print()">In / Lưu PDF</button>
    </div>
    <article class="invoice-sheet">
        <header class="invoice-header">
            <div class="invoice-brand">
                <span class="invoice-brand-mark" aria-hidden="true">T</span>
                <div><strong>TU TRU AUTO</strong><small>SHOWROOM Ô TÔ</small></div>
            </div>
            <div class="invoice-heading">
                <span class="invoice-status"><?= $isFinancingDocument ? (!empty($order['payment_verified_at']) ? 'ĐÃ XÁC NHẬN THANH TOÁN TRƯỚC' : 'CHỜ THANH TOÁN TRƯỚC') : ($isDepositReceipt ? 'ĐÃ XÁC NHẬN ĐẶT CỌC' : 'ĐÃ HOÀN TẤT') ?></span>
                <h1><?= $isFinancingDocument ? 'PHIẾU TRẢ GÓP DỰ KIẾN' : ($isDepositReceipt ? 'PHIẾU XÁC NHẬN ĐẶT CỌC' : 'HÓA ĐƠN BÁN HÀNG') ?></h1>
                <p><?= $isFinancingDocument ? 'Thông tin khoản trả trước và phương án vay dự kiến' : ($isDepositReceipt ? 'Thông tin tiền cọc, thời gian nhận xe và khoản thanh toán còn lại' : 'Bản thể hiện giao dịch trên website') ?></p>
            </div>
        </header>

        <div class="invoice-number-row">
            <div><span>Mã chứng từ</span><strong><?= e($invoiceNumber) ?></strong></div>
            <div><span>Ngày lập</span><strong><?= e($issuedTimestamp !== false ? date('d/m/Y H:i', $issuedTimestamp) : date('d/m/Y H:i')) ?></strong></div>
            <div><span>Mã đơn hàng</span><strong>#<?= e((string) $order['id']) ?></strong></div>
        </div>

        <div class="invoice-parties">
            <section>
                <span class="invoice-section-label">ĐƠN VỊ BÁN HÀNG</span>
                <h2>Tu Tru Auto</h2>
                <p>Trịnh Văn Bô, Nam Từ Liêm, Hà Nội, Việt Nam</p>
                <p>Hotline: 1900 6868</p>
                <p>Email: lienhe@tutruauto.vn</p>
            </section>
            <section>
                <span class="invoice-section-label">THÔNG TIN KHÁCH HÀNG</span>
                <h2><?= e($order['customer_name']) ?></h2>
                <p>Điện thoại: <?= e($order['phone']) ?></p>
                <p>Email: <?= e($order['email'] ?? '—') ?></p>
                <p>Trạng thái đơn: <?= $isFinancingDocument ? e($order['status'] === 'deposit_paid' ? 'Đã xác nhận khoản trả trước' : 'Chờ xác nhận khoản trả trước') : ($isDepositReceipt ? 'Đã xác nhận đặt cọc' : 'Đã mua xe') ?></p>
            </section>
        </div>

        <div class="invoice-table-wrap">
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th class="invoice-index">#</th>
                        <th>Diễn giải hàng hóa</th>
                        <th class="invoice-quantity">Số lượng</th>
                        <th class="invoice-number">Đơn giá</th>
                        <th class="invoice-number">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['items'] as $index => $item): ?>
                        <?php
                        $optionLabels = [];
                        foreach (($item['options'] ?? []) as $option) {
                            if (is_scalar($option) && trim((string) $option) !== '') {
                                $optionLabels[] = trim((string) $option);
                            }
                        }
                        ?>
                        <tr>
                            <td class="invoice-index"><?= (int) $index + 1 ?></td>
                            <td>
                                <strong><?= e($item['name']) ?></strong>
                                <?php if ($optionLabels !== []): ?><small><?= e(implode(' · ', $optionLabels)) ?></small><?php endif; ?>
                            </td>
                            <td class="invoice-quantity"><?= (int) $item['quantity'] ?></td>
                            <td class="invoice-number"><?= money($item['unit_price']) ?></td>
                            <td class="invoice-number"><?= money((int) $item['unit_price'] * (int) $item['quantity']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="invoice-bottom">
            <section class="invoice-payment">
                <span class="invoice-section-label">THANH TOÁN</span>
                <p>Phương thức: <strong><?= e($paymentMethod) ?></strong></p>
                <?php if ($verifiedDeposit): ?>
                    <p><?= $isFinancingDocument || $financing ? 'Khoản trả trước đã xác nhận' : 'Tiền cọc đã xác nhận' ?>: <strong><?= money($order['deposit_amount'] ?? 0) ?></strong></p>
                    <?php if ($verifiedAt !== ''): ?><p>Thời điểm xác nhận: <strong><?= e(date('d/m/Y H:i', strtotime($verifiedAt))) ?></strong></p><?php endif; ?>
                    <?php if (!empty($order['payment_reference'])): ?>
                        <p>Mã tham chiếu: <strong><?= e($order['payment_reference']) ?></strong></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p><?= $isFinancingDocument ? 'Khoản trả trước chưa được showroom xác nhận.' : 'Thông tin xác nhận tiền cọc chưa được ghi nhận trên đơn.' ?></p>
                <?php endif; ?>
                <?php if (!$financing): ?>
                    <div class="invoice-delivery-summary">
                        <p>Thời gian nhận xe dự kiến: <strong><?= e($deliveryDateLabel) ?></strong></p>
                        <p>Số tiền còn lại sau khi trừ cọc: <strong><?= money($remainingBalance) ?></strong></p>
                    </div>
                <?php endif; ?>
                <?php if ($financing): ?>
                    <div class="invoice-financing-summary">
                        <strong>PHƯƠNG ÁN TRẢ GÓP THAM KHẢO</strong>
                        <p>Tổng trả trước: <strong><?= money($financing['down_payment'] ?? 0) ?></strong></p>
                        <p>Số tiền cần thanh toán ngay: <strong><?= money($order['deposit_amount'] ?? ($financing['down_payment'] ?? 0)) ?></strong></p>
                        <p>Trong đó tiền cọc: <strong><?= money($financing['deposit_amount'] ?? ($order['deposit_amount'] ?? 0)) ?></strong></p>
                        <p>Trả thêm ngay ngoài tiền cọc: <strong><?= money($financing['down_payment_after_deposit'] ?? 0) ?></strong></p>
                        <p>Khoản vay dự kiến: <strong><?= money($financing['loan_principal'] ?? 0) ?></strong></p>
                        <p><?= (int) ($financing['term_months'] ?? 0) ?> tháng · lãi suất tham khảo <?= e($financing['annual_rate_min'] ?? 0) ?>–<?= e($financing['annual_rate_max'] ?? 0) ?>%/năm</p>
                        <p>Trả hàng tháng dự kiến: <strong><?= money($financing['monthly_payment_min'] ?? 0) ?>–<?= money($financing['monthly_payment_max'] ?? 0) ?></strong></p>
                        <small>Mức trả góp thực tế phụ thuộc hồ sơ và điều kiện duyệt vay của ngân hàng.</small>
                    </div>
                <?php endif; ?>
            </section>
            <table class="invoice-totals">
                <tbody>
                    <tr><td>Tạm tính</td><td><?= money($order['subtotal']) ?></td></tr>
                    <tr><td>Ưu đãi</td><td class="invoice-discount">−<?= money($order['discount_total']) ?></td></tr>
                    <tr class="invoice-grand-total"><th>Tổng giá trị giao dịch</th><th><?= money($order['total']) ?></th></tr>
                    <tr class="invoice-deposit-row"><td><?= $verifiedDeposit ? ($isFinancingDocument || $financing ? 'Khoản trả trước đã thanh toán' : 'Tiền đặt cọc đã thanh toán') : ($isFinancingDocument || $financing ? 'Khoản trả trước cần đối soát' : 'Tiền đặt cọc cần đối soát') ?></td><td><?= money($recordedDepositAmount) ?></td></tr>
                </tbody>
            </table>
        </div>

        <div class="invoice-signatures">
            <div><strong>KHÁCH HÀNG</strong><small>Xác nhận theo thông tin đơn hàng</small></div>
            <div><strong>ĐẠI DIỆN TU TRU AUTO</strong><small>Thông tin xác nhận được lưu trên hệ thống</small></div>
        </div>
        <footer class="invoice-legal">
            Chứng từ này được tạo từ thông tin đơn hàng trên website để đối chiếu giao dịch.
            <?php if ($isFinancingDocument): ?>Phương án trả góp và số tiền hằng tháng chỉ là dự kiến; hồ sơ, lãi suất và lịch thanh toán chính thức do ngân hàng xác nhận.<?php endif; ?>
            Không phải hóa đơn điện tử/hóa đơn GTGT theo quy định về hóa đơn thuế.
            Vui lòng liên hệ showroom nếu cần chứng từ thuế hợp lệ.
        </footer>
    </article>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
