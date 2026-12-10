<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/Helpers/view.php';

$title = $title ?? 'Hóa đơn đơn hàng';
$order = $order ?? [];
$payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
$invoiceNumber = 'TTA-HD-' . str_pad((string) (int) $order['id'], 6, '0', STR_PAD_LEFT);
$issuedAt = $issuedAt ?? $order['updated_at'] ?? $order['created_at'];
$issuedTimestamp = strtotime((string) $issuedAt);
$verifiedDeposit = !empty($order['payment_verified_at']);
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
                <span class="invoice-status">ĐÃ HOÀN TẤT</span>
                <h1>HÓA ĐƠN BÁN HÀNG</h1>
                <p>Bản thể hiện giao dịch trên website</p>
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
                <p>Trạng thái đơn: Đã mua xe</p>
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
                    <p>Tiền cọc đã xác nhận: <strong><?= money($order['deposit_amount'] ?? 0) ?></strong></p>
                    <p>Thời điểm xác nhận: <strong><?= e(date('d/m/Y H:i', strtotime((string) $order['payment_verified_at']))) ?></strong></p>
                    <?php if (!empty($order['payment_reference'])): ?>
                        <p>Mã tham chiếu: <strong><?= e($order['payment_reference']) ?></strong></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p>Thông tin xác nhận tiền cọc chưa được ghi nhận trên đơn.</p>
                <?php endif; ?>
            </section>
            <table class="invoice-totals">
                <tbody>
                    <tr><td>Tạm tính</td><td><?= money($order['subtotal']) ?></td></tr>
                    <tr><td>Ưu đãi</td><td class="invoice-discount">−<?= money($order['discount_total']) ?></td></tr>
                    <tr class="invoice-grand-total"><th>Tổng giá trị giao dịch</th><th><?= money($order['total']) ?></th></tr>
                </tbody>
            </table>
        </div>

        <div class="invoice-signatures">
            <div><strong>KHÁCH HÀNG</strong><small>Xác nhận theo thông tin đơn hàng</small></div>
            <div><strong>ĐẠI DIỆN TU TRU AUTO</strong><small>Thông tin xác nhận được lưu trên hệ thống</small></div>
        </div>
        <footer class="invoice-legal">
            Chứng từ này được tạo từ thông tin đơn hàng trên website để đối chiếu giao dịch.
            Không phải hóa đơn điện tử/hóa đơn GTGT theo quy định về hóa đơn thuế.
            Vui lòng liên hệ showroom nếu cần chứng từ thuế hợp lệ.
        </footer>
    </article>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
