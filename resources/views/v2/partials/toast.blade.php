{{-- Booking notifications: earlier clients (name, city, request; no time) and new bookings with their real time. --}}
<div class="toast" id="toast" aria-hidden="true" hidden>
  <span class="ck"><svg viewBox="0 0 24 24" fill="none" stroke="#111" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
  <span class="t"><b id="tName"></b><span id="tDid"></span><small id="tMeta"></small></span>
  <button type="button" class="x" id="toastX" tabindex="-1" aria-label="{{ __('v2.toast_hide') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
</div>
<script type="application/json" id="pastBookings">@json($pastBookings, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
