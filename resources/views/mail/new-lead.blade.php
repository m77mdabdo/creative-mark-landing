@php($r = $lead->toTrackerRecord())
رقم الطلب: {{ $r['id'] }}
الاسم: {{ $r['name'] }}
الجوال: {{ $r['phone'] }}
@if($r['company'])
الشركة: {{ $r['company'] }}
@endif
@if($r['email'])
البريد: {{ $r['email'] }}
@endif
عنده شركة مسجلة: {{ $r['registered'] }}
شركة تانية / تابعة: {{ $r['subsidiary'] }}
@if($r['start'])
ناوي يبدأ: {{ $r['start'] }}
@endif
@if($r['city'])
المدينة: {{ $r['city'] }}
@endif
النشاط: {{ $r['activity'] }}
التقييم: {{ $r['score'] }} ({{ $r['quality'] }})
المصدر: {{ $r['source'] }}
المسؤول: {{ (string) $lead->rep?->name }}
مكرر: {{ $r['duplicate'] }}
