<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class FreeToolController extends Controller
{
    /**
     * Public, browser-first tools inspired by common lead-generation workflows.
     * Social lead viewers intentionally work from a user-provided CSV export:
     * this site does not request social-account credentials or claim a live API connection.
     */
    private const TOOLS = [
        'facebook-leads-viewer' => [
            'title' => 'Free Facebook Leads Viewer',
            'short_title' => 'Facebook Leads Viewer',
            'kind' => 'csv-viewer',
            'icon' => 'facebook',
            'category' => 'Lead management',
            'description' => 'Preview, search, and download a Facebook Lead Ads CSV export right in your browser.',
            'detail' => 'Upload a CSV you exported from Meta Lead Ads. Search the rows, inspect the fields, and save a filtered copy without sending the file to Lead365.',
            'meta_description' => 'View, search, and filter a Facebook Lead Ads CSV export in your browser with Lead365’s free, privacy-first lead viewer.',
            'platform' => 'Facebook / Meta',
            'filename' => 'facebook-leads.csv',
        ],
        'privacy-policy-generator' => [
            'title' => 'Free Privacy Policy Generator',
            'short_title' => 'Privacy Policy Generator',
            'kind' => 'privacy-policy',
            'icon' => '',
            'category' => 'Website essentials',
            'description' => 'Draft a clear privacy-policy template for a lead-generation website or ad form.',
            'detail' => 'Fill in your business details and describe the data you actually collect. Generate a policy draft you can review, copy, or save locally.',
            'meta_description' => 'Create a free privacy-policy draft for your lead-generation website. Edit the details, preview, copy, or download it in your browser.',
        ],
        'whatsapp-bulk-sender' => [
            'title' => 'Free WhatsApp Bulk Sender',
            'short_title' => 'WhatsApp Bulk Sender',
            'kind' => 'whatsapp-bulk-sender',
            'icon' => 'message-circle',
            'category' => 'WhatsApp tools',
            'description' => 'Prepare personal WhatsApp messages for a list of contacts and open each chat one at a time.',
            'detail' => 'Use a message template with a name token, add contacts, then open each conversation in WhatsApp for a manual review and send.',
            'meta_description' => 'Prepare personalised WhatsApp messages for multiple contacts. Open each chat individually and send manually—no automated bulk sending.',
        ],
        'whatsapp-without-saving-number' => [
            'title' => 'WhatsApp Message Without Saving a Number',
            'short_title' => 'WhatsApp Without Saving Number',
            'kind' => 'whatsapp-quick-message',
            'icon' => 'phone',
            'category' => 'WhatsApp tools',
            'description' => 'Start a WhatsApp chat with an international number without adding it to your contacts.',
            'detail' => 'Enter the recipient’s number with country code and compose a message. WhatsApp opens the chat so you can review and send it yourself.',
            'meta_description' => 'Open a WhatsApp chat without saving the phone number. Compose a message in your browser and send it yourself in WhatsApp.',
        ],
        'lead-capture-form' => [
            'title' => 'Free Lead Capture Form Builder',
            'short_title' => 'Lead Capture Form Builder',
            'kind' => 'lead-capture',
            'icon' => 'edit',
            'category' => 'Lead management',
            'description' => 'Design a simple lead form, preview it, and export copyable HTML for your website.',
            'detail' => 'Create a lightweight name, email, and phone form for a lead magnet. This tool generates a front-end form shell; connect it to your own endpoint to receive submissions.',
            'meta_description' => 'Design and preview a simple lead capture form, then copy or download the HTML. Connect the generated form to your own submission endpoint.',
        ],
        'linkedin-leads-viewer' => [
            'title' => 'Free LinkedIn Leads Viewer',
            'short_title' => 'LinkedIn Leads Viewer',
            'kind' => 'csv-viewer',
            'icon' => 'briefcase',
            'category' => 'Lead management',
            'description' => 'Preview, search, and download a LinkedIn Lead Gen Forms CSV export in your browser.',
            'detail' => 'Upload a CSV exported from LinkedIn Campaign Manager. Search and inspect the rows, then download the filtered results locally.',
            'meta_description' => 'View, search, and filter a LinkedIn Lead Gen Forms CSV export in your browser with Lead365’s free, privacy-first lead viewer.',
            'platform' => 'LinkedIn',
            'filename' => 'linkedin-leads.csv',
        ],
        'lead-distribution' => [
            'title' => 'Free Lead Distribution Tool',
            'short_title' => 'Lead Distribution Tool',
            'kind' => 'lead-distribution',
            'icon' => 'target',
            'category' => 'Lead management',
            'description' => 'Split a lead CSV across sales reps in round-robin order and download rep-specific files.',
            'detail' => 'Choose rep names and a CSV file. The browser assigns each row in turn and creates one downloadable CSV per rep, without uploading your data.',
            'meta_description' => 'Distribute a lead CSV round-robin across sales reps. Download rep-specific CSVs; files are processed in your browser only.',
        ],
        'whatsapp-auto-responder' => [
            'title' => 'Free WhatsApp Auto-Responder Rule Builder',
            'short_title' => 'WhatsApp Auto-Responder',
            'kind' => 'whatsapp-auto-responder',
            'icon' => 'workflow',
            'category' => 'WhatsApp tools',
            'description' => 'Draft keyword-based WhatsApp reply rules and preview the message they would produce.',
            'detail' => 'Create a local draft of trigger-and-reply rules, test the copy with a sample enquiry, and export the configuration as JSON.',
            'meta_description' => 'Draft and preview WhatsApp auto-responder rules in your browser. Export a JSON configuration draft; this tool does not connect to WhatsApp or send messages.',
        ],
    ];

    public function index(): View
    {
        $tools = self::TOOLS;

        return view('website.free-tools.index', compact('tools'));
    }

    public function show(string $tool): View
    {
        abort_unless(isset(self::TOOLS[$tool]), 404);

        $toolData = self::TOOLS[$tool];
        $toolData['slug'] = $tool;
        $relatedTools = collect(self::TOOLS)->except($tool)->take(3);

        return view('website.free-tools.show', compact('toolData', 'relatedTools'));
    }
}
