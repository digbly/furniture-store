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
        'hero_title' => 'text',
        'hero_subtitle' => 'textarea',
        'hero_title_2' => 'text',
        'hero_subtitle_2' => 'textarea',
        'hero_title_3' => 'text',
        'hero_subtitle_3' => 'textarea',
        'reason_1_title' => 'text',
        'reason_1_text' => 'textarea',
        'reason_2_title' => 'text',
        'reason_2_text' => 'textarea',
        'reason_3_title' => 'text',
        'reason_3_text' => 'textarea',
        'reason_4_title' => 'text',
        'reason_4_text' => 'textarea',
        'reason_5_title' => 'text',
        'reason_5_text' => 'textarea',
        'reason_6_title' => 'text',
        'reason_6_text' => 'textarea',
        'collection_title_1' => 'text',
        'collection_text_1' => 'textarea',
        'collection_title_2' => 'text',
        'collection_text_2' => 'textarea',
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
