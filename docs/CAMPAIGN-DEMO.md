# Campaign platform demo: working notes

These notes track the campaign demo built on top of The People's Manifesto. Read them before each step and update them after.

## Starting point

* Backup taken on 2 December 2026 before any change: `peoplesmanifesto-backup-2026-12-02.bundle` (full git history, every branch) and `peoplesmanifesto-backup-2026-12-02.zip` (working tree without vendor and node_modules).
* `main` and `an earlier branch` both point at c71554f. Work happens on the `campaign-demo` branch so `main` stays untouched.
* The existing app already covers the office side: residents raise issues, clusters are ranked, leaders respond, residents rate fixes, SMS flow through Africa's Talking. The demo reuses it for "in office" and adds the campaign and election day parts around it.

## What the demo has to show (from the proposal)

1. Main page: explains the whole system from the campaign to election day to the office, with links into each demo.
2. Campaign site: sample candidate Amina Wekesa, MCA, Kijani Ward. Home, about, agenda, People's Manifesto (raise an issue with three separate consents), join, donate.
3. Campaign backend: overview, issues, supporters, WhatsApp groups, bulk SMS to opted-in people, agents, consent log, site settings.
4. Election day: agent web app (check in, incidents, photograph form, enter figures, offline queue), verification room (blind second entry, supervisor review), live tally, tally-centre read-out comparison, evidence pack.
5. Agent payouts: Paystack Transfers to M-Pesa, released only for a verified form, confirmed by webhook. Test mode only.
6. USSD and SMS: Africa's Talking sandbox callbacks, plus an on-screen phone simulator so the demo works without a real code.
7. Office website after the win: the campaign site turns into Hon. Amina Wekesa's office site. Public issue tracker, promises with progress, issue detail with a timeline, raise an issue. Built on the existing People's Manifesto public pages.
8. Office backend: the existing leader dashboard (respond, updates, notify reporters, ratings, audit log), with consented campaign issues carried over.

## Rules carried over from docs/BRIEF.md

Same stack (Laravel 12, Blade, Alpine only where needed), same palette and fonts, no em dashes, no emojis, no gradients, escaped output only, Policies for access, Form Requests for input, sample data clearly marked as sample.

## Steps

1. Done: clone, backup, notes.
2. Done: main page designed on a canvas and approved. The office website after the win became its own demo, separate from the office backend.
3. Done: data layer (`database/migrations/2026_12_02_000010_create_campaign_tables.php`, models in `app/Models`, logic in `app/Campaign` and `app/Payments`) and the sample seed (`CampaignDemoSeeder`).
4. Done: main page at `/demo`, campaign site at `/c/{campaign}`, campaign backend at `/campaign`, agent app at `/agent`, verification room, supervisor review, live tally, evidence pack, payouts, handover, office site at `/o/{campaign}`, phone simulator at `/demo/phone`, USSD, campaign SMS and Paystack webhooks. Routes are in `routes/campaign.php`.
5. Done: 20 Pest tests in `tests/Feature/CampaignPlatformTest.php`. Full suite 155 passing. Style check passes.
6. Done: pushed the `campaign-demo` branch.

## How the parts fit

* Issues come in through `IssueIntake` from the website, `SmsConversation` and `UssdMenu`. Each consent (office follow-up, WhatsApp group, campaign SMS) is asked and logged separately by `ConsentRecorder`. A number is kept on an issue only when the person said yes to something that needs it.
* Election day: an agent's form goes in through `Verification::submit`, with automatic checks from `Figures::checks` (adds up, turnout, distance from the station). A verifier enters the figures again without seeing the agent's. A match releases the payout. A mismatch goes to the campaign manager, who settles it from the photo.
* Payouts: `SendPayout` creates the M-Pesa recipient and starts a Paystack transfer. Only queued or failed payouts are sent, and one form can have only one payout, so nothing is paid twice. `PaystackEvents` marks it paid when the signed webhook arrives.
* Handover: `Handover` turns consented issues into reports in the office's ward under the resident's own account. Everything else stays with the campaign.

## Left for a real campaign

* Real USSD code and short code from Africa's Talking, and a Paystack business account approved for transfers.
* The campaign's registered name, ODPC registration number and contact on its privacy page (marked TODO).
* Candidate photo and the real agenda.
