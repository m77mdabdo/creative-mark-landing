<?php

/*
 | Editable page content. Reviews MUST be real, from real clients, with their consent, before ads go live.
 | While 'reviews_are_samples' is true the page says so under the reviews.
 */
return [
    'companies_count' => '+1000', // companies founded since 2018

    'reviews_are_samples' => true,
    // Sample reviews are never shown on the live page. Put real client reviews (with consent) below,
    // set reviews_are_samples to false, and the section appears.
    'show_sample_reviews' => (bool) env('LANDING_SHOW_SAMPLE_REVIEWS', false),
    'reviews' => [
        'ar' => [
            'تجربة ممتازة، دعم مستمر وإجراءات سريعة ومنظمة',
            'وفروا علينا وقت كبير ووضحوا لنا كل الخطوات من البداية للتشغيل',
            'فريق محترف ومتعاون، وساعدونا نبدأ نشاطنا في السعودية بكل سلاسة',
        ],
        'en' => [
            'Excellent experience, continuous support and fast, organised procedures',
            'They saved us a lot of time and explained every step from start to operation',
            'A professional, cooperative team that helped us start in Saudi Arabia smoothly',
        ],
    ],
];
