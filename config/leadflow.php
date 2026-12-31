<?php

return [
    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'verify_token' => env('META_VERIFY_TOKEN'),
        // v27.0 is the current Graph API release (4 Nov 2026). v21.0 is removed on 21 Jan 2027, and calls to a
        // removed version run on the next oldest usable one. Override with META_API_VERSION if needed.
        'api_version' => env('META_API_VERSION') ?: 'v27.0',
        'base_url' => 'https://graph.facebook.com',
        // Conversions API for CRM defaults. Country is the ISO-3166 alpha-2 code used
        // for phone normalisation + user_data.country when a lead has none; currency
        // is sent with every value. crm_name is what Events Manager shows as the
        // event source (custom_data.lead_event_source).
        'default_country' => env('META_DEFAULT_COUNTRY') ?: 'IN',
        'default_currency' => env('META_DEFAULT_CURRENCY') ?: 'INR',
        'crm_name' => env('META_CRM_NAME') ?: 'Lead365',
        // Required when the Meta app uses "Facebook Login for Business".
        // Without it the OAuth dialog lets the user pick a Page but the
        // resulting token carries no Page access, so /me/accounts is empty.
        'login_config_id' => env('META_LOGIN_CONFIG_ID'),
        // Extra Facebook Login scopes requested by "Connect Facebook Page" so the
        // same login also links the WhatsApp Business number (WABA) that
        // click-to-WhatsApp ads, tracked links and inbound chats use. Requires the
        // WhatsApp product on this Meta app — if Facebook's login dialog then shows
        // "Invalid Scopes", set META_WHATSAPP_SCOPES to an empty string and connect
        // the number from Integrations → WhatsApp → Business number instead.
        'whatsapp_scopes' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('META_WHATSAPP_SCOPES', 'whatsapp_business_management,whatsapp_business_messaging'))
        ))),
        // Extra ads permissions for "Connect Facebook Page" (e.g.
        // META_ADS_SCOPES=ads_management). Only list permissions the Meta app has
        // approved, otherwise Facebook rejects the whole login with "Invalid Scopes".
        'ads_scopes' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('META_ADS_SCOPES', ''))
        ))),
        // Meta Embedded Signup — the single "Connect with Meta" login that asks
        // for the WhatsApp Business number, the Facebook Pages (lead sync) and ads
        // management together. Configuration ID: Meta App Dashboard → WhatsApp →
        // Configuration → Embedded Signup. The app id / secret are META_APP_ID /
        // META_APP_SECRET (WHATIFY_WHATSAPP_* still work as a legacy fallback).
        'embedded_config_id' => env('META_EMBEDDED_CONFIG_ID') ?: env('WHATIFY_WHATSAPP_CONFIG_ID'),
        // Permissions the Embedded Signup asks for. Leave empty to use the
        // permission list of the Embedded Signup configuration itself (recommended);
        // set META_EMBEDDED_SCOPES only when the configuration does not already
        // cover Pages, leads and ads management.
        'embedded_scopes' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('META_EMBEDDED_SCOPES', ''))
        ))),
    ],

    'google_ads' => [
        // OAuth 2.0 client (Google Cloud Console > APIs & Services > Credentials)
        'client_id' => env('GOOGLE_ADS_CLIENT_ID'),
        'client_secret' => env('GOOGLE_ADS_CLIENT_SECRET'),
        // Google Ads API developer token (Google Ads manager account > API Center)
        'developer_token' => env('GOOGLE_ADS_DEVELOPER_TOKEN'),
        // Google Ads API versions sunset roughly 12 months after release; bump when needed.
        'api_version' => env('GOOGLE_ADS_API_VERSION') ?: 'v22',
        'base_url' => 'https://googleads.googleapis.com',
    ],

    'whatsapp' => [
        'wati_api_key' => env('WATI_API_KEY'),
        'wati_base_url' => env('WATI_BASE_URL'),
        'whatify_api_key' => env('WHATIFY_API_KEY'),
        'whatify_base_url' => env('WHATIFY_BASE_URL', 'https://whatify.in/api/v1/external'),
        'whatify_otp_template' => env('WHATIFY_OTP_TEMPLATE', 'lead_365_login'),
        'aisensy_api_key' => env('AISENSY_API_KEY'),
        'aisensy_project_id' => env('AISENSY_PROJECT_ID'),
        'aisensy_base_url' => env('AISENSY_BASE_URL', 'https://apis.aisensy.com/project-apis/v1'),
    ],

    'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Signup-journey WhatsApp automations (SuperAdmin)
    |--------------------------------------------------------------------------
    | Platform-level onboarding drip rules. Messages go out via the platform
    | Whatify account (whatsapp.whatify_api_key) — see App\Services\SignupAutomationService.
    */
    'signup_automation' => [
        'from_name' => env('APP_NAME', 'Lead365'),
        'trial_price' => 99,

        'events' => [
            'signup_completed' => [
                'label' => 'Signup completed',
                'description' => 'Payment verified and the organization + admin account were created.',
                'icon' => 'sparkles',
            ],
            'signup_abandoned' => [
                'label' => 'Signup abandoned',
                'description' => 'Step 1 was submitted but the trial was never paid for.',
                'icon' => 'clock',
            ],
            'trial_ending' => [
                'label' => 'Trial ending soon',
                'description' => 'The trial expires within the configured number of days.',
                'icon' => 'clock',
            ],
            'trial_expired' => [
                'label' => 'Trial expired',
                'description' => 'The trial ended without an upgrade.',
                'icon' => 'ban',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Integrations that can be switched on/off per plan (SuperAdmin > Plans)
    |--------------------------------------------------------------------------
    | A plan with no explicit selection (NULL) keeps access to every integration.
    */
    'plan_integrations' => [
        'meta' => ['label' => 'Meta (Facebook & Instagram) + Conversions API', 'icon' => 'facebook'],
        'google_ads' => ['label' => 'Google Ads + Offline Conversions', 'icon' => 'search'],
        'magicbricks' => ['label' => 'MagicBricks', 'icon' => 'building'],
        'justdial' => ['label' => 'JustDial', 'icon' => 'book-open'],
        'whatify' => ['label' => 'Whatify (WhatsApp)', 'icon' => 'phone'],
        'aisensy' => ['label' => 'AiSensy (WhatsApp)', 'icon' => 'circle'],
        'api' => ['label' => 'REST API, API tokens & outgoing webhooks (Zapier / Pabbly)', 'icon' => 'target'],
        // Paid add-on: also granted per organisation (Super Admin > Organizations > Add-ons)
        'whatsapp_ads' => ['label' => 'WhatsApp Ads add-on (click-to-WhatsApp campaign builder)', 'icon' => 'megaphone'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Add-ons — paid extras on top of any plan, enabled per organisation
    |--------------------------------------------------------------------------| Customers request the add-on from the restricted screen; the
    | Super Admin switches it on for that organisation once the charge is settled.
    */
    'addons' => [
        'whatsapp_ads' => [
            'label' => 'WhatsApp Ads',
            'price' => (float) env('WHATSAPP_ADS_ADDON_PRICE', 1999),
            'currency' => 'INR',
            'period' => 'month',
            'icon' => 'megaphone',
            'summary' => 'Create, publish and monitor click-to-WhatsApp ad campaigns from Lead365 — Normal, Video and Carousel formats with AI creative.',
            'features' => [
                'Ads Manager style campaign builder (Normal · Video · Carousel)',
                'AI-written ad copy and AI-generated images',
                'Publish, pause, resume and sync results from Meta',
                'Cost per conversation next to won deals',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Modules (what each workspace and each team member can use)
    |--------------------------------------------------------------------------
    | key => label, group (sales | operations | hr), icon (x-icon name), description,
    | roles = who gets it by default (admins always get every module),
    | nav = [route name, sidebar label] for the sidebar (null = no sidebar link),
    | status = live | soon (shown as roadmap, not usable) | app (mobile app feature).
    | Super admins switch modules off per organisation; workspace admins fine-tune
    | access per team member on Settings → Team access.
    */
    // Sidebar / Team access / Super Admin grouping — one place to rearrange the menu.
    // Recommended modules per industry (Settings > Business industry). "Apply" on the dashboard
    // switches the recommended modules on; it never switches anything off.
    'industry_modules' => [
        'real_estate' => ['leads', 'pipeline', 'follow-ups', 'calls', 'targets', 'documents', 'whatsapp-ads', 'tasks', 'meetings', 'projects'],
        'coaching' => ['leads', 'pipeline', 'follow-ups', 'calls', 'targets', 'documents', 'whatsapp-ads', 'campaigns', 'meetings', 'notes', 'hiring', 'hrms'],
        'healthcare' => ['leads', 'follow-ups', 'meetings', 'tasks', 'notes', 'documents', 'attendance', 'payroll', 'greetings'],
        'ecommerce' => ['leads', 'campaigns', 'whatsapp-ads', 'click-links', 'greetings', 'documents', 'targets', 'forms', 'widgets'],
        'b2b_services' => ['leads', 'pipeline', 'follow-ups', 'calls', 'targets', 'documents', 'projects', 'tasks', 'meetings', 'notes', 'automations'],
        'gym_fitness' => ['leads', 'follow-ups', 'targets', 'documents', 'greetings', 'attendance', 'hrms', 'campaigns'],
        'wedding_events' => ['leads', 'pipeline', 'follow-ups', 'meetings', 'projects', 'tasks', 'documents', 'greetings', 'service'],
        'home_services' => ['leads', 'service', 'tasks', 'documents', 'follow-ups', 'calls', 'attendance', 'greetings'],
        'digital_agency' => ['leads', 'pipeline', 'projects', 'tasks', 'documents', 'targets', 'notes', 'chat', 'automations'],
        'automobile' => ['leads', 'pipeline', 'follow-ups', 'service', 'documents', 'targets', 'attendance'],
        'insurance' => ['leads', 'pipeline', 'follow-ups', 'calls', 'targets', 'documents', 'greetings', 'automations'],
        'restaurant' => ['leads', 'campaigns', 'greetings', 'meetings', 'hrms', 'attendance', 'payroll'],
        'other' => ['leads', 'pipeline', 'follow-ups', 'tasks', 'documents', 'meetings'],
    ],

    // A module is a group of related features (e.g. Lead Management = Leads, Pipeline, Follow-ups...).
    // Pages shown directly in the sidebar (quick access). A string is a module key;
    // an array is a custom page — 'module' gates who sees it, 'match' is the route
    // pattern that highlights it. Every other module sits one click away under "More".
    'quick_nav' => [
        ['module' => 'leads', 'route' => 'leads.hot', 'label' => 'Hot leads', 'icon' => 'flame', 'key' => 'hot-leads', 'match' => ['leads.hot', 'leads.hot.*']],
    ],

    'menu_groups' => [
        // Order inside a branch = day-to-day usefulness: the core workflow first, then the
        // AI / automation accelerators, then planning and back-office tools.
        'sales' => ['label' => 'Lead Management', 'description' => 'Every lead, follow-up and deal in one place.', 'icon' => 'users', 'modules' => ['leads', 'pipeline', 'follow-ups', 'calls', 'bookings', 'ai-qualification', 'speed-to-lead', 'intent-signals', 'call-intelligence', 'ads-doctor', 'targets', 'documents', 'automations']],
        'messaging' => ['label' => 'WhatsApp & Campaigns', 'description' => 'WhatsApp inbox, campaigns and click-to-WhatsApp.', 'icon' => 'message-circle', 'modules' => ['whatsapp-lead-capture', 'click-links', 'whatsapp-flows', 'whatsapp-ads', 'campaigns', 'greetings']],
        'work' => ['label' => 'Work & Tasks', 'description' => 'Tasks, calendar, meetings and team work.', 'icon' => 'check-circle', 'modules' => ['tasks', 'calendar', 'meetings', 'notes', 'chat', 'projects', 'service']],
        'capture' => ['label' => 'Capture & Tools', 'description' => 'Forms, widgets, UTM and integrations.', 'icon' => 'plug', 'modules' => ['forms', 'widgets', 'utm', 'integrations']],
        'hr' => ['label' => 'HR & Staff', 'description' => 'Staff, attendance, payroll and hiring.', 'icon' => 'briefcase', 'modules' => ['hrms', 'payroll', 'hiring']],
    ],

    'modules' => [
        // Sales & engagement
        'ai-qualification' => ['label' => 'AI Qualification', 'group' => 'sales', 'icon' => 'sparkles', 'description' => 'Teach the AI your business: knowledge base, qualification questions, tone and handover, with a live simulator.', 'roles' => ['admin', 'manager'], 'nav' => ['ai-qualification.index', 'AI Agent'], 'status' => 'live'],
        'ads-doctor' => ['label' => 'Ads Doctor & Retargeting', 'group' => 'sales', 'icon' => 'shield', 'description' => 'Lead sync health monitor, junk shield, anti-waste audience exclusion, retargeting audiences and a weekly diagnosis that cuts ad spend waste.', 'roles' => ['admin', 'manager'], 'nav' => ['ads-doctor.index', 'Ads Doctor & Retargeting'], 'status' => 'live'],
        'bookings' => ['label' => 'Bookings & Payments', 'group' => 'sales', 'icon' => 'calendar-check', 'description' => 'One-tap booking inside WhatsApp, reminders and no-show recovery, advance / fee payment links with auto-reminders, and referral links after every won deal.', 'roles' => ['admin', 'manager'], 'nav' => ['bookings.index', 'Bookings & Payments'], 'status' => 'live'],
        'speed-to-lead' => ['label' => 'Speed-to-Lead & Routing', 'group' => 'sales', 'icon' => 'clock', 'description' => 'Escalation ladder from AI reply to rep, manager and owner, with smart assignment rules and team availability.', 'roles' => ['admin', 'manager'], 'nav' => ['speed-to-lead.index', 'Speed-to-Lead & Routing'], 'status' => 'live'],
        'intent-signals' => ['label' => 'Intent Signals', 'group' => 'sales', 'icon' => 'trending-up', 'description' => 'Completed flows, booked visits and budgets in chat move the lead score — with an editable rule book and a signal feed.', 'roles' => ['admin', 'manager'], 'nav' => ['intent-signals.index', 'Intent Signals'], 'status' => 'live'],
        'leads' => ['label' => 'Lead Management', 'group' => 'sales', 'icon' => 'users', 'description' => 'Capture, track, assign, follow up and nurture leads through your pipeline.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['leads.index', 'Leads'], 'status' => 'live'],
        'pipeline' => ['label' => 'Pipeline', 'group' => 'sales', 'icon' => 'pipeline', 'description' => 'Drag-and-drop deal pipeline with stage-wise value.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['pipeline.index', 'Pipeline'], 'status' => 'live'],
        'call-intelligence' => ['label' => 'Call Intelligence', 'group' => 'sales', 'icon' => 'mic', 'description' => 'Every recorded call becomes a transcript, an AI summary, commitments, objections and the next action — automatically.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['call-intelligence.index', 'Call Intelligence'], 'status' => 'live'],
        'calls' => ['label' => 'Call Tracking & Analyzer', 'group' => 'sales', 'icon' => 'phone', 'description' => 'Virtual numbers, call logs, recordings and call performance reports.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['calls.index', 'Call Tracking'], 'status' => 'live'],
        'call-recording' => ['label' => 'Call Recording (Android)', 'group' => 'sales', 'icon' => 'phone-call', 'description' => 'The Lead365 Android app auto-detects call recordings and attaches them to the lead.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => null, 'status' => 'app'],
        'whatsapp-flows' => ['label' => 'WhatsApp Flows', 'group' => 'messaging', 'icon' => 'workflow', 'description' => 'Native Meta forms inside WhatsApp — booking, price / EMI and eligibility forms built from a starter library, with responses captured as leads.', 'roles' => ['admin', 'manager'], 'nav' => ['whatsapp.flows.index', 'WhatsApp Flows'], 'status' => 'live'],
        'whatsapp-lead-capture' => ['label' => 'WhatsApp Lead Capture', 'group' => 'sales', 'icon' => 'whatsapp', 'description' => 'Every WhatsApp conversation becomes a lead automatically.', 'roles' => ['admin', 'manager'], 'nav' => ['whatsapp-business.index', 'WhatsApp Inbox'], 'status' => 'live'],
        'whatsapp-ads' => ['label' => 'Campaign & Channels · WhatsApp Ads', 'group' => 'sales', 'icon' => 'megaphone', 'description' => 'Click-to-WhatsApp campaigns built, published and monitored from the dashboard.', 'roles' => ['admin', 'manager'], 'nav' => ['whatsapp-ads.index', 'WhatsApp Campaigns'], 'status' => 'live'],
        'campaigns' => ['label' => 'Campaigns · Email, SMS & WhatsApp', 'group' => 'sales', 'icon' => 'send', 'description' => 'One message to a segment of leads over email, WhatsApp or SMS.', 'roles' => ['admin', 'manager'], 'nav' => ['campaigns.index', 'Bulk Campaigns'], 'status' => 'live'],
        'click-links' => ['label' => 'Click-to-WhatsApp Links', 'group' => 'sales', 'icon' => 'link', 'description' => 'wa.me links with UTM and click analytics.', 'roles' => ['admin', 'manager'], 'nav' => ['whatsapp-click-links.index', 'Click-to-WhatsApp Ads'], 'status' => 'live'],
        'automations' => ['label' => 'Boost Sales · Automations', 'group' => 'sales', 'icon' => 'bolt', 'description' => 'Route hot leads to the right salesperson automatically and trigger WhatsApp updates.', 'roles' => ['admin', 'manager'], 'nav' => ['automations.index', 'Automations'], 'status' => 'live'],
        'targets' => ['label' => 'Target Management', 'group' => 'sales', 'icon' => 'target', 'description' => 'Monthly deal, revenue and call targets per team member with live progress.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['targets.index', 'Targets'], 'status' => 'live'],
        'documents' => ['label' => 'Invoice & Quotation', 'group' => 'sales', 'icon' => 'file-spreadsheet', 'description' => 'GST and non-GST invoices and quotations with payments, reminders and WhatsApp sharing.', 'roles' => ['admin', 'manager'], 'nav' => ['sales-documents.index', 'Invoices & Quotes'], 'status' => 'live'],

        // Operations & projects
        'tasks' => ['label' => 'Task Management', 'group' => 'operations', 'icon' => 'check-circle', 'description' => 'Plan, delegate and monitor tasks for every lead and project.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['tasks.index', 'Tasks'], 'status' => 'live'],
        'calendar' => ['label' => 'Calendar', 'group' => 'operations', 'icon' => 'calendar', 'description' => 'Follow-ups, meetings and task deadlines in one calendar.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['calendar.index', 'Calendar'], 'status' => 'live'],
        'meetings' => ['label' => 'Reminders & Meetings', 'group' => 'operations', 'icon' => 'clock', 'description' => 'Schedule client meetings and reminders with notifications.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['meetings.index', 'Meetings & Reminders'], 'status' => 'live'],
        'follow-ups' => ['label' => 'Customer Reminders & Follow-ups', 'group' => 'operations', 'icon' => 'bell', 'description' => 'Never miss a follow-up: reminders per lead with outcomes.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['follow-ups.index', 'Follow-ups'], 'status' => 'live'],
        'notes' => ['label' => 'Notes Management', 'group' => 'operations', 'icon' => 'file', 'description' => 'Organise, pin and search notes across the team.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['notes.index', 'Notes'], 'status' => 'live'],
        'chat' => ['label' => 'Live Chat (Team)', 'group' => 'operations', 'icon' => 'message-circle', 'description' => 'Instant team chat for quick updates and collaboration.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['chat.index', 'Team Chat'], 'status' => 'live'],
        'projects' => ['label' => 'Project Management', 'group' => 'operations', 'icon' => 'layers', 'description' => 'Projects with tasks, progress and deadlines.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['projects.index', 'Projects'], 'status' => 'live'],
        'greetings' => ['label' => 'Greetings', 'group' => 'operations', 'icon' => 'heart', 'description' => 'Personalised festive and birthday greetings sent on WhatsApp.', 'roles' => ['admin', 'manager'], 'nav' => ['greetings.index', 'Greetings'], 'status' => 'live'],
        'service' => ['label' => 'Service Management', 'group' => 'operations', 'icon' => 'wrench', 'description' => 'Customer service jobs from intake to closure.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['service.index', 'Service Jobs'], 'status' => 'live'],
        'forms' => ['label' => 'Lead Forms', 'group' => 'operations', 'icon' => 'form', 'description' => 'Lead capture forms with notifications.', 'roles' => ['admin', 'manager'], 'nav' => ['forms.index', 'Lead Forms'], 'status' => 'live'],
        'widgets' => ['label' => 'Widgets', 'group' => 'operations', 'icon' => 'puzzle', 'description' => 'Chat and callback widgets for your website.', 'roles' => ['admin', 'manager'], 'nav' => ['widgets.index', 'Widgets'], 'status' => 'live'],
        'utm' => ['label' => 'UTM Tracker', 'group' => 'operations', 'icon' => 'chart', 'description' => 'Track which campaigns bring leads.', 'roles' => ['admin', 'manager'], 'nav' => ['utm-tracker.index', 'UTM Tracker'], 'status' => 'live'],
        'integrations' => ['label' => 'Integrations', 'group' => 'operations', 'icon' => 'plug', 'description' => 'Meta, Google Ads, WhatsApp Business, portals, API tokens and webhooks.', 'roles' => ['admin', 'manager'], 'nav' => ['api-tokens.index', 'Integrations'], 'status' => 'live'],

        // HR & workforce
        'hrms' => ['label' => 'HRMS · Staff Management', 'group' => 'hr', 'icon' => 'briefcase', 'description' => 'Staff profiles, attendance and leave in one place.', 'roles' => ['admin', 'manager'], 'nav' => ['hrms.index', 'Staff & Attendance'], 'status' => 'live'],
        'attendance' => ['label' => 'Face Attendance (App)', 'group' => 'hr', 'icon' => 'user-check', 'description' => 'AI face recognition with anti-spoofing and geo-fencing in the mobile app.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => null, 'status' => 'soon'],
        'payroll' => ['label' => 'Payroll Management', 'group' => 'hr', 'icon' => 'indian-rupee', 'description' => 'Monthly payroll from attendance and salary in a click.', 'roles' => ['admin'], 'nav' => ['payroll.index', 'Payroll'], 'status' => 'live'],
        'hiring' => ['label' => 'Hiring', 'group' => 'hr', 'icon' => 'user-plus', 'description' => 'Job postings and a candidate pipeline from application to offer.', 'roles' => ['admin', 'manager'], 'nav' => ['hiring.index', 'Hiring'], 'status' => 'live'],
        'field-tracking' => ['label' => 'Field Staff Tracking', 'group' => 'hr', 'icon' => 'pin', 'description' => 'Live GPS location, route history and task updates for field staff.', 'roles' => ['admin', 'manager'], 'nav' => null, 'status' => 'soon'],
        'monitoring' => ['label' => 'Employee Monitoring', 'group' => 'hr', 'icon' => 'monitor', 'description' => 'Daily activity, tasks and output tracking for the team.', 'roles' => ['admin', 'manager'], 'nav' => null, 'status' => 'soon'],
    ],

    'plans' => [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'leads_limit' => 100,
            'users_limit' => 1,
            'forms_limit' => 1,
            'widgets_limit' => 1,
            'meta_sync' => 'manual',
            'whatsapp' => false,
            'reports' => false,
        ],
        'starter' => [
            'name' => 'Starter',
            'price' => 799,
            'leads_limit' => 1000,
            'users_limit' => 3,
            'forms_limit' => 5,
            'widgets_limit' => 5,
            'meta_sync' => 'realtime',
            'whatsapp' => true,
            'reports' => true,
        ],
        'pro' => [
            'name' => 'Pro',
            'price' => 1999,
            'leads_limit' => 5000,
            'users_limit' => 10,
            'forms_limit' => -1,
            'widgets_limit' => -1,
            'meta_sync' => 'realtime',
            'whatsapp' => true,
            'reports' => true,
        ],
        'business' => [
            'name' => 'Business',
            'price' => 4999,
            'leads_limit' => -1,
            'users_limit' => 25,
            'forms_limit' => -1,
            'widgets_limit' => -1,
            'meta_sync' => 'realtime',
            'whatsapp' => true,
            'reports' => true,
        ],
    ],

    'industries' => [
        'real_estate' => 'Real Estate',
        'coaching' => 'Coaching / Education',
        'healthcare' => 'Clinic / Healthcare',
        'ecommerce' => 'E-Commerce / D2C',
        'b2b_services' => 'B2B Services',
        'gym_fitness' => 'Gym / Fitness',
        'wedding_events' => 'Wedding / Events',
        'home_services' => 'Home Services',
        'digital_agency' => 'Digital Agency',
        'automobile' => 'Automobile',
        'insurance' => 'Insurance / Finance',
        'restaurant' => 'Restaurant / Food',
        'other' => 'Other',
    ],

    /*
    |--------------------------------------------------------------------------
    | Industry vocabulary
    |--------------------------------------------------------------------------
    | What a business calls its appointments and upfront payments. Driven by
    | Organization.industry; an organisation admin can override the wording in
    | Settings → Business fields (stored in organizations.settings.industry).
    */
    'industry_vocabulary' => [
        'real_estate' => ['booking' => 'Site visit', 'payment' => 'Token', 'payment_long' => 'Token amount', 'customer' => 'Buyer'],
        'automobile' => ['booking' => 'Test drive', 'payment' => 'Booking amount', 'payment_long' => 'Booking amount', 'customer' => 'Buyer'],
        'healthcare' => ['booking' => 'Appointment', 'payment' => 'Consultation fee', 'payment_long' => 'Consultation fee', 'customer' => 'Patient'],
        'gym_fitness' => ['booking' => 'Trial session', 'payment' => 'Joining fee', 'payment_long' => 'Joining fee', 'customer' => 'Member'],
        'coaching' => ['booking' => 'Demo class', 'payment' => 'Registration fee', 'payment_long' => 'Registration fee', 'customer' => 'Student'],
        'wedding_events' => ['booking' => 'Consultation', 'payment' => 'Advance', 'payment_long' => 'Advance amount', 'customer' => 'Client'],
        'home_services' => ['booking' => 'Service visit', 'payment' => 'Advance', 'payment_long' => 'Advance amount', 'customer' => 'Customer'],
        'ecommerce' => ['booking' => 'Consultation', 'payment' => 'Advance', 'payment_long' => 'Advance amount', 'customer' => 'Customer'],
        'b2b_services' => ['booking' => 'Meeting', 'payment' => 'Advance', 'payment_long' => 'Advance amount', 'customer' => 'Client'],
        'digital_agency' => ['booking' => 'Discovery call', 'payment' => 'Advance', 'payment_long' => 'Advance amount', 'customer' => 'Client'],
        'insurance' => ['booking' => 'Appointment', 'payment' => 'Premium', 'payment_long' => 'Premium amount', 'customer' => 'Customer'],
        'restaurant' => ['booking' => 'Table reservation', 'payment' => 'Advance', 'payment_long' => 'Advance amount', 'customer' => 'Guest'],
        'other' => ['booking' => 'Appointment', 'payment' => 'Booking amount', 'payment_long' => 'Booking amount', 'customer' => 'Customer'],
    ],

    /*
    | Default lead fields per industry. Each field: key, label, type
    | (text | number | select | date | textarea | email | tel), options (for
    | select), required. Admins change, add, remove and reorder these in
    | Settings → Business fields; the result lives in organizations.settings.
    */
    'lead_field_presets' => [
        '*' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'preferred_time', 'label' => 'Best time to call', 'type' => 'select', 'options' => ['Morning', 'Afternoon', 'Evening'], 'required' => false],
            ['key' => 'message', 'label' => 'What the customer wants', 'type' => 'textarea', 'options' => [], 'required' => false],
        ],
        'real_estate' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'property_type', 'label' => 'Property type', 'type' => 'select', 'options' => ['Flat / Apartment', 'Plot', 'Villa', 'Office', 'Shop', 'Other'], 'required' => false],
            ['key' => 'bhk', 'label' => 'BHK / Size', 'type' => 'select', 'options' => ['1 BHK', '2 BHK', '3 BHK', '4+ BHK'], 'required' => false],
            ['key' => 'budget', 'label' => 'Budget', 'type' => 'select', 'options' => ['Under ₹50 Lakh', '₹50 Lakh – 1 Cr', '₹1 – 2 Cr', 'Above ₹2 Cr'], 'required' => false],
            ['key' => 'purpose', 'label' => 'Buying for', 'type' => 'select', 'options' => ['Self use', 'Investment'], 'required' => false],
            ['key' => 'timeline', 'label' => 'When do you plan to buy', 'type' => 'select', 'options' => ['Immediately', 'Within 3 months', 'Within 6 months', 'Exploring'], 'required' => false],
        ],
        'coaching' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'course', 'label' => 'Course interested in', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'class_mode', 'label' => 'Class mode', 'type' => 'select', 'options' => ['Online', 'Offline', 'Hybrid'], 'required' => false],
            ['key' => 'qualification', 'label' => 'Current qualification', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'batch_time', 'label' => 'Preferred batch time', 'type' => 'select', 'options' => ['Morning', 'Afternoon', 'Evening', 'Weekend'], 'required' => false],
        ],
        'healthcare' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'concern', 'label' => 'Concern / reason for visit', 'type' => 'textarea', 'options' => [], 'required' => false],
            ['key' => 'doctor', 'label' => 'Preferred doctor', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'appointment_date', 'label' => 'Preferred date', 'type' => 'date', 'options' => [], 'required' => false],
            ['key' => 'patient_name', 'label' => 'Patient name', 'type' => 'text', 'options' => [], 'required' => false],
        ],
        'gym_fitness' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'goal', 'label' => 'Fitness goal', 'type' => 'select', 'options' => ['Weight loss', 'Muscle gain', 'General fitness', 'Cross-fit'], 'required' => false],
            ['key' => 'plan', 'label' => 'Plan interested in', 'type' => 'select', 'options' => ['Monthly', 'Quarterly', 'Annual'], 'required' => false],
            ['key' => 'trial_date', 'label' => 'Preferred trial date', 'type' => 'date', 'options' => [], 'required' => false],
        ],
        'wedding_events' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'event_type', 'label' => 'Event type', 'type' => 'select', 'options' => ['Wedding', 'Engagement', 'Birthday', 'Corporate', 'Other'], 'required' => false],
            ['key' => 'event_date', 'label' => 'Event date', 'type' => 'date', 'options' => [], 'required' => false],
            ['key' => 'guests', 'label' => 'Guest count', 'type' => 'number', 'options' => [], 'required' => false],
            ['key' => 'budget', 'label' => 'Budget', 'type' => 'select', 'options' => ['Under ₹1 Lakh', '₹1 – 5 Lakh', '₹5 – 15 Lakh', 'Above ₹15 Lakh'], 'required' => false],
        ],
        'home_services' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'service', 'label' => 'Service needed', 'type' => 'select', 'options' => ['Cleaning', 'Pest control', 'Plumbing', 'Electrical', 'Appliance repair', 'Other'], 'required' => false],
            ['key' => 'service_date', 'label' => 'Preferred date', 'type' => 'date', 'options' => [], 'required' => false],
            ['key' => 'address', 'label' => 'Service address', 'type' => 'textarea', 'options' => [], 'required' => false],
        ],
        'ecommerce' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'product', 'label' => 'Product interested in', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'size_variant', 'label' => 'Size / variant', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'quantity', 'label' => 'Quantity', 'type' => 'number', 'options' => [], 'required' => false],
        ],
        'b2b_services' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'company', 'label' => 'Company', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'designation', 'label' => 'Designation', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'team_size', 'label' => 'Team size', 'type' => 'select', 'options' => ['1 – 10', '11 – 50', '51 – 200', '200+'], 'required' => false],
            ['key' => 'requirement', 'label' => 'Requirement', 'type' => 'textarea', 'options' => [], 'required' => false],
        ],
        'digital_agency' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'company', 'label' => 'Company / brand', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'service_needed', 'label' => 'Service needed', 'type' => 'select', 'options' => ['Website', 'SEO', 'Social media', 'Ads', 'Branding', 'Other'], 'required' => false],
            ['key' => 'website', 'label' => 'Current website', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'monthly_budget', 'label' => 'Monthly budget', 'type' => 'select', 'options' => ['Under ₹25k', '₹25k – 1 Lakh', '₹1 – 5 Lakh', 'Above ₹5 Lakh'], 'required' => false],
        ],
        'automobile' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'model', 'label' => 'Model interested in', 'type' => 'text', 'options' => [], 'required' => false],
            ['key' => 'fuel', 'label' => 'Fuel type', 'type' => 'select', 'options' => ['Petrol', 'Diesel', 'Electric', 'Any'], 'required' => false],
            ['key' => 'exchange', 'label' => 'Exchange old vehicle', 'type' => 'select', 'options' => ['Yes', 'No'], 'required' => false],
            ['key' => 'test_drive_date', 'label' => 'Preferred test-drive date', 'type' => 'date', 'options' => [], 'required' => false],
        ],
        'insurance' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'product', 'label' => 'Product', 'type' => 'select', 'options' => ['Term life', 'Health', 'Motor', 'Travel', 'Investment'], 'required' => false],
            ['key' => 'age', 'label' => 'Age', 'type' => 'number', 'options' => [], 'required' => false],
            ['key' => 'annual_income', 'label' => 'Annual income', 'type' => 'select', 'options' => ['Under ₹5 Lakh', '₹5 – 10 Lakh', '₹10 – 25 Lakh', 'Above ₹25 Lakh'], 'required' => false],
        ],
        'restaurant' => [
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'text', 'options' => [], 'required' => false, 'core' => true],
            ['key' => 'guests', 'label' => 'Guests', 'type' => 'number', 'options' => [], 'required' => false],
            ['key' => 'reservation_date', 'label' => 'Date', 'type' => 'date', 'options' => [], 'required' => false],
            ['key' => 'reservation_time', 'label' => 'Time', 'type' => 'select', 'options' => ['Lunch', 'Dinner'], 'required' => false],
            ['key' => 'occasion', 'label' => 'Occasion', 'type' => 'text', 'options' => [], 'required' => false],
        ],
    ],

    /*
    | Intent signal library. key => [label, default points, description, industries]
    | ('*' = every industry). Keys used by the app (brochure_clicked, visit_booked,
    | budget_stated …) keep their key but get industry-neutral labels.
    */
    'intent_signal_library' => [
        'pricing_page_viewed' => ['Pricing page viewed', 10, 'Visitor opened the pricing / packages page on the website.', '*'],
        'pricing_revisit' => ['Pricing page revisit (2nd visit in 24h)', 10, 'Same visitor came back to pricing within a day.', '*'],
        'brochure_clicked' => ['Brochure / catalogue opened', 10, 'Opened the brochure, catalogue or services PDF.', '*'],
        'price_list_downloaded' => ['Price list / rate card downloaded', 15, 'Downloaded the price list or rate card.', '*'],
        'video_watched' => ['Video watched 80%+', 15, 'Watched most of a product, tour or explainer video.', '*'],
        'flow_completed' => ['Qualifying flow completed', 15, 'Answered a WhatsApp flow (price, EMI, quote or eligibility).', '*'],
        'visit_booked' => ['Appointment / visit booked', 15, 'Booked a slot — site visit, test drive, demo class or consultation.', '*'],
        'budget_stated' => ['Budget stated in AI chat', 25, 'Told the AI assistant a budget or price range.', '*'],
        'breakup_reply' => ['Replied after breakup message', 20, 'Answered the \"Shall I close this?\" message — still interested.', '*'],
        'quote_requested' => ['Quote / estimate requested', 20, 'Asked for a price or estimate.', ['real_estate', 'home_services', 'b2b_services', 'digital_agency', 'wedding_events', 'automobile']],
        'appointment_requested' => ['Appointment requested', 20, 'Asked to meet, consult or get a call back.', ['healthcare', 'home_services', 'insurance', 'gym_fitness', 'coaching']],
        'demo_requested' => ['Demo / consultation requested', 20, 'Asked for a demo, trial or discovery call.', ['coaching', 'b2b_services', 'digital_agency', 'home_services']],
        'site_visit_requested' => ['Site visit requested', 25, 'Asked to visit a property or project.', ['real_estate']],
        'emi_calculator_used' => ['EMI calculator used', 15, 'Used the EMI or loan calculator.', ['real_estate', 'automobile', 'insurance']],
        'test_drive_requested' => ['Test drive requested', 25, 'Asked for a test drive.', ['automobile']],
        'plan_compared' => ['Plans / packages compared', 15, 'Compared two or more plans or packages.', ['coaching', 'gym_fitness', 'insurance', 'b2b_services', 'digital_agency']],
        'trial_requested' => ['Free trial requested', 20, 'Asked for a free trial or demo session.', ['gym_fitness', 'coaching', 'digital_agency']],
        'cart_abandoned' => ['Cart abandoned', 10, 'Added to cart but did not check out.', ['ecommerce']],
        'wishlist_added' => ['Added to wishlist / enquiry', 5, 'Saved a product for later.', ['ecommerce']],
        'menu_viewed' => ['Menu viewed', 5, 'Looked at the menu.', ['restaurant']],
        'table_reserved' => ['Table reserved', 15, 'Reserved a table or asked for a booking.', ['restaurant']],
        'policy_compared' => ['Policies compared', 15, 'Compared insurance plans.', ['insurance']],
        'out_of_area' => ['Outside service area', -20, 'The lead is in a city or area the business does not serve.', '*'],
        'invalid_number' => ['Wrong / invalid number', -40, 'The phone number is invalid or unreachable.', '*'],
        'not_interested' => ['Said "not interested"', -30, 'Explicitly said they are not interested.', '*'],
        'opt_out' => ['Asked to stop messages', -50, 'Replied STOP / asked not to be contacted.', '*'],
    ],

    /* Industry presets: which library signals an organisation starts with (order matters). */
    'intent_signal_presets' => [
        '*' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'price_list_downloaded', 'video_watched', 'flow_completed', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'real_estate' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'price_list_downloaded', 'video_watched', 'emi_calculator_used', 'site_visit_requested', 'visit_booked', 'budget_stated', 'quote_requested', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'automobile' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'price_list_downloaded', 'video_watched', 'emi_calculator_used', 'test_drive_requested', 'visit_booked', 'budget_stated', 'quote_requested', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'healthcare' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'appointment_requested', 'visit_booked', 'breakup_reply', 'invalid_number', 'opt_out'],
        'gym_fitness' => ['pricing_page_viewed', 'pricing_revisit', 'plan_compared', 'trial_requested', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'coaching' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'plan_compared', 'demo_requested', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'wedding_events' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'appointment_requested', 'visit_booked', 'budget_stated', 'quote_requested', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'home_services' => ['pricing_page_viewed', 'pricing_revisit', 'flow_completed', 'quote_requested', 'appointment_requested', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'ecommerce' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'cart_abandoned', 'wishlist_added', 'flow_completed', 'budget_stated', 'breakup_reply', 'invalid_number', 'opt_out'],
        'b2b_services' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'plan_compared', 'quote_requested', 'demo_requested', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'digital_agency' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'plan_compared', 'quote_requested', 'demo_requested', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'insurance' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'policy_compared', 'appointment_requested', 'visit_booked', 'budget_stated', 'breakup_reply', 'invalid_number', 'opt_out'],
        'restaurant' => ['pricing_page_viewed', 'menu_viewed', 'flow_completed', 'table_reserved', 'visit_booked', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
        'other' => ['pricing_page_viewed', 'pricing_revisit', 'brochure_clicked', 'video_watched', 'flow_completed', 'visit_booked', 'budget_stated', 'breakup_reply', 'out_of_area', 'invalid_number', 'opt_out'],
    ],

    'pipeline_templates' => [
        'real_estate' => [
            ['name' => 'New Lead', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Site Visit Scheduled', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Site Visited', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Negotiation', 'color' => '#EC4899', 'position' => 4],
            ['name' => 'Booking Done', 'color' => '#10B981', 'position' => 5, 'is_won' => true],
            ['name' => 'Lost', 'color' => '#EF4444', 'position' => 6, 'is_lost' => true],
        ],
        'coaching' => [
            ['name' => 'New Enquiry', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Demo Scheduled', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Demo Done', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Fee Discussion', 'color' => '#EC4899', 'position' => 4],
            ['name' => 'Enrolled', 'color' => '#10B981', 'position' => 5, 'is_won' => true],
            ['name' => 'Dropped', 'color' => '#EF4444', 'position' => 6, 'is_lost' => true],
        ],
        'healthcare' => [
            ['name' => 'New Patient Lead', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Appointment Booked', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Visited', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Treatment Started', 'color' => '#10B981', 'position' => 4],
            ['name' => 'Follow-up', 'color' => '#EC4899', 'position' => 5],
            ['name' => 'Completed', 'color' => '#10B981', 'position' => 6, 'is_won' => true],
            ['name' => 'Lost', 'color' => '#EF4444', 'position' => 7, 'is_lost' => true],
        ],
        'ecommerce' => [
            ['name' => 'New Lead', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Contacted', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Interested', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Order Placed', 'color' => '#10B981', 'position' => 4, 'is_won' => true],
            ['name' => 'Lost', 'color' => '#EF4444', 'position' => 5, 'is_lost' => true],
        ],
        'b2b_services' => [
            ['name' => 'New Lead', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Discovery Call', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Proposal Sent', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Negotiation', 'color' => '#EC4899', 'position' => 4],
            ['name' => 'Contract Signed', 'color' => '#10B981', 'position' => 5, 'is_won' => true],
            ['name' => 'Lost', 'color' => '#EF4444', 'position' => 6, 'is_lost' => true],
        ],
        'gym_fitness' => [
            ['name' => 'New Enquiry', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Trial Scheduled', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Trial Done', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Price Discussed', 'color' => '#EC4899', 'position' => 4],
            ['name' => 'Membership Bought', 'color' => '#10B981', 'position' => 5, 'is_won' => true],
            ['name' => 'Lost', 'color' => '#EF4444', 'position' => 6, 'is_lost' => true],
        ],
        'other' => [
            ['name' => 'New Lead', 'color' => '#3B82F6', 'position' => 1],
            ['name' => 'Contacted', 'color' => '#F59E0B', 'position' => 2],
            ['name' => 'Interested', 'color' => '#8B5CF6', 'position' => 3],
            ['name' => 'Proposal Sent', 'color' => '#EC4899', 'position' => 4],
            ['name' => 'Won', 'color' => '#10B981', 'position' => 5, 'is_won' => true],
            ['name' => 'Lost', 'color' => '#EF4444', 'position' => 6, 'is_lost' => true],
        ],
    ],
];