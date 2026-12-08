{{-- Help chatbot: a floating button that opens a scripted chat of how-to questions. --}}
@php
    $helpEn = ($uiLocale ?? 'ur') === 'en';
    $helpStrings = $helpEn ? [
        'title' => 'BuyNStitch Helper',
        'subtitle' => 'Quick answers to common questions',
        'nudge' => 'Need help?',
        'open' => 'Open help',
        'close' => 'Close help',
        'restart' => 'Start over',
        'greeting' => 'Assalam o Alaikum! What do you need help with? Pick a topic or type your question.',
        'this_page' => 'Help for this page:',
        'topics' => 'Topics:',
        'pick_question' => 'Pick a question:',
        'found' => 'These questions match:',
        'not_found' => 'Sorry, I could not find an answer for that. Try other words or pick a topic.',
        'contact' => 'Ask support on WhatsApp',
        'go' => 'Take me there',
        'helpful' => 'Did this help?',
        'yes' => 'Yes',
        'no' => 'No',
        'thanks' => 'Thanks for telling us!',
        'sorry' => 'Sorry about that. You can ask support on WhatsApp.',
        'more' => 'Other questions in this topic:',
        'back_topics' => 'All topics',
        'placeholder' => 'Type your question…',
        'send' => 'Send',
        'loading' => 'Loading…',
        'error' => 'Help could not load. Check the internet and try again.',
        'retry' => 'Try again',
    ] : [
        'title' => 'BuyNStitch مددگار',
        'subtitle' => 'عام سوالوں کے فوری جواب',
        'nudge' => 'مدد چاہیے؟',
        'open' => 'مدد کھولیں',
        'close' => 'مدد بند کریں',
        'restart' => 'شروع سے',
        'greeting' => 'السلام علیکم! آپ کو کس چیز میں مدد چاہیے؟ کوئی موضوع منتخب کریں یا اپنا سوال لکھیں۔',
        'this_page' => 'اس صفحے کی مدد:',
        'topics' => 'موضوعات:',
        'pick_question' => 'سوال منتخب کریں:',
        'found' => 'یہ سوال ملتے جلتے ہیں:',
        'not_found' => 'معذرت، اس کا جواب نہیں ملا۔ دوسرے الفاظ میں لکھیں یا کوئی موضوع منتخب کریں۔',
        'contact' => 'واٹس ایپ پر سپورٹ سے پوچھیں',
        'go' => 'وہاں لے چلیں',
        'helpful' => 'کیا اس سے مدد ملی؟',
        'yes' => 'ہاں',
        'no' => 'نہیں',
        'thanks' => 'بتانے کا شکریہ!',
        'sorry' => 'معذرت۔ آپ واٹس ایپ پر سپورٹ سے پوچھ سکتے ہیں۔',
        'more' => 'اس موضوع کے دوسرے سوال:',
        'back_topics' => 'تمام موضوعات',
        'placeholder' => 'اپنا سوال لکھیں…',
        'send' => 'بھیجیں',
        'loading' => 'لوڈ ہو رہا ہے…',
        'error' => 'مدد لوڈ نہیں ہو سکی۔ انٹرنیٹ چیک کر کے دوبارہ کوشش کریں۔',
        'retry' => 'دوبارہ کوشش کریں',
    ];
@endphp
{{-- translate="no": the text is already in the chosen language, so the English translator must skip it. --}}
@php($helpAvatar = asset('assets/images/help-agent.svg').'?v=20261208')
<div id="tms-help-chat" class="tms-help" translate="no" dir="{{ $helpEn ? 'ltr' : 'rtl' }}" lang="{{ $helpEn ? 'en' : 'ur' }}"
    data-articles-url="{{ route('admin.help.articles') }}"
    data-log-url="{{ route('admin.help.log') }}"
    data-feedback-url="{{ route('admin.help.feedback') }}"
    data-avatar="{{ $helpAvatar }}"
    data-page="{{ Route::currentRouteName() }}">
    <div class="tms-help-launcher">
        <span class="tms-help-nudge" aria-hidden="true">{{ $helpStrings['nudge'] }}</span>
        <button type="button" class="tms-help-toggle" aria-expanded="false" aria-controls="tms-help-panel"
            title="{{ $helpStrings['open'] }}" aria-label="{{ $helpStrings['open'] }}">
            <img src="{{ $helpAvatar }}" alt="" width="60" height="60">
            <span class="tms-help-dot" aria-hidden="true"></span>
        </button>
    </div>
    <section id="tms-help-panel" class="tms-help-panel" role="dialog" aria-label="{{ $helpStrings['title'] }}" hidden>
        <header class="tms-help-head">
            <span class="tms-help-agent">
                <span class="tms-help-agent-pic"><img src="{{ $helpAvatar }}" alt="" width="40" height="40"><span class="tms-help-dot" aria-hidden="true"></span></span>
                <span class="tms-help-agent-text">
                    <strong>{{ $helpStrings['title'] }}</strong>
                    <small>{{ $helpStrings['subtitle'] }}</small>
                </span>
            </span>
            <span class="tms-help-head-actions">
                <button type="button" class="tms-help-restart" title="{{ $helpStrings['restart'] }}" aria-label="{{ $helpStrings['restart'] }}"><i class="fas fa-redo" aria-hidden="true"></i></button>
                <button type="button" class="tms-help-close" title="{{ $helpStrings['close'] }}" aria-label="{{ $helpStrings['close'] }}">&times;</button>
            </span>
        </header>
        <div class="tms-help-log" aria-live="polite"></div>
        <form class="tms-help-form" autocomplete="off">
            <input type="text" class="tms-help-input" maxlength="200" placeholder="{{ $helpStrings['placeholder'] }}" aria-label="{{ $helpStrings['placeholder'] }}">
            <button type="submit" class="tms-help-send" aria-label="{{ $helpStrings['send'] }}"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
        </form>
    </section>
    <script type="application/json" class="tms-help-strings">{!! json_encode($helpStrings, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
</div>
<style data-ltr-ready>
    .tms-help { position: fixed; right: 18px; bottom: 18px; z-index: 1095; font-size: 14px; line-height: 1.9; }
    /* Urdu pages keep the sidebar on the right on wide screens; sit beside it, not under it. */
    @media (min-width: 1200px) { html[dir="rtl"] .tms-help { right: calc(var(--tms-sidebar-rail, 76px) + 18px); } }
    /* Always: bubble on the left, picture at the screen edge. */
    .tms-help-launcher { display: flex; align-items: center; gap: 12px; direction: ltr; }
    .tms-help.is-open .tms-help-launcher { display: none; }
    .tms-help-toggle { position: relative; width: 62px; height: 62px; padding: 0; border: 3px solid #fff; border-radius: 50%; background: #174f78; box-shadow: 0 10px 26px rgba(16, 42, 67, .32); transition: transform .15s ease, box-shadow .15s ease; }
    .tms-help-toggle img { display: block; width: 100%; height: 100%; border-radius: 50%; }
    .tms-help-toggle:hover, .tms-help-toggle:focus { transform: translateY(-2px) scale(1.04); box-shadow: 0 14px 30px rgba(16, 42, 67, .38); outline: none; }
    .tms-help-toggle:focus-visible { outline: 3px solid #3ea0e6; outline-offset: 2px; }
    .tms-help-dot { position: absolute; right: 1px; bottom: 3px; width: 14px; height: 14px; border: 2px solid #fff; border-radius: 50%; background: #22c55e; }
    .tms-help-nudge { position: relative; padding: 6px 14px; border: 1px solid #d5dfeb; border-radius: 14px; background: #fff; color: #174f78; font-weight: 700; white-space: nowrap; box-shadow: 0 8px 20px rgba(16, 42, 67, .16); animation: tmsHelpNudge .4s ease 1s both; }
    [dir="rtl"] .tms-help-nudge { direction: rtl; }
    .tms-help-nudge::after { content: ""; position: absolute; top: 50%; right: -7px; width: 12px; height: 12px; margin-top: -6px; border-top: 1px solid #d5dfeb; border-right: 1px solid #d5dfeb; background: #fff; transform: rotate(45deg); }
    .tms-help.is-seen .tms-help-nudge { display: none; }
    @keyframes tmsHelpNudge { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
    @media (max-width: 767.98px) { .tms-help-nudge { display: none; } .tms-help-toggle { width: 54px; height: 54px; } }
    .tms-help-panel { display: flex; flex-direction: column; width: min(380px, calc(100vw - 36px)); height: min(580px, calc(100vh - 100px)); border: 1px solid #d5dfeb; border-radius: 18px; background: #fff; box-shadow: 0 18px 45px rgba(16, 42, 67, .25); overflow: hidden; }
    .tms-help-panel[hidden] { display: none; }
    .tms-help-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; background: linear-gradient(135deg, #1d6aa3, #174f78 60%, #0f3d5e); color: #fff; }
    .tms-help-agent { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .tms-help-agent-pic { position: relative; flex: none; width: 44px; height: 44px; }
    .tms-help-agent-pic img { width: 44px; height: 44px; border: 2px solid rgba(255, 255, 255, .85); border-radius: 50%; }
    .tms-help-agent-pic .tms-help-dot { right: -1px; bottom: 1px; width: 12px; height: 12px; }
    .tms-help-agent-text { display: flex; flex-direction: column; min-width: 0; line-height: 1.6; }
    .tms-help-agent-text small { opacity: .85; font-size: .78rem; }
    .tms-help-head-actions { display: flex; flex: none; gap: 4px; }
    .tms-help-head button { width: 32px; height: 32px; border: 0; border-radius: 8px; background: rgba(255, 255, 255, .14); color: #fff; font-size: 1rem; line-height: 1; }
    .tms-help-head button:hover, .tms-help-head button:focus { background: rgba(255, 255, 255, .28); outline: none; }
    .tms-help-log { flex: 1; overflow-y: auto; padding: 12px; background: #f5f8fc; }
    .tms-help-row { display: flex; align-items: flex-start; gap: 7px; margin-bottom: 10px; }
    .tms-help-row > img { flex: none; width: 30px; height: 30px; border-radius: 50%; box-shadow: 0 2px 6px rgba(16, 42, 67, .18); }
    .tms-help-row .tms-help-msg { margin-bottom: 0; }
    .tms-help-msg { max-width: 86%; margin-bottom: 10px; padding: 8px 12px; border-radius: 14px; line-height: 1.9; word-wrap: break-word; }
    .tms-help-msg--bot { margin-inline-end: auto; border: 1px solid #e1e9f2; border-start-start-radius: 4px; background: #fff; color: #243b53; }
    .tms-help-msg--user { width: fit-content; margin-inline-start: auto; border-start-end-radius: 4px; background: #174f78; color: #fff; }
    .tms-help-msg ol { margin: 6px 0 4px; padding-inline-start: 1.4em; }
    .tms-help-msg ol li { margin-bottom: 4px; }
    .tms-help-msg strong { display: block; margin-bottom: 2px; }
    .tms-help-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .tms-help-chip { padding: 4px 11px; border: 1px solid #b9cde2; border-radius: 999px; background: #eef5fc; color: #174f78; font-size: .86rem; line-height: 1.9; text-align: start; }
    .tms-help-chip:hover, .tms-help-chip:focus { border-color: #174f78; background: #dcebf8; outline: none; }
    .tms-help-chip i { margin-inline-end: 4px; }
    .tms-help-chip:disabled { opacity: .55; }
    .tms-help-go, .tms-help-wa { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; padding: 5px 13px; border-radius: 8px; background: #15945c; color: #fff !important; font-weight: 700; text-decoration: none !important; }
    .tms-help-wa { background: #25d366; }
    .tms-help-form { display: flex; gap: 6px; padding: 10px; border-top: 1px solid #e1e9f2; background: #fff; }
    .tms-help-input { flex: 1; min-width: 0; padding: 6px 14px; border: 1px solid #cbd9e7; border-radius: 999px; line-height: 1.9; }
    .tms-help-input:focus { border-color: #174f78; outline: none; box-shadow: 0 0 0 2px rgba(23, 79, 120, .15); }
    .tms-help-send { flex: none; width: 42px; height: 42px; border: 0; border-radius: 50%; background: #174f78; color: #fff; }
    [dir="rtl"] .tms-help-send i { transform: scaleX(-1); }
    body.tms-urdu-kb-open .tms-help { display: none; }
    @media print { .tms-help { display: none !important; } }
</style>
<script src="{{ asset('assets/js/help-chat.js') }}?v=20261208b"></script>
