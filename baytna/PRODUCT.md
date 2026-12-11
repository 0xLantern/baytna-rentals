# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Landlords (buyers):** individual owners with a few units and small property management companies in Dubai/UAE. They run the back office in the landlord panel (`/app`).
- **Tenants:** mixed expats (South Asian, Filipino, Arab, Western), mostly on phones. English first, Arabic available. They use the tenant portal (`/portal`).

## Product Purpose

Baytna is a rental management SaaS sold to Dubai landlords. It tracks properties, units/rooms/partitions/beds, tenants, leases, post-dated cheque schedules, expenses, maintenance and owner statements. The tenant portal lets tenants see what they owe and when, report repairs, send payment proof and get their documents without calling the landlord.

## Positioning

Built around how Dubai renting actually works: annual leases paid by 1–12 post-dated cheques, Ejari registration, 5% VAT on commercial leases, shared and partitioned housing, Arabic/English.

## Operating Context

- Rent is mostly paid by post-dated cheques handed over at signing; some by bank transfer, cash or card.
- Cheque lifecycle: pending → deposited → cleared, or bounced → replaced.
- Tenant-uploaded payment proof is never counted as paid until the landlord approves it.
- Tenants get portal access by email invite from the landlord and set their own password.

## Capabilities and Constraints

- Stack: Laravel 13, Filament 5, SQLite (free to run locally; cheap hosting later).
- Landlord panel is multi-account (Filament tenancy); tenant portal must only ever show the signed-in tenant's own records.
- Tenant portal v1: lease and cheque schedule, report maintenance, upload payment proof, download documents (lease summary, payment receipts).
- Languages: English and Arabic (RTL); amounts in AED with Western digits.
- Undecided: WhatsApp/SMS notifications, online card payments.

## Brand Commitments

- Working name "Baytna" (بيتنا, "our home"); name is configurable, not final.

## Evidence on Hand

Demo data only (seeded). No real customers, testimonials or metrics exist; do not fabricate any.

## Product Principles

1. Tenants should see what they owe and when in one glance on a phone.
2. Nothing a tenant submits changes money records without landlord approval.
3. Every screen works in Arabic and English equally.
4. Dubai terms (Ejari, cheques, Emirates ID, DEWA) are used plainly, not translated into generic rental jargon.

## Accessibility & Inclusion

Phone-first, readable for non-native English speakers; plain words, large tap targets, works on modest Android phones.
