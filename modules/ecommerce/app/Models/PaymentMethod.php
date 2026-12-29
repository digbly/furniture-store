<?php

namespace Modules\Ecommerce\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    protected $table = 'ecommerce_payment_methods';

    protected $translationForeignKey = 'payment_method_id';

    protected $fillable = ['driver', 'config', 'is_active', 'position'];

    public array $translatedAttributes = ['name', 'instructions'];

    protected $casts = [
        'config' => 'encrypted:array',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    protected $hidden = ['config'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'payment_method_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function setting(string $key): ?string
    {
        return $this->config[$key] ?? null;
    }

    public function displayName(): string
    {
        return (string) $this->translated('name');
    }

    public function displayInstructions(): ?string
    {
        return $this->translated('instructions');
    }

    /** The current language when it has a value, otherwise any language that does. */
    protected function translated(string $attribute): ?string
    {
        $current = $this->translations->firstWhere('locale', app('translator')->getLocale());

        return $current?->{$attribute}
            ?: $this->translations->first(fn ($translation) => filled($translation->{$attribute}))?->{$attribute};
    }
}
