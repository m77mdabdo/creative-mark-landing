@extends('admin.layout')
@section('title', 'تسجيل الدخول')
@section('content')
<div class="login">
  <form method="post" action="{{ route('admin.login') }}">
    @csrf
    <h1>دخول لوحة الطلبات</h1>
    @if($errors->any())<div class="errors" role="alert">{{ $errors->first() }}</div>@endif
    <label for="email">البريد<input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" dir="ltr"></label>
    <label for="password">كلمة المرور<input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
    <button class="btn solid" type="submit">دخول</button>
  </form>
</div>
@endsection
