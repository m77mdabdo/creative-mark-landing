@extends('admin.layout')
@section('title', 'المناديب')
@section('content')
<main>
  @if(session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="errors" role="alert">{{ $errors->first() }}</div>@endif
  <p class="muted">الطلبات الجديدة بتتوزع بالدور على المناديب «النشطين» بس.</p>
  <form class="filters" method="post" action="{{ route('admin.reps.store') }}">
    @csrf
    <label>اسم المندوب<input name="name" required minlength="2" maxlength="80"></label>
    <button class="btn solid" type="submit">إضافة</button>
  </form>
  <div class="tw">
    <table style="min-width:600px">
      <thead><tr><th>المندوب</th><th>عدد الطلبات</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      @foreach($reps as $r)
        <tr>
          <td>
            <form class="row-form" method="post" action="{{ route('admin.reps.update', $r) }}">@csrf @method('patch')
              <input name="name" value="{{ $r->name }}" required minlength="2" maxlength="80" aria-label="الاسم"><button class="btn sm" type="submit">حفظ الاسم</button>
            </form>
          </td>
          <td class="n">{{ number_format($r->leads_count) }}</td>
          <td>{!! $r->active ? '<span class="tag new">نشط</span>' : '<span class="tag">متوقف</span>' !!}</td>
          <td>
            <form method="post" action="{{ route('admin.reps.update', $r) }}">@csrf @method('patch')
              <input type="hidden" name="active" value="{{ $r->active ? 0 : 1 }}">
              <button class="btn sm" type="submit">{{ $r->active ? 'إيقاف' : 'تفعيل' }}</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</main>
@endsection
