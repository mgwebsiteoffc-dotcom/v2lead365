# AI qualification — use cases

How the WhatsApp AI qualifies a new lead, with sample chats for each industry. Each case
lists the starter questions the lead sees, what is saved on the lead, and when a human takes over.
Source of truth for the questions: `app/Support/AiQualificationSettingsStarter.php`.
Automated checks for the capture rules: `tests/Unit/LeadFactCaptureTest.php`.

## What is saved on the lead

| Lead says | Saved | Score |
|---|---|---|
| A budget with a unit or currency: `₹50 lakh`, `1.2 cr`, `rs 75k`, `45L`, button `80L – 1.2 Cr` | `qualification.budget` (first one only) and `budget_inr` | +25 "Budget stated in AI chat" once |
| A time frame: `asap`, `immediately`, `this month`, `next week`, `in 3 months`, `within 3 months`, a range such as `1–3 months` or `3–6 months` (kept whole) | `qualification.timeline` (latest one) | none |
| A handover phrase: `call me`, `price batao`, `stop messaging`, … (the saved list) | conversation goes to a human | none |

Not captured yet: location, and the answers to choice questions other than budget and timeline
(they are visible in the chat history). A bare duration such as `2 weeks` or `for 3 days` is not a
buying timeline and is not saved (`in 2 weeks` and `within 3 months` are).

## Use case 1 — Real estate: 3 BHK buyer

Questions asked, one at a time: configuration → budget → area → when to buy → site visit.

> **AI:** Hi! Which configuration are you looking for?
> **Lead:** 3 BHK
> **AI:** What is your budget range?
> **Lead:** 80L – 1.2 Cr
> **AI:** Which area or project are you interested in?
> **Lead:** Sector 62, Noida
> **AI:** When do you plan to buy?
> **Lead:** 1–3 months
> **AI:** Would you like to book a site visit this weekend?
> **Lead:** Yes, Saturday

Saved: budget `80L` (₹8,000,000; the first amount in the range is stored), timeline `1–3 months`, budget signal +25.
Handover: none. The AI does not book the visit itself: it shares your booking link if one is set on the Tone & handover tab, otherwise it tells the lead the team will call to fix a time. Expected result: a
qualified lead with a stated budget, in the hot queue if the score reaches the threshold (70 by default).

## Use case 2 — Real estate: lead wants a call

> **Lead:** Call me first

Saved: nothing extra. Handover: yes, immediately ("call me" is a handover phrase). The lead is told
"Sure! Connecting you to our support team now.", the chat goes to the human inbox, and the account
owner gets an in-app notification ("Customer requested human agent"). The AI does not keep qualifying.

## Use case 3 — Coaching institute: demo class

Questions: course → start date → free demo.

> **Lead:** Advanced
> **AI:** When do you want to start?
> **Lead:** Next batch
> **AI:** Would you like a free demo class?
> **Lead:** Yes, this week

Saved: timeline `this week` (see limitation below). No budget.
Known limitation: the timeline is taken from any answer, so the demo answer "this week" is
stored as the buying timeline. Tagging questions with a field (budget / timeline / other) would
fix this; until then, treat the timeline on coaching leads with care.

## Use case 4 — Clinic: booking a consultation

Questions: what to book → preferred day → symptoms or reports.

> **Lead:** Consultation
> **AI:** Preferred day?
> **Lead:** Tomorrow
> **AI:** Any symptoms or reports we should know about?
> **Lead:** Fever for 3 days, have blood test reports

Saved: nothing. "3 days" describes the symptom, not a buying timeline, so it is not saved. The symptoms stay in the chat for the doctor.
Handover: none. Medical questions the knowledge base does not cover go to a human
(the reply guard hands off when nothing relevant is found).

## Use case 5 — Insurance: term plan quote

Questions: policy → age and income → when to buy.

> **Lead:** Term life
> **AI:** What is your age and annual income (for a quote)?
> **Lead:** 32, around 12L a year
> **AI:** When are you planning to buy?
> **Lead:** This month

Saved: budget `12L` (₹1,200,000), timeline `this month`. The budget here is the income, not the
premium budget. Treat insurance budget values as indicative. The budget is kept once, so the
first amount mentioned is the one that stays.

## Use case 6 — E-commerce: price question

> **Lead:** Price batao for the blue kurta

Handover: yes, because "price batao" is in the default handover list. The team answers the price
directly. If you want the AI to answer price questions from your catalogue, remove "price batao"
on the Tone & handover tab and keep the price list in the knowledge base.

## Use case 7 — Chats that must NOT hand off

These are real phrases that contain a handover word but are not a request for a human:

| Lead says | Handover |
|---|---|
| `There is a bus stop nearby` | no (whole-word match on "stop messaging" / "stop messages") |
| `I stopped by the site yesterday` | no |
| `Whats the price of 3 BHK in sector 62?` | no (the phrase is "price batao", not "price") |
| `please stop messaging me` | yes (opt-out request goes to a human) |

## How to check the feature end to end

1. Open **AI Qualification → Live simulator** and run use cases 1 and 2. Check the reply
   language, the one-question-at-a-time flow and that "Call me first" hands off.
2. Send a real WhatsApp message with `₹50 lakh` and `asap` from a new number. Open the lead:
   `qualification.budget` and `qualification.timeline` should be filled and the budget signal
   should appear in the score history.
3. Send `bus stop nearby`. The AI should keep answering (no handover).
4. Run `php artisan test --filter=LeadFactCaptureTest` on the server (it needs no database).
