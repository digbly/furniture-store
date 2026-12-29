<?php

namespace Modules\Ecommerce\Services;

use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class OrderInvoiceService
{
    /**
     * @return array<string, mixed>
     */
    public function data(Order $order): array
    {
        $order->loadMissing('items');

        $items = $order->items->map(fn ($item) => [
            'product_name' => (string) $item->product_name,
            'variant_label' => $item->variant_label,
            'sku' => $item->sku,
            'unit_price' => (int) $item->unit_price,
            'quantity' => (int) $item->quantity,
            'total' => (int) $item->total,
        ])->values()->all();

        return [
            'number' => $order->number,
            'issued_at' => optional($order->created_at)->toDateTimeString(),
            'paid_at' => optional($order->paid_at)->toDateTimeString(),
            'cancelled_at' => optional($order->cancelled_at)->toDateTimeString(),
            'customer' => [
                'name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
                'address' => $order->customer_address,
            ],
            'items' => $items,
            'subtotal' => (int) $order->subtotal,
            'discount' => (int) ($order->discount ?? 0),
            'tax_total' => $this->optionalInteger($order, 'tax_total'),
            'shipping_total' => $this->optionalInteger($order, 'shipping_total'),
            'total' => (int) $order->total,
            'currency' => (string) ($order->currency ?: Currency::base()),
            'status' => $this->enumValue($order->status),
            'payment_status' => $this->enumValue($order->payment_status),
            'payment_method' => $order->payment_method,
            'payment_method_name' => $order->payment_method_name,
        ];
    }

    public function renderHtml(Order $order): string
    {
        $data = $this->data($order);
        $e = fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $money = fn (int $cents): string => $e($data['currency'].' '.Money::toDecimal($cents, $data['currency']));

        $rows = '';

        foreach ($data['items'] as $item) {
            $name = $e($item['product_name']);
            if (filled($item['variant_label'])) {
                $name .= ' <small>('.$e($item['variant_label']).')</small>';
            }

            $rows .= '<tr>'
                .'<td>'.$name.'</td>'
                .'<td>'.$e($item['sku'] ?? '').'</td>'
                .'<td class="num">'.$e($item['quantity']).'</td>'
                .'<td class="num">'.$money($item['unit_price']).'</td>'
                .'<td class="num">'.$money($item['total']).'</td>'
                .'</tr>';
        }

        $totals = '<tr><td colspan="4" class="num">Subtotal</td><td class="num">'.$money($data['subtotal']).'</td></tr>';

        if ($data['discount'] !== 0) {
            $totals .= '<tr><td colspan="4" class="num">Discount</td><td class="num">-'.$money($data['discount']).'</td></tr>';
        }

        if ($data['tax_total'] !== null) {
            $totals .= '<tr><td colspan="4" class="num">Tax</td><td class="num">'.$money($data['tax_total']).'</td></tr>';
        }

        if ($data['shipping_total'] !== null) {
            $totals .= '<tr><td colspan="4" class="num">Shipping</td><td class="num">'.$money($data['shipping_total']).'</td></tr>';
        }

        $totals .= '<tr><td colspan="4" class="num"><strong>Total</strong></td><td class="num"><strong>'.$money($data['total']).'</strong></td></tr>';

        $customer = $data['customer'];

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Invoice '.$e($data['number']).'</title>'
            .'<style>body{font-family:sans-serif;font-size:14px;color:#111}table{width:100%;border-collapse:collapse;margin-top:16px}'
            .'th,td{border-bottom:1px solid #ddd;padding:6px;text-align:left}.num{text-align:right}</style></head><body>'
            .'<h1>Invoice '.$e($data['number']).'</h1>'
            .'<p>Date: '.$e($data['issued_at'] ?? '').'<br>Status: '.$e($data['status']).' / '.$e($data['payment_status']).'</p>'
            .'<p>Bill to:<br>'.$e($customer['name']).'<br>'.$e($customer['email'] ?? '')
            .($customer['phone'] ? '<br>'.$e($customer['phone']) : '')
            .($customer['address'] ? '<br>'.$e($customer['address']) : '').'</p>'
            .'<table><thead><tr><th>Product</th><th>SKU</th><th class="num">Qty</th><th class="num">Unit</th><th class="num">Total</th></tr></thead>'
            .'<tbody>'.$rows.'</tbody><tfoot>'.$totals.'</tfoot></table>'
            .'</body></html>';
    }

    public function toCsv(Order $order): string
    {
        $data = $this->data($order);

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['number', 'customer_name', 'customer_email', 'status', 'payment_status', 'subtotal', 'discount', 'tax_total', 'shipping_total', 'total', 'currency', 'created_at']);
        fputcsv($handle, [
            $data['number'],
            $data['customer']['name'],
            $data['customer']['email'],
            $data['status'],
            $data['payment_status'],
            Money::toDecimal($data['subtotal'], $data['currency']),
            Money::toDecimal($data['discount'], $data['currency']),
            $data['tax_total'] === null ? '' : Money::toDecimal($data['tax_total'], $data['currency']),
            $data['shipping_total'] === null ? '' : Money::toDecimal($data['shipping_total'], $data['currency']),
            Money::toDecimal($data['total'], $data['currency']),
            $data['currency'],
            $data['issued_at'],
        ]);
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    protected function optionalInteger(Order $order, string $column): ?int
    {
        $value = $order->getAttribute($column);

        return $value === null ? null : (int) $value;
    }

    protected function enumValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return is_object($value) && property_exists($value, 'value') ? (string) $value->value : (string) $value;
    }
}
