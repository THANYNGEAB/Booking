# Tailwind CSS Conversion Progress — hotel.blade.php

## Status: IN PROGRESS

## What's Done ✅

### 1. Nav — COMPLETE
- All nav CSS converted to Tailwind in HTML
- CSS removed from style block

### 2. Hero — COMPLETE
- Hero grid layout converted to Tailwind (50/50 split)
- Hero feature cards converted
- Slideshow dots converted
- `@vite(['resources/css/app.css'])` added to `<head>` (critical fix)
- `* { margin:0; padding:0; }` removed from style block (was blocking ALL Tailwind utilities)

### 3. Booking Steps 1–5 — COMPLETE
- Step indicator (step dots/lines/labels) — JS states kept in style block
- Panel show/hide — kept in style block
- Room grid wrapper — converted
- All nav buttons (btn-next, btn-back, btn-green) — converted
- Booking wrap kept (has gradient CSS)
- Room selector `.room-opt*` CSS kept (JS-generated)

### 4. Calendar Picker — COMPLETE
- Calendar wrapper, header, navigation, grid, day headers — converted
- Cal-day JS states kept in style block
- Selected display — converted

### 5. Admin Dashboard — COMPLETE
- Admin panel structure (layout, sidebar, content) — converted
- Stats grid and cards — converted with direct hotel colors
- Booking table wrappers — converted
- Rooms grid wrapper — converted
- Rooms grid items (.room-manage-card etc) — KEPT (JS-generated)
- Cancel requests section — converted
- Invoices section — converted
- Calendar day-detail wrapper — converted
- Avail-toggle toggle CSS kept (complex JS + pseudoelements)
- Table th/td/tr CSS kept (JS-generated tbody)

### 6. Account Panel — COMPLETE
- Panel structure, header, avatar, name/email, section title — converted
- my-booking-card etc. — KEPT (JS-generated)

### 7. Features Section — COMPLETE
- Features grid converted
- feat-card base converted (hover kept in style block)
- Icon/title/desc converted inline

### 8. Booking Form Fields (Step 2) — COMPLETE
- field-row, field label, input, select, textarea — all converted to Tailwind
- focus: and placeholder: variants used in HTML
- select option background kept as global rule

### 9. QR Payment Section (Step 4) — COMPLETE  
- qr-center, qr-canvas-wrap, qr-amount-badge, bank-row, bank-tag, bank-* — all converted

### 10. Spinner — COMPLETE
- Converted to Tailwind with animate-[spin_...] 

### 11. Auth Modal — PARTIAL
- Overlay/box animation CSS kept
- modal-tab.active kept (JS toggles)
- Content CSS removed from style block (modal-title, modal-sub, etc.)
- **HTML NOT YET UPDATED** — still has old class names

---

## What Remains ❌

### Auth Modal HTML — TO DO
Update HTML: modal-title, modal-sub, modal-tabs, modal-tab (base), modal-field, modal-field label/input, modal-btn, modal-demo-note, modal-err

### User Cancel Modal (ucm-*) — CSS in style block still exists, HTML not updated
Keep: ucm-box (animation), overlay CSS
Convert: ucm-icon, ucm-title, ucm-sub, ucm-booking-info, ucm-label, ucm-textarea, ucm-actions, ucm-btn-back/send

### Admin Cancel Review Modal (acrm-*) — NOT STARTED
Keep: acrm-box (animation), acrm-textarea (JS toggles .show)
Convert: acrm-header, acrm-title, acrm-sub, acrm-body, acrm-user-reason, etc.

### Cancel Reason Modal (crm-*) — NOT STARTED
Keep: crm-box (animation)
Convert: crm-icon, crm-title, crm-sub, crm-booking-info, crm-textarea, crm-actions, crm-btn-*

### Room Management Modal (rmm-*) — NOT STARTED
Keep: rmm-box (animation)
Convert: rmm-header, rmm-title, rmm-close, rmm-body, rmm-field, rmm-row, rmm-actions, rmm-btn-*

### Confirm Dialog — PARTIAL (keep most, JS replaces classNames)
MUST KEEP: cd-icon-wrap (JS replaces className), cd-title (JS replaces), cd-btn (JS applies), cd-btn-confirm-yes, cd-btn-cancel-yes, cd-booking-row, cd-booking-key, cd-booking-val (JS innerHTML)
Can convert: cd-top, cd-subtitle, cd-actions, cd-booking-card (wrapper only)

### Toast — Keep (JS toggles .show and .err)

### Footer — Already uses inline styles, CSS rules already removed

### Mobile Responsive (Section 7) — DONE via max-md: prefixes on elements

---

## Current Style Block
- Lines 10–699 (689 lines)
- Key remaining CSS:
  - :root variables (lines ~11-43) — KEEP always
  - Hero JS states (slide.active, hero-bg-overlay) — KEEP
  - Room card hero CSS (room-card-hero, hero-rooms) — hero JS states
  - Hero feature cards (hfc-*) — KEEP (hover states)
  - User cancel modal CSS (ucm-*) — TODO: remove content CSS
  - Admin cancel review modal CSS (acrm-*) — TODO: remove content CSS  
  - Cancel reason modal CSS (crm-*) — TODO: remove content CSS
  - Room management modal CSS (rmm-*) — TODO: remove content CSS
  - Booking section structural CSS — partial, booking-wrap gradient kept
  - Room selector CSS (room-opt*) — KEEP (JS-generated)
  - Summary card (sum-*) — KEEP (JS-generated)
  - Status pill (.status-pill.*) — KEEP (JS-generated)
  - QR/bank CSS — REMOVED ✅
  - Spinner — REMOVED ✅  
  - Auth modal CSS — content REMOVED ✅ (modal-tab.active kept)
  - Admin panel CSS — cleaned ✅
  - Booking table CSS (th, td, tr) — KEEP (JS-generated tbody)
  - Rooms management CSS — KEEP (JS-generated)
  - Admin calendar CSS (cal-*) — KEEP (complex JS)
  - Calendar day CSS (cal-day.*) — KEEP (JS-generated)
  - Confirm dialog CSS — partially keep (complex JS className replacement)
  - Toast CSS — KEEP
  - Responsive @media — mostly cleaned

---

## Known Issues / Notes
- NO GIT HISTORY before this commit (git init done here)
- No git repository was configured before — this is first commit
- All JS that does `element.className = '...'` replacement MUST have CSS classes kept
- `select option { background:var(--primary); }` is global rule now (covers all selects)
- STORAGE_KEY = hotel_db_v3 (in JS)
- Site served at http://admin168.test/ via Laravel Herd
- @vite(['resources/css/app.css']) added to hotel.blade.php head (critical)
