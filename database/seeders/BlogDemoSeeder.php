<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Database\Seeder;

class BlogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $leadManagement = BlogCategory::updateOrCreate(
            ['slug' => 'lead-management'],
            [
                'name' => 'Lead Management',
                'description' => 'How Indian businesses capture, track, and convert Meta Ad leads faster.',
                'meta_title' => 'Lead Management Articles — Lead365 Blog',
                'meta_description' => 'Guides on capturing, tracking, and converting Meta Ad leads for Indian businesses.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $automation = BlogCategory::updateOrCreate(
            ['slug' => 'automation'],
            [
                'name' => 'Automation',
                'description' => 'WhatsApp automation, integrations, and workflows that save your sales team time.',
                'meta_title' => 'Automation Articles — Lead365 Blog',
                'meta_description' => 'WhatsApp automation, Conversions API, call tracking, and CRM workflow guides.',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $posts = [
            [
                'slug' => '5-minute-rule-meta-lead-response-roi',
                'blog_category_id' => $leadManagement->id,
                'title' => 'The 5-Minute Rule: Why Fast Response to Meta Leads Drives ROI',
                'excerpt' => 'Studies on lead response time consistently show that businesses calling back within 5 minutes convert far more Meta Ad leads than those who wait hours. Here is how to build a 5-minute response habit without hiring more staff.',
                'is_featured' => true,
                'tags' => ['lead response time', 'meta ads', 'conversion rate'],
                'published_at' => now()->subDays(18),
                'body' => <<<'HTML'
<p>Most Indian businesses running Meta Ads lose the majority of their leads not because the ad was weak, but because nobody called the lead back fast enough. Lead response time is one of the most overlooked levers in Meta Ads ROI.</p>

<h2>Why response speed matters more than ad spend</h2>
<p>When someone fills out a Facebook or Instagram Lead Ad form, they are usually comparing two or three businesses at the same time. The first business to call back wins the conversation, and often the sale, regardless of price. A lead contacted within 5 minutes is dramatically more likely to convert than one contacted after an hour, and leads contacted after 24 hours rarely convert at all.</p>

<h2>Why most teams miss the 5-minute window</h2>
<ul>
<li>Leads sit in a CSV file that someone has to manually download from Meta Ads Manager.</li>
<li>The CSV gets forwarded on WhatsApp, and whoever sees it first has to claim it.</li>
<li>There is no clear owner, so leads get called twice or not at all.</li>
<li>Sales reps are on other calls or outside the office when leads arrive.</li>
</ul>

<h2>How to build a 5-minute response habit</h2>
<p>The fix is not "try harder" — it is removing the manual steps between a lead submitting a form and a salesperson knowing about it. A <a href="/features">CRM that syncs Meta Lead Ads in real time</a> and sends an instant WhatsApp or app notification the moment a lead arrives closes most of the gap automatically.</p>
<p>Pair that with round-robin assignment so every new lead has exactly one clear owner, and a simple pipeline stage like "New Lead" that stays visible until someone marks it as contacted. Teams that do this consistently reduce their average response time from hours to minutes without adding headcount.</p>

<h2>Measuring the impact</h2>
<p>Track two numbers every week: average time-to-first-contact, and conversion rate by response-time bucket (under 5 minutes, 5 to 60 minutes, over 1 hour). Most teams find the difference is large enough to justify fixing response time before spending more on ads.</p>

<p>Lead365 syncs Meta Lead Ads in real time and can get a business from signup to a fully working pipeline in about 15 minutes. See the <a href="/pricing">pricing</a> or <a href="/start-trial">start a trial</a> to test it against your own campaigns.</p>
HTML,
            ],
            [
                'slug' => 'whatsapp-automation-lead-follow-up-india',
                'blog_category_id' => $automation->id,
                'title' => 'WhatsApp Automation for Lead Follow-Up in India: A Practical Guide',
                'excerpt' => 'WhatsApp is the default channel Indian customers expect a reply on. Here is how to set up automated first replies, reminders, and follow-up sequences without sounding robotic.',
                'is_featured' => true,
                'tags' => ['whatsapp automation', 'follow-up', 'crm'],
                'published_at' => now()->subDays(11),
                'body' => <<<'HTML'
<p>For most Indian consumers, WhatsApp is the first place they expect a business to reply, not email and often not even a phone call. Businesses that automate the first WhatsApp reply while keeping the rest of the conversation human see noticeably better follow-up rates.</p>

<h2>What to automate, and what to leave to your team</h2>
<p>Automation works best for the parts of a conversation that are repetitive and time-sensitive: acknowledging a new enquiry, sending a brochure or price list, and reminding a lead about a scheduled call. It should not replace an actual salesperson for negotiation, objection handling, or closing — those still need a human.</p>

<h2>A simple automated sequence that works</h2>
<ol>
<li><strong>Instant acknowledgement</strong> — the moment a lead comes in from a Meta Ad, popup, or form, send a WhatsApp message confirming you received their enquiry.</li>
<li><strong>Assign an owner</strong> — round-robin the lead to an available agent so someone is accountable for the next step.</li>
<li><strong>Follow-up reminder</strong> — if the lead has not been contacted within a set window, create a follow-up task automatically instead of relying on someone to remember.</li>
<li><strong>Stage-based nudges</strong> — for leads sitting in "Interested" for more than a few days, trigger a reminder to the assigned agent.</li>
</ol>

<h2>Avoiding the "robotic" feeling</h2>
<p>The most common mistake is over-automating: sending too many auto-replies that feel like a bot, or using automation for the actual sales conversation. Keep the automated part short, honest about being automated where appropriate, and hand off to a real person quickly.</p>

<h2>Getting started</h2>
<p>Lead365's <a href="/features">automation workflows</a> handle WhatsApp auto-replies, round-robin assignment, and follow-up task creation directly inside the same <a href="/features">pipeline</a> your team already uses to track leads, so nothing lives in a separate tool. You can see how it fits your industry on the <a href="/industries">industries</a> page, or <a href="/start-trial">start a trial</a> to test it on real leads.</p>
HTML,
            ],
            [
                'slug' => 'meta-conversions-api-setup-india-facebook-lead-ads',
                'blog_category_id' => $automation->id,
                'title' => 'Meta Conversions API Setup Guide for Facebook Lead Ads in India',
                'excerpt' => 'Meta Conversions API sends server-side signals about which leads actually convert back to Facebook, helping the ad algorithm find more people like your best customers. Here is what it does and how to set it up.',
                'is_featured' => true,
                'tags' => ['conversions api', 'meta ads', 'cost per lead'],
                'published_at' => now()->subDays(7),
                'body' => <<<'HTML'
<p>Meta's ad algorithm optimizes campaigns based on the signals it receives. If Meta only knows that a form was submitted, it optimizes for form submissions, not for leads that actually became paying customers. Conversions API closes that gap by sending outcome data back to Meta.</p>

<h2>What Conversions API actually does</h2>
<p>Conversions API (CAPI) lets a business send events like "lead qualified", "appointment booked", or "deal won" directly from its server to Meta, in addition to the standard pixel or lead form data. Meta uses these signals to learn which kinds of people are more likely to become real customers, not just submit a form, and shifts ad delivery toward similar audiences.</p>

<h2>Why this matters for cost per lead</h2>
<p>Businesses that connect CAPI and consistently send back which leads converted typically see their cost per lead fall over 30 to 60 days, because the algorithm stops spending on audiences that only fill forms but never buy. Businesses that never send this feedback keep paying for the same lower-quality traffic indefinitely.</p>

<h2>What you need before setting it up</h2>
<ul>
<li>A Meta Business Manager account with access to the ad account and a connected Pixel or Dataset.</li>
<li>A way to map your CRM pipeline stages (for example, Won or Lost) to Meta standard events.</li>
<li>A process for hashing personally identifiable information (PII) like phone number or email before sending, since Meta requires this for matching.</li>
</ul>

<h2>How Lead365 handles this</h2>
<p>Lead365's <a href="/features">Conversions API integration</a> maps your pipeline stages to Meta events automatically, hashes PII with SHA-256 before sending, and lets you review which campaigns are actually producing paying customers rather than just form fills. This is one of the reasons customers featured on our <a href="/">homepage</a> report a meaningful drop in cost per lead within the first month.</p>

<p>If you are not sure whether your current setup sends conversion signals back to Meta, check your Events Manager in Meta Business Suite for a "Conversions API" connection, or <a href="/contact">contact us</a> and we can help you check.</p>
HTML,
            ],
            [
                'slug' => 'crm-call-tracking-exotel-knowlarity-india-guide',
                'blog_category_id' => $leadManagement->id,
                'title' => 'CRM Call Tracking with Exotel and Knowlarity: A Practical Guide',
                'excerpt' => 'Knowing which calls happened, how long they lasted, and what the outcome was is the difference between guessing and managing a sales team. Here is how call tracking with Exotel or Knowlarity fits into a CRM pipeline.',
                'is_featured' => false,
                'tags' => ['call tracking', 'exotel', 'knowlarity'],
                'published_at' => now()->subDays(3),
                'body' => <<<'HTML'
<p>Phone calls are still one of the highest-converting channels for Indian businesses, especially in real estate, healthcare, and education. But without call tracking, a sales manager has no reliable way to know whether a lead was actually called, how the conversation went, or why a deal was lost.</p>

<h2>What call tracking adds to a CRM pipeline</h2>
<p>Click-to-call integrations with providers like Exotel or Knowlarity let a salesperson call a lead directly from the CRM record, and automatically log the call duration, recording, and outcome against that lead. Instead of a manager asking "did you call this person," the call log answers the question.</p>

<h2>Key things to look for in a setup</h2>
<ul>
<li><strong>Click-to-call from the lead record</strong>, so agents are not switching between apps or dialing manually.</li>
<li><strong>Automatic call logging</strong>, including duration and timestamp, tied to the correct lead.</li>
<li><strong>Call recordings</strong> accessible from the CRM for quality checks and training.</li>
<li><strong>Missed call alerts</strong>, so an unanswered inbound call from a lead does not go unnoticed.</li>
</ul>

<h2>Why this matters for reporting</h2>
<p>Once calls are logged automatically, a sales manager can see call volume per agent, average response time by phone, and which leads were called but never followed up — all without asking the team to fill in a spreadsheet. This is usually the fastest way to spot leads that are falling through the cracks.</p>

<h2>Setting it up</h2>
<p>Lead365 integrates click-to-call and automatic logging with both <a href="/features">Exotel and Knowlarity</a> directly inside the same pipeline used for Meta leads, popups, and forms, so calls show up on the same lead timeline as everything else. See how this fits your business on the <a href="/industries">industries</a> page or <a href="/start-trial">start a ₹99 trial</a> to connect your number.</p>
HTML,
            ],
            [
                'slug' => 'facebook-lead-ads-vs-landing-page-forms-india',
                'blog_category_id' => $leadManagement->id,
                'title' => 'Facebook Lead Ads vs Landing Page Forms: Which Converts Better for Indian Businesses',
                'excerpt' => 'Meta Lead Ads fill up faster but often bring lower-intent leads, while landing page forms take more clicks but filter for intent. Here is how to decide which one fits your business, or how to run both well.',
                'is_featured' => false,
                'tags' => ['facebook lead ads', 'landing pages', 'lead quality'],
                'published_at' => now()->subDays(15),
                'body' => <<<'HTML'
<p>The two most common ways Indian businesses run Meta Ads are the native Lead Ads form (filled out without leaving Facebook or Instagram) and a landing page form (which sends the click to your own website). Both work, but they attract different kinds of leads.</p>

<h2>Why Lead Ads get more volume</h2>
<p>Native Lead Ads pre-fill a person's name and phone number from their Facebook profile, so submitting one takes a couple of taps. This lower friction usually means a lower cost per lead and a higher volume of form fills, especially on mobile, where most Indian traffic comes from.</p>

<h2>Why landing page forms often convert better</h2>
<p>A landing page form requires someone to leave the app, load a page, and manually type their details. That extra effort filters out casual browsers, so the leads that do come through tend to be more serious. A landing page also lets you explain pricing, show testimonials, or set expectations before someone submits, which Lead Ads cannot do.</p>

<h2>What actually decides lead quality</h2>
<ul>
<li>How fast the lead is contacted after submitting, regardless of which form was used.</li>
<li>Whether the ad creative and audience targeting attract the right kind of buyer.</li>
<li>Whether the offer (free consultation, price list, demo) matches what a serious buyer wants.</li>
</ul>
<p>In practice, response speed and audience targeting usually matter more than the form type itself. A landing page lead contacted after 3 hours often converts worse than a Lead Ad form contacted in 5 minutes.</p>

<h2>Running both without extra manual work</h2>
<p>Most established Indian advertisers run both: Lead Ads for volume and cheap top-of-funnel reach, and a landing page for a higher-intent, sales-ready audience. Lead365 syncs both sources — <a href="/features">Meta Lead Ads in real time and website popup or landing page forms</a> — into the same pipeline, so your team works from one lead list instead of checking Meta Ads Manager and a separate form tool.</p>

<p>See how lead capture works across sources on the <a href="/features">features</a> page, or <a href="/start-trial">start a ₹99 trial</a> to connect your own ad account.</p>
HTML,
            ],
            [
                'slug' => 'exit-intent-popup-widgets-that-convert-india',
                'blog_category_id' => $automation->id,
                'title' => 'Popup Widgets That Convert: Exit-Intent and Timed Popups Without Annoying Visitors',
                'excerpt' => 'Popups have a bad reputation because most are poorly timed. Used correctly, exit-intent and scroll-triggered popups can capture visitors who would otherwise leave without converting. Here is how to set them up well.',
                'is_featured' => false,
                'tags' => ['popup widgets', 'website leads', 'conversion rate'],
                'published_at' => now()->subDays(2),
                'body' => <<<'HTML'
<p>Popups get a bad name because most websites show them immediately on page load, before a visitor has even read anything. Timed and behavior-triggered popups work very differently, and can be one of the highest-converting lead sources on a website when used correctly.</p>

<h2>The three popup triggers worth using</h2>
<ul>
<li><strong>Exit-intent</strong> — appears the moment a visitor's cursor moves toward closing the tab or browser, catching someone who is about to leave anyway.</li>
<li><strong>Scroll-depth</strong> — appears after a visitor has scrolled 50 to 70 percent of a page, since they have already shown real interest.</li>
<li><strong>Time-delay</strong> — appears after 20 to 30 seconds on a page, long enough for a visitor to have actually read something.</li>
</ul>

<h2>What makes a popup annoying versus useful</h2>
<p>The difference is rarely the popup itself — it is the timing and the offer. A popup asking for a phone number the instant someone lands on a page feels intrusive. The same popup shown after a visitor scrolls through pricing or a product page, offering something specific like a free consultation or a downloadable price list, feels helpful instead of interruptive.</p>

<h2>What to ask for in the form</h2>
<p>Keep it short: name and phone number is usually enough for an Indian audience where WhatsApp follow-up is expected. Every additional field lowers completion rate. If you need more information, collect it in a follow-up conversation instead of the popup itself.</p>

<h2>Getting started</h2>
<p>Lead365's <a href="/features">popup widget builder</a> supports exit-intent, scroll, and time-delay triggers, and every submission drops straight into the same <a href="/features">pipeline</a> as your Meta Ad leads, so nothing needs to be exported or copied manually. See it in action on the <a href="/pricing">pricing</a> page or <a href="/start-trial">start a trial</a> to add a popup to your own site.</p>
HTML,
            ],
        ];

        foreach ($posts as $data) {
            BlogPost::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'blog_category_id' => $data['blog_category_id'],
                    'title' => $data['title'],
                    'excerpt' => $data['excerpt'],
                    'body' => $data['body'],
                    'status' => 'published',
                    'published_at' => $data['published_at'],
                    'is_featured' => $data['is_featured'],
                    'tags' => $data['tags'],
                    'author_name' => \App\Services\SeoService::DEFAULT_AUTHOR_NAME,
                ]
            );
        }
    }
}
