<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\WebsiteCustomerStory;
use Illuminate\View\View;

class MarketingPagesController extends Controller
{
    private const USE_CASES = [
        'facebook-lead-ads' => [
            'title' => 'Facebook & Instagram Lead Ads',
            'icon' => 'megaphone',
            'summary' => 'Bring Meta instant-form leads into one pipeline with campaign context, assignment, and follow-up in view.',
            'details' => 'Connect supported Meta Lead Ads sources to sync enquiries into Lead365. Keep the form and campaign details alongside each lead so a sales rep can respond with context.',
            'points' => ['Meta lead capture and sync', 'Campaign and source context', 'Team assignment and follow-up'],
        ],
        'tiktok-lead-generation' => [
            'title' => 'TikTok Lead Generation',
            'icon' => 'monitor',
            'summary' => 'Route TikTok campaign enquiries into your sales workflow using a connected form or supported webhook.',
            'details' => 'Use a Lead365 form or connect a supported webhook workflow to collect campaign enquiries. Availability depends on the connector and permissions configured for your account.',
            'points' => ['Landing-page and form capture', 'Webhook-based lead routing', 'A shared sales pipeline'],
        ],
        'wordpress-website' => [
            'title' => 'WordPress Website Leads',
            'icon' => 'globe',
            'summary' => 'Capture visitor enquiries from WordPress pages with embeddable forms and widgets.',
            'details' => 'Add a Lead365 form or website widget to a WordPress page, then keep submitted enquiries with the rest of your sales pipeline.',
            'points' => ['Embeddable lead forms', 'Website widgets and popups', 'Source-aware follow-up'],
        ],
        'clickfunnels' => [
            'title' => 'ClickFunnels Leads',
            'icon' => 'target',
            'summary' => 'Connect funnel enquiries to your sales process instead of leaving them in a separate spreadsheet.',
            'details' => 'Route funnel submissions through a supported webhook or use a Lead365 form in your landing-page flow. Check your workspace integrations for the connector options available to your plan.',
            'points' => ['Form and webhook capture', 'Lead ownership and status', 'Follow-up reminders'],
        ],
        'linkedin-lead-generation' => [
            'title' => 'LinkedIn Lead Gen Forms',
            'icon' => 'briefcase',
            'summary' => 'Bring professional-network campaign enquiries into a consistent pipeline using supported imports or webhooks.',
            'details' => 'Use a supported connector, webhook, or CSV import to bring LinkedIn Lead Gen enquiries into Lead365. Direct availability depends on the integrations configured for your account.',
            'points' => ['Import or webhook-based capture', 'One place for lead ownership', 'Follow-up tracking'],
        ],
        'crm' => [
            'title' => 'CRM for Lead365 Teams',
            'icon' => 'chart',
            'summary' => 'Keep people, pipeline stages, activity, and next steps connected in one CRM workspace.',
            'details' => 'Lead365 brings new enquiries and sales activity into a shared CRM workflow for small teams that need a clear view of who owns each lead and what happens next.',
            'points' => ['Visual lead pipeline', 'Team assignment', 'Activity and follow-up history'],
        ],
        'whatsapp-crm' => [
            'title' => 'WhatsApp CRM',
            'icon' => 'message-circle',
            'summary' => 'Connect WhatsApp enquiries with the campaign source and lead record that your team uses to follow up.',
            'details' => 'Create trackable click-to-chat links, capture source and UTM context, and keep WhatsApp-originated enquiries associated with lead records. Messaging still follows the WhatsApp account and consent settings you configure.',
            'points' => ['Trackable WhatsApp links', 'Campaign and UTM attribution', 'Lead capture and follow-up'],
        ],
        'automatic-lead-distribution' => [
            'title' => 'Automatic Lead Distribution',
            'icon' => 'workflow',
            'summary' => 'Route new leads to the right sales owner and keep the assignment visible to the team.',
            'details' => 'Use Lead365 assignment and automation settings to move enquiries to the right people. For a quick, local CSV split, try the free Lead Distribution Tool.',
            'points' => ['Lead assignment rules', 'Round-robin workflows', 'Rep-ready CSV distribution'],
        ],
    ];

    private const WHATSAPP_AUTOMATIONS = [
        'auto-responder' => [
            'title' => 'WhatsApp Auto-Responder',
            'icon' => 'workflow',
            'summary' => 'Prepare consistent first replies for common enquiry types and test the wording before you use it.',
            'details' => 'Draft simple trigger-and-reply rules for common enquiries. The public free tool creates and tests a configuration draft locally; it does not connect to a WhatsApp account or send messages.',
            'points' => ['Draft keyword or new-enquiry triggers', 'Preview personalised message copy', 'Export a JSON configuration draft'],
            'tool' => 'whatsapp-auto-responder',
        ],
        'campaigns' => [
            'title' => 'WhatsApp Campaigns',
            'icon' => 'mail',
            'summary' => 'Plan consent-aware WhatsApp campaign workflows for the leads and customers your team is allowed to contact.',
            'details' => 'Lead365 includes campaign workflows for connected accounts. Use approved WhatsApp Business channels, respect opt-in and template rules, and review audience and message content before launching.',
            'points' => ['Campaign planning and audience selection', 'Approved account and template workflows', 'Delivery and response visibility'],
            'tool' => 'whatsapp-bulk-sender',
        ],
        'chat-monitoring' => [
            'title' => 'WhatsApp Chat Monitoring',
            'icon' => 'eye',
            'summary' => 'Give a team an operational view of conversations and next steps without turning private chats into ad metrics.',
            'details' => 'Use the Lead365 inbox and activity tools available in your workspace to manage connected conversations, ownership, and follow-up. Access is controlled by account permissions and connected-number setup.',
            'points' => ['Shared conversation workflow', 'Conversation ownership and status', 'Follow-up visibility for the team'],
            'tool' => 'whatsapp-without-saving-number',
        ],
    ];

    public function useCases(): View
    {
        $useCases = self::USE_CASES;

        return view('website.use-cases.index', compact('useCases'));
    }

    public function whatsappAutomations(): View
    {
        $automations = self::WHATSAPP_AUTOMATIONS;

        return view('website.whatsapp-automations.index', compact('automations'));
    }

    public function whatsappAutomation(string $automation): View
    {
        abort_unless(isset(self::WHATSAPP_AUTOMATIONS[$automation]), 404);

        $automationData = self::WHATSAPP_AUTOMATIONS[$automation];
        $automationData['slug'] = $automation;
        $relatedAutomations = collect(self::WHATSAPP_AUTOMATIONS)->except($automation);

        return view('website.whatsapp-automations.show', compact('automationData', 'relatedAutomations'));
    }

    public function reviews(): View
    {
        $stories = WebsiteCustomerStory::published()->get();

        return view('website.reviews', compact('stories'));
    }

    public function careers(): View
    {
        return view('website.careers');
    }

    public function help(): View
    {
        return view('website.help');
    }
}
