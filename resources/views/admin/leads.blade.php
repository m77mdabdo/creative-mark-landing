@extends('admin.layout')
@section('title', 'الطلبات')
@php($O = \App\Support\LeadOptions::class)
@section('content')
<main>
  @if(session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="errors" role="alert">{{ $errors->first() }}</div>@endif

  <div class="stats">
    <div class="stat"><b>{{ number_format($stats['total']) }}</b><span>كل الطلبات</span></div>
    <div class="stat"><b>{{ number_format($stats['today']) }}</b><span>طلبات النهارده</span></div>
    <div class="stat"><b>{{ number_format($stats['new']) }}</b><span>لسه «جديد»</span></div>
    <div class="stat"><b>{{ number_format($stats['unsynced']) }}</b><span>مستنية الشيت</span></div>
  </div>

  <form class="filters" method="get" action="{{ route('admin.leads.index') }}">
    <label>بحث (اسم / جوال / رقم طلب)<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80"></label>
    <label>الحالة<select name="status"><option value="">الكل</option>@foreach($O::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label>المصدر<select name="source"><option value="">الكل</option>@foreach($O::SOURCES as $s)<option value="{{ $s }}" @selected(($filters['source'] ?? '') === $s)>{{ $s }}</option>@endforeach</select></label>
    <label>ناوي يبدأ<select name="start"><option value="">الكل</option>@foreach($O::STARTS as $k => $v)<option value="{{ $k }}" @selected(($filters['start'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label>المدينة (الفورم القديم)<select name="city"><option value="">الكل</option>@foreach($O::CITIES as $k => $v)<option value="{{ $k }}" @selected(($filters['city'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label>المندوب<select name="rep"><option value="">الكل</option>@foreach($reps as $r)<option value="{{ $r->id }}" @selected((string) ($filters['rep'] ?? '') === (string) $r->id)>{{ $r->name }}</option>@endforeach</select></label>
    <label>من<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
    <label>إلى<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
    <label>مكرر<select name="dup"><option value="">الكل</option><option value="1" @selected(($filters['dup'] ?? '') === '1')>المكرر بس</option></select></label>
    <button class="btn" type="submit">فلترة</button>
    <a class="btn solid" href="{{ route('admin.leads.export', $filters) }}">تنزيل Excel</a>
  </form>

  <div class="tw">
    <table>
      <thead><tr><th>التاريخ</th><th>رقم الطلب</th><th>الاسم</th><th>الشركة</th><th>الجوال</th><th>البريد</th><th>المدينة / البدء</th><th>النشاط</th><th>شركة؟ / تابعة؟</th><th>المصدر</th><th>الحالة / المندوب / ملاحظات</th></tr></thead>
      <tbody>
      @forelse($leads as $l)
        <tr>
          <td class="n">{{ $l->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</td>
          <td class="n">{{ $l->code }} @if($l->is_duplicate)<span class="tag dup">مكرر</span>@endif</td>
          <td>{{ $l->name }} <span class="tag">{{ $l->lang }}</span></td>
          <td>{{ $l->company }}</td>
          <td class="n"><a href="https://wa.me/{{ ltrim($l->phone, '+') }}" target="_blank" rel="noopener">{{ $l->phone }}</a></td>
          <td class="n">{{ $l->email }}</td>
          <td>{{ $l->city ? $O::label($O::CITIES, $l->city) : '' }}@if($l->start_when){{ $l->city ? ' · ' : '' }}{{ $O::label($O::STARTS, $l->start_when) }}@endif</td>
          <td>{{ $O::label($O::ACTIVITIES, $l->activity) }}</td>
          <td>{{ $O::label($O::YES_NO, $l->has_company) }} / {{ $O::label($O::YES_NO, $l->has_subsidiary) }}</td>
          <td>{{ $l->source }}@if($l->utm_campaign)<br><span class="muted">{{ \Illuminate\Support\Str::limit($l->utm_campaign, 30) }}</span>@endif</td>
          <td>
            <form class="row-form" method="post" action="{{ route('admin.leads.update', $l) }}">
              @csrf @method('patch')
              <select name="status" aria-label="الحالة">@foreach($O::STATUSES as $k => $v)<option value="{{ $k }}" @selected($l->status === $k)>{{ $v }}</option>@endforeach</select>
              <select name="rep_id" aria-label="المندوب"><option value="">—</option>@foreach($reps as $r)<option value="{{ $r->id }}" @selected($l->rep_id === $r->id)>{{ $r->name }}</option>@endforeach</select>
              <input name="notes" value="{{ $l->notes }}" maxlength="2000" placeholder="ملاحظات" aria-label="ملاحظات">
              <button class="btn sm" type="submit">حفظ</button>
            </form>
            <form class="feed-form" method="post" action="{{ route('admin.leads.update', $l) }}">
              @csrf @method('patch')
              <input type="hidden" name="show_in_feed" value="{{ $l->show_in_feed ? 0 : 1 }}">
              <span class="tag {{ $l->show_in_feed ? 'on' : '' }}">{{ $l->show_in_feed ? 'ظاهر في الإشعارات' : 'مش ظاهر في الإشعارات' }}</span>
              <button class="btn sm" type="submit">{{ $l->show_in_feed ? 'إخفاء' : 'إظهار' }}</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="11" class="empty">مفيش طلبات بالفلتر ده.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="pager">
    @if($leads->previousPageUrl())<a class="btn" href="{{ $leads->previousPageUrl() }}">السابق</a>@endif
    @if($leads->nextPageUrl())<a class="btn" href="{{ $leads->nextPageUrl() }}">التالي</a>@endif
  </div>
  <p class="muted">ملف Excel بياخد كل الطلبات اللي في الفلتر (حد Excel مليون و48 ألف صف — لو أكتر اختار فترة أقصر).</p>
</main>
@endsection
