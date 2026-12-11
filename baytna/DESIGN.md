---
name: Baytna Tenant Portal
description: Phone-first, bilingual (English/Arabic) tenant portal that shows what a Dubai tenant owes, when, and what needs them now.
colors:
  brand: "#0f766e"
  brand-strong: "#115e59"
  brand-soft: "#ccfbf1"
  brand-tint: "#f0fdfa"
  ground: "#f8fafc"
  surface: "#ffffff"
  ink: "#0f172a"
  ink-soft: "#475569"
  line: "#e2e8f0"
  field-stroke: "#cbd5e1"
  danger: "#b91c1c"
  danger-dot: "#dc2626"
  danger-soft: "#fef2f2"
  warning: "#92400e"
  warning-dot: "#f59e0b"
  warning-soft: "#fffbeb"
  success: "#166534"
  success-soft: "#dcfce7"
  info: "#075985"
  info-soft: "#f0f9ff"
typography:
  headline:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', Tahoma, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 600
    lineHeight: 1.33
    letterSpacing: "-0.025em"
  title:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', Tahoma, sans-serif"
    fontSize: "16px"
    fontWeight: 600
    lineHeight: 1.375
  body:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', Tahoma, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.625
  label:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', Tahoma, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.43
  caption:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', Tahoma, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.33
  numeric:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Arabic', Tahoma, sans-serif"
    fontSize: "17px"
    fontWeight: 600
    fontFeature: "tnum"
rounded:
  sm: "8px"
  md: "12px"
  card: "14px"
  full: "9999px"
spacing:
  xs: "8px"
  sm: "10px"
  md: "16px"
  lg: "20px"
  xl: "28px"
  target: "44px"
components:
  button-primary:
    backgroundColor: "{colors.brand}"
    textColor: "{colors.surface}"
    typography: "{typography.title}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.brand-strong}"
    textColor: "{colors.surface}"
  button-quiet:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.brand}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "44px"
  button-quiet-hover:
    backgroundColor: "{colors.brand-tint}"
  field:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "0 14px"
    height: "44px"
  card:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.card}"
    padding: "16px"
  pill-danger:
    backgroundColor: "{colors.danger-soft}"
    textColor: "{colors.danger}"
    typography: "{typography.caption}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  pill-warning:
    backgroundColor: "{colors.warning-soft}"
    textColor: "{colors.warning}"
    typography: "{typography.caption}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  pill-success:
    backgroundColor: "{colors.success-soft}"
    textColor: "{colors.success}"
    typography: "{typography.caption}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  header-band:
    backgroundColor: "{colors.brand}"
    textColor: "{colors.surface}"
    padding: "16px 20px 36px"
  tab-bar:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink-soft}"
    typography: "{typography.caption}"
    height: "64px"
  tab-bar-active:
    textColor: "{colors.brand}"
---

# Design System: Baytna Tenant Portal

## Overview

**Creative North Star: "The Calm Checklist"**

The tenant portal is a short, quiet list of what a tenant must do now, set on the same teal-and-slate ground as the landlord's Filament back office so both sides feel like one product. A teal header band carries the greeting and unit; white cards overlap its lower edge; a fixed four-tab bar (Home · Payments · Repairs · Documents) sits at the bottom of the phone. Nothing on screen is decorative: every element is a fact (an amount, a date, a status) or an action with one obvious button.

Density is phone-comfortable rather than dense: one column capped at 576px, 15px body text, 44px minimum targets, generous card padding. The system is built for modest Android phones and for readers whose first language is not English, so it uses the platform's own font, plain words, and colour that always travels with a word. English and Arabic are equal citizens: every layout is written in logical (start/end) terms and mirrors cleanly under `dir="rtl"`.

When nothing is owed, the Needs-you area collapses to a single calm card with a teal check and the next payment date. That reassurance state is the system's signature; it replaces an empty list, never a stat dashboard.

**Key Characteristics:**
- One teal (teal-700), used for the header band, primary buttons, links and the active tab.
- Flat white cards on a slate-50 ground with a barely-there two-layer shadow.
- System sans stack with Noto Sans Arabic fallback; tabular figures on every amount and date.
- State shown as dot or pill plus a word, never colour alone.
- Logical spacing and mirrored directional icons; mixed-script runs isolated with `<bdi>`.
- 44px minimum hit area on every interactive element; 64px tab bar.

## Colors

A single deep teal over cool slate neutrals, with three muted state families (red, amber, green) and one sky tone for in-between states.

### Primary
- **Harbour Teal** (brand): header band, primary button fill, links, active tab, focus ring, caret, progress fill. It is Tailwind teal-700, one step darker than the landlord panel's teal-600 (#0d9488), chosen because white text on it reaches about 5.5:1 where teal-600 falls short of 4.5:1.
- **Deep Harbour** (brand-strong): hover and pressed state of primary buttons; text colour of the success flash banner.
- **Sea Glass** (brand-soft): disc behind the "Nothing needs you" check, text-selection highlight, flash banner border.
- **Foam** (brand-tint): quiet-button hover, flash banner fill, back-link hover on print pages.

### Neutral
- **Morning Slate** (ground): page background behind cards; print sheet surround; file-input well.
- **Paper White** (surface): cards, fields, tab bar.
- **Night Ink** (ink): primary text.
- **Slate Ink** (ink-soft): secondary text, `dt` labels, hints, inactive tabs.
- **Hairline** (line): card dividers, tab-bar top border, print header rule.
- **Field Stroke** (field-stroke, slate-300): input borders and the dashed file-input border.

### State
- **Bounced Red**: `danger` for text, `danger-dot` for the 10px state dot, `danger-soft` for pill fill. Bounced cheques, overdue payments, rejected proof, form errors.
- **Waiting Amber**: `warning` text, `warning-dot`, `warning-soft`. Proof being checked, open repairs, due-soon items.
- **Cleared Green**: `success` text on `success-soft`. Cleared payments, finished repairs.
- **Sky** (info, info-soft; Tailwind sky-800 on sky-50): deposited cheques and repairs in progress. Pending and cancelled use slate-100 fill with slate-700/600 text.

### Named Rules
**The Teal-700 Rule.** Wherever white text sits on teal, the teal is #0f766e, not the landlord panel's #0d9488. Do not "match" the back office by lightening it; the contrast is the reason for the step.

**The Word-With-Every-Colour Rule.** A state colour never stands alone. Pills carry the status word; Needs-you dots are `aria-hidden` and paired with a screen-reader word ("Urgent", "Soon") plus a visible title that names the problem ("Cheque 200111 bounced").

## Typography

**Body Font:** system-ui, then -apple-system, Segoe UI, Roboto, Noto Sans Arabic, Tahoma, sans-serif.

**Character:** No webfont. The phone's own face renders Latin and Arabic natively, loads instantly on weak connections, and matches the Filament back office. Hierarchy comes from weight (400 vs 600) and a tight size range, not from a display face.

### Hierarchy
- **Headline** (600, 24px, tracking -0.025em): one per page, in the teal header ("Hi Joel", "Payments"). Balanced wrapping on Home.
- **Title** (600, 15-17px): card titles, list-row primary lines, the "Nothing needs you" heading (17px), section headings (16px, `text-base`).
- **Body** (400, 15px, relaxed leading): details, descriptions, header sub-lines (teal-50 on brand), empty-state text.
- **Label** (600, 14px): form labels; 14px regular for hints, `dt` labels and metadata lines.
- **Caption** (600 in pills, 500 in tabs; 12px): status pills and tab labels.
- **Numeric** (600, 15-17px, tabular): amounts and dates. Every amount, date, cheque or lease number sits in a `.num` (tabular-nums) element.

### Named Rules
**The Western Digits Rule.** Amounts are AED formatted by `App\Support\Money` with `ar_AE` / `en_AE`, so Arabic pages keep Western digits ("800.00 د.إ"), as is usual in the UAE. Never format money by hand or with an Arabic-Indic locale.

**The Isolated Run Rule.** Wrap any Latin or numeric run that sits inside Arabic text, or any token whose direction differs from the page (lease numbers, date ranges, phone numbers), in `<bdi>` (or `dir="ltr"` for a phone number) so the bidi algorithm cannot reorder it.

## Layout

Single column, centred, `max-width: 576px` (Tailwind `max-w-xl`) for app pages and 672px (`max-w-2xl`) for print sheets. Side gutters are 16px on `main` and 20px in the header. The header band has 36px of bottom padding (64px when the Needs-you list is present) and `main` pulls up by 20px (48px) so the first cards overlap the teal edge.

Vertical rhythm: 10px between cards in a list, 28px between sections, 20px between form fields, 16px card padding (20px for forms and empty states). List rows inside a card are separated by hairline dividers, not gaps. Rows that pair a label and a value use `justify-between` so the value lands at the end edge in either direction.

The bottom tab bar is fixed, 64px tall plus `env(safe-area-inset-bottom)`; the body reserves `76px + safe-area` of bottom padding. Print pages drop the tab bar and use a back link plus a print button.

### Named Rules
**The Logical Edge Rule.** Spacing, alignment and positioning use start/end utilities (`ps-`, `pe-`, `ms-`, `text-end`, `start-3`), never left/right. Directional icons (arrows, chevrons, sign-out) carry `rtl:-scale-x-100`; non-directional icons (home, camera, printer) do not.

**The " · " Rule.** Places and compound facts are joined with a spaced middle dot (" · "): property · building · room · bed, label · date, lease number · year. Date ranges use an en dash.

## Elevation & Depth

Nearly flat. Depth comes from white cards on a slate ground and from cards overlapping the teal header, not from stacked shadows. There is one shadow, used only by cards. No blur, glass, gradients or translucent overlays; the only translucency is `white/10` hover fill on header buttons.

### Shadow Vocabulary
- **Card rest** (`box-shadow: 0 1px 2px rgb(15 23 42 / 0.06), 0 2px 8px rgb(15 23 42 / 0.04)`): every `.card`. Removed in print.

### Named Rules
**The No-Glass Rule.** No backdrop blur, frosted panels or decorative glow. The teal band and white cards are solid.

## Shapes

Softly rounded, consistent by role: cards 14px, buttons and fields 12px, header links, photo thumbnails and focus outlines 6-8px, pills and state dots fully round. Borders are 1px hairlines (dividers, quiet button, fields); the file input uses a dashed slate border as the only dashed line in the system.

## Components

### Buttons
Solid, single-purpose, thumb-sized.
- **Shape:** gently rounded (12px).
- **Primary:** teal-700 fill, white 15px semibold text, 16px side padding, 44px minimum height, 8px icon gap. One per card. Full width at the end of forms.
- **Hover / Pressed:** fill shifts to brand-strong over 150ms. Focus shows a 2px teal outline offset 2px (global `:focus-visible`).
- **Quiet:** white with a 1px teal border and teal text; Foam fill on hover. Used for secondary per-row actions ("Send proof of payment").
- **Text link:** teal semibold, 44px tall, underline on hover with 3-4px offset, trailing chevron mirrored in RTL.

### Status pills
- **Style:** fully rounded, 12px semibold, 2px x 10px padding, soft fill with dark text of the same family, never wraps.
- **State:** cleared (green), bounced (red), proof waiting / open (amber), deposited / in progress (sky), pending / cancelled (slate). The count pill on "Needs you" is white with red figures.

### Cards / Containers
- **Corner Style:** 14px.
- **Background:** white on ground.
- **Shadow Strategy:** card rest shadow only (see Elevation).
- **Border:** none, except the success flash banner (brand-soft border, brand-tint fill).
- **Internal Padding:** 16px; 20px for forms, empty states and "Nothing needs you".

### Inputs / Fields
- **Style:** white, 1px slate-300 stroke, 12px radius, 14px side padding, 16px text (prevents iOS zoom), 44px min height; placeholder slate-500.
- **Focus:** border turns teal plus a 2px teal ring at 30% opacity.
- **Error:** 14px medium red message below, linked with `aria-describedby` and `aria-invalid`.
- **File input:** the native input is visually hidden; a dashed well holds a primary "Choose file/photos" label-button and a live, translated file-name line, so no browser-language "Choose File" text appears.

### Navigation
- **Header band:** teal, app name at start, language switch (shows the other language in its own script and `lang`) and sign-out at end; 44px hit areas, white/10 hover.
- **Tab bar:** four equal columns, 24px icon over 12px label, 64px tall. Inactive slate ink with outline icon; active teal with solid icon and `aria-current="page"`.
- **Skip link:** first focusable element, positioned at the start edge.

### Needs-you card (signature)
A white card per action: 10px state dot at the start, 16px semibold title naming the problem, one 15px detail line with tabular figures, one primary button with a mirrored arrow. When the list is empty it is replaced by a single card: 48px Sea Glass disc with a teal check, "Nothing needs you", and the next payment date · amount.

### Print sheet
Lease summary and receipt render inside one centred white card (40px padding on wider screens) with the landlord's name, TRN and phone at the start and the document title at the end, a hairline rule, then label/value pairs. Print media drops the shadow, the ground and the toolbar.

## Do's and Don'ts

### Do:
- **Do** put white text only on teal-700 (#0f766e) or darker; keep teal-600 out of text-bearing fills.
- **Do** write spacing and alignment with start/end utilities and add `rtl:-scale-x-100` to every arrow, chevron and sign-out icon.
- **Do** wrap Latin, numeric or opposite-direction runs inside mixed text in `<bdi>`; give phone numbers `dir="ltr"`.
- **Do** keep every interactive element at least 44px tall (`min-h-11`); list rows that link are 64px.
- **Do** pair every state colour with a visible word or a screen-reader word.
- **Do** format money only through `App\Support\Money` (AED, Western digits) and put amounts and dates in tabular figures.
- **Do** join places and compound facts with " · ".
- **Do** use the system font stack; do not load a webfont.

### Don't:
- **Don't** use colour as the only signal of a status.
- **Don't** add backdrop blur, glass panels, gradients or decorative glow.
- **Don't** use left/right utilities or unmirrored directional icons.
- **Don't** show stat tiles or charts on Home; the Needs-you list (or its calm empty state) is the home screen.
- **Don't** add more than one primary button per card.
