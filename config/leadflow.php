<?php

return [
    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'verify_token' => env('META_VERIFY_TOKEN'),
        'api_version' => env('META_API_VERSION') ?: 'v21.0',
        'base_url' => 'https://graph.facebook.com',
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
        'leads',
        'pipeline',
        'whatsapp-lead-capture',
        'follow-ups',
        'tasks',
        'calendar',
        'automations',
        'campaigns',
        'forms',
    ],

    'menu_groups' => [
        'sales' => ['label' => 'Lead Management', 'description' => 'Every lead, follow-up and deal in one place.', 'icon' => 'users', 'modules' => ['ai-qualification', 'speed-to-lead', 'bookings', 'intent-signals', 'ads-doctor', 'leads', 'pipeline', 'follow-ups', 'calls', 'call-intelligence', 'targets', 'documents', 'automations']],
        'messaging' => ['label' => 'WhatsApp & Campaigns', 'description' => 'WhatsApp inbox, campaigns and click-to-WhatsApp.', 'icon' => 'message-circle', 'modules' => ['whatsapp-lead-capture', 'whatsapp-flows', 'whatsapp-ads', 'campaigns', 'click-links', 'greetings']],
        'work' => ['label' => 'Work & Tasks', 'description' => 'Tasks, calendar, meetings and team work.', 'icon' => 'check-circle', 'modules' => ['tasks', 'calendar', 'meetings', 'notes', 'chat', 'projects', 'service']],
        'capture' => ['label' => 'Capture & Tools', 'description' => 'Forms, widgets, UTM and integrations.', 'icon' => 'plug', 'modules' => ['forms', 'widgets', 'utm', 'integrations']],
        'hr' => ['label' => 'HR & Staff', 'description' => 'Staff, attendance, payroll and hiring.', 'icon' => 'briefcase', 'modules' => ['hrms', 'payroll', 'hiring']],
    ],

    'modules' => [
        // Sales & engagement
        'ai-qualification' => ['label' => 'AI Qualification', 'group' => 'sales', 'icon' => 'sparkles', 'description' => 'Teach the AI your business: knowledge base, qualification questions, tone and handover, with a live simulator.', 'roles' => ['admin', 'manager'], 'nav' => ['ai-qualification.index', 'AI Agent'], 'status' => 'live'],
        'ads-doctor' => ['label' => 'Ads Doctor & Retargeting', 'group' => 'sales', 'icon' => 'shield', 'description' => 'Lead sync health monitor, junk shield, anti-waste audience exclusion, retargeting audiences and a weekly diagnosis that cuts ad spend waste.', 'roles' => ['admin', 'manager'], 'nav' => ['ads-doctor.index', 'Ads Doctor & Retargeting'], 'status' => 'live'],
        'bookings' => ['label' => 'Bookings, EMI & Payments', 'group' => 'sales', 'icon' => 'calendar-check', 'description' => 'One-tap booking inside WhatsApp, reminders and no-show recovery, token / fee payment links with auto-reminders, and referral links after every won deal.', 'roles' => ['admin', 'manager'], 'nav' => ['bookings.index', 'Bookings & Payments'], 'status' => 'live'],
        'speed-to-lead' => ['label' => 'Speed-to-Lead & Routing', 'group' => 'sales', 'icon' => 'clock', 'description' => 'Escalation ladder from AI reply to rep, manager and owner, with smart assignment rules and team availability.', 'roles' => ['admin', 'manager'], 'nav' => ['speed-to-lead.index', 'Speed-to-Lead & Routing'], 'status' => 'live'],
        'intent-signals' => ['label' => 'Intent Signals', 'group' => 'sales', 'icon' => 'trending-up', 'description' => 'Every click, download and reply moves the lead score — with an editable rule book and a signal feed.', 'roles' => ['admin', 'manager'], 'nav' => ['intent-signals.index', 'Intent Signals'], 'status' => 'live'],
        'leads' => ['label' => 'Lead Management', 'group' => 'sales', 'icon' => 'users', 'description' => 'Capture, track, assign, follow up and nurture leads through your pipeline.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['leads.index', 'Leads'], 'status' => 'live'],
        'pipeline' => ['label' => 'Pipeline', 'group' => 'sales', 'icon' => 'pipeline', 'description' => 'Drag-and-drop deal pipeline with stage-wise value.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['pipeline.index', 'Pipeline'], 'status' => 'live'],
        'call-intelligence' => ['label' => 'Call Intelligence', 'group' => 'sales', 'icon' => 'mic', 'description' => 'Every recorded call becomes a transcript, an AI summary, commitments, objections and the next action — automatically.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['call-intelligence.index', 'Call Intelligence'], 'status' => 'live'],
        'calls' => ['label' => 'Call Tracking & Analyzer', 'group' => 'sales', 'icon' => 'phone', 'description' => 'Virtual numbers, call logs, recordings and call performance reports.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => ['calls.index', 'Call Tracking'], 'status' => 'live'],
        'call-recording' => ['label' => 'Call Recording (Android)', 'group' => 'sales', 'icon' => 'phone-call', 'description' => 'The Lead365 Android app auto-detects call recordings and attaches them to the lead.', 'roles' => ['admin', 'manager', 'agent'], 'nav' => null, 'status' => 'app'],
        'whatsapp-flows' => ['label' => 'WhatsApp Flows', 'group' => 'messaging', 'icon' => 'workflow', 'description' => 'Native Meta forms inside WhatsApp — EMI calculator, visit booking and price configurator built from a starter library, with responses captured as leads.', 'roles' => ['admin', 'manager'], 'nav' => ['whatsapp.flows.index', 'WhatsApp Flows'], 'status' => 'live'],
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