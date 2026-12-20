{{-- Section 7: the booking form. Every "اعرف إزاي تبدأ" button and the header button lead here. --}}
<section class="book" id="s7" aria-labelledby="s7t">
  <div class="book-in">
    <div class="book-copy">
      <h2 class="rv" id="s7t">{!! __('v2.s7_h') !!}</h2>
      <p class="lead rv">{{ __('v2.s7_lead') }}</p>
      <ul class="perks rv">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/></svg>{{ __('v2.s7_perks')[0] }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20.5l1.4-4.2A8.5 8.5 0 1 1 8 19.3z"/></svg>{{ __('v2.s7_perks')[1] }}</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>{{ __('v2.s7_perks')[2] }}</li>
      </ul>
    </div>

    <div class="card rv" id="formBox">
      <form id="bk" novalidate>
        <h3>{{ __('v2.form_h') }}</h3>
        <p class="card-sub">{{ __('v2.form_sub') }}</p>

        <div class="f">
          <label for="nm">{{ __('v2.f_name') }}</label>
          <input id="nm" name="name" autocomplete="name" maxlength="80" placeholder="{{ __('v2.f_name_ph') }}" aria-describedby="nm-e" required>
          <p class="f-err" id="nm-e"></p>
        </div>

        <div class="f">
          <label for="ph">{{ __('v2.f_phone') }}</label>
          <input id="ph" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" dir="ltr" placeholder="05X XXX XXXX" aria-describedby="ph-h ph-e" required>
          <p class="f-hint" id="ph-h">{{ __('v2.f_phone_hint') }}</p>
          <p class="f-err" id="ph-e"></p>
        </div>

        <fieldset class="f" id="hasCo" aria-describedby="hasCo-e">
          <legend>{{ __('v2.f_hasco') }}</legend>
          <div class="opts two">
            @foreach (__('v2.yes_no') as $k => $v)
            <label class="opt"><input type="radio" name="hasCo" value="{{ $k }}"><span>{{ $v }}</span></label>
            @endforeach
          </div>
          <p class="f-err" id="hasCo-e"></p>
        </fieldset>

        <fieldset class="f" id="sub" aria-describedby="sub-e">
          <legend>{{ __('v2.f_sub') }}</legend>
          <div class="opts two">
            @foreach (__('v2.yes_no') as $k => $v)
            <label class="opt"><input type="radio" name="sub" value="{{ $k }}"><span>{{ $v }}</span></label>
            @endforeach
          </div>
          <p class="f-err" id="sub-e"></p>
        </fieldset>

        <fieldset class="f" id="start" aria-describedby="start-e">
          <legend>{{ __('v2.f_start') }}</legend>
          <div class="opts four">
            @foreach (__('v2.starts') as $k => $v)
            <label class="opt"><input type="radio" name="start" value="{{ $k }}"><span>{{ $v }}</span></label>
            @endforeach
          </div>
          <p class="f-err" id="start-e"></p>
        </fieldset>

        <div class="f">
          <label for="act">{{ __('v2.f_act') }}</label>
          <div class="sel">
            <select id="act" name="act" aria-describedby="act-e" required>
              <option value="" selected disabled>{{ __('v2.f_act_ph') }}</option>
              @foreach (__('v2.activities') as $k => $v)
              <option value="{{ $k }}">{{ $v }}</option>
              @endforeach
            </select>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
          <p class="f-err" id="act-e"></p>
        </div>

        <label class="check"><input type="checkbox" id="showName" checked><span>{{ __('v2.f_show') }}</span></label>

        {{-- left empty by people; bots that fill every field are answered "ok" and nothing is saved --}}
        <div class="hp" aria-hidden="true"><label for="site">Website</label><input id="site" name="site" tabindex="-1" autocomplete="off"></div>

        <button class="send" id="sb" type="submit">{{ __('v2.f_send') }}</button>
        <p class="f-msg" id="er" role="alert"></p>
        <p class="fine">{{ __('v2.f_fine') }} <a href="{{ route($lang === 'en' ? 'privacy.en' : 'privacy') }}" target="_blank" rel="noopener">{{ __('v2.privacy') }}</a></p>
      </form>
      <div id="doneBox" hidden></div>
    </div>
  </div>
</section>
