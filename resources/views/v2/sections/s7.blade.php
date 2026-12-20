{{-- Section 7: the booking form. Every "اعرف إزاي تبدأ" button and the header button lead here. --}}
@php($O = \App\Support\LeadOptions::class)
<section class="book" id="s7" aria-labelledby="s7t">
  <div class="book-in">
    <div class="book-copy">
      <h2 class="rv" id="s7t">جاهز تاخد أول خطوة في رحلتك <br>الاستثمارية في السعودية؟</h2>
      <p class="lead rv">املا النموذج في أقل من دقيقة، ومستشار متخصص هيتواصل معاك على واتساب ويشرحلك الخطوات والتكلفة المناسبة لنشاطك.</p>
      <ul class="perks rv">
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/></svg>استشارة مجانية بدون أي التزام</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20.5l1.4-4.2A8.5 8.5 0 1 1 8 19.3z"/></svg>مستشار متخصص يتواصل معاك على واتساب</li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>بياناتك بتوصل لمستشارك بس</li>
      </ul>
    </div>

    <div class="card rv" id="formBox">
      <form id="bk" novalidate>
        <h3>احجز استشارتك المجانية</h3>
        <p class="card-sub">أقل من دقيقة، ومعظم الإجابات بضغطة واحدة</p>

        <div class="f">
          <label for="nm">الاسم</label>
          <input id="nm" name="name" autocomplete="name" maxlength="80" placeholder="اسمك بالكامل" aria-describedby="nm-e" required>
          <p class="f-err" id="nm-e"></p>
        </div>

        <div class="f">
          <label for="ph">رقم الجوال (واتساب)</label>
          <input id="ph" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" dir="ltr" placeholder="05X XXX XXXX" aria-describedby="ph-h ph-e" required>
          <p class="f-hint" id="ph-h">رقم سعودي، أو أي رقم بكود الدولة (+20، +971 …)</p>
          <p class="f-err" id="ph-e"></p>
        </div>

        <fieldset class="f" id="hasCo" aria-describedby="hasCo-e">
          <legend>هل لديك شركة مسجلة حالياً؟</legend>
          <div class="opts two">
            @foreach ($O::YES_NO as $k => $v)
            <label class="opt"><input type="radio" name="hasCo" value="{{ $k }}"><span>{{ $v }}</span></label>
            @endforeach
          </div>
          <p class="f-err" id="hasCo-e"></p>
        </fieldset>

        <fieldset class="f" id="sub" aria-describedby="sub-e">
          <legend>هل لديك شركة أخرى مستحوذ عليها أو شريك فيها؟</legend>
          <div class="opts two">
            @foreach ($O::YES_NO as $k => $v)
            <label class="opt"><input type="radio" name="sub" value="{{ $k }}"><span>{{ $v }}</span></label>
            @endforeach
          </div>
          <p class="f-err" id="sub-e"></p>
        </fieldset>

        <fieldset class="f" id="start" aria-describedby="start-e">
          <legend>ناوي تبدأ إمتى؟</legend>
          <div class="opts four">
            @foreach ($O::STARTS as $k => $v)
            <label class="opt"><input type="radio" name="start" value="{{ $k }}"><span>{{ $v }}</span></label>
            @endforeach
          </div>
          <p class="f-err" id="start-e"></p>
        </fieldset>

        <div class="f">
          <label for="act">نوع نشاطك</label>
          <div class="sel">
            <select id="act" name="act" aria-describedby="act-e" required>
              <option value="" selected disabled>اختار النشاط</option>
              @foreach ($O::ACTIVITIES as $k => $v)
              <option value="{{ $k }}">{{ $v }}</option>
              @endforeach
            </select>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
          <p class="f-err" id="act-e"></p>
        </div>

        <label class="check"><input type="checkbox" id="showName" checked><span>اعرض اسمي الأول في إشعارات الحجوزات على الصفحة</span></label>

        {{-- left empty by people; bots that fill every field are answered "ok" and nothing is saved --}}
        <div class="hp" aria-hidden="true"><label for="site">Website</label><input id="site" name="site" tabindex="-1" autocomplete="off"></div>

        <button class="send" id="sb" type="submit">احجز استشارتك المجانية</button>
        <p class="f-msg" id="er" role="alert"></p>
        <p class="fine">بالضغط على الزر بتوافق إن مستشارنا يتواصل معاك على رقمك بخصوص طلبك. <a href="{{ route('privacy') }}" target="_blank" rel="noopener">سياسة الخصوصية</a></p>
      </form>
      <div id="doneBox" hidden></div>
    </div>
  </div>
</section>
