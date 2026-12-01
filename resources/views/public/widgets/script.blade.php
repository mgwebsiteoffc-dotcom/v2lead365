(function() {
    'use strict';

    // Config
    var CONFIG = @json($config);
    var TRIGGER = @json($triggerSettings);
    var EMBED_KEY = '{{ $widget->embed_key }}';
    var WIDGET_TYPE = '{{ $widget->type }}';
    var SUBMIT_URL = '{{ route("public.widget.submit", $widget->embed_key) }}';
    var IMPRESSION_URL = '{{ route("public.widget.impression", $widget->embed_key) }}';
    var STORAGE_KEY = 'lf_widget_' + EMBED_KEY;

    // Check frequency
    function shouldShow() {
        var freq = TRIGGER.show_frequency || 'once_per_session';
        var stored = null;

        try {
            if (freq === 'once_ever') {
                stored = localStorage.getItem(STORAGE_KEY);
                if (stored) return false;
            } else if (freq === 'once_per_day') {
                stored = localStorage.getItem(STORAGE_KEY);
                if (stored && (Date.now() - parseInt(stored)) < 86400000) return false;
            } else if (freq === 'once_per_session') {
                stored = sessionStorage.getItem(STORAGE_KEY);
                if (stored) return false;
            }
        } catch(e) {}

        // Mobile check
        if (!TRIGGER.show_on_mobile && /Mobi|Android/i.test(navigator.userAgent)) return false;

        return true;
    }

    function markShown() {
        try {
            var freq = TRIGGER.show_frequency || 'once_per_session';
            if (freq === 'once_ever' || freq === 'once_per_day') {
                localStorage.setItem(STORAGE_KEY, Date.now().toString());
            } else if (freq === 'once_per_session') {
                sessionStorage.setItem(STORAGE_KEY, '1');
            }
        } catch(e) {}
    }

    function trackImpression() {
        try {
            fetch(IMPRESSION_URL, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' });
        } catch(e) {}
    }

    // Build & show widget
    function showWidget() {
        if (!shouldShow()) return;

        var overlay = document.createElement('div');
        overlay.id = 'lf-widget-overlay';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:' + (CONFIG.overlay_color || 'rgba(0,0,0,0.5)') + ';display:flex;align-items:center;justify-content:center;animation:lfFadeIn 0.3s ease;';

        var popup = document.createElement('div');
        popup.id = 'lf-widget-popup';
        popup.style.cssText = 'background:' + (CONFIG.background_color || '#FFF') + ';border-radius:' + (CONFIG.border_radius || 16) + 'px;padding:28px;max-width:' + (CONFIG.width || 420) + 'px;width:90%;position:relative;animation:lfSlideUp 0.3s ease;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);';

        // Close button
        var closeBtn = '<button onclick="document.getElementById(\'lf-widget-overlay\').remove()" style="position:absolute;top:10px;right:14px;background:none;border:none;font-size:22px;cursor:pointer;color:#999;line-height:1;">&times;</button>';

        // Fields HTML
        var fieldsHtml = '';
        (CONFIG.fields || []).forEach(function(f) {
            var inputType = f.type === 'phone' ? 'tel' : (f.type === 'email' ? 'email' : 'text');
            fieldsHtml += '<input type="' + inputType + '" name="' + f.name + '" placeholder="' + (f.placeholder || f.label) + '" ' + (f.required ? 'required' : '') + ' style="width:100%;padding:10px 14px;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:8px;font-size:14px;font-family:inherit;outline:none;box-sizing:border-box;" onfocus="this.style.borderColor=\'#3B82F6\'" onblur="this.style.borderColor=\'#e5e7eb\'" />';
        });

        popup.innerHTML = closeBtn +
            '<h3 style="font-size:20px;font-weight:700;margin:0 0 4px 0;color:' + (CONFIG.text_color || '#1F2937') + ';">' + (CONFIG.headline || '') + '</h3>' +
            '<p style="font-size:14px;color:' + (CONFIG.text_color || '#1F2937') + ';opacity:0.7;margin:0 0 16px 0;">' + (CONFIG.description || '') + '</p>' +
            '<form id="lf-widget-form">' + fieldsHtml +
            '<button type="submit" style="width:100%;padding:12px;background:' + (CONFIG.button_color || '#3B82F6') + ';color:' + (CONFIG.button_text_color || '#FFF') + ';border:none;border-radius:10px;font-weight:600;font-size:14px;cursor:pointer;margin-top:4px;font-family:inherit;">' + (CONFIG.submit_text || 'Submit') + '</button>' +
            '</form>' +
            (CONFIG.show_branding !== false ? '<p style="text-align:center;font-size:11px;color:#d1d5db;margin-top:12px;">Powered by Lead365</p>' : '');

        overlay.appendChild(popup);
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) overlay.remove();
        });

        document.body.appendChild(overlay);

        // Handle form submit
        document.getElementById('lf-widget-form').addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = {};
            var inputs = this.querySelectorAll('input');
            inputs.forEach(function(input) { formData[input.name] = input.value; });

            var btn = this.querySelector('button[type="submit"]');
            var origText = btn.textContent;
            btn.textContent = 'Submitting...';
            btn.disabled = true;

            fetch(SUBMIT_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(formData)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    popup.innerHTML = '<div style="text-align:center;padding:20px 0;">' +
                        '<div style="font-size:48px;margin-bottom:12px;"></div>' +
                        '<h3 style="font-size:18px;font-weight:700;color:' + (CONFIG.text_color || '#1F2937') + ';margin-bottom:8px;">Thank You!</h3>' +
                        '<p style="font-size:14px;color:#6B7280;">' + (data.message || CONFIG.thank_you_message || 'We\'ll get back to you!') + '</p>' +
                        '</div>';
                    setTimeout(function() { overlay.remove(); }, 3000);
                } else {
                    btn.textContent = origText;
                    btn.disabled = false;
                    alert(data.message || 'Something went wrong.');
                }
            })
            .catch(function() {
                btn.textContent = origText;
                btn.disabled = false;
                alert('Network error. Please try again.');
            });
        });

        markShown();
        trackImpression();
    }

    // Add CSS animation
    var style = document.createElement('style');
    style.textContent = '@keyframes lfFadeIn{from{opacity:0}to{opacity:1}}@keyframes lfSlideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}';
    document.head.appendChild(style);

    // Trigger logic
    if (WIDGET_TYPE === 'exit_popup') {
        document.addEventListener('mouseout', function(e) {
            if (e.clientY <= 0 && !document.getElementById('lf-widget-overlay')) {
                showWidget();
            }
        });
    } else if (WIDGET_TYPE === 'entry_popup') {
        var delay = (TRIGGER.delay_seconds || 3) * 1000;
        setTimeout(function() {
            if (!document.getElementById('lf-widget-overlay')) showWidget();
        }, delay);
    } else if (WIDGET_TYPE === 'slide_in_bar') {
        var scrollPercent = TRIGGER.scroll_percent || 50;
        window.addEventListener('scroll', function onScroll() {
            var pct = (window.scrollY / (document.body.scrollHeight - window.innerHeight)) * 100;
            if (pct >= scrollPercent) {
                window.removeEventListener('scroll', onScroll);
                if (!document.getElementById('lf-widget-overlay')) showWidget();
            }
        });
    } else {
        // floating_button - immediate
        showWidget();
    }
})();