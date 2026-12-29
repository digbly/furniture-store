<?php

namespace Modules\Ecommerce\Services;

use Modules\Ecommerce\Models\Order;

class OrderExportService
{
    public const COLUMNS = [
        'number',
        'customer_name',
        'customer_email',
        'status',
        'payment_status',
        'payment_method',
        'subtotal',
        'discount',
        'tax_total',
        'shipping_total',
        'total',
        'currency',
        'created_at',
    ];

    /**
     * @param  iterable<Order>  $orders
     */
    public function toCsv(iterable $orders): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, self::COLUMNS);

        foreach ($orders as $order) {
            fputcsv($handle, $this->row($order));
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @return list<mixed>
     */
    public function row(Order $order): array
    {
        return [
            $this->safe($order->number),
            $this->safe($order->customer_name),
            $this->safe($order->customer_email),
            $this->safe($this->enumValue($order->status)),
            $this->safe($this->enumValue($order->payment_status)),
            $this->safe($order->payment_method),
            (int) $order->subtotal,
            (int) ($order->discount ?? 0),
            $order->getAttribute('tax_total') === null ? '' : (int) $order->getAttribute('tax_total'),
            $order->getAttribute('shipping_total') === null ? '' : (int) $order->getAttribute('shipping_total'),
            (int) $order->total,
            $this->safe($order->currency),
            $this->safe(optional($order->created_at)->toDateTimeString()),
        ];
    }

    /**
     * Neutralise spreadsheet formula injection while keeping plain text intact.
     */
    protected function safe(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    protected function enumValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return is_object($value) && property_exists($value, 'value') ? (string) $value->value : (string) $value;
    }
}
