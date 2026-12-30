<?php

namespace Database\Seeders;

use App\Models\Addon;
use Illuminate\Database\Seeder;

/**
 * Default add-on marketplace catalogue. Prices are editable by the Super Admin
 * (Super Admin → Add-ons) — this only makes sure every add-on the product
 * can sell exists as a row. Re-running never overwrites a price the Super
 * Admin has changed: it only inserts missing keys.
 */
class AddonSeeder extends Seeder
{
    public function run(): void
    {
        $addons = [
            [
                'key' => 'whatsapp_ads',
                'gates_module' => 'whatsapp-ads',
                'name' => 'WhatsApp Ads',
                'tagline' => 'Run click-to-WhatsApp ads from Lead365',
                'description' => 'Create, publish and monitor click-to-WhatsApp ad campaigns from Lead365 — Normal, Video and Carousel formats with AI creative.',
                'price' => (float) env('WHATSAPP_ADS_ADDON_PRICE', 1999),
                'icon' => 'megaphone',
                'popular' => true,
                'features' => [
                    'Ads Manager style campaign builder (Normal · Video · Carousel)',
                    'AI-written ad copy and AI-generated images',
                    'Publish, pause, resume and sync results from Meta',
                    'Cost per conversation next to won deals',
                ],
                'sort_order' => 1,
            ],
            [
                'key' => 'ai_chat',
                'gates_module' => 'chat',
                'name' => 'AI Chat',
                'tagline' => 'An AI agent that answers and qualifies website chats 24×7',
                'description' => 'A trained AI agent answers website visitors in seconds, asks your qualification questions and books the lead into your pipeline — even at 2 am.',
                'price' => 999,
                'icon' => 'sparkles',
                'popular' => true,
                'features' => [
                    'AI replies trained on your brochures and price lists',
                    'Asks budget, timeline and intent questions automatically',
                    'Hands the conversation to a rep with a drafted reply',
                    'Every chat becomes a scored lead with a transcript',
                ],
                'sort_order' => 2,
            ],
            [
                'key' => 'ai_qualification',
                'gates_module' => 'ai-qualification',
                'name' => 'AI Qualification',
                'tagline' => 'Score and route every new lead automatically',
                'description' => 'The AI agent asks your qualification questions over WhatsApp, scores the answers and moves hot leads to the top of the queue.',
                'price' => 1499,
                'icon' => 'target',
                'features' => [
                    'Custom qualification question sets',
                    'Hot / Warm / Cold scoring with reasons',
                    'Auto-assignment to the right rep',
                    'Rejection and spam handling',
                ],
                'sort_order' => 3,
            ],
            [
                'key' => 'call_intelligence',
                'gates_module' => 'call-intelligence',
                'name' => 'Call Intelligence',
                'tagline' => 'Record, transcribe and analyse every sales call',
                'description' => 'Call recordings turn into transcripts, summaries and next-step suggestions — with talk-time and objection insights per rep.',
                'price' => 1999,
                'icon' => 'phone-call',
                'features' => [
                    'Call recording and transcription',
                    'AI summary and suggested next step on every lead',
                    'Objection and keyword detection',
                    'Rep talk-time dashboard',
                ],
                'sort_order' => 4,
            ],
            [
                'key' => 'speed_to_lead',
                'gates_module' => 'speed-to-lead',
                'name' => 'Speed-to-Lead',
                'tagline' => 'Reply to every new lead in under a minute',
                'description' => 'The moment a lead arrives, Speed-to-Lead starts a WhatsApp conversation, an instant call task and an escalation if nobody picks up.',
                'price' => 999,
                'icon' => 'bolt',
                'features' => [
                    'Instant WhatsApp first-touch message',
                    'Auto call task for the assigned rep',
                    'Escalation to the manager when a lead is untouched',
                    'Response-time reports',
                ],
                'sort_order' => 5,
            ],
            [
                'key' => 'whatsapp_flows',
                'gates_module' => 'whatsapp-flows',
                'name' => 'WhatsApp Flows',
                'tagline' => 'Build forms and guided conversations inside WhatsApp',
                'description' => 'Design WhatsApp Flows — forms, qualifiers and booking journeys — that run inside the chat and write answers straight onto the lead.',
                'price' => 1499,
                'icon' => 'layers',
                'features' => [
                    'Visual flow builder for WhatsApp',
                    'Answers saved to lead fields automatically',
                    'Booking and payment steps inside the chat',
                    'Flow completion analytics',
                ],
                'sort_order' => 6,
            ],
        ];

        foreach ($addons as $row) {
            Addon::firstOrCreate(['key' => $row['key']], $row + ['status' => 'live', 'currency' => 'INR', 'period' => 'month']);
        }
    }
}
