<!-- <div class="language">    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarLanguage" role="button" data-toggle="dropdown"
                aria-haspopup="true" aria-expanded="false">
                Language
            </a>
            <div class="dropdown-menu" aria-labelledby="navbarLanguage">
                <a class="dropdown-item" href="{{ url('admin/Lang-change?lang=eng') }}" id="english">English</a>
                <a class="dropdown-item" href="{{ url('admin/Lang-change?lang=ur') }}" id="urdu">urdu</a>
            </div>
        </li>
    </ul>
</div> -->


<!-- JavaScript
================================================== -->
@php($isSuperAdminFooter = request()->is('administrator') || request()->is('administrator/*') || (Auth::check() && Auth::user()->hasRole('administrative')))
@include('components.confirmation-modal')
@if (! $isSuperAdminFooter && Auth::check() && Auth::user()->isBusinessMember())
    @include('inc.help-chat')
@endif
@if (($uiLocale ?? 'ur') === 'ur' && ! $isSuperAdminFooter)
    @include('inc.urdu-keyboard')
@endif
@if (($uiLocale ?? 'ur') === 'en' && ! $isSuperAdminFooter)
    {{-- English mode: translate text that scripts add after the page loads. --}}
    <script type="application/json" id="tms-ui-dictionary">{!! json_encode(app(\App\Support\UiTranslator::class)->scriptDictionary()) !!}</script>
    <script src="{{ asset('assets/js/ui-translate.js') }}?v=20261019"></script>
@endif
<script src="{{ asset('assets/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/owlcarousel/owl.carousel.min.js') }}"></script>
<script src="{{ asset('assets/js/main.js') }}"></script>
<script src="{{ asset('assets/js/custom.js') }}?v=20260924d"></script>
<script src="{{ asset('assets/js/form-accessibility.js') }}?v=20260728"></script>
<script src="{{ asset('assets/js/confirm-modal.js') }}?v=20260923b"></script>
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/service-worker.js?v=20261006a', {
            scope: '/',
            updateViaCache: 'none'
        });
    }
</script>
<script src="{{ asset('assets/js/offline-workspace.js') }}?v=20261006a"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
    (function() {
        'use strict';

        const isUrdu = document.documentElement.lang === 'ur';
        @unless ($isSuperAdminFooter)
            const urduLocale = {
                weekdays: {
                    shorthand: ['اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ'],
                    longhand: ['اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ']
                },
                months: {
                    shorthand: ['جنوری', 'فروری', 'مارچ', 'اپریل', 'مئی', 'جون', 'جولائی', 'اگست', 'ستمبر',
                        'اکتوبر', 'نومبر', 'دسمبر'
                    ],
                    longhand: ['جنوری', 'فروری', 'مارچ', 'اپریل', 'مئی', 'جون', 'جولائی', 'اگست', 'ستمبر',
                        'اکتوبر', 'نومبر', 'دسمبر'
                    ]
                },
                firstDayOfWeek: 0,
                rangeSeparator: ' سے ',
                weekAbbreviation: 'ہفتہ',
                scrollTitle: 'تبدیل کرنے کے لیے اسکرول کریں',
                toggleTitle: 'کیلنڈر تبدیل کریں',
                time_24hr: false
            };
        @endunless

        const datePickerSelector = 'input[type="date"], input#myflatpickr, input[data-flatpickr]';

        const initializeDatePicker = function(input) {
            if (!window.flatpickr || input._flatpickr || input.hasAttribute('data-no-flatpickr') || input
                .disabled) {
                return;
            }

            window.flatpickr(input, {
                altInput: true,
                altFormat: isUrdu ? 'j F Y' : 'F j, Y',
                dateFormat: 'Y-m-d',
                allowInput: true,
                disableMobile: true,
                locale: isUrdu ? urduLocale : 'default',
                minDate: input.getAttribute('min') || null,
                maxDate: input.getAttribute('max') || null,
                ariaDateFormat: isUrdu ? 'j F Y' : 'F j, Y'
            });
        };

        const initializeWithin = function(root) {
            if (root.matches && root.matches(datePickerSelector)) {
                initializeDatePicker(root);
            }
            if (root.querySelectorAll) {
                root.querySelectorAll(datePickerSelector).forEach(initializeDatePicker);
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            initializeWithin(document);
            new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) initializeWithin(node);
                    });
                });
            }).observe(document.body, {
                childList: true,
                subtree: true
            });
        });
    }());
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.tms-sidebar');

    if (!sidebar) {
        return;
    }

    const dropdowns = sidebar.querySelectorAll('.tms-dropdown-toggle');

    dropdowns.forEach(function (toggle) {
        const submenu = document.querySelector(toggle.getAttribute('href'));

        if (!submenu) {
            return;
        }

        toggle.setAttribute(
            'aria-expanded',
            String(submenu.classList.contains('is-open'))
        );

        toggle.addEventListener('click', function (event) {
            event.preventDefault();

            const isOpen = submenu.classList.contains('is-open');

            // Close other submenus.
            dropdowns.forEach(function (otherToggle) {
                const otherSubmenu = document.querySelector(
                    otherToggle.getAttribute('href')
                );

                if (otherSubmenu && otherSubmenu !== submenu) {
                    otherSubmenu.classList.remove('is-open');
                    otherToggle.setAttribute('aria-expanded', 'false');
                }
            });

            // Toggle the clicked submenu.
            submenu.classList.toggle('is-open', !isOpen);
            toggle.setAttribute('aria-expanded', String(!isOpen));
        });
    });

    // Close submenus when the sidebar collapses.
    sidebar.addEventListener('mouseleave', function () {
        dropdowns.forEach(function (toggle) {
            const submenu = document.querySelector(toggle.getAttribute('href'));

            if (submenu) {
                submenu.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    });
});
</script>

@stack('scripts')
<!--<script src="{{ asset('assets/js/popper.min.js') }}"></script>-->
<!--<script src="{{ asset('assets/js/jquery.dataTables.min.js') }}"></script>-->
<!--<script src="{{ asset('assets/owlcarousel/owl.carousel.min.js') }}"></script>-->
<!--<script src="{{ asset('assets/js/main.js') }}"></script>-->
<!--<script src="{{ asset('assets/js/custom.js') }}"></script>-->
<!--{{-- <script src="{{asset('public/assets/js/notifications.js')}}"></script> --}}-->
<!-- <script src="https://cdn.ckeditor.com/4.9.2/standard/ckeditor.js"></script> -->

</body>
<!--{{-- <script>-->
<!--    setTimeout(() => {-->
<!--        window.Echo.channel('NotificationChannel')-->
<!--        .listen('NotificationEvent', (e)=>{-->
<!--            console.log(e);-->
<!--        })-->
<!--    }, 200);-->
<!--    </script> --}}-->
<!--    {{-- <script>-->
        // Define the eventSourceUrl dynamically based on the user role
<!--        @if (Auth::check() && Auth::user()->hasRole('shop_owner'))-->
<!--            const eventSourceUrl = "{{ route('admin.notifications-stream') }}";-->
<!--        @endif-->

<!--        let eventSource;-->

        // Function to initialize the SSE connection
<!--        function initializeSSE() {-->
<!--            if (eventSourceUrl && typeof(EventSource) !== "undefined") {-->
<!--                eventSource = new EventSource(eventSourceUrl);-->

                // Handler when a message is received from the SSE stream
<!--                eventSource.onmessage = function(event) {-->
<!--                    const data = JSON.parse(event.data);-->
<!--                    if (data.message === 'Waiting for new notifications...') {-->
                        // console.log(data.message);  // Log to console when waiting for new notifications
<!--                    } else {-->
                        displayNotification(data.message);  // Display new notifications
<!--                    }-->
<!--                };-->

                // Error handling and reconnection
<!--                eventSource.onerror = function(event) {-->
<!--                    console.error("SSE error:", event);-->
                    eventSource.close();  // Close the current connection

                    // Attempt to reconnect after 3 seconds
<!--                    setTimeout(() => {-->
<!--                        console.log("Reconnecting to SSE...");-->
<!--                        initializeSSE();-->
<!--                    }, 3000);-->
<!--                };-->

<!--                console.log("SSE connection initialized.");-->
<!--            } else {-->
<!--                console.log("Your browser does not support Server-Sent Events.");-->
<!--            }-->
<!--        }-->

        // Function to display notifications (customize as needed)
<!--        function displayNotification(message) {-->
            // Show a toast notification, modal, or alert
<!--            alert("New Notification: " + message);-->
<!--        }-->

        // Delay SSE initialization by 5 seconds
<!--        setTimeout(() => {-->
<!--            console.log("Initializing SSE connection after 5 seconds...");-->
<!--            initializeSSE();-->
<!--        }, 5000);-->
<!--    </script> --}}-->

</html>
