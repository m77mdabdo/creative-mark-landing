@php($px = \App\Models\Setting::pixels())
@if($px['meta'] || $px['tiktok'] || $px['snap'] || $px['google_ads'] || $px['ga4'])
{{-- Each platform's tiny queue is set up now, so no event is ever lost; their big scripts are fetched only once the page
     has loaded and the browser is idle, so they never slow the first paint, the form or the scroll. --}}
<script>
window.cmPx=function(src){var go=function(){var s=document.createElement('script');s.async=!0;s.src=src;document.head.appendChild(s)};var idle=function(){('requestIdleCallback' in window)?requestIdleCallback(go,{timeout:2500}):setTimeout(go,1)};document.readyState==='complete'?idle():addEventListener('load',idle,{once:!0})};
@if($px['meta'])
!function(f){if(f.fbq)return;var n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[]}(window);fbq('init',@json($px['meta']));fbq('track','PageView');cmPx('https://connect.facebook.net/en_US/fbevents.js');
@endif
@if($px['tiktok'])
!function(w,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};var id=@json($px['tiktok']),r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[id]=[],ttq._i[id]._u=r,ttq._t=ttq._t||{},ttq._t[id]=+new Date,ttq._o=ttq._o||{},ttq._o[id]={};ttq.page();cmPx(r+"?sdkid="+encodeURIComponent(id)+"&lib="+t)}(window,'ttq');
@endif
@if($px['snap'])
(function(e){if(e.snaptr)return;var a=e.snaptr=function(){a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};a.queue=[]})(window);snaptr('init',@json($px['snap']));snaptr('track','PAGE_VIEW');cmPx('https://sc-static.net/scevent.min.js');
@endif
@if($px['google_ads'] || $px['ga4'])
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());
@if($px['ga4'])gtag('config',@json($px['ga4']));@endif
@if($px['google_ads'])gtag('config',@json($px['google_ads']));@endif
cmPx('https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(@json($px['ga4'] ?: $px['google_ads'])));
@endif
</script>
@endif
