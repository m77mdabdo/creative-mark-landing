<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title') — Creative Mark Leads</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&family=Inter:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ $asset('assets/admin.css') }}">
</head>
<body>
@auth
<header class="top">
  <span class="logo">Creative Mark — الطلبات</span>
  <nav>
    <a href="{{ route('admin.leads.index') }}" @class(['on' => request()->routeIs('admin.leads.*')])>الطلبات</a>
    <a href="{{ route('admin.stats') }}" @class(['on' => request()->routeIs('admin.stats')])>الأرقام</a>
    <a href="{{ route('admin.reps.index') }}" @class(['on' => request()->routeIs('admin.reps.*')])>المناديب</a>
    <a href="{{ route('admin.pixels') }}" @class(['on' => request()->routeIs('admin.pixels*')])>البيكسلات</a>
    <a href="{{ route('landing') }}" target="_blank" rel="noopener">الصفحة</a>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">خروج</button></form>
  </nav>
</header>
@endauth
@yield('content')
</body>
</html>
