<?php

namespace App\Models;

use App\Support\LeadOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    use HasFactory;

    /** Only what the dashboard may change. Everything else is set by LeadService. */
    protected $fillable = ['status', 'rep_id', 'notes', 'show_in_feed'];

    protected function casts(): array
    {
        return [
            'is_duplicate' => 'boolean',
            'show_in_feed' => 'boolean',
            'sheet_synced_at' => 'datetime',
        ];
    }

    public function rep(): BelongsTo
    {
        return $this->belongsTo(Rep::class);
    }

    /** A Y-m-d date from a filter, or null when it is missing or not a real date (bad input is ignored, never a 500). */
    private static function day(mixed $v): ?\Carbon\Carbon
    {
        if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        $d = \Carbon\Carbon::createFromFormat('!Y-m-d', $v, 'Asia/Riyadh');

        return $d && $d->format('Y-m-d') === $v ? $d : null;
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        $f = array_map(fn ($v) => is_string($v) ? $v : null, $f); // arrays like status[]=x are dropped
        if (filled($f['q'] ?? null)) {
            $term = trim($f['q']);
            $q->where(function (Builder $w) use ($term) {
                if (str_starts_with(strtoupper($term), 'CM-')) {
                    $w->where('code', strtoupper($term));
                } elseif (preg_match('/^\+?[\d\s\-]{6,}$/', $term)) {
                    $full = \App\Support\PhoneNormalizer::normalize($term);
                    $full ? $w->where('phone', $full) // exact → uses the phone index
                          : $w->where('phone', 'like', '%'.ltrim(preg_replace('/\D/', '', $term), '0').'%');
                } else {
                    $w->where('name', 'like', $term.'%')->orWhere('company', 'like', $term.'%')->orWhere('email', $term);
                }
            });
        }
        foreach (['status', 'source', 'city', 'activity'] as $col) {
            if (filled($f[$col] ?? null)) {
                $q->where($col, $f[$col]);
            }
        }
        if (filled($f['start'] ?? null)) {
            $q->where('start_when', $f['start']);
        }
        if (filled($f['rep'] ?? null)) {
            $q->where('rep_id', (int) $f['rep']);
        }
        if ($from = self::day($f['from'] ?? null)) {
            $q->where('created_at', '>=', $from->startOfDay()->utc());
        }
        if ($to = self::day($f['to'] ?? null)) {
            $q->where('created_at', '<=', $to->endOfDay()->utc());
        }
        if (($f['dup'] ?? '') === '1') {
            $q->where('is_duplicate', true);
        }

        return $q;
    }

    /** Structured record for the Google Sheet "Sales Tracker" (labels in Arabic, quality in English like the sales team uses). */
    public function toTrackerRecord(): array
    {
        $score = \App\Support\LeadScore::score($this);

        return [
            'id' => $this->code,
            'created' => $this->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i:s'),
            'name' => $this->name,
            'phone' => $this->phone,
            'market' => \App\Support\LeadScore::market($this->phone),
            'email' => $this->email,
            'company' => $this->company,
            'registered' => LeadOptions::label(LeadOptions::YES_NO, $this->has_company),
            'subsidiary' => LeadOptions::label(LeadOptions::YES_NO, $this->has_subsidiary),
            'city' => $this->city ? LeadOptions::label(LeadOptions::CITIES, $this->city) : '',
            'activity' => LeadOptions::label(LeadOptions::ACTIVITIES, $this->activity),
            'start' => $this->start_when ? LeadOptions::label(LeadOptions::STARTS, $this->start_when) : '',
            'score' => $score,
            'quality' => \App\Support\LeadScore::tier($score),
            'source' => $this->source,
            'campaign' => (string) $this->utm_campaign,
            'ad' => (string) $this->utm_content,
            'duplicate' => $this->is_duplicate ? 'نعم' : 'لا',
            'lang' => $this->lang,
        ];
    }

    /** One row exactly as it appears in the Google Sheet and the Excel export. */
    public function toSheetRow(): array
    {
        return [
            $this->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i:s'),
            $this->code,
            $this->name,
            (string) $this->company,
            (string) $this->email,
            $this->phone,
            LeadOptions::label(LeadOptions::YES_NO, $this->has_company),
            LeadOptions::label(LeadOptions::YES_NO, $this->has_subsidiary),
            $this->city ? LeadOptions::label(LeadOptions::CITIES, $this->city) : '',
            LeadOptions::label(LeadOptions::ACTIVITIES, $this->activity),
            $this->lang,
            $this->source,
            (string) $this->utm_source,
            (string) $this->utm_medium,
            (string) $this->utm_campaign,
            (string) $this->utm_content,
            (string) $this->utm_term,
            (string) $this->click_id,
            (string) $this->page_url,
            (string) $this->referrer,
            $this->device,
            $this->is_duplicate ? 'نعم' : 'لا',
            (string) $this->rep?->name,
            LeadOptions::label(LeadOptions::STATUSES, $this->status),
            (string) $this->notes,
            (string) $this->user_agent,
            $this->start_when ? LeadOptions::label(LeadOptions::STARTS, $this->start_when) : '',   // new columns go last, so older rows stay aligned
            $this->show_in_feed ? 'نعم' : 'لا',
        ];
    }

    public const SHEET_HEADERS = ['التاريخ', 'رقم الطلب', 'الاسم الكامل', 'اسم شركتك', 'البريد الإلكتروني', 'رقم الجوال (واتساب)',
        'هل لديك شركة مسجلة حالياً؟', 'هل لديك شركة ثانية مستحوذ عليها أو شركة تابعة؟', 'ناوي تبدأ فين؟', 'النشاط',
        'لغة الصفحة', 'المصدر', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'Click ID', 'رابط الصفحة', 'Referrer',
        'الجهاز', 'مكرر؟', 'المسؤول', 'الحالة', 'ملاحظات', 'User agent', 'ناوي تبدأ إمتى؟', 'يظهر اسمه في الإشعارات؟'];
}
