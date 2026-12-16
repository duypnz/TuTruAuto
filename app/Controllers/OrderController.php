<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Exceptions\OrderException;
use App\Models\CustomerOrder;
use App\Models\OrderStatusHistory;
use App\Models\SiteSetting;
use App\Services\OrderManagementService;
use DateTimeImmutable;

final class OrderController extends Controller
{
    public function customerOrders(): void
    {
        if (!$this->requireCustomer()) {
            return;
        }
        $this->render('account/orders', [
            'title' => 'Đơn hàng của tôi',
            'orders' => (new CustomerOrder())->findForCustomer((int) $_SESSION['user']['id']),
            'success' => $this->takeFlash('_success'),
            'error' => $this->takeFlash(),
        ]);
    }

    public function customerOrderDetail(array $params): void
    {
        if (!$this->requireCustomer()) {
            return;
        }
        $order = (new CustomerOrder())->findForCustomerById(
            (int) $_SESSION['user']['id'],
            (int) ($params['id'] ?? 0)
        );
        if (!$order) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $bankFields = ['bank_name', 'bank_code', 'bank_account', 'bank_holder', 'bank_branch'];
        $currentBank = (new SiteSetting())->paymentDetails();
        foreach ($bankFields as $field) {
            if (trim((string) ($payment[$field] ?? '')) === '') {
                $payment[$field] = $currentBank[$field] ?? '';
            }
        }
        $order['payment_info'] = $payment;
        $this->render('account/order-show', [
            'title' => 'Chi tiết đơn hàng #' . $order['id'],
            'order' => $order,
            'history' => (new OrderStatusHistory())->forOrder((int) $order['id']),
            'success' => $this->takeFlash('_success'),
        ]);
    }

    public function customerPayment(array $params): void
    {
        if (!$this->requireCustomer()) {
            return;
        }

        $order = (new CustomerOrder())->findForCustomerById(
            (int) $_SESSION['user']['id'],
            (int) ($params['id'] ?? 0)
        );
        if (!$order) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }

        $payment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $bankFields = ['bank_name', 'bank_code', 'bank_account', 'bank_holder', 'bank_branch'];
        $currentBank = (new SiteSetting())->paymentDetails();
        foreach ($bankFields as $field) {
            if (trim((string) ($payment[$field] ?? '')) === '') {
                $payment[$field] = $currentBank[$field] ?? '';
            }
        }
        $order['payment_info'] = $payment;
        $this->render('account/payment', [
            'title' => 'Thanh toán đơn #' . $order['id'],
            'order' => $order,
            'success' => $this->takeFlash('_success'),
        ]);
    }

    public function reportCustomerPayment(array $params): void
    {
        if (!$this->requireCustomer()) {
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        $result = (new CustomerOrder())->reportPaymentByCustomer(
            (int) $_SESSION['user']['id'],
            (int) ($params['id'] ?? 0)
        );
        if ($result === 'reported') {
            $_SESSION['_success'] = 'Đã ghi nhận thông báo thanh toán. Showroom sẽ đối soát và xác nhận đơn hàng.';
        } elseif ($result === 'verified') {
            $_SESSION['_success'] = 'Khoản thanh toán của đơn hàng này đã được showroom xác nhận.';
        } else {
            $_SESSION['_flash'] = 'Đơn hàng không ở trạng thái có thể thanh toán.';
        }
        $this->redirect('/tai-khoan/don-hang');
    }

    public function customerInvoice(array $params): void
    {
        if (!$this->requireCustomer()) {
            return;
        }

        $order = (new CustomerOrder())->findForCustomerById(
            (int) $_SESSION['user']['id'],
            (int) ($params['id'] ?? 0)
        );
        if (!$order) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
        $hasFinancingRequest = is_array($paymentInfo['financing_request'] ?? null)
            && !empty($paymentInfo['financing_request']['requested']);
        $isConfirmedDeposit = $order['status'] === 'deposit_paid' && !$hasFinancingRequest;
        if ($order['status'] !== 'purchased' && !$hasFinancingRequest && !$isConfirmedDeposit) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }

        $issuedAt = $order['status'] === 'purchased'
            ? ($order['updated_at'] ?? $order['created_at'])
            : $order['created_at'];
        foreach ((new OrderStatusHistory())->forOrder((int) $order['id']) as $entry) {
            if ($entry['to_status'] === 'purchased') {
                $issuedAt = $entry['created_at'];
                break;
            }
        }

        $this->render('account/invoice', [
            'title' => 'Hóa đơn đơn hàng #' . $order['id'],
            'order' => $order,
            'issuedAt' => $issuedAt,
        ]);
    }

    public function cancelCustomerOrder(array $params): void
    {
        if (!$this->requireCustomer()) {
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        $customerId = (int) $_SESSION['user']['id'];
        $orderId = (int) ($params['id'] ?? 0);
        $order = (new CustomerOrder())->findForCustomerById($customerId, $orderId);
        if (!$order) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }

        try {
            (new OrderManagementService())->cancel(
                $orderId,
                'Khách hàng yêu cầu hủy đơn.',
                $customerId,
                $this->actorName(),
                true
            );
            $orderPayment = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
            $isFinancingOrder = is_array($orderPayment['financing_request'] ?? null)
                && !empty($orderPayment['financing_request']['requested']);
            $_SESSION['_success'] = $order['status'] === 'deposit_paid'
                ? 'Đã hủy đơn. Showroom sẽ liên hệ về việc hoàn ' . ($isFinancingOrder ? 'khoản trả trước' : 'tiền cọc') . '.'
                : 'Đã hủy đơn.';
        } catch (OrderException $error) {
            $_SESSION['_flash'] = $error->getMessage();
        }
        $this->redirect('/tai-khoan/don-hang');
    }

    public function adminOrders(): void
    {
        $this->requireAdmin();
        $filters = [
            'keyword' => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
            'from' => trim((string) ($_GET['from'] ?? '')),
            'to' => trim((string) ($_GET['to'] ?? '')),
        ];
        $error = null;
        foreach (['from', 'to'] as $dateField) {
            if ($filters[$dateField] !== '' && !$this->validDate($filters[$dateField])) {
                $filters[$dateField] = '';
                $error = 'Ngày lọc không hợp lệ. Vui lòng nhập lại ngày theo lịch.';
            }
        }
        if (
            $filters['from'] !== '' && $filters['to'] !== ''
            && $filters['from'] > $filters['to']
        ) {
            $filters['to'] = '';
            $error = 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.';
        }

        $orders = (new CustomerOrder())->searchForAdmin($filters);
        $this->render('admin/orders/index', [
            'title' => 'Quản lý đơn xe',
            'orders' => $orders,
            'histories' => (new OrderStatusHistory())->forOrders(array_column($orders, 'id')),
            'filters' => $filters,
            'flash' => $this->takeFlash(),
            'error' => $error,
        ]);
    }

    public function adminOrderDetail(array $params): void
    {
        $this->requireAdmin();
        $orderId = (int) ($params['id'] ?? 0);
        $order = $orderId > 0 ? (new CustomerOrder())->findById($orderId) : null;
        if ($order === null) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }

        $this->render('admin/orders/show', [
            'title' => 'Chi tiết đơn #' . $orderId,
            'order' => $order,
            'history' => (new OrderStatusHistory())->forOrder($orderId),
        ]);
    }

    public function updateOrder(array $params): void
    {
        $this->requireAdmin();
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        $deliveryAt = $this->parseDeliveryAt((string) ($_POST['delivery_at'] ?? ''));
        if ($deliveryAt === false) {
            $_SESSION['_flash'] = 'Ngày và giờ nhận xe không hợp lệ.';
            $this->redirect('/admin/don-hang');
        }

        try {
            $orderId = (int) ($params['id'] ?? 0);
            $previousOrder = (new CustomerOrder())->findRawById($orderId);
            $sendInvoice = $previousOrder !== null
                && ($previousOrder['status'] ?? '') !== 'purchased'
                && trim((string) ($_POST['status'] ?? '')) === 'purchased';
            $inventoryStatus = (string) ($_POST['inventory_status'] ?? 'unverified');
            (new OrderManagementService())->updateDetails(
                $orderId,
                (string) ($_POST['status'] ?? ''),
                $deliveryAt,
                $inventoryStatus,
                filter_var($_POST['lead_time_days'] ?? 21, FILTER_VALIDATE_INT) ?: 21,
                $this->actorId(),
                $this->actorName()
            );
            $_SESSION['_flash'] = match ($inventoryStatus) {
                'in_stock' => 'Đã xác nhận: xe còn hàng tại showroom.',
                'preorder' => 'Đã xác nhận: xe đang chờ về showroom.',
                default => 'Đã lưu trạng thái chưa xác nhận tồn kho.',
            };
            $updatedOrder = (new CustomerOrder())->findById($orderId);
            if ($updatedOrder !== null) {
                if ($updatedOrder['order_type'] === 'deposit') {
                    try {
                        (new \App\Services\EmailService())->sendInventoryStatusUpdate($updatedOrder, $inventoryStatus);
                    } catch (\Throwable $error) {
                        error_log(sprintf(
                            'Inventory status email failed for order #%d: %s',
                            $orderId,
                            $error->getMessage()
                        ));
                    }
                }

                if ($sendInvoice) {
                    try {
                        (new \App\Services\EmailService())->sendPurchaseInvoice($updatedOrder);
                        $_SESSION['_flash'] = 'Đã cập nhật đơn hàng và gửi hóa đơn tới ' . $updatedOrder['email'] . '.';
                    } catch (\Throwable $error) {
                        error_log(sprintf(
                            'Purchase invoice email failed for order #%d: %s',
                            $orderId,
                            $error->getMessage()
                        ));
                        $_SESSION['_flash'] = 'Đã cập nhật trạng thái đơn hàng. Gửi hóa đơn thất bại: '
                            . $error->getMessage()
                            . ' Hãy sửa cấu hình SMTP rồi chọn gửi lại hóa đơn.';
                    }
                }
            }
        } catch (OrderException $error) {
            $_SESSION['_flash'] = $error->getMessage();
        }
        $this->redirect('/admin/don-hang');
    }

    public function resendPurchaseInvoice(array $params): void
    {
        $this->requireAdmin();
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        $orderId = (int) ($params['id'] ?? 0);
        $order = (new CustomerOrder())->findById($orderId);
        if ($order === null || $order['status'] !== 'purchased') {
            $_SESSION['_flash'] = 'Chỉ có thể gửi hóa đơn cho đơn hàng đã mua xe.';
            $this->redirect('/admin/don-hang');
            return;
        }

        try {
            (new \App\Services\EmailService())->sendPurchaseInvoice($order);
            $_SESSION['_flash'] = 'Đã gửi lại hóa đơn tới ' . $order['email'] . '.';
        } catch (\Throwable $error) {
            error_log(sprintf(
                'Purchase invoice resend failed for order #%d: %s',
                $orderId,
                $error->getMessage()
            ));
            $_SESSION['_flash'] = 'Gửi hóa đơn thất bại: '
                . $error->getMessage()
                . ' Hãy sửa cấu hình SMTP rồi chọn gửi lại hóa đơn.';
        }
        $this->redirect('/admin/don-hang');
    }

    public function verifyPayment(array $params): void
    {
        $this->requireAdmin();
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        try {
            $order = (new CustomerOrder())->findById((int) ($params['id'] ?? 0));
            $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
            $isFinancingOrder = is_array($paymentInfo['financing_request'] ?? null)
                && !empty($paymentInfo['financing_request']['requested']);
            $shouldNotifyDepositCustomer = isset($_POST['verified'])
                && !$isFinancingOrder
                && ($order['status'] ?? '') !== 'deposit_paid'
                && empty($order['payment_verified_at']);
            (new OrderManagementService())->verifyPayment(
                (int) ($params['id'] ?? 0),
                (string) ($_POST['payment_reference'] ?? ''),
                (string) ($_POST['payment_note'] ?? ''),
                isset($_POST['verified']),
                $this->actorId(),
                $this->actorName()
            );
            if ($shouldNotifyDepositCustomer) {
                $confirmedOrder = (new CustomerOrder())->findById((int) ($params['id'] ?? 0));
                if ($confirmedOrder !== null) {
                    $confirmedPayment = is_array($confirmedOrder['payment_info'] ?? null)
                        ? $confirmedOrder['payment_info']
                        : [];
                    $estimatedDate = trim((string) ($confirmedPayment['estimated_delivery_date'] ?? ''));
                    if ($estimatedDate === '') {
                        $leadTimeDays = max(1, (int) ($confirmedPayment['lead_time_days'] ?? 21));
                        $estimatedDate = (new DateTimeImmutable((string) $confirmedOrder['created_at']))
                            ->modify('+' . $leadTimeDays . ' days')
                            ->format('Y-m-d');
                    }
                    $deliveryDate = !empty($confirmedOrder['delivery_at'])
                        ? date('d/m/Y H:i', strtotime((string) $confirmedOrder['delivery_at']))
                        : date('d/m/Y', strtotime($estimatedDate));
                    $remainingBalance = max(
                        0,
                        (int) $confirmedOrder['total'] - (int) ($confirmedOrder['deposit_amount'] ?? 0)
                    );
                    try {
                        (new \App\Services\EmailService())->sendDepositConfirmation(
                            $confirmedOrder,
                            $deliveryDate,
                            $remainingBalance
                        );
                    } catch (\Throwable $error) {
                        error_log(sprintf(
                            'Deposit confirmation email failed for order #%d: %s',
                            (int) $confirmedOrder['id'],
                            $error->getMessage()
                        ));
                    }
                }
            }
            $_SESSION['_flash'] = isset($_POST['verified'])
                ? 'Đã xác nhận ' . ($isFinancingOrder ? 'khoản trả trước' : 'tiền cọc') . ' và ghi nhận thông tin đối soát.'
                : 'Đã hủy xác nhận ' . ($isFinancingOrder ? 'khoản trả trước.' : 'tiền cọc.');
        } catch (OrderException $error) {
            $_SESSION['_flash'] = $error->getMessage();
        }
        $this->redirect('/admin/don-hang');
    }

    public function cancelOrder(array $params): void
    {
        $this->requireAdmin();
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        try {
            (new OrderManagementService())->cancel(
                (int) ($params['id'] ?? 0),
                (string) ($_POST['cancel_reason'] ?? ''),
                $this->actorId(),
                $this->actorName()
            );
            $_SESSION['_flash'] = 'Đã hủy đơn. Nếu đã nhận cọc, hãy thực hiện hoàn cọc.';
        } catch (OrderException $error) {
            $_SESSION['_flash'] = $error->getMessage();
        }
        $this->redirect('/admin/don-hang');
    }

    public function refundDeposit(array $params): void
    {
        $this->requireAdmin();
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
            return;
        }

        $amount = filter_var($_POST['refund_amount'] ?? null, FILTER_VALIDATE_INT);
        try {
            (new OrderManagementService())->refund(
                (int) ($params['id'] ?? 0),
                $amount === false ? 0 : $amount,
                (string) ($_POST['refund_method'] ?? ''),
                (string) ($_POST['refund_note'] ?? ''),
                $this->actorId(),
                $this->actorName()
            );
            $_SESSION['_flash'] = 'Đã ghi nhận hoàn cọc.';
        } catch (OrderException $error) {
            $_SESSION['_flash'] = $error->getMessage();
        }
        $this->redirect('/admin/don-hang');
    }

    private function parseDeliveryAt(string $input): string|false|null
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            !$date
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $input
        ) {
            return false;
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function actorId(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    private function actorName(): ?string
    {
        return isset($_SESSION['user']['name']) ? (string) $_SESSION['user']['name'] : null;
    }

    private function validDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function requireCustomer(): bool
    {
        if (!isset($_SESSION['user'])) {
            $this->redirect('/dang-nhap');
            return false;
        }
        if (($_SESSION['user']['role'] ?? '') !== 'customer' || !isset($_SESSION['user']['id'])) {
            http_response_code(403);
            $this->render('errors/403');
            return false;
        }

        return true;
    }

    private function takeFlash(string $key = '_flash'): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }
}
