@extends('admin.layout')
@section('title', 'الأرقام')
@php($names = ['meta' => 'Meta (فيسبوك / إنستجرام)', 'tiktok' => 'TikTok', 'snap' => 'Snapchat', 'google' => 'Google', 'direct' => 'مباشر', 'other' => 'مصادر تانية'])
@php($pct = fn ($a, $b) => $b ? round($a * 100 / $b).'%' : '—')
@section('content')
<main>
  <div class="stats">
    <div class="stat"><b>{{ number_format($total['today']) }}</b><span>حجوزات النهارده</span></div>
    <div class="stat"><b>{{ number_format($total['week']) }}</b><span>آخر 7 أيام</span></div>
    <div class="stat"><b>{{ number_format($total['month']) }}</b><span>آخر 30 يوم</span></div>
    <div class="stat"><b>{{ number_format($total['won']) }}</b><span>اتعاقدوا (آخر 30 يوم)</span></div>
  </div>

  <h2 class="sec">الحجوزات جاية منين</h2>
  <div class="tw">
    <table class="num-table">
      <thead><tr><th>المصدر</th><th>النهارده</th><th>7 أيام</th><th>30 يوم</th><th>مهتم أو أكتر</th><th>اتعاقد</th><th>نسبة التعاقد</th></tr></thead>
      <tbody>
      @foreach($sources as $key => $s)
        <tr @class(['zero' => ! $s['month']])>
          <td><a href="{{ route('admin.leads.index', ['source' => $key]) }}">{{ $names[$key] ?? $key }}</a></td>
          <td class="n">{{ number_format($s['today']) }}</td>
          <td class="n">{{ number_format($s['week']) }}</td>
          <td class="n">{{ number_format($s['month']) }}</td>
          <td class="n">{{ number_format($s['positive']) }}</td>
          <td class="n">{{ number_format($s['won']) }}</td>
          <td class="n">{{ $pct($s['won'], $s['month']) }}</td>
        </tr>
      @endforeach
      </tbody>
      <tfoot><tr><td>الكل</td><td class="n">{{ number_format($total['today']) }}</td><td class="n">{{ number_format($total['week']) }}</td><td class="n">{{ number_format($total['month']) }}</td><td class="n">{{ number_format($total['positive']) }}</td><td class="n">{{ number_format($total['won']) }}</td><td class="n">{{ $pct($total['won'], $total['month']) }}</td></tr></tfoot>
    </table>
  </div>

  <h2 class="sec">أكتر الحملات حجوزات (آخر 30 يوم)</h2>
  @if($campaigns)
  <div class="tw">
    <table class="num-table">
      <thead><tr><th>الحملة (utm_campaign)</th><th>المصدر</th><th>حجوزات</th><th>مهتم أو أكتر</th><th>اتعاقد</th><th>نسبة التعاقد</th></tr></thead>
      <tbody>
      @foreach($campaigns as $c)
        <tr>
          <td>{{ \Illuminate\Support\Str::limit($c['campaign'], 60) }}</td>
          <td>{{ $names[$c['source']] ?? $c['source'] }}</td>
          <td class="n">{{ number_format($c['leads']) }}</td>
          <td class="n">{{ number_format($c['positive']) }}</td>
          <td class="n">{{ number_format($c['won']) }}</td>
          <td class="n">{{ $pct($c['won'], $c['leads']) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @else
  <p class="muted">مفيش حجوزات جاية من لينك فيه <code>utm_campaign</code> في آخر 30 يوم. حط الـ UTM في لينكات الإعلانات عشان كل حملة يبان رقمها هنا.</p>
  @endif

  <p class="muted">المكرر (نفس الرقم حجز تاني) مش محسوب. «مهتم أو أكتر» = مهتم + عرض سعر + تم التعاقد، من الحالة اللي السيلز بيحطها. الأرقام بتتحدث كل دقيقة (آخر تحديث {{ $at }}).</p>
</main>
@endsection
