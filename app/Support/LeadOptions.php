<?php

namespace App\Support;

/**
 * Allowed form values and their Arabic labels (the sheet and the dashboard always show Arabic).
 */
final class LeadOptions
{
    public const YES_NO = ['yes' => 'نعم', 'no' => 'لا'];

    public const CITIES = [
        'riyadh' => 'الرياض',
        'jeddah' => 'جدة',
        'east' => 'الدمام والخبر',
        'other' => 'مدينة أخرى',
        'undecided' => 'لسه مش محدد',
    ];

    public const ACTIVITIES = [
        'services' => 'خدمات واستشارات',
        'tech' => 'تقنية وبرمجة',
        'trade' => 'تجارة',
        'industry' => 'صناعة',
        'food' => 'مطاعم وأغذية',
        'construction' => 'مقاولات وعقارات',
        'edu_health' => 'تعليم وصحة',
        'other' => 'نشاط آخر',
    ];

    /** "ناوي تبدأ إمتى؟" on the redesigned form. */
    public const STARTS = [
        'now' => 'فوراً',
        'month' => 'خلال شهر',
        'quarter' => 'خلال 3 شهور',
        'exploring' => 'لسه بستكشف',
    ];

    public const SOURCES = ['meta', 'snap', 'tiktok', 'google', 'direct', 'other'];

    public const STATUSES = [
        'new' => 'جديد',
        'contacted' => 'تم التواصل',
        'no_answer' => 'لم يرد',
        'interested' => 'مهتم',
        'quoted' => 'عرض سعر',
        'won' => 'تم التعاقد',
        'lost' => 'غير مهتم',
    ];

    public static function label(array $map, ?string $key): string
    {
        return $map[$key] ?? (string) $key;
    }
}
