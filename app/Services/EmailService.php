<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Environment;
use PHPMailer\PHPMailer\PHPMailer;
use InvalidArgumentException;
use RuntimeException;

final class EmailService
{
    private array $config;

    public function __construct()
    {
        $this->config = $this->loadConfig();
    }

    public function sendOrderConfirmation(array $order): void
    {
        $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $financing = is_array($paymentInfo['financing_request'] ?? null) ? $paymentInfo['financing_request'] : null;
        if ($financing !== null && !empty($financing['requested'])) {
            $amount = number_format((float) ($order['deposit_amount'] ?? $financing['down_payment'] ?? 0), 0, ',', '.') . ' ₫';
            $this->sendOrderEmail(
                $order,
                'Tu Tru Auto - Yêu cầu trả góp #' . (int) ($order['id'] ?? 0),
                'Đã tiếp nhận yêu cầu mua xe trả góp.',
                'Vui lòng thanh toán toàn bộ khoản trả trước ' . $amount . ' theo hướng dẫn trong chi tiết đơn hàng. Showroom sẽ đối soát và liên hệ tư vấn hồ sơ vay.'
            );
            return;
        }
        $this->sendOrderEmail(
            $order,
            'Tu Tru Auto - Xác nhận đơn hàng #' . (int) ($order['id'] ?? 0),
            'Đã tiếp nhận đơn hàng của bạn.',
            'Chúng tôi đã nhận được yêu cầu đặt mua xe. Showroom sẽ liên hệ để xác nhận.'
        );
    }

    public function sendOrderStatusUpdate(array $order): void
    {
        $this->sendOrderEmail(
            $order,
            'Tu Tru Auto - Cập nhật đơn hàng #' . (int) ($order['id'] ?? 0),
            'Trạng thái đơn hàng đã được cập nhật.',
            'Thông tin trạng thái đơn hàng của bạn vừa thay đổi.'
        );
    }

    public function sendDepositConfirmation(array $order, string $deliveryDate, int $remainingBalance): void
    {
        if (($order['status'] ?? '') !== 'deposit_paid') {
            throw new RuntimeException('Đơn hàng chưa được xác nhận đặt cọc.');
        }

        $orderId = (int) ($order['id'] ?? 0);
        $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $depositAmount = (int) ($order['deposit_amount'] ?? 0);
        $paymentMethods = ['bank' => 'Chuyển khoản ngân hàng', 'cash' => 'Tiền mặt tại showroom'];
        $paymentMethod = $paymentMethods[$paymentInfo['method'] ?? ''] ?? 'Chưa ghi nhận';
        $message = 'Showroom đã xác nhận nhận tiền đặt cọc cho đơn hàng của bạn. '
            . 'Thời gian dự kiến đến nhận xe: ' . $deliveryDate . '. '
            . 'Khi nhận xe, vui lòng thanh toán số tiền còn lại: '
            . number_format(max(0, $remainingBalance), 0, ',', '.') . ' ₫. '
            . 'Phiếu xác nhận đặt cọc và thông tin giao dịch được đính kèm trong email này.';
        $this->sendOrderEmail(
            $order,
            'Tu Tru Auto - Phiếu xác nhận đặt cọc TTA-PC-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT),
            'Đặt cọc xe đã được xác nhận',
            $message,
            [
                'invoice_number' => 'TTA-PC-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT),
                'delivery_date' => $deliveryDate,
                'total' => (int) ($order['total'] ?? 0),
                'deposit' => $depositAmount,
                'remaining_balance' => max(0, $remainingBalance),
                'payment_method' => $paymentMethod,
                'payment_reference' => trim((string) ($order['payment_reference'] ?? '')),
                'verified_at' => trim((string) ($order['payment_verified_at'] ?? '')),
            ]
        );
    }

    public function sendPurchaseInvoice(array $order): void
    {
        $email = trim((string) ($order['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Đơn hàng không có email khách hàng hợp lệ.');
        }

        $orderId = (int) ($order['id'] ?? 0);
        $customerName = trim((string) ($order['customer_name'] ?? ''));
        $items = $order['items'] ?? [];
        if (
            $orderId < 1
            || $customerName === ''
            || ($order['status'] ?? '') !== 'purchased'
            || !is_array($items)
            || $items === []
        ) {
            throw new RuntimeException('Thiếu thông tin cần thiết để tạo hóa đơn mua xe.');
        }

        $escape = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $formatAmount = static fn (mixed $amount): string => number_format((float) $amount, 0, ',', '.') . ' ₫';
        $rows = [];
        $plainRows = [];
        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $quantity = (int) ($item['quantity'] ?? 0);
            $unitPrice = (float) ($item['unit_price'] ?? -1);
            if ($name === '' || $quantity < 1 || $unitPrice < 0) {
                throw new RuntimeException('Thông tin xe trong đơn hàng không hợp lệ để tạo hóa đơn.');
            }

            $options = is_array($item['options'] ?? null) ? $item['options'] : [];
            $optionLabels = [];
            foreach ($options as $option) {
                if (is_scalar($option) && trim((string) $option) !== '') {
                    $optionLabels[] = trim((string) $option);
                }
            }
            $optionText = implode(' · ', $optionLabels);
            $rows[] = '<tr>'
                . '<td style="padding:12px;border-bottom:1px solid #e5e7eb">'
                . '<strong>' . $escape($name) . '</strong>'
                . ($optionText !== '' ? '<br><small style="color:#6b7280">' . $escape($optionText) . '</small>' : '')
                . '</td>'
                . '<td style="padding:12px;text-align:center;border-bottom:1px solid #e5e7eb">' . $quantity . '</td>'
                . '<td style="padding:12px;text-align:right;border-bottom:1px solid #e5e7eb">' . $escape($formatAmount($unitPrice)) . '</td>'
                . '<td style="padding:12px;text-align:right;border-bottom:1px solid #e5e7eb">'
                . $escape($formatAmount($unitPrice * $quantity)) . '</td></tr>';
            $plainRows[] = sprintf(
                '- %s x %d: %s',
                $name,
                $quantity,
                $formatAmount($unitPrice * $quantity)
            );
        }

        $invoiceNumber = 'TTA-HD-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
        $invoiceDate = (new \DateTimeImmutable())->format('d/m/Y H:i');
        $subtotal = $formatAmount($order['subtotal'] ?? 0);
        $discount = $formatAmount($order['discount_total'] ?? 0);
        $total = $formatAmount($order['total'] ?? 0);
        $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $financing = is_array($paymentInfo['financing_request'] ?? null) ? $paymentInfo['financing_request'] : null;
        $isFinancing = $financing !== null && !empty($financing['requested']);
        $deposit = !empty($order['payment_verified_at'])
            ? $formatAmount($order['deposit_amount'] ?? 0)
            : null;
        $paymentReference = trim((string) ($order['payment_reference'] ?? ''));
        $depositDetails = $deposit !== null
            ? '<tr><td style="padding:6px 12px;color:#4b5563">' . ($isFinancing ? 'Khoản trả trước đã xác nhận' : 'Tiền cọc đã xác nhận') . '</td><td style="padding:6px 12px;text-align:right">' . $escape($deposit) . '</td></tr>'
            : '';
        $paymentDetails = $deposit !== null
            ? "\n" . ($isFinancing ? 'Khoản trả trước đã xác nhận: ' : 'Tiền cọc đã xác nhận: ') . $deposit
                . ($paymentReference !== '' ? "\nTham chiếu giao dịch: " . $paymentReference : '')
            : '';
        $financingDetails = '';
        $financingText = '';
        if ($isFinancing) {
            $financingRows = [
                'Tổng trả trước' => $formatAmount($financing['down_payment'] ?? 0),
                'Tiền cọc nằm trong khoản trả trước' => $formatAmount($financing['deposit_amount'] ?? 0),
                'Trả thêm ngay ngoài tiền cọc' => $formatAmount($financing['down_payment_after_deposit'] ?? 0),
                'Khoản vay dự kiến' => $formatAmount($financing['loan_principal'] ?? 0),
                'Thời hạn vay' => (int) ($financing['term_months'] ?? 0) . ' tháng',
                'Lãi suất tham khảo' => (int) ($financing['annual_rate_min'] ?? 0) . '–' . (int) ($financing['annual_rate_max'] ?? 0) . '%/năm',
                'Trả hàng tháng dự kiến' => $formatAmount($financing['monthly_payment_min'] ?? 0) . '–' . $formatAmount($financing['monthly_payment_max'] ?? 0),
            ];
            foreach ($financingRows as $label => $value) {
                $financingDetails .= '<tr><td style="padding:6px 12px;color:#4b5563">' . $escape($label) . '</td><td style="padding:6px 12px;text-align:right">' . $escape($value) . '</td></tr>';
                $financingText .= "\n" . $label . ': ' . $value;
            }
        }
        $html = '<!doctype html><html lang="vi"><body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,sans-serif;color:#1f2937">'
            . '<div style="max-width:760px;margin:0 auto;padding:32px;background:#fff">'
            . '<h1 style="margin:0 0 8px;color:#111827">Hóa đơn mua xe</h1>'
            . '<p style="margin:0 0 24px;color:#6b7280">Tu Tru Auto · Mã hóa đơn: ' . $escape($invoiceNumber) . '</p>'
            . '<table style="width:100%;margin-bottom:20px;border-collapse:collapse"><tr><td><strong>Khách hàng</strong></td><td>' . $escape($customerName) . '</td></tr>'
            . '<tr><td><strong>Mã đơn hàng</strong></td><td>#' . $orderId . '</td></tr>'
            . '<tr><td><strong>Số điện thoại</strong></td><td>' . $escape((string) ($order['phone'] ?? '')) . '</td></tr>'
            . '<tr><td><strong>Ngày lập</strong></td><td>' . $escape($invoiceDate) . '</td></tr>'
            . '<tr><td><strong>Trạng thái</strong></td><td>Đã mua xe</td></tr></table>'
            . '<table style="width:100%;border-collapse:collapse"><thead><tr style="background:#f9fafb;text-align:left">'
            . '<th style="padding:12px">Sản phẩm</th><th style="padding:12px;text-align:center">SL</th>'
            . '<th style="padding:12px;text-align:right">Đơn giá</th><th style="padding:12px;text-align:right">Thành tiền</th>'
            . '</tr></thead><tbody>' . implode('', $rows) . '</tbody></table>'
            . '<table style="width:100%;margin-top:16px;border-collapse:collapse">'
            . '<tr><td style="padding:6px 12px;color:#4b5563">Tạm tính</td><td style="padding:6px 12px;text-align:right">' . $escape($subtotal) . '</td></tr>'
            . '<tr><td style="padding:6px 12px;color:#4b5563">Ưu đãi</td><td style="padding:6px 12px;text-align:right">-' . $escape($discount) . '</td></tr>'
            . $depositDetails
            . $financingDetails
            . '<tr><td style="padding:12px;border-top:1px solid #d1d5db"><strong>Tổng giá trị đơn hàng</strong></td>'
            . '<td style="padding:12px;text-align:right;border-top:1px solid #d1d5db"><strong>' . $escape($total) . '</strong></td></tr></table>'
            . ($paymentReference !== '' ? '<p><strong>Tham chiếu giao dịch:</strong> ' . $escape($paymentReference) . '</p>' : '')
            . '<p style="margin-top:28px;color:#6b7280">Cảm ơn Quý khách đã mua xe tại Tu Tru Auto.</p>'
            . '<p style="font-size:12px;color:#9ca3af">Bản hóa đơn này do website tạo để tham khảo, không thay thế hóa đơn giá trị gia tăng.</p>'
            . '</div></body></html>';
        $plainText = 'HÓA ĐƠN MUA XE - TU TRU AUTO'
            . "\nMã hóa đơn: " . $invoiceNumber
            . "\nMã đơn hàng: #" . $orderId
            . "\nNgày lập: " . $invoiceDate
            . "\nKhách hàng: " . $customerName
            . "\n\nChi tiết xe:\n" . implode("\n", $plainRows)
            . "\n\nTạm tính: " . $subtotal
            . "\nƯu đãi: -" . $discount
            . $paymentDetails
            . $financingText
            . "\nTổng giá trị đơn hàng: " . $total
            . "\n\nBản hóa đơn này do website tạo để tham khảo, không thay thế hóa đơn giá trị gia tăng.";

        $mail = $this->createMailer($email, $customerName);
        $senderEmail = trim($this->config['SMTP_USERNAME'] ?? '');
        if (strcasecmp($email, $senderEmail) !== 0) {
            $mail->addBCC($senderEmail);
        }
        $mail->isHTML(true);
        $mail->Subject = 'Tu Tru Auto - Hóa đơn mua xe ' . $invoiceNumber;
        $mail->Body = $html;
        $mail->AltBody = $plainText;
        $mail->send();
    }

    public function sendInventoryStatusUpdate(array $order, string $inventoryStatus): void
    {
        $message = match ($inventoryStatus) {
            'in_stock' => 'Showroom đã xác nhận xe còn hàng tại cửa hàng.',
            'preorder' => 'Showroom đã xác nhận xe cần chờ về; thời gian nhận xe được cập nhật trên đơn hàng.',
            default => 'Showroom đang kiểm tra tồn kho xe và sẽ thông báo kết quả.',
        };
        $this->sendOrderEmail(
            $order,
            'Tu Tru Auto - Xác nhận tồn kho đơn hàng #' . (int) ($order['id'] ?? 0),
            'Cập nhật tình trạng tồn kho.',
            $message
        );
    }

    public function sendTestEmail(string $recipient): void
    {
        $recipient = trim($recipient);
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Địa chỉ email nhận thử không hợp lệ.');
        }

        $mail = $this->createMailer($recipient);
        $mail->Subject = 'Test Email - TuTruAuto';
        $mail->isHTML(false);
        $mail->Body = 'Chức năng gửi email TuTruAuto hoạt động thành công';
        $mail->AltBody = $mail->Body;
        $mail->send();
    }

    private function sendOrderEmail(
        array $order,
        string $subject,
        string $heading,
        string $message,
        ?array $depositReceipt = null
    ): void {
        $email = trim((string) ($order['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Đơn hàng không có email khách hàng hợp lệ.');
        }

        $orderId = (int) ($order['id'] ?? 0);
        $customerName = trim((string) ($order['customer_name'] ?? ''));
        $status = (string) ($order['status'] ?? '');
        $statusLabels = [
            'pending' => 'Chờ xác nhận mua xe',
            'deposit_pending' => 'Chờ xác nhận đặt cọc',
            'deposit_paid' => 'Đã đặt cọc',
            'purchased' => 'Đã mua xe',
            'cancelled' => 'Đã hủy',
        ];
        $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $financing = is_array($paymentInfo['financing_request'] ?? null) ? $paymentInfo['financing_request'] : null;
        if ($financing !== null && !empty($financing['requested'])) {
            $statusLabels['deposit_pending'] = 'Chờ xác nhận khoản trả trước';
            $statusLabels['deposit_paid'] = 'Đã xác nhận khoản trả trước';
        }
        if ($orderId < 1 || $customerName === '' || !isset($statusLabels[$status])) {
            throw new RuntimeException('Thiếu thông tin cần thiết để gửi email đơn hàng.');
        }

        $carNames = [];
        foreach (($order['items'] ?? []) as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name !== '') {
                $carNames[] = $name;
            }
        }
        if ($carNames === []) {
            throw new RuntimeException('Đơn hàng không có thông tin xe để gửi email.');
        }

        $escape = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $escapedCarNames = array_map($escape, $carNames);
        $carList = '<ul><li>' . implode('</li><li>', $escapedCarNames) . '</li></ul>';
        $statusLabel = $statusLabels[$status];
        $receiptHtml = '';
        $receiptText = '';
        if ($depositReceipt !== null) {
            $formatAmount = static fn (mixed $amount): string => number_format((float) $amount, 0, ',', '.') . ' ₫';
            $itemRows = [];
            $itemText = [];
            foreach (($order['items'] ?? []) as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                $quantity = max(0, (int) ($item['quantity'] ?? 0));
                $unitPrice = max(0, (int) ($item['unit_price'] ?? 0));
                if ($name === '' || $quantity < 1) {
                    continue;
                }
                $options = is_array($item['options'] ?? null) ? array_filter($item['options'], 'is_scalar') : [];
                $optionText = implode(' · ', array_map('strval', $options));
                $itemRows[] = '<tr><td style="padding:10px 12px;border-bottom:1px solid #e5ece5">'
                    . '<strong>' . $escape($name) . '</strong>'
                    . ($optionText !== '' ? '<br><small style="color:#718077">' . $escape($optionText) . '</small>' : '')
                    . '</td><td style="padding:10px 12px;text-align:center;border-bottom:1px solid #e5ece5">' . $quantity
                    . '</td><td style="padding:10px 12px;text-align:right;border-bottom:1px solid #e5ece5">'
                    . $escape($formatAmount($unitPrice)) . '</td><td style="padding:10px 12px;text-align:right;border-bottom:1px solid #e5ece5">'
                    . $escape($formatAmount($unitPrice * $quantity)) . '</td></tr>';
                $itemText[] = '- ' . $name . ' × ' . $quantity . ': ' . $formatAmount($unitPrice * $quantity);
            }
            $receiptRows = [
                'Thời gian dự kiến nhận xe' => (string) ($depositReceipt['delivery_date'] ?? ''),
                'Phương thức thanh toán' => (string) ($depositReceipt['payment_method'] ?? ''),
                'Tổng giá trị xe' => $formatAmount($depositReceipt['total'] ?? 0),
                'Tiền cọc đã xác nhận' => $formatAmount($depositReceipt['deposit'] ?? 0),
                'Số tiền còn lại khi nhận xe' => $formatAmount($depositReceipt['remaining_balance'] ?? 0),
            ];
            if (!empty($depositReceipt['payment_reference'])) {
                $receiptRows['Mã tham chiếu giao dịch'] = (string) $depositReceipt['payment_reference'];
            }
            if (!empty($depositReceipt['verified_at'])) {
                $receiptRows['Thời điểm showroom xác nhận'] = date('d/m/Y H:i', strtotime((string) $depositReceipt['verified_at']));
            }
            $summaryRows = '';
            foreach ($receiptRows as $label => $value) {
                $summaryRows .= '<tr><td style="padding:8px 12px;color:#617166;border-bottom:1px solid #e8eee8">'
                    . $escape($label) . '</td><td style="padding:8px 12px;text-align:right;color:#263a2e;font-weight:bold;border-bottom:1px solid #e8eee8">'
                    . $escape($value) . '</td></tr>';
                $receiptText .= "\n" . $label . ': ' . $value;
            }
            $invoiceNumber = $escape((string) ($depositReceipt['invoice_number'] ?? ''));
            $receiptHtml = '<div style="margin-top:26px;padding:20px;border:1px solid #dce8dc;border-radius:8px;background:#fbfdfb">'
                . '<h2 style="margin:0 0 4px;color:#214b3a;font-size:19px">PHIẾU XÁC NHẬN ĐẶT CỌC</h2>'
                . '<p style="margin:0 0 16px;color:#718077;font-size:12px">Mã phiếu: ' . $invoiceNumber . ' · Đơn #' . $orderId . '</p>'
                . '<table style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr style="background:#f1f6f0;text-align:left">'
                . '<th style="padding:10px 12px">Xe</th><th style="padding:10px 12px;text-align:center">SL</th>'
                . '<th style="padding:10px 12px;text-align:right">Đơn giá</th><th style="padding:10px 12px;text-align:right">Thành tiền</th>'
                . '</tr></thead><tbody>' . implode('', $itemRows) . '</tbody></table>'
                . '<table style="width:100%;margin-top:12px;border-collapse:collapse;font-size:12px">' . $summaryRows . '</table>'
                . '<p style="margin:14px 0 0;color:#879188;font-size:10px">Phiếu này xác nhận khoản đặt cọc trên hệ thống, không thay thế hóa đơn điện tử/hóa đơn GTGT.</p></div>';
            $receiptText = "\n\nPHIẾU XÁC NHẬN ĐẶT CỌC " . (string) ($depositReceipt['invoice_number'] ?? '')
                . "\nChi tiết xe:\n" . implode("\n", $itemText) . $receiptText
                . "\nPhiếu này xác nhận khoản đặt cọc, không thay thế hóa đơn điện tử/hóa đơn GTGT.";
        }
        $body = '<!doctype html><html lang="vi"><body style="font-family:Arial,sans-serif;color:#222">'
            . '<h1>' . $escape($heading) . '</h1>'
            . '<p>' . $escape($message) . '</p>'
            . '<p><strong>Mã đơn hàng:</strong> #' . $orderId . '</p>'
            . '<p><strong>Tên khách hàng:</strong> ' . $escape($customerName) . '</p>'
            . '<p><strong>Tên xe:</strong></p>' . $carList
            . '<p><strong>Trạng thái đơn hàng:</strong> ' . $escape($statusLabel) . '</p>'
            . $receiptHtml
            . '<p>Trân trọng,<br>Tu Tru Auto</p></body></html>';
        $plainText = $heading . "\n" . $message
            . "\nMã đơn hàng: #" . $orderId
            . "\nTên khách hàng: " . $customerName
            . "\nTên xe: " . implode(', ', $carNames)
            . "\nTrạng thái đơn hàng: " . $statusLabel
            . $receiptText
            . "\nTu Tru Auto";

        $mail = $this->createMailer($email, $customerName);
        $senderEmail = trim($this->config['SMTP_USERNAME'] ?? '');
        if (strcasecmp($email, $senderEmail) !== 0) {
            $mail->addBCC($senderEmail);
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = $plainText;
        $mail->send();
    }

    private function createMailer(string $recipient, string $recipientName = ''): PHPMailer
    {
        $username = trim($this->config['SMTP_USERNAME'] ?? '');
        $password = trim($this->config['SMTP_PASSWORD'] ?? '');
        $fromEmail = trim($this->config['MAIL_FROM_EMAIL'] ?? '') ?: $username;
        if ($username === '' || $password === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Thiếu cấu hình Gmail SMTP hoặc địa chỉ người gửi không hợp lệ.');
        }

        $host = trim($this->config['SMTP_HOST'] ?? 'smtp.gmail.com');
        $port = filter_var($this->config['SMTP_PORT'] ?? '587', FILTER_VALIDATE_INT);
        $encryption = strtolower(trim($this->config['SMTP_ENCRYPTION'] ?? 'tls'));
        if ($host === '' || $port === false || $port < 1 || $encryption !== 'tls') {
            throw new RuntimeException('Cấu hình SMTP không hợp lệ; Gmail SMTP cần mã hóa TLS.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = 'base64';
        $mail->setFrom($fromEmail, $this->config['MAIL_FROM_NAME'] ?? 'Tu Tru Auto');
        $mail->addAddress($recipient, $recipientName);

        return $mail;
    }

    private function loadConfig(): array
    {
        $config = [];
        foreach ([
            'SMTP_HOST',
            'SMTP_PORT',
            'SMTP_USERNAME',
            'SMTP_PASSWORD',
            'SMTP_ENCRYPTION',
            'MAIL_FROM_EMAIL',
            'MAIL_FROM_NAME',
        ] as $key) {
            $config[$key] = Environment::get($key);
        }

        return $config;
    }
}
