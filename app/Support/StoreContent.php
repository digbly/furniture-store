<?php

namespace App\Support;

/**
 * Editable storefront copy. A value saved in the customizer wins; otherwise the
 * translated default for the active language is used.
 */
class StoreContent
{
    /**
     * Theme settings holding copy, keyed by name, mapped to their control type.
     */
    public const TEXTS = [
        'announcement' => 'text',
        'hero_eyebrow' => 'text',
        'hero_title' => 'text',
        'hero_subtitle' => 'textarea',
        'hero_cta_label' => 'text',
        'hero_secondary_label' => 'text',
        'lookbook_title' => 'text',
        'lookbook_text' => 'textarea',
        'craft_title' => 'text',
        'craft_text' => 'textarea',
        'craft_cta_label' => 'text',
        'service_1_title' => 'text',
        'service_1_text' => 'textarea',
        'service_2_title' => 'text',
        'service_2_text' => 'textarea',
        'service_3_title' => 'text',
        'service_3_text' => 'textarea',
        'service_4_title' => 'text',
        'service_4_text' => 'textarea',
        'footer_about' => 'textarea',
        'footer_note' => 'text',
        'visit_title' => 'text',
        'visit_text' => 'textarea',
        'showroom_hours' => 'text',
        'address' => 'text',
    ];

    public static function text(string $key): string
    {
        $value = theme_setting($key);

        return is_string($value) && trim($value) !== ''
            ? $value
            : (string) __('frontend.default_'.$key);
    }

    /**
     * Turn a customizer link (path or absolute URL) into an href.
     */
    public static function link(string $key, string $fallback): string
    {
        $url = (string) (theme_setting($key) ?: $fallback);

        return preg_match('#^(https?:|mailto:|tel:)#i', $url) === 1 ? $url : home_url(ltrim($url, '/'));
    }
}
