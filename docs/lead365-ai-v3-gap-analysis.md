# Lead365 AI V3 prototype — gap analysis (vs. current codebase)

Source: `docs/prototypes/Lead365_AI_UI_Prototype_V3.html` (sidebar: AI Inbox, Pipeline, AI Agent,
Smart Follow-ups, Ads Doctor, Speed-to-Lead, Bookings/EMI/Payments, Call Intelligence, WhatsApp Flows,
Retargeting Audiences, Intent Signals, Referrals & New Channels, Billing & AI Credits).

| Prototype module | Status in Lead365 today | What is needed |
|---|---|---|
| AI Inbox + Pipeline score pills | **Live** (hot-lead queue, AI drafts, `lead_score`, task 28) | Score pill on pipeline cards |
| AI Agent — Qualification Settings | **Built (batch 1, `eb161ca`)** — settings page, knowledge base, questions + starters, tone/handover, simulator. Previously: partial / unrouted: `AiAgentController` + views exist (prompt/provider/API-key builder) but no routes, no tables | New qualification-settings model (knowledge base, questions, tone/language, handover threshold, simulator) + routes + migrations |
| Smart Follow-ups (no-reply, no-show, revival, missed-call) | **Partial**: automations engine + signup journeys + DNP templates exist | Sequence templates (New Lead / No-show / Revival / DNP) as one-click presets |
| Ads & Campaigns + CAPI events | **Live** (Meta campaigns, CAPI, Google Ads tables) | nothing |
| WhatsApp Native WABA + templates | **Live** (task 26 Embedded Signup) | nothing |
| Ads Doctor (sync health, junk shield, anti-waste audience, pre-qualify form, weekly diagnosis) | **Built (batch 3, `7ef31d1`)** — Lead Sync Health Monitor (hourly schedule + owner alerts), Junk Shield (test numbers, velocity, duplicates, out-of-area → `LeadSpam` signal to Meta), Anti-Waste exclusion audience + 6 auto retargeting audiences synced to Meta, pre-qualified form guide, weekly diagnosis (`ads:doctor`). Previously: missing | Remaining: encrypted Meta Data Exchange for dynamic pre-qualification (optional) |
| Speed-to-Lead & Smart Routing | **Built (batch 2)** — escalation ladder (job-driven), smart assignment rules, availability, simulation. Previously: only round-robin. Remaining: Escalation job + rules + rep availability + settings UI |
| Bookings, EMI & Payments (one-tap booking, abandoned recovery, referral engine, EMI flow, payment recovery) | **Missing** (wallet + Razorpay exist) | Booking links, referral links/table, EMI flow, payment-link reminders |
| Call Intelligence (transcript → AI summary → next action) | **Missing** (`call_logs` + calls module exist) | Exotel/Knowlarity recording webhook, transcription, AI summary |
| WhatsApp Flows | **Built (batch 4)** — module routed (`whatsapp.flows.*`), tables `whatsapp_flows` / `whatsapp_flow_templates` / `whatsapp_flow_responses`, starter library (EMI Calculator, Site Visit Booking, Price Configurator, Demo Class, Clinic Appointment, Gym Trial Pass) compiled to Meta Flow JSON and seeded by migration / `whatsapp:flow-templates`; webhook stores `nfm_reply` responses and records a `flow_completed` intent signal (+15) on the matching lead; builder, publish, test send, sync from Meta. Previously: builder services + controller + views existed but unrouted, no tables | Remaining: encrypted Meta Data Exchange endpoint for live EMI / price totals inside the flow (today the result is replied in chat); Visit-booking flow → Booking record (next batch) |
| Auto Retargeting Audiences | **Built (batch 3, `7ef31d1`)** — rule-based audiences (pricing viewers, brochure clickers, visited-not-won, no-shows, breakup repliers, hot-not-won) with SHA-256 phone hashes synced to Meta custom audiences (`SyncAudiencesJob`, daily) | Remaining: website pixel events feed (pricing/brochure rules currently derive from intent signals) |
| Intent Signals | **Built (batch 1)** — signal log, editable rules, feed, simulator; folded into lead scoring. Previously partial: `LeadScoringService` scores; no signal log / rule editor | `lead_signals` table, rule settings, timeline feed |
| Referrals & New Channels | **Partial**: JustDial/MagicBricks mappers + Google Ads offline exist | Referral engine (links, leaderboard) |
| Billing & AI Credits | **Different model**: wallet (BYOK flat fee / token markup) | Decision needed: keep wallet vs credits |
