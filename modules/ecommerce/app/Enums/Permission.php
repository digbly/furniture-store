<?php

namespace Modules\Ecommerce\Enums;

enum Permission: string
{
    case ProductsView = 'ecommerce.products.view';
    case ProductsCreate = 'ecommerce.products.create';
    case ProductsUpdate = 'ecommerce.products.update';
    case ProductsDelete = 'ecommerce.products.delete';

    case CategoriesView = 'ecommerce.categories.view';
    case CategoriesCreate = 'ecommerce.categories.create';
    case CategoriesUpdate = 'ecommerce.categories.update';
    case CategoriesDelete = 'ecommerce.categories.delete';

    case CouponsView = 'ecommerce.coupons.view';
    case CouponsCreate = 'ecommerce.coupons.create';
    case CouponsUpdate = 'ecommerce.coupons.update';
    case CouponsDelete = 'ecommerce.coupons.delete';

    case OrdersView = 'ecommerce.orders.view';
    case OrdersCreate = 'ecommerce.orders.create';
    case OrdersUpdate = 'ecommerce.orders.update';

    case PaymentMethodsView = 'ecommerce.payment-methods.view';
    case PaymentMethodsCreate = 'ecommerce.payment-methods.create';
    case PaymentMethodsUpdate = 'ecommerce.payment-methods.update';
    case PaymentMethodsDelete = 'ecommerce.payment-methods.delete';

    case SettingsUpdate = 'ecommerce.settings.update';

    case ShippingView = 'ecommerce.shipping.view';
    case ShippingCreate = 'ecommerce.shipping.create';
    case ShippingUpdate = 'ecommerce.shipping.update';
    case ShippingDelete = 'ecommerce.shipping.delete';

    case TaxView = 'ecommerce.tax.view';
    case TaxCreate = 'ecommerce.tax.create';
    case TaxUpdate = 'ecommerce.tax.update';
    case TaxDelete = 'ecommerce.tax.delete';

    case ReviewsView = 'ecommerce.reviews.view';
    case ReviewsUpdate = 'ecommerce.reviews.update';

    case ReportsView = 'ecommerce.reports.view';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
