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
2. In progress: main page design on a canvas for approval. Nothing else is built until it is approved. Change after review: the office website after the win is its own demo, separate from the office backend.
3. Next: campaign site, campaign backend, election day, payouts, USSD, carry-over into the office app, tests, push the `campaign-demo` branch, the developer prompt for running it on the laptop.
