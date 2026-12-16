<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DbTransaction;
use App\Exceptions\OrderException;
use App\Models\CustomerOrder;
use App\Models\OrderStatusHistory;

final class OrderManagementService
{
    private const STATUSES = ['pending', 'deposit_pending', 'deposit_paid', 'purchased', 'cancelled', 'refunded'];
    private const TRANSITIONS = [
        'pending' => ['deposit_pending', 'deposit_paid', 'cancelled'],
        'deposit_pending' => ['deposit_paid', 'cancelled'],
        'deposit_paid' => ['deposit_pending', 'purchased', 'cancelled', 'refunded'],
        'purchased' => [],
        'cancelled' => ['refunded'],
        'refunded' => [],
    ];
    private const LABELS = [
        'pending' => 'Chờ xác nhận',
        'deposit_pending' => 'Chờ xác nhận đặt cọc',
        'deposit_paid' => 'Đã đặt cọc',
        'purchased' => 'Đã mua xe',
        'cancelled' => 'Đã hủy',
        'refunded' => 'Đã hoàn cọc',
    ];

    private CustomerOrder $orders;
    private OrderStatusHistory $history;
    private DbTransaction $transaction;

    public function __construct(
        ?CustomerOrder $orders = null,
        ?OrderStatusHistory $history = null,
        ?DbTransaction $transaction = null
    ) {
        $this->orders = $orders ?? new CustomerOrder();
        $this->history = $history ?? new OrderStatusHistory();
        $this->transaction = $transaction ?? new DbTransaction();
    }

    public function updateDetails(
        int $orderId,
        string $status,
        ?string $deliveryAt,
        string $inventoryStatus,
        int $leadTimeDays,
        ?int $actorId,
        ?string $actorName
    ): void {
        $this->transaction->run(function () use ($orderId, $status, $deliveryAt, $inventoryStatus, $leadTimeDays, $actorId, $actorName): void {
            $order = $this->findOrder($orderId);
            $current = (string) $order['status'];
            if (in_array($current, ['cancelled', 'refunded'], true)) {
                throw new OrderException('Đơn đã hủy hoặc hoàn cọc; hãy dùng thao tác hủy/hoàn cọc.');
            }
            if (!in_array($status, self::STATUSES, true)) {
                throw new OrderException('Trạng thái đơn hàng không hợp lệ.');
            }
            if ($current !== $status) {
                $this->assertTransition($current, $status);
            }
            if (!in_array($inventoryStatus, ['unverified', 'in_stock', 'preorder'], true)) {
                throw new OrderException('Trạng thái tồn kho không hợp lệ.');
            }
            $leadTimeDays = max(1, min(365, $leadTimeDays));
            $paymentInfo = [];
            if (is_string($order['payment_info_json'] ?? null) && trim((string) $order['payment_info_json']) !== '') {
                $decoded = json_decode((string) $order['payment_info_json'], true);
                if (is_array($decoded)) {
                    $paymentInfo = $decoded;
                }
            }
            $paymentInfo['inventory_status'] = $inventoryStatus;
            $paymentInfo['lead_time_days'] = $leadTimeDays;
            if (in_array($inventoryStatus, ['in_stock', 'preorder'], true)) {
                $paymentInfo['estimated_delivery_date'] = (new \DateTimeImmutable())
                    ->modify('+' . $leadTimeDays . ' days')
                    ->format('Y-m-d');
            } else {
                unset($paymentInfo['estimated_delivery_date']);
            }

            $this->orders->applyManagementChanges($orderId, [
                'status' => $status,
                'delivery_at' => $deliveryAt,
                'payment_info_json' => json_encode(
                    $paymentInfo,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ),
            ]);
            $note = $deliveryAt !== null
                ? 'Cập nhật lịch nhận xe: ' . $deliveryAt
                : 'Cập nhật thông tin quản lý đơn hàng.';
            $inventoryLabels = [
                'unverified' => 'Chưa xác nhận tồn kho',
                'in_stock' => 'Còn hàng tại showroom',
                'preorder' => 'Đặt cọc chờ xe về',
            ];
            $note .= ' Tồn kho: ' . $inventoryLabels[$inventoryStatus]
                . '. Dự kiến nhận xe sau ' . $leadTimeDays . ' ngày.';
            $this->history->record(
                $orderId,
                $current,
                $status,
                'status_update',
                $note,
                $actorId,
                $actorName,
                ['delivery_at' => $deliveryAt]
            );
        });
    }

    public function verifyPayment(
        int $orderId,
        string $reference,
        string $note,
        bool $verified,
        ?int $actorId,
        ?string $actorName
    ): void {
        $this->transaction->run(function () use ($orderId, $reference, $note, $verified, $actorId, $actorName): void {
            $order = $this->findOrder($orderId);
            $current = (string) $order['status'];
            $paymentInfo = json_decode((string) ($order['payment_info_json'] ?? ''), true);
            $financingRequest = is_array($paymentInfo['financing_request'] ?? null) && !empty($paymentInfo['financing_request']['requested']);
            if (in_array($current, ['purchased', 'refunded'], true)) {
                throw new OrderException('Không thể đổi đối soát thanh toán khi đơn đã hoàn tất hoặc đã hoàn cọc.');
            }
            $target = $verified ? 'deposit_paid' : 'deposit_pending';
            if ($current !== $target) {
                $this->assertTransition($current, $target);
            }

            $reference = trim($reference);
            $note = trim($note);
            $now = date('Y-m-d H:i:s');
            $this->orders->applyManagementChanges($orderId, [
                'status' => $target,
                'payment_reference' => $reference !== '' ? mb_substr($reference, 0, 120) : null,
                'payment_note' => $note !== '' ? mb_substr($note, 0, 500) : null,
                'payment_verified_at' => $verified ? $now : null,
                'payment_verified_by' => $verified ? $actorId : null,
            ]);
            $paymentName = $financingRequest ? 'khoản trả trước' : 'tiền cọc';
            $historyNote = $verified
                ? 'Xác nhận đã nhận ' . $paymentName . ($reference !== '' ? ' · tham chiếu ' . $reference : '') . '.'
                : 'Hủy xác nhận ' . $paymentName . ', chuyển đơn về trạng thái chờ thanh toán.';
            if ($note !== '') {
                $historyNote .= ' Ghi chú: ' . $note;
            }
            $this->history->record(
                $orderId,
                $current,
                $target,
                'payment_verify',
                $historyNote,
                $actorId,
                $actorName,
                ['reference' => $reference !== '' ? $reference : null, 'verified' => $verified]
            );
        });
    }

    public function cancel(
        int $orderId,
        string $reason,
        ?int $actorId,
        ?string $actorName,
        bool $customerInitiated = false
    ): void {
        $reason = trim($reason);
        if ($reason === '') {
            throw new OrderException('Vui lòng nhập lý do hủy đơn.');
        }
        $this->transaction->run(function () use ($orderId, $reason, $actorId, $actorName, $customerInitiated): void {
            $order = $this->findOrder($orderId);
            $current = (string) $order['status'];
            $paymentInfo = json_decode((string) ($order['payment_info_json'] ?? ''), true);
            $financingRequest = is_array($paymentInfo['financing_request'] ?? null) && !empty($paymentInfo['financing_request']['requested']);
            $this->assertTransition($current, 'cancelled');

            $this->orders->applyManagementChanges($orderId, [
                'status' => 'cancelled',
                'cancelled_at' => $order['cancelled_at'] ?? date('Y-m-d H:i:s'),
                'cancel_reason' => mb_substr($reason, 0, 500),
            ]);
            $historyNote = 'Hủy đơn: ' . $reason;
            if ($current === 'deposit_paid') {
                $historyNote .= $financingRequest
                    ? '. Cần đối soát và hoàn khoản trả trước đã nhận cho khách hàng.'
                    : '. Cần hoàn tiền cọc cho khách hàng.';
            }
            $this->history->record(
                $orderId,
                $current,
                'cancelled',
                'cancel',
                $historyNote,
                $actorId,
                $actorName,
                [
                    'refund_required' => $current === 'deposit_paid',
                    'customer_initiated' => $customerInitiated,
                ]
            );
        });
    }

    public function refund(
        int $orderId,
        int $amount,
        string $method,
        string $note,
        ?int $actorId,
        ?string $actorName
    ): void {
        if ($amount <= 0) {
            throw new OrderException('Số tiền hoàn phải lớn hơn 0.');
        }
        if (!in_array($method, ['bank', 'cash'], true)) {
            throw new OrderException('Phương thức hoàn tiền không hợp lệ.');
        }
        $this->transaction->run(function () use ($orderId, $amount, $method, $note, $actorId, $actorName): void {
            $order = $this->findOrder($orderId);
            $current = (string) $order['status'];
            $this->assertTransition($current, 'refunded');
            $depositAmount = (int) ($order['deposit_amount'] ?? 0);
            if ($depositAmount <= 0) {
                $depositAmount = max(1, (int) round((int) $order['total'] * 0.1));
            }
            $alreadyRefunded = (int) ($order['refund_amount'] ?? 0);
            $customerInitiatedCancellation = $current === 'cancelled'
                && ($order['cancel_reason'] ?? '') === 'Khách hàng yêu cầu hủy đơn.';
            if ($current === 'cancelled') {
                foreach ($this->history->forOrder($orderId) as $entry) {
                    if (
                        $entry['action'] === 'cancel'
                        && !empty($entry['details']['customer_initiated'])
                    ) {
                        $customerInitiatedCancellation = true;
                        break;
                    }
                }
            }
            if (
                $customerInitiatedCancellation
                && $amount !== $depositAmount - $alreadyRefunded
            ) {
                throw new OrderException('Đơn khách hàng tự hủy phải được hoàn đủ khoản thanh toán trước còn lại.');
            }
            if ($depositAmount > 0 && $amount > $depositAmount - $alreadyRefunded) {
                throw new OrderException('Số tiền hoàn không được vượt quá khoản thanh toán trước chưa hoàn.');
            }

            $note = trim($note);
            $now = date('Y-m-d H:i:s');
            $this->orders->applyManagementChanges($orderId, [
                'status' => 'refunded',
                'cancelled_at' => $order['cancelled_at'] ?? $now,
                'refund_amount' => $alreadyRefunded + $amount,
                'refund_method' => $method,
                'refund_note' => $note !== '' ? mb_substr($note, 0, 500) : null,
                'refunded_at' => $now,
                'refunded_by' => $actorId,
            ]);
            $historyNote = 'Hoàn khoản thanh toán trước '
                . number_format($amount, 0, ',', '.') . ' ₫ bằng '
                . ($method === 'bank' ? 'chuyển khoản' : 'tiền mặt') . '.';
            if ($note !== '') {
                $historyNote .= ' Ghi chú: ' . $note;
            }
            $this->history->record(
                $orderId,
                $current,
                'refunded',
                'refund',
                $historyNote,
                $actorId,
                $actorName,
                ['amount' => $amount, 'total_refunded' => $alreadyRefunded + $amount, 'method' => $method]
            );
        });
    }

    private function findOrder(int $orderId): array
    {
        $order = $this->orders->findRawById($orderId);
        if (!$order) {
            throw new OrderException('Không tìm thấy đơn hàng.');
        }

        return $order;
    }

    private function assertTransition(string $from, string $to): void
    {
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new OrderException(
                'Không thể chuyển từ "' . self::LABELS[$from] . '" sang "' . self::LABELS[$to] . '".'
            );
        }
    }
}
