<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DbTransaction;
use App\Models\CustomerOrder;

final class CheckoutService
{
    private VoucherService $vouchers;
    private CustomerOrder $orders;
    private DbTransaction $transaction;

    public function __construct(
        ?VoucherService $vouchers = null,
        ?CustomerOrder $orders = null,
        ?DbTransaction $transaction = null
    ) {
        $this->vouchers = $vouchers ?? new VoucherService();
        $this->orders = $orders ?? new CustomerOrder();
        $this->transaction = $transaction ?? new DbTransaction();
    }

    public function createDeposit(
        array $order,
        array $items,
        string $voucherCode,
        ?int $userId,
        ?string $brand,
        ?string $carSlug
    ): int {
        return $this->transaction->run(function () use ($order, $items, $voucherCode, $userId, $brand, $carSlug): int {
            $discount = 0;
            $voucher = null;

            if (trim($voucherCode) !== '') {
                $applied = $this->vouchers->apply($voucherCode, (int) $order['subtotal'], $userId, $brand, $carSlug);
                $voucher = $applied['voucher'];
                $discount = $applied['discount'];
                $order['voucher_code'] = (string) $voucher['code'];
            }

            $order['discount_total'] = $discount;
            $order['total'] = (int) $order['subtotal'] - $discount;
            $paymentInfo = is_array($order['payment_info'] ?? null) ? $order['payment_info'] : [];
            $financing = is_array($paymentInfo['financing_request'] ?? null) ? $paymentInfo['financing_request'] : null;
            if ($financing !== null && !empty($financing['requested'])) {
                $downPayment = (int) ($financing['down_payment'] ?? 0);
                $depositPart = max(1, (int) round($order['total'] * 0.1));
                $termMonths = (int) ($financing['term_months'] ?? 0);
                $rateRanges = [12 => [6, 8], 24 => [6, 9], 36 => [7, 10], 48 => [7, 10], 60 => [8, 11], 72 => [8, 11], 84 => [8, 12]];
                if ($downPayment <= $depositPart || $downPayment >= (int) $order['total'] || !isset($rateRanges[$termMonths])) {
                    throw new \DomainException('Thông tin trả góp không còn khớp với tổng giá trị đơn hàng.');
                }
                [$rateMin, $rateMax] = $rateRanges[$termMonths];
                $principal = (int) $order['total'] - $downPayment;
                $monthlyPayment = static function (int $amount, int $months, int $annualRate): int {
                    $monthlyRate = $annualRate / 1200;
                    $payment = $monthlyRate === 0.0
                        ? $amount / $months
                        : $amount * $monthlyRate / (1 - (1 + $monthlyRate) ** (-$months));
                    return (int) round($payment);
                };
                $financing['deposit_amount'] = $depositPart;
                $financing['down_payment_after_deposit'] = $downPayment - $depositPart;
                $financing['loan_principal'] = $principal;
                $financing['annual_rate_min'] = $rateMin;
                $financing['annual_rate_max'] = $rateMax;
                $financing['monthly_payment_min'] = $monthlyPayment($principal, $termMonths, $rateMin);
                $financing['monthly_payment_max'] = $monthlyPayment($principal, $termMonths, $rateMax);
                $paymentInfo['financing_request'] = $financing;
                $order['payment_info'] = $paymentInfo;
                // In financing orders this field is the full amount due immediately and is also
                // the refundable amount recorded by the existing order workflow.
                $order['deposit_amount'] = $downPayment;
            } else {
                $order['deposit_amount'] = max(1, (int) round($order['total'] * 0.1));
            }

            $orderId = $this->orders->create($order, $items, false);

            if ($voucher !== null) {
                $this->vouchers->recordUsage(
                    (int) $voucher['id'],
                    (string) $voucher['code'],
                    $userId,
                    $orderId,
                    (int) $order['subtotal'],
                    $discount
                );
            }

            return $orderId;
        });
    }
}
