<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Ecommerce\Mail\OrderNotification;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;
use Throwable;

class OrderNotifier
{
    public function orderPlaced(Order $order): void
    {
        $this->send($order, 'Order '.$order->number.' received', 'Thank you for your order '.$order->number.'. We have received it and it is now '.$this->status($order).'.');
    }

    public function orderPaid(Order $order): void
    {
        $this->send($order, 'Payment received for order '.$order->number, 'We have received the payment for order '.$order->number.'.');
    }

    public function orderCancelled(Order $order): void
    {
        $this->send($order, 'Order '.$order->number.' cancelled', 'Your order '.$order->number.' has been cancelled.');
    }

    public function statusChanged(Order $order): void
    {
        $this->send($order, 'Order '.$order->number.' status updated', 'The status of order '.$order->number.' is now '.$this->status($order).'.');
    }

    public function paymentRefunded(Order $order): void
    {
        $this->send($order, 'Refund processed for order '.$order->number, 'The payment for order '.$order->number.' has been marked as refunded.');
    }

    protected function send(Order $order, string $subject, string $intro): void
    {
        $body = implode("\n", [
            $intro,
            '',
            'Order number: '.$order->number,
            'Status: '.$this->status($order),
            'Payment status: '.$this->paymentStatus($order),
            'Total: '.$this->formatTotal($order),
            'Customer: '.$order->customer_name,
        ]);

        $recipients = [];

        if (is_string($order->customer_email) && filter_var($order->customer_email, FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $order->customer_email;
        }

        $adminEmail = config('ecommerce.admin_email');

        if (is_string($adminEmail) && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $adminEmail;
        }

        foreach (array_unique($recipients) as $recipient) {
            try {
                Mail::to($recipient)->send(new OrderNotification($subject, $body));
            } catch (Throwable $e) {
                Log::warning('Order notification could not be sent.', [
                    'order' => $order->number,
                    'recipient' => $recipient,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function status(Order $order): string
    {
        $status = $order->status;

        return is_object($status) && property_exists($status, 'value') ? (string) $status->value : (string) $status;
    }

    protected function paymentStatus(Order $order): string
    {
        $status = $order->payment_status;

        return is_object($status) && property_exists($status, 'value') ? (string) $status->value : (string) $status;
    }

    protected function formatTotal(Order $order): string
    {
        $currency = $order->currency ?: Currency::base();

        return $currency.' '.Money::toDecimal((int) $order->total, $currency);
    }
}
