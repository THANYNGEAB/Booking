<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>🏨 Hotel Room Booking — Final Year Project Demo</title>
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsQR/1.4.0/jsQR.min.js"></script>
@vite(['resources/css/app.css'])
<style>
:root {
  --primary: #0A1628;
  --accent:  #C9A84C;
  --gold:    #E8C56D;
  --teal:    #1E90FF;
  --green:   #27AE60;
  --surface: #0D1F3C;
  --card:    #132743;
  --light:   #F8F9FF;
  --muted:   #94A3B8;
  --white:   #FFFFFF;
  --radius:  16px;
  --shadow:  0 8px 40px rgba(0,0,0,0.3);
}

@keyframes scanline {
  0%   { top: 8px; opacity:1; }
  50%  { top: calc(100% - 12px); opacity:0.7; }
  100% { top: 8px; opacity:1; }
}

body {
  font-family: 'Plus Jakarta Sans', 'Kantumruy Pro', sans-serif;
  background: var(--primary);
  color: var(--white);
  min-height: 100vh;
  overflow-x: hidden;
}

/* ─── NAV ─── */
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
.lang-btn.active { background:var(--accent); color:white; border-color:var(--accent); }

/* ─── HERO ─── */
.hero::before {
  content:'';
  position:absolute; top:20%; right:0; width:500px;height:500px;
  background: radial-gradient(circle, rgba(201,168,76,0.08) 0%, transparent 70%);
  border-radius:50%; pointer-events:none;
}
.hero-label::before { content:''; display:block; width:24px;height:2px;background:var(--accent); }

/* Slideshow dot indicators */
.slide-dot.active {
  width:22px; border-radius:4px;
  background:var(--accent);
}

/* ─── HERO BG SLIDESHOW ─── */
.hero-bg-slide.active { opacity:1; }
.hero-bg-overlay {
  position:absolute; inset:0;
  background: linear-gradient(
    135deg,
    rgba(26,26,46,0.88) 0%,
    rgba(15,52,96,0.80) 50%,
    rgba(26,26,46,0.92) 100%
  );
}
/* Ensure everything on top of slideshow */
#main-site, #account-panel, .modal-overlay, .toast {
  position:relative; z-index:1;
}
.modal-overlay { position:fixed; z-index:1000; }
.toast { position:fixed; z-index:999; }

/* Room cards on hero */
.hero-rooms { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.room-card-hero {
  border-radius:20px; padding:28px 24px;
  background: linear-gradient(135deg, var(--surface), var(--card));
  border: 1px solid rgba(255,255,255,0.07);
  cursor:pointer; transition:all .3s;
  position:relative; overflow:hidden;
}
.room-card-hero::after {
  content:''; position:absolute; top:-30px;right:-30px;
  width:80px;height:80px;border-radius:50%;
  background:rgba(201,168,76,0.08);
}
.room-card-hero:hover { transform:translateY(-6px); border-color:var(--accent); box-shadow:0 16px 40px rgba(201,168,76,0.2); }
.room-card-hero:hover img { transform:scale(1.08); }


/* ─── HERO FEATURE CARDS ─── */
.hero-feat-card { background: linear-gradient(135deg, var(--surface), var(--card)); }
.hero-feat-card:hover { transform:translateY(-5px); box-shadow:0 16px 40px rgba(0,0,0,0.3); }
.hfc-glow { position:absolute; top:-40px; right:-40px; width:100px; height:100px; border-radius:50%; opacity:0.15; pointer-events:none; }
.hfc-teal { border-color:rgba(30,144,255,0.2); }
.hfc-teal:hover { border-color:rgba(30,144,255,0.5); box-shadow:0 16px 40px rgba(30,144,255,0.15); }
.hfc-teal .hfc-glow { background:var(--teal); }
.hfc-gold { border-color:rgba(232,197,109,0.2); }
.hfc-gold:hover { border-color:rgba(232,197,109,0.5); box-shadow:0 16px 40px rgba(232,197,109,0.15); }
.hfc-gold .hfc-glow { background:var(--gold); }
.hfc-green { border-color:rgba(39,174,96,0.2); }
.hfc-green:hover { border-color:rgba(39,174,96,0.5); box-shadow:0 16px 40px rgba(39,174,96,0.15); }
.hfc-green .hfc-glow { background:var(--green); }
.hfc-accent { border-color:rgba(201,168,76,0.2); }
.hfc-accent:hover { border-color:rgba(201,168,76,0.5); box-shadow:0 16px 40px rgba(201,168,76,0.15); }
.hfc-accent .hfc-glow { background:var(--accent); }
.hfc-title { font-size:0.92rem; font-weight:800; color:var(--white); font-family:'Kantumruy Pro',sans-serif; }
.hfc-desc { font-size:0.72rem; color:var(--muted); margin-top:8px; font-family:'Kantumruy Pro',sans-serif; line-height:1.55; }


/* ─── USER CANCEL REQUEST MODAL ─── */
#user-cancel-modal {
  position:fixed; inset:0; z-index:4000;
  background:rgba(0,0,0,0.88); backdrop-filter:blur(18px);
  display:flex; align-items:center; justify-content:center; padding:20px;
  opacity:0; pointer-events:none; transition:opacity .3s;
}
#user-cancel-modal.show { opacity:1; pointer-events:all; }
.ucm-box {
  background:linear-gradient(145deg,#0D1F3C,#132743);
  border:1.5px solid rgba(232,197,109,0.3); border-radius:24px; padding:32px;
  width:100%; max-width:460px;
  box-shadow:0 32px 80px rgba(0,0,0,0.6);
  transform:scale(0.92) translateY(16px); transition:all .35s cubic-bezier(.16,1,.3,1);
}
#user-cancel-modal.show .ucm-box { transform:scale(1) translateY(0); }

/* ─── ADMIN CANCEL REVIEW MODAL ─── */
#admin-cancel-review-modal {
  position:fixed; inset:0; z-index:4000;
  background:rgba(0,0,0,0.88); backdrop-filter:blur(18px);
  display:flex; align-items:center; justify-content:center; padding:20px;
  opacity:0; pointer-events:none; transition:opacity .3s;
}
#admin-cancel-review-modal.show { opacity:1; pointer-events:all; }
.acrm-box {
  background:linear-gradient(145deg,#0D1F3C,#132743);
  border:1.5px solid rgba(255,255,255,0.12); border-radius:24px; padding:0;
  width:100%; max-width:480px; max-height:88vh; overflow-y:auto;
  box-shadow:0 32px 80px rgba(0,0,0,0.7);
  transform:scale(0.92) translateY(16px); transition:all .35s cubic-bezier(.16,1,.3,1);
}
#admin-cancel-review-modal.show .acrm-box { transform:scale(1) translateY(0); }
.acrm-textarea { display:none; }
.acrm-textarea.show { display:block; }

/* Cancel Request badge in booking table */
.cancel-req-badge { display:inline-flex; align-items:center; gap:5px; background:rgba(232,197,109,0.12); color:var(--gold); border:1px solid rgba(232,197,109,0.3); border-radius:20px; padding:3px 10px; font-size:0.68rem; font-weight:800; margin-top:4px; cursor:pointer; }
.cancel-req-badge:hover { background:rgba(232,197,109,0.22); }

/* ─── CANCEL REASON MODAL ─── */
#cancel-reason-modal {
  position:fixed; inset:0; z-index:3000;
  background:rgba(0,0,0,0.88); backdrop-filter:blur(18px);
  display:flex; align-items:center; justify-content:center; padding:20px;
  opacity:0; pointer-events:none; transition:opacity .3s;
}
#cancel-reason-modal.show { opacity:1; pointer-events:all; }
.crm-box {
  background:linear-gradient(145deg,#0D1F3C,#132743);
  border:1.5px solid rgba(201,168,76,0.35); border-radius:24px; padding:32px;
  width:100%; max-width:460px;
  box-shadow:0 32px 80px rgba(201,168,76,0.2);
  transform:scale(0.92) translateY(16px); transition:all .35s cubic-bezier(.16,1,.3,1);
}
#cancel-reason-modal.show .crm-box { transform:scale(1) translateY(0); }

/* ─── ROOM MANAGEMENT MODAL ─── */
#room-mgmt-modal {
  position:fixed; inset:0; z-index:3000;
  background:rgba(0,0,0,0.88); backdrop-filter:blur(18px);
  display:flex; align-items:center; justify-content:center; padding:20px;
  opacity:0; pointer-events:none; transition:opacity .3s;
}
#room-mgmt-modal.show { opacity:1; pointer-events:all; }
.rmm-box { background:linear-gradient(145deg,#0D1F3C,#132743); border:1px solid rgba(255,255,255,0.12); border-radius:24px; padding:0; width:100%; max-width:500px; max-height:88vh; overflow-y:auto; box-shadow:0 32px 80px rgba(0,0,0,0.7); transform:scale(0.92) translateY(16px); transition:all .35s cubic-bezier(.16,1,.3,1); }
#room-mgmt-modal.show .rmm-box { transform:scale(1) translateY(0); }

/* ─── BOOKING SECTION ─── */
#booking::before {
  content:''; position:absolute; top:-100px;right:-100px;
  width:500px;height:500px;
  background:radial-gradient(circle,rgba(30,144,255,0.06) 0%,transparent 70%);
  border-radius:50%;
}
.section-heading .km { font-family:'Kantumruy Pro',sans-serif; }

.booking-wrap {
  max-width:820px; margin:0 auto;
  background:linear-gradient(135deg,var(--primary),var(--card));
  box-shadow:var(--shadow);
}

/* Step indicator */
.step.active .step-dot { background:var(--accent); color:white; border-color:var(--accent); box-shadow:0 4px 20px rgba(201,168,76,0.5); }
.step.done .step-dot { background:var(--green); color:white; border-color:var(--green); }
.step.active .step-lbl { color:var(--accent); }
.step.done .step-lbl { color:var(--green); }
.step-line.done { background:var(--green); }

/* Panels */
.panel { display:none; }
.panel.active { display:block; animation:fadeUp .35s ease; }
@keyframes fadeUp { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:none} }

/* Room selector */
.room-opt {
  border:2px solid rgba(255,255,255,0.08); border-radius:16px; padding:22px 18px;
  cursor:pointer; transition:all .25s; background:rgba(255,255,255,0.03);
  position:relative; overflow:hidden;
}
.room-opt:hover { border-color:rgba(30,144,255,0.5); transform:translateY(-2px); }
.room-opt:hover img { transform:scale(1.07); }
.room-opt.selected { border-color:var(--teal); background:rgba(30,144,255,0.08); box-shadow:0 0 0 2px rgba(30,144,255,0.2); }
.room-opt.unavailable { opacity:0.4; cursor:not-allowed; }
.room-opt-icon { font-size:2.2rem; margin-bottom:10px; display:block; }
.room-opt-name { font-weight:700; font-size:0.9rem; color:var(--white); font-family:'Kantumruy Pro',sans-serif; }
.room-opt-price { font-size:1.1rem; font-weight:900; color:var(--accent); margin-top:6px; }
.room-opt-desc { font-size:0.75rem; color:var(--muted); margin-top:4px; font-family:'Kantumruy Pro',sans-serif; }
.avail-badge { position:absolute; top:10px;right:10px; background:rgba(39,174,96,0.15); color:var(--green); padding:2px 8px; border-radius:20px; font-size:0.62rem; font-weight:800; border:1px solid rgba(39,174,96,0.3); }
.avail-badge.no { background:rgba(239,68,68,0.15); color:#EF4444; border-color:rgba(239,68,68,0.3); }

/* Form fields */
select option { background:var(--primary); }

/* Summary box */
.summary-card {
  background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1);
  border-radius:18px; padding:28px; margin-bottom:24px;
}
.sum-header { display:flex; align-items:center; gap:12px; margin-bottom:20px; }
.sum-icon { font-size:2.5rem; }
.sum-service-name { font-size:1.1rem; font-weight:800; color:var(--white); font-family:'Kantumruy Pro',sans-serif; }
.sum-price-big { font-size:1.8rem; font-weight:900; color:var(--accent); }
.sum-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.06); font-size:0.88rem; }
.sum-row:last-child { border-bottom:none; }
.sum-key { color:var(--muted); font-family:'Kantumruy Pro',sans-serif; }
.sum-val { font-weight:600; color:var(--white); }
.sum-total-row { padding:14px 0 0; display:flex; justify-content:space-between; align-items:center; }
.sum-total-label { font-size:0.88rem; color:var(--muted); font-family:'Kantumruy Pro',sans-serif; }
.sum-total-price { font-size:1.6rem; font-weight:900; color:var(--accent); }

/* Status pill */
.status-pill {
  display:inline-flex; align-items:center; gap:6px;
  padding:6px 14px; border-radius:20px; font-size:0.75rem; font-weight:800;
  margin-top:12px;
}
.status-pill.pending { background:rgba(232,197,109,0.15); color:var(--gold); border:1px solid rgba(232,197,109,0.3); }
.status-pill.confirmed { background:rgba(39,174,96,0.15); color:var(--green); border:1px solid rgba(39,174,96,0.3); }
.status-pill.cancelled { background:rgba(239,68,68,0.15); color:#EF4444; border:1px solid rgba(239,68,68,0.3); }
.status-pill.paid { background:rgba(30,144,255,0.15); color:var(--teal); border:1px solid rgba(30,144,255,0.3); }

/* verifying spinner */
@keyframes spin { to{transform:rotate(360deg)} }

/* Nav buttons */

/* ─── AUTH MODAL ─── */
.modal-overlay {
  position:fixed; inset:0; z-index:1000;
  background:rgba(0,0,0,0.75); backdrop-filter:blur(8px);
  display:flex; align-items:center; justify-content:center;
  padding:20px;
  opacity:0; pointer-events:none; transition:opacity .3s;
}
.modal-overlay.show { opacity:1; pointer-events:all; }
.modal-box {
  background:linear-gradient(135deg,var(--surface),var(--primary));
  border:1px solid rgba(255,255,255,0.1);
  border-radius:24px; padding:40px; width:100%; max-width:440px;
  box-shadow:0 24px 80px rgba(0,0,0,0.5);
  transform:translateY(20px) scale(0.96);
  transition:all .35s;
}
.modal-overlay.show .modal-box { transform:translateY(0) scale(1); }
.modal-tab.active { background:var(--accent); color:white; }

/* ─── ADMIN DASHBOARD ─── */
#admin-panel { display:none; }
.sidebar-item {
  display:flex; align-items:center; gap:10px; padding:12px 16px;
  border-radius:12px; margin-bottom:6px; cursor:pointer;
  color:var(--muted); font-weight:600; font-size:0.88rem;
  transition:all .2s;
}
.sidebar-item:hover { background:rgba(255,255,255,0.05); color:white; }
.sidebar-item.active { background:rgba(201,168,76,0.12); color:var(--accent); }
.sidebar-item .si-icon { font-size:1.1rem; width:22px; text-align:center; }
.admin-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:32px; }
.admin-header h2 { font-size:1.6rem; font-weight:900; font-family:'Kantumruy Pro',sans-serif; }

/* Booking table */
table { width:100%; border-collapse:collapse; }
th { padding:14px 20px; text-align:left; font-size:0.7rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:var(--muted); background:rgba(255,255,255,0.02); white-space:nowrap; }
td { padding:16px 20px; font-size:0.88rem; border-bottom:1px solid rgba(255,255,255,0.04); vertical-align:middle; }
tr:last-child td { border-bottom:none; }
tr:hover td { background:rgba(255,255,255,0.02); }
.td-name { font-weight:700; }
.td-room { color:var(--teal); font-weight:600; }
.td-amount { color:var(--accent); font-weight:800; }
.action-btn {
  padding:6px 14px; border-radius:8px; border:none; font-size:0.75rem; font-weight:700; cursor:pointer; transition:all .2s; font-family:inherit;
  margin-right:4px;
}
.action-accept { background:rgba(39,174,96,0.15); color:var(--green); border:1px solid rgba(39,174,96,0.3); }
.action-reject { background:rgba(239,68,68,0.12); color:#EF4444; border:1px solid rgba(239,68,68,0.2); }
.action-accept:hover { background:var(--green); color:white; }
.action-reject:hover { background:#EF4444; color:white; }

/* Rooms management */
.room-manage-card {
  background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08);
  border-radius:16px; padding:22px; position:relative;
}
.room-manage-card .rm-icon { font-size:2rem; margin-bottom:12px; }
.room-manage-card .rm-name { font-weight:800; font-size:0.95rem; font-family:'Kantumruy Pro',sans-serif; }
.room-manage-card .rm-price { font-size:1.1rem; font-weight:900; color:var(--accent); margin-top:4px; }
.room-manage-card .rm-avail { font-size:0.78rem; color:var(--muted); margin-top:6px; font-family:'Kantumruy Pro',sans-serif; }
.avail-toggle {
  position:absolute; top:16px; right:16px;
  width:42px; height:24px; border-radius:12px; border:none; cursor:pointer;
  transition:all .3s; background:rgba(255,255,255,0.1); position:absolute; top:16px; right:16px;
}
.avail-toggle.on { background:var(--green); }
.avail-toggle::after {
  content:''; position:absolute; top:3px; left:3px;
  width:18px;height:18px;border-radius:50%;background:white;
  transition:transform .3s;
}
.avail-toggle.on::after { transform:translateX(18px); }

/* ─── ACCOUNT DASHBOARD ─── */
#account-panel { display:none; }
.my-booking-card {
  background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08);
  border-radius:16px; padding:22px; margin-bottom:14px;
  display:grid; grid-template-columns:1fr auto; gap:16px; align-items:center;
}
.mbc-room { font-weight:800; font-size:0.95rem; font-family:'Kantumruy Pro',sans-serif; }
.mbc-dates { font-size:0.82rem; color:var(--muted); margin-top:4px; font-family:'Kantumruy Pro',sans-serif; }
.mbc-amount { font-size:1.2rem; font-weight:900; color:var(--accent); }
.mbc-actions { margin-top:12px; display:flex; gap:8px; }
.mbc-cancel-btn { padding:7px 18px; border-radius:20px; background:rgba(239,68,68,0.1); color:#EF4444; border:1px solid rgba(239,68,68,0.2); font-size:0.78rem; font-weight:700; cursor:pointer; font-family:inherit; }
.mbc-cancel-btn:hover { background:#EF4444; color:white; }

/* ─── FEATURES ─── */
.feat-card:hover { transform:translateY(-6px); border-color:rgba(201,168,76,0.3); box-shadow:0 16px 40px rgba(201,168,76,0.12); }

/* Toast */
.toast {
  position:fixed; bottom:30px; left:50%; transform:translateX(-50%);
  background:var(--green); color:white; padding:14px 28px;
  border-radius:50px; font-weight:700; font-size:0.88rem;
  font-family:'Kantumruy Pro',sans-serif;
  box-shadow:0 8px 30px rgba(39,174,96,0.45);
  z-index:999; opacity:0; pointer-events:none; transition:opacity .3s; white-space:nowrap;
}
.toast.show { opacity:1; }
.toast.err { background:var(--accent); box-shadow:0 8px 30px rgba(201,168,76,0.45); }

/* ══════════════════════════════════════
   CONFIRM DIALOG
══════════════════════════════════════ */
#confirm-dialog {
  position:fixed; inset:0; z-index:2000;
  background:rgba(0,0,0,0.85);
  backdrop-filter:blur(16px);
  display:flex; align-items:center; justify-content:center;
  padding:20px;
  opacity:0; pointer-events:none;
  transition:opacity .3s;
}
#confirm-dialog.show { opacity:1; pointer-events:all; }
.cd-box {
  background:linear-gradient(145deg,#0D1F3C,#132743);
  border:1px solid rgba(255,255,255,0.12);
  border-radius:24px; padding:0;
  width:100%; max-width:420px;
  box-shadow:0 32px 80px rgba(0,0,0,0.7);
  transform:scale(0.92) translateY(16px);
  transition:all .35s cubic-bezier(.16,1,.3,1);
  overflow:hidden;
}
#confirm-dialog.show .cd-box { transform:scale(1) translateY(0); }
.cd-icon-wrap {
  width:64px; height:64px; border-radius:50%;
  display:flex; align-items:center; justify-content:center;
  font-size:2rem; margin:0 auto 16px;
}
.cd-icon-wrap.confirm-type { background:rgba(39,174,96,0.15); border:2px solid rgba(39,174,96,0.3); }
.cd-icon-wrap.cancel-type  { background:rgba(239,68,68,0.15);  border:2px solid rgba(239,68,68,0.3); }
.cd-title {
  font-size:1.25rem; font-weight:900;
  font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;
  margin-bottom:8px;
}
.cd-title.confirm-type { color:#4ade80; }
.cd-title.cancel-type  { color:#f87171; }
.cd-booking-row { display:flex; justify-content:space-between; padding:5px 0; border-bottom:1px solid rgba(255,255,255,0.05); font-size:0.82rem; }
.cd-booking-row:last-child { border-bottom:none; }
.cd-booking-key { color:var(--muted); font-family:'Kantumruy Pro',sans-serif; }
.cd-booking-val { font-weight:700; color:var(--white); }
.cd-btn {
  padding:16px; font-size:0.95rem; font-weight:800;
  border:none; cursor:pointer; font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;
  transition:all .2s;
}
.cd-btn-cancel-action {
  background:rgba(255,255,255,0.06);
  color:var(--muted);
  border-right:1px solid rgba(255,255,255,0.07);
  border-radius:0 0 0 24px;
}
.cd-btn-cancel-action:hover { background:rgba(255,255,255,0.1); color:white; }
.cd-btn-confirm-yes {
  background:var(--green); color:white;
  border-radius:0 0 24px 0;
}
.cd-btn-confirm-yes:hover { background:#16a34a; }
.cd-btn-cancel-yes {
  background:var(--accent); color:white;
  border-radius:0 0 24px 0;
}
.cd-btn-cancel-yes:hover { background:#c93558; }

/* ══════════════════════════════════════
   ROOM CALENDAR DASHBOARD
══════════════════════════════════════ */
#admin-calendar-section { display:none; }
.cal-wrap {
  background:rgba(255,255,255,0.02);
  border:1px solid rgba(255,255,255,0.07);
  border-radius:20px; overflow:hidden;
  margin-bottom:20px;
}
.cal-header {
  display:flex; align-items:center; justify-content:space-between;
  padding:18px 24px;
  border-bottom:1px solid rgba(255,255,255,0.07);
  background:rgba(255,255,255,0.02);
}
.cal-title { font-size:1rem; font-weight:800; font-family:'Plus Jakarta Sans',sans-serif; }
.cal-nav-btn {
  width:34px; height:34px; border-radius:50%;
  background:rgba(255,255,255,0.07);
  border:1px solid rgba(255,255,255,0.1);
  color:white; font-size:1rem; cursor:pointer;
  display:flex; align-items:center; justify-content:center;
  transition:all .2s; font-family:inherit;
}
.cal-nav-btn:hover { background:var(--accent); border-color:var(--accent); }
.cal-month-label {
  font-size:1.1rem; font-weight:900;
  font-family:'Plus Jakarta Sans',sans-serif;
  color:var(--white);
}
.cal-grid-wrap { overflow-x:auto; }
.cal-table {
  width:100%; border-collapse:collapse;
  min-width:600px;
}
.cal-table th {
  padding:10px 8px; text-align:center;
  font-size:0.68rem; font-weight:700;
  letter-spacing:0.5px; text-transform:uppercase;
  color:var(--muted); background:rgba(255,255,255,0.02);
  border-bottom:1px solid rgba(255,255,255,0.06);
  white-space:nowrap;
}
.cal-table th.today-col { color:var(--teal); background:rgba(30,144,255,0.06); }
.cal-table td {
  padding:4px 3px; border:1px solid rgba(255,255,255,0.04);
  vertical-align:middle; text-align:center;
}
.cal-room-label {
  text-align:left !important; padding:10px 16px !important;
  font-size:0.8rem; font-weight:800;
  white-space:nowrap; background:rgba(255,255,255,0.02);
  border-right:2px solid rgba(255,255,255,0.08) !important;
  min-width:130px;
}
.cal-room-label .rl-icon { font-size:1.1rem; margin-right:6px; }
.cal-cell { height:32px; min-width:28px; position:relative; }
.cal-cell.free { background:rgba(39,174,96,0.05); }
.cal-cell.booked-confirmed { background:rgba(201,168,76,0.25); }
.cal-cell.booked-pending   { background:rgba(232,197,109,0.2); }
.cal-cell.today-col-cell   { background:rgba(30,144,255,0.08); border-left:2px solid rgba(30,144,255,0.4) !important; }
.cal-cell.booked-confirmed.today-col-cell { background:rgba(201,168,76,0.3); }
.cal-cell.range-start { border-radius:8px 0 0 8px; }
.cal-cell.range-end   { border-radius:0 8px 8px 0; }
.cal-cell.range-start.range-end { border-radius:8px; }
.cal-day-num {
  font-size:0.65rem; font-weight:700;
  color:rgba(255,255,255,0.35);
  display:block; line-height:1;
  pointer-events:none;
}
.cal-book-dot {
  width:100%; height:100%;
  display:flex; align-items:center; justify-content:center;
}
.cal-tooltip {
  display:none; position:absolute;
  bottom:calc(100% + 6px); left:50%; transform:translateX(-50%);
  background:#132743; border:1px solid rgba(255,255,255,0.15);
  border-radius:10px; padding:8px 12px;
  font-size:0.72rem; color:var(--white);
  white-space:nowrap; z-index:50;
  box-shadow:0 8px 24px rgba(0,0,0,0.4);
  pointer-events:none;
  font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;
}
.cal-cell:hover .cal-tooltip { display:block; }
/* Legend */
.cal-legend {
  display:flex; gap:20px; padding:12px 24px;
  border-top:1px solid rgba(255,255,255,0.06);
  font-size:0.75rem; flex-wrap:wrap;
}
.cal-legend-item { display:flex; align-items:center; gap:7px; color:var(--muted); }
.cal-legend-dot {
  width:14px; height:14px; border-radius:3px; flex-shrink:0;
}

/* Font improvements for admin */
th, td { font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif; }
.sidebar-item { font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif; font-weight:600; }
.action-btn { font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif; font-weight:700; }

/* ── CUSTOM CALENDAR PICKER ── */
.cal-day {
  aspect-ratio: 1;
  border-radius: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  position: relative;
  transition: all .15s;
  user-select: none;
  min-height: 34px;
}
.cal-day.empty { pointer-events: none; }
.cal-day.past  { opacity: 0.25; pointer-events: none; }
.cal-day.today { border: 1.5px solid rgba(30,144,255,0.5); color: var(--teal); }
.cal-day.sold-out {
  background: rgba(239,68,68,0.25) !important;
  color: #fca5a5 !important;
  cursor: not-allowed !important;
  position: relative;
}
.cal-day.sold-out::after {
  content: '🔒';
  position: absolute;
  top: 2px;
  right: 2px;
  font-size: 0.5rem;
}
.cal-day.sold-out-edge {
  background: rgba(201,168,76,0.10) !important;
  color: rgba(251,113,133,0.7) !important;
  cursor: not-allowed !important;
  pointer-events: none;
}
.cal-day.avail:hover {
  background: rgba(30,144,255,0.18);
  color: var(--teal);
}
.cal-day.selected-ci {
  background: var(--teal) !important;
  color: white !important;
  font-weight: 900;
  border-radius: 8px 0 0 8px;
}
.cal-day.selected-co {
  background: var(--accent) !important;
  color: white !important;
  font-weight: 900;
  border-radius: 0 8px 8px 0;
}
.cal-day.selected-ci.selected-co { border-radius: 8px; }
.cal-day.in-range {
  background: rgba(30,144,255,0.12);
  color: var(--teal);
  border-radius: 0;
}
.cal-day.in-range.sold-out,
.cal-day.in-range.sold-out-edge { background: rgba(201,168,76,0.2) !important; }
.cal-room-tab {
  padding: 5px 14px;
  border-radius: 20px;
  border: 1.5px solid rgba(255,255,255,0.12);
  background: transparent;
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
  font-family: inherit;
  transition: all .2s;
  white-space: nowrap;
}
.cal-room-tab.active {
  background: rgba(30,144,255,0.2);
  border-color: var(--teal);
  color: var(--teal);
}
.cal-day-num { line-height: 1; }

/* ─── RESPONSIVE ─── */
</style>
</head>
<body>

<!-- ═══ HERO BACKGROUND SLIDESHOW ═══ -->
<div class="fixed inset-0 z-0 pointer-events-none overflow-hidden" id="hero-slideshow">
  <!-- 10 beach & ocean hotel background images -->
  <div class="hero-bg-slide active absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1519046904884-53103b34b206?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1540541338287-41700207dee6?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1571003123771-bd6a098f5042?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1573843981267-be1480825de8?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1505881502353-a1986add3762?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1439130490301-25e322d88054?w=1920&q=80')"></div>
  <div class="hero-bg-slide absolute inset-0 bg-cover bg-center opacity-0 transition-opacity duration-[1200ms] ease-in-out" style="background-image:url('https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1920&q=80')"></div>
  <div class="hero-bg-overlay"></div>
</div>

<!-- Slideshow dot indicators -->
<div class="fixed bottom-6 left-1/2 -translate-x-1/2 z-10 flex gap-2 pointer-events-none" id="slide-dots">
  <div class="slide-dot active size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
  <div class="slide-dot size-1.5 rounded-full bg-white/30 transition-all duration-[400ms]"></div>
</div>

<!-- ═══ NAV ═══ -->
<nav id="nav" class="fixed top-0 left-0 right-0 z-[200] flex items-center justify-between px-10 py-3.5 max-md:px-5 max-md:py-3 bg-hotel-primary/92 backdrop-blur-[20px] border-b border-white/6">
  <div class="flex items-center gap-2.5 text-[1.2rem] font-extrabold">
    <div class="size-2.5 rounded-full bg-hotel-accent" style="animation:pulse 2s infinite"></div>
    <span>Hotel Booking</span>
    <span class="bg-hotel-gold text-hotel-primary px-2.5 py-[3px] rounded-full text-[0.65rem] font-black tracking-[1px]">DEMO</span>
  </div>
  <div class="flex items-center gap-3">
    <button class="lang-btn px-4 py-1.5 rounded-full border border-white/15 bg-transparent text-hotel-muted text-[0.78rem] font-bold cursor-pointer transition-all duration-200 active" onclick="setLang('km')">ខ្មែរ</button>
    <button class="lang-btn px-4 py-1.5 rounded-full border border-white/15 bg-transparent text-hotel-muted text-[0.78rem] font-bold cursor-pointer transition-all duration-200" onclick="setLang('en')">EN</button>
    <div id="nav-guest">
      <button class="px-5 py-2 rounded-full bg-hotel-accent text-white border-0 font-bold text-[0.85rem] cursor-pointer transition-all duration-200 hover:opacity-85" onclick="showAuth('login')">🔐 Login / Register</button>
    </div>
    <div id="nav-user" style="display:none;">
      <div class="flex items-center gap-2 text-[0.85rem] font-semibold text-hotel-gold">
        <div class="size-8 rounded-full bg-hotel-accent flex items-center justify-center text-[0.9rem] font-black" id="nav-avatar">U</div>
        <span id="nav-username"></span>
        <button class="px-3.5 py-1.5 rounded-full bg-hotel-accent/15 text-hotel-accent border border-hotel-accent text-[0.78rem] font-bold cursor-pointer" onclick="doLogout()">Logout</button>
        <button class="px-5 py-2 rounded-full border-0 font-bold text-[0.85rem] cursor-pointer transition-all duration-200 hover:opacity-85" onclick="showAccount()" style="background:rgba(30,144,255,0.15);color:var(--teal);box-shadow:none;">👤 My Account</button>
      </div>
    </div>
    <div id="nav-admin" style="display:none;">
      <div class="flex items-center gap-2 text-[0.85rem] font-semibold text-hotel-gold">
        <div class="size-8 rounded-full flex items-center justify-center text-[0.9rem] font-black" style="background:var(--gold);color:var(--primary);">A</div>
        <span style="color:var(--gold);">Admin</span>
        <button class="px-3.5 py-1.5 rounded-full bg-hotel-accent/15 text-hotel-accent border border-hotel-accent text-[0.78rem] font-bold cursor-pointer" onclick="doLogout()">Logout</button>
        <button class="px-5 py-2 rounded-full bg-hotel-accent text-white border-0 font-bold text-[0.85rem] cursor-pointer transition-all duration-200 hover:opacity-85" onclick="showAdminPanel()" style="position:relative;">
          👑 Admin Panel
          <span id="notif-badge" style="display:none;position:absolute;top:-6px;right:-6px;background:var(--accent);color:white;border-radius:50%;width:20px;height:20px;font-size:0.65rem;font-weight:900;align-items:center;justify-content:center;border:2px solid var(--primary);">0</span>
        </button>
      </div>
    </div>
  </div>
</nav>

<!-- ═══ HERO / MAIN SITE ═══ -->
<div id="main-site">

<!-- HERO -->
<section class="hero min-h-screen pt-[110px] px-10 pb-[60px] grid grid-cols-2 gap-[60px] items-center max-w-[1200px] mx-auto relative max-md:grid-cols-1 max-md:pt-[100px] max-md:px-5 max-md:pb-12 max-md:gap-9">
  <div>
    <div class="hero-label text-[0.72rem] font-extrabold tracking-[4px] uppercase text-hotel-accent mb-4 flex items-center gap-2">🏨 ROOM BOOKING SYSTEM</div>
    <h1 class="text-[clamp(2.4rem,5vw,4.2rem)] font-black leading-[1.1]">
      <span class="text-[clamp(1.8rem,4vw,3rem)]" style="font-family:'Kantumruy Pro',sans-serif">កក់បន្ទប់<br></span>
      <span class="text-hotel-accent">Easy, Fast</span><br>& Secure
    </h1>
    <p class="mt-5 text-base text-hotel-muted leading-[1.75]" id="hero-desc" style="font-family:'Kantumruy Pro',sans-serif">ជ្រើសរើសបន្ទប់ · ទូទាត់តាម QR Code · Admin យល់ព្រម · ទទួលការបញ្ជាក់</p>
    <div class="mt-9 flex gap-3.5 flex-wrap">
      <button class="px-9 py-4 rounded-full bg-hotel-accent text-white font-extrabold text-base border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_6px_24px_rgba(201,168,76,0.45)] hover:-translate-y-[3px] hover:shadow-[0_10px_36px_rgba(201,168,76,0.55)]" onclick="bookNowOrAuth()"> 🏨 <span id="cta-book-txt">កក់បន្ទប់ឥឡូវ</span></button>
      <button class="px-9 py-4 rounded-full bg-transparent text-white font-bold text-base border-2 border-white/20 cursor-pointer transition-all duration-[250ms] hover:bg-white/8 hover:border-white/40" onclick="document.getElementById('features').scrollIntoView({behavior:'smooth'})">ស្វែងយល់បន្ថែម</button>
    </div>
    <div class="mt-12 flex gap-9">
      <div><div class="text-[1.8rem] font-black text-hotel-gold">4</div><div class="text-[0.78rem] text-hotel-muted mt-0.5" style="font-family:'Kantumruy Pro',sans-serif">ប្រភេទបន្ទប់</div></div>
      <div><div class="text-[1.8rem] font-black text-hotel-gold">QR</div><div class="text-[0.78rem] text-hotel-muted mt-0.5" style="font-family:'Kantumruy Pro',sans-serif">ទូទាត់ងាយ</div></div>
      <div><div class="text-[1.8rem] font-black text-hotel-gold">24/7</div><div class="text-[0.78rem] text-hotel-muted mt-0.5" style="font-family:'Kantumruy Pro',sans-serif">Service</div></div>
    </div>
  </div>
  <div class="flex flex-col gap-3.5">
    <div class="grid grid-cols-2 gap-3.5">
      <div class="hero-feat-card hfc-teal rounded-[20px] py-[22px] px-5 border border-white/7 cursor-pointer transition-all duration-300 relative overflow-hidden" onclick="bookNowOrAuth()">
        <div class="hfc-glow"></div>
        <div class="text-[2rem] mb-2.5">🚀</div>
        <div class="hfc-title">កក់ក្នុង 2 នាទី</div>
        <div class="text-[0.72rem] font-bold text-hotel-muted mt-0.5 tracking-[0.5px]">Book in 2 Minutes</div>
        <div class="hfc-desc">ជ្រើសបន្ទប់ · បំពេញ Form · បញ្ជូន — Done!</div>
        <div class="absolute top-3.5 right-3.5 bg-hotel-teal text-white px-2.5 py-[3px] rounded-full text-[0.6rem] font-black tracking-[1px]">FAST</div>
      </div>
      <div class="hero-feat-card hfc-gold rounded-[20px] py-[22px] px-5 border border-white/7 cursor-pointer transition-all duration-300 relative overflow-hidden" onclick="document.getElementById('booking').scrollIntoView({behavior:'smooth'})">
        <div class="hfc-glow"></div>
        <div class="text-[2rem] mb-2.5">💎</div>
        <div class="hfc-title">ទូទាត់ QR</div>
        <div class="text-[0.72rem] font-bold text-hotel-muted mt-0.5 tracking-[0.5px]">QR Payment</div>
        <div class="hfc-desc">ABA · ACLEDA · Wing · Pi Pay — ទូទាត់ក្នុង 1 វិនាទី</div>
        <div class="absolute top-3.5 right-3.5 px-2.5 py-[3px] rounded-full text-[0.6rem] font-black tracking-[1px]" style="background:var(--gold);color:var(--primary);">EASY</div>
      </div>
      <div class="hero-feat-card hfc-green rounded-[20px] py-[22px] px-5 border border-white/7 cursor-pointer transition-all duration-300 relative overflow-hidden" onclick="bookNowOrAuth()">
        <div class="hfc-glow"></div>
        <div class="text-[2rem] mb-2.5">✨</div>
        <div class="hfc-title">Admin បញ្ជាក់ភ្លាម</div>
        <div class="text-[0.72rem] font-bold text-hotel-muted mt-0.5 tracking-[0.5px]">Instant Confirmation</div>
        <div class="hfc-desc">Admin Review · Accept / Reject · Invoice Auto-Generate</div>
        <div class="absolute top-3.5 right-3.5 text-white px-2.5 py-[3px] rounded-full text-[0.6rem] font-black tracking-[1px]" style="background:var(--green);">LIVE</div>
      </div>
      <div class="hero-feat-card hfc-accent rounded-[20px] py-[22px] px-5 border border-white/7 cursor-pointer transition-all duration-300 relative overflow-hidden" onclick="bookNowOrAuth()">
        <div class="hfc-glow"></div>
        <div class="text-[2rem] mb-2.5">🔐</div>
        <div class="hfc-title">សុវត្ថិភាព 100%</div>
        <div class="text-[0.72rem] font-bold text-hotel-muted mt-0.5 tracking-[0.5px]">Safe & Secure</div>
        <div class="hfc-desc">ការកក់ត្រូវបានការពារ · Protected Booking System</div>
        <div class="absolute top-3.5 right-3.5 text-white px-2.5 py-[3px] rounded-full text-[0.6rem] font-black tracking-[1px]" style="background:var(--accent);">SAFE</div>
      </div>
    </div>
    <div class="flex items-center justify-center gap-3 bg-white/4 border border-white/7 rounded-[14px] px-5 py-3 flex-wrap">
      <div class="flex items-center gap-[7px] text-[0.75rem] font-bold text-hotel-muted"><span class="size-[7px] rounded-full inline-block" style="background:var(--green);animation:pulse 2s infinite"></span><span>System Online 24/7</span></div>
      <div class="text-white/15 text-[0.9rem]">·</div>
      <div class="flex items-center gap-[7px] text-[0.75rem] font-bold text-hotel-muted"><span class="size-[7px] rounded-full inline-block" style="background:var(--gold);animation:pulse 2s infinite;animation-delay:.4s"></span><span>QR Pay Ready</span></div>
      <div class="text-white/15 text-[0.9rem]">·</div>
      <div class="flex items-center gap-[7px] text-[0.75rem] font-bold text-hotel-muted"><span class="size-[7px] rounded-full inline-block" style="background:var(--teal);animation:pulse 2s infinite;animation-delay:.8s"></span><span>Admin Active</span></div>
    </div>
  </div>
</section>

<!-- ═══ BOOKING FORM ═══ -->
<section id="booking" class="bg-hotel-surface py-20 px-10 relative overflow-hidden max-md:py-[60px] max-md:px-5">
  <p class="text-[0.72rem] font-black tracking-[4px] uppercase text-hotel-accent text-center mb-3">📋 ROOM BOOKING</p>
  <h2 class="section-heading text-[clamp(2rem,4vw,3rem)] font-black text-center mb-12"><span class="km">ចាប់ផ្តើមកក់ / </span>Start Booking</h2>

  <div class="booking-wrap rounded-[24px] px-10 py-9 relative z-[1] max-md:px-5 max-md:py-7">

    <!-- Step bar -->
    <div class="flex items-center mb-9" id="steps-bar">
      <div class="step flex flex-col items-center gap-1.5 active" id="s1">
        <div class="step-dot size-10 rounded-full flex items-center justify-center font-black text-[0.9rem] border-2 border-white/15 bg-white/5 text-hotel-muted transition-all duration-300">1</div><div class="step-lbl text-[0.68rem] text-hotel-muted font-bold whitespace-nowrap" style="font-family:'Kantumruy Pro',sans-serif" id="sl1">ជ្រើសបន្ទប់</div>
      </div>
      <div class="step-line flex-1 h-0.5 bg-white/8 mx-2 mb-[22px] transition-[background] duration-300" id="line1"></div>
      <div class="step flex flex-col items-center gap-1.5" id="s2">
        <div class="step-dot size-10 rounded-full flex items-center justify-center font-black text-[0.9rem] border-2 border-white/15 bg-white/5 text-hotel-muted transition-all duration-300">2</div><div class="step-lbl text-[0.68rem] text-hotel-muted font-bold whitespace-nowrap" style="font-family:'Kantumruy Pro',sans-serif" id="sl2">ព័ត៌មាន</div>
      </div>
      <div class="step-line flex-1 h-0.5 bg-white/8 mx-2 mb-[22px] transition-[background] duration-300" id="line2"></div>
      <div class="step flex flex-col items-center gap-1.5" id="s3">
        <div class="step-dot size-10 rounded-full flex items-center justify-center font-black text-[0.9rem] border-2 border-white/15 bg-white/5 text-hotel-muted transition-all duration-300">3</div><div class="step-lbl text-[0.68rem] text-hotel-muted font-bold whitespace-nowrap" style="font-family:'Kantumruy Pro',sans-serif" id="sl3">បញ្ជាក់</div>
      </div>
      <div class="step-line flex-1 h-0.5 bg-white/8 mx-2 mb-[22px] transition-[background] duration-300" id="line3"></div>
      <div class="step flex flex-col items-center gap-1.5" id="s4">
        <div class="step-dot size-10 rounded-full flex items-center justify-center font-black text-[0.9rem] border-2 border-white/15 bg-white/5 text-hotel-muted transition-all duration-300">4</div><div class="step-lbl text-[0.68rem] text-hotel-muted font-bold whitespace-nowrap" style="font-family:'Kantumruy Pro',sans-serif" id="sl4">ទូទាត់</div>
      </div>
      <div class="step-line flex-1 h-0.5 bg-white/8 mx-2 mb-[22px] transition-[background] duration-300" id="line4"></div>
      <div class="step flex flex-col items-center gap-1.5" id="s5">
        <div class="step-dot size-10 rounded-full flex items-center justify-center font-black text-[0.9rem] border-2 border-white/15 bg-white/5 text-hotel-muted transition-all duration-300">✓</div><div class="step-lbl text-[0.68rem] text-hotel-muted font-bold whitespace-nowrap" style="font-family:'Kantumruy Pro',sans-serif" id="sl5">រួចរាល់</div>
      </div>
    </div>

    <!-- STEP 1: Choose Room + Dates -->
    <div class="panel active" id="panel1">
      <p class="text-[1.05rem] font-extrabold mb-5" style="font-family:'Kantumruy Pro',sans-serif" id="p1-title">🏨 ជ្រើសបន្ទប់ / Choose Room</p>

      <!-- Custom Calendar Date Picker -->
      <div id="cal-picker-wrap" class="rounded-[16px] py-[18px] px-5 mb-5" style="background:rgba(30,144,255,0.07);border:1.5px solid rgba(30,144,255,0.25);">
        <div class="text-[0.78rem] font-extrabold mb-[14px] tracking-[0.5px]" style="color:var(--teal);">📅 ជ្រើសថ្ងៃជាមុនសិន — Pick your dates (🔴 = Sold Out)</div>

        <!-- Room selector for calendar blocking -->
        <div class="mb-3">
          <div class="text-[0.7rem] text-hotel-muted mb-1.5" style="font-family:'Kantumruy Pro',sans-serif;">ជ្រើសបន្ទប់ ដើម្បីមើលថ្ងៃរវល់ / Select room to see its booked days:</div>
          <div class="flex gap-2 flex-wrap" id="cal-room-tabs">
            <!-- generated by JS -->
          </div>
        </div>

        <!-- Calendar grid -->
        <div class="bg-white/3 border border-white/8 rounded-[12px] overflow-hidden">
          <!-- Calendar header -->
          <div class="flex items-center justify-between px-4 py-3 border-b border-white/7 bg-white/2">
            <button id="cal-prev" onclick="calPickerShift(-1)" class="size-[30px] rounded-full bg-white/8 border-0 text-white text-base cursor-pointer flex items-center justify-center">‹</button>
            <div class="text-center">
              <div id="cal-month-title" class="text-[0.95rem] font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;"></div>
              <div class="text-[0.65rem] text-hotel-muted mt-px">ថ្ងៃក្រហម = Sold Out &nbsp;|&nbsp; ចុច 2 ដង = Check-in → Check-out</div>
            </div>
            <button id="cal-next" onclick="calPickerShift(1)" class="size-[30px] rounded-full bg-white/8 border-0 text-white text-base cursor-pointer flex items-center justify-center">›</button>
          </div>
          <!-- Day-of-week headers -->
          <div class="grid grid-cols-7 text-center px-2 pt-2 pb-1 gap-0.5">
            <div class="text-[0.65rem] text-hotel-muted font-bold">Su</div>
            <div class="text-[0.65rem] text-hotel-muted font-bold">Mo</div>
            <div class="text-[0.65rem] text-hotel-muted font-bold">Tu</div>
            <div class="text-[0.65rem] text-hotel-muted font-bold">We</div>
            <div class="text-[0.65rem] text-hotel-muted font-bold">Th</div>
            <div class="text-[0.65rem] text-hotel-muted font-bold">Fr</div>
            <div class="text-[0.65rem] text-hotel-accent font-bold">Sa</div>
          </div>
          <!-- Calendar day cells -->
          <div id="cal-picker-grid" class="grid grid-cols-7 gap-0.5 px-2 pt-1 pb-2.5"></div>
        </div>

        <!-- Selected range display -->
        <div id="cal-selected-display" class="mt-3 px-[14px] py-[10px] bg-white/3 rounded-[10px] text-[0.82rem]" style="display:none;">
          <div class="flex gap-[14px] flex-wrap">
            <div><span class="text-[0.68rem] text-hotel-muted block mb-0.5" style="font-family:'Kantumruy Pro',sans-serif;">ថ្ងៃចូល / Check-in</span><strong id="cal-ci-display" style="color:var(--teal);">—</strong></div>
            <div class="w-px bg-white/8"></div>
            <div><span class="text-[0.68rem] text-hotel-muted block mb-0.5" style="font-family:'Kantumruy Pro',sans-serif;">ថ្ងៃចេញ / Check-out</span><strong id="cal-co-display" style="color:var(--accent);">—</strong></div>
            <div class="w-px bg-white/8"></div>
            <div><span class="text-[0.68rem] text-hotel-muted block mb-0.5" style="font-family:'Kantumruy Pro',sans-serif;">រយៈពេល / Nights</span><strong id="cal-nights-display" style="color:var(--gold);">—</strong></div>
          </div>
        </div>
        <div id="date-range-hint" class="mt-2 text-[0.78rem] text-hotel-muted" style="font-family:'Kantumruy Pro',sans-serif;display:none;"></div>
      </div>

      <!-- Hidden real inputs (used by all existing logic) -->
      <input type="hidden" id="inp-checkin">
      <input type="hidden" id="inp-checkout">

      <div class="grid grid-cols-3 gap-4 mb-5 max-md:grid-cols-2" id="room-grid"></div>
      <div id="login-hint" style="text-align:center;padding:12px;background:rgba(201,168,76,0.08);border-radius:12px;font-size:0.82rem;color:var(--accent);font-family:'Kantumruy Pro',sans-serif;margin-top:4px;">
        🔑 ត្រូវការ Login ដើម្បីបន្ត — ចុច "បន្ទាប់" ហើយ Login
      </div>
      <div class="flex justify-end gap-3 mt-6">
        <button class="px-10 py-[14px] rounded-full bg-hotel-accent text-white font-black text-[0.95rem] border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(201,168,76,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(201,168,76,0.55)]" onclick="goStep(2)" id="btn-next1">បន្ទាប់ →</button>
      </div>
    </div>

    <!-- STEP 2: Personal Info (dates removed — already in Step 1) -->
    <div class="panel" id="panel2">
      <p class="text-[1.05rem] font-extrabold mb-5" style="font-family:'Kantumruy Pro',sans-serif" id="p2-title">👤 ព័ត៌មានផ្ទាល់ខ្លួន / Your Information</p>
      <!-- Date summary (read-only reminder) -->
      <div id="step2-date-summary" style="display:flex;gap:12px;margin-bottom:18px;padding:12px 16px;background:rgba(30,144,255,0.07);border:1px solid rgba(30,144,255,0.2);border-radius:12px;font-size:0.82rem;align-items:center;flex-wrap:wrap;">
        <span style="color:var(--teal);font-weight:800;">📅</span>
        <span id="step2-room-name" style="font-weight:800;color:var(--white);font-family:'Kantumruy Pro',sans-serif;"></span>
        <span style="color:var(--muted);">|</span>
        <span id="step2-date-info" style="color:var(--teal);font-weight:700;"></span>
        <a href="#" onclick="goStep(1);return false;" style="margin-left:auto;font-size:0.72rem;color:var(--muted);text-decoration:underline;">← ផ្លាស់ Date</a>
      </div>
      <div class="grid grid-cols-2 max-md:grid-cols-1 gap-[18px] mb-[18px]">
        <div><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2" style="font-family:inherit;">ឈ្មោះ / Name</label><input type="text" id="inp-name" placeholder="ឈ្មោះពេញ" class="w-full px-[18px] py-[14px] bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 appearance-none placeholder:text-hotel-muted focus:border-hotel-accent focus:bg-[rgba(201,168,76,0.06)] focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></div>
        <div><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2" style="font-family:inherit;">អ៊ីម៉ែល / Email</label><input type="email" id="inp-email" placeholder="your@email.com" class="w-full px-[18px] py-[14px] bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 appearance-none placeholder:text-hotel-muted focus:border-hotel-accent focus:bg-[rgba(201,168,76,0.06)] focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></div>
      </div>
      <div class="grid grid-cols-2 max-md:grid-cols-1 gap-[18px] mb-[18px]">
        <div><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2" style="font-family:inherit;">ទូរស័ព្ទ / Phone</label><input type="tel" id="inp-phone" placeholder="012 345 678" class="w-full px-[18px] py-[14px] bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 appearance-none placeholder:text-hotel-muted focus:border-hotel-accent focus:bg-[rgba(201,168,76,0.06)] focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></div>
        <div><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2" style="font-family:inherit;">ចំនួនអ្នក / Guests</label>
          <select id="inp-guests" class="w-full px-[18px] py-[14px] bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 appearance-none focus:border-hotel-accent focus:bg-[rgba(201,168,76,0.06)] focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]">
            <option value="1">1 នាក់</option>
            <option value="2" selected>2 នាក់</option>
            <option value="3">3 នាក់</option>
            <option value="4">4 នាក់</option>
            <option value="5+">5+ នាក់</option>
          </select>
        </div>
      </div>
      <div class="mb-[18px]">
        <div><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2" style="font-family:inherit;">កំណត់សម្គាល់ / Note</label><textarea id="inp-note" placeholder="តម្រូវការបន្ថែម..." class="w-full px-[18px] py-[14px] bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 resize-none h-20 placeholder:text-hotel-muted focus:border-hotel-accent focus:bg-[rgba(201,168,76,0.06)] focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></textarea></div>
      </div>
      <div class="flex justify-end gap-3 mt-6">
        <button class="px-7 py-3 rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" onclick="goStep(1)">← ត្រឡប់</button>
        <button class="px-10 py-[14px] rounded-full bg-hotel-accent text-white font-black text-[0.95rem] border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(201,168,76,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(201,168,76,0.55)]" onclick="goStep(3)">បន្ទាប់ →</button>
      </div>
    </div>

    <!-- STEP 3: Confirm -->
    <div class="panel" id="panel3">
      <p class="text-[1.05rem] font-extrabold mb-5" style="font-family:'Kantumruy Pro',sans-serif" id="p3-title">✅ បញ្ជាក់ការកក់ / Confirm Booking</p>
      <div id="confirm-box"></div>
      <div style="padding:14px 20px;background:rgba(232,197,109,0.08);border:1px solid rgba(232,197,109,0.2);border-radius:12px;font-size:0.82rem;color:var(--gold);font-family:'Kantumruy Pro',sans-serif;margin-bottom:20px;">
        ⚠️ <strong>ស្ថានភាព: Pending</strong> — បន្ទាប់ពីទូទាត់ Admin នឹងត្រួតពិនិត្យ និងបញ្ជាក់ការកក់របស់អ្នក
      </div>
      <div class="flex justify-end gap-3 mt-6">
        <button class="px-7 py-3 rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" onclick="goStep(2)">← ត្រឡប់</button>
        <button class="px-10 py-[14px] rounded-full bg-hotel-accent text-white font-black text-[0.95rem] border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(201,168,76,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(201,168,76,0.55)]" onclick="goStep(4)">ទូទាត់ →</button>
      </div>
    </div>

    <!-- STEP 4: QR Payment with Camera -->
    <div class="panel" id="panel4">
      <p class="text-[1.05rem] font-extrabold mb-5" style="font-family:'Kantumruy Pro',sans-serif" id="p4-title">📲 ទូទាត់តាម QR / QR Payment</p>

      <!-- State A: Show QR + Open Camera button -->
      <div id="qr-state-main">
        <div class="text-center py-2">
          <div style="font-size:0.82rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-bottom:12px;">
            📸 ស្កែន QR ជាមួយ ABA, ACLEDA, Wing, Pi Pay
          </div>
          <div class="inline-block bg-white rounded-[20px] p-5 mb-4 shadow-[0_8px_32px_rgba(201,168,76,0.25)]">
            <canvas id="qr-canvas" width="200" height="200" class="block"></canvas>
          </div>
          <div class="inline-block bg-hotel-accent text-white px-7 py-[10px] rounded-full text-[1.5rem] font-black mt-3 mb-2" style="font-family:'Plus Jakarta Sans',sans-serif;" id="qr-amount-show">$0</div>
          <div style="font-size:0.8rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-top:8px;" id="qr-booking-id">Booking #DEMO-001</div>
          <div class="flex justify-center gap-[10px] flex-wrap mt-4">
            <span class="px-4 py-[7px] rounded-full text-[0.75rem] font-extrabold bg-[rgba(209,77,0,0.15)] text-orange-400 border border-[rgba(209,77,0,0.3)]">ABA</span>
            <span class="px-4 py-[7px] rounded-full text-[0.75rem] font-extrabold bg-[rgba(0,64,176,0.15)] text-blue-400 border border-[rgba(0,64,176,0.3)]">ACLEDA</span>
            <span class="px-4 py-[7px] rounded-full text-[0.75rem] font-extrabold bg-[rgba(196,121,0,0.15)] text-hotel-gold border border-[rgba(196,121,0,0.3)]">Wing</span>
            <span class="px-4 py-[7px] rounded-full text-[0.75rem] font-extrabold bg-[rgba(119,0,204,0.15)] text-purple-400 border border-[rgba(119,0,204,0.3)]">Pi Pay</span>
          </div>
          <div style="margin-top:24px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <button class="px-10 py-[14px] rounded-full text-white font-black text-[0.95rem] border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(39,174,96,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(39,174,96,0.55)]" onclick="openCamera()" style="background:var(--green);display:inline-block;margin:0 auto;">
              📷 បើក Camera ដើម្បីស្កែន
            </button>
            <button onclick="instantDemoPay()" style="display:inline-block;background:rgba(232,197,109,0.15);color:var(--gold);border:1.5px solid rgba(232,197,109,0.4);border-radius:12px;padding:12px 20px;font-size:0.85rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;" onmouseover="this.style.background='rgba(232,197,109,0.25)'" onmouseout="this.style.background='rgba(232,197,109,0.15)'">
              ⚡ បង់ប្រាក់ Demo ភ្លាម (Skip Camera)
            </button>
          </div>
          <div style="margin-top:12px;">
            <button class="px-7 py-3 rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" onclick="goStep(3)" style="display:inline-block;margin:0 auto;">← ត្រឡប់</button>
          </div>
        </div>
        <div style="background:rgba(30,144,255,0.08);border:1px solid rgba(30,144,255,0.2);border-radius:12px;padding:14px;margin-top:20px;font-size:0.78rem;color:var(--teal);font-family:'Kantumruy Pro',sans-serif;line-height:1.6;">
          📌 <strong>Demo Note:</strong> ចុច "បើក Camera" → ចង្អុល Camera ទៅ QR → ចុច "បានស្កែន" · ប្រសិនបើ 5 នាទីគ្មាន Scan → Payment Failed
        </div>
      </div>

      <!-- State B: Camera Live View -->
      <div id="qr-state-camera" style="display:none;">
        <div style="text-align:center;">
          <div style="font-size:1rem;font-weight:800;font-family:'Kantumruy Pro',sans-serif;margin-bottom:12px;color:var(--teal);">📷 ចង្អុល Camera ទៅ QR Code</div>
          <!-- Countdown timer -->
          <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.3);border-radius:20px;padding:8px 20px;font-size:0.9rem;font-weight:800;color:var(--accent);margin-bottom:16px;">
            ⏱️ <span id="cam-timer">5:00</span>
          </div>
          <!-- Auto-scan status indicator -->
          <div id="scan-status" style="display:inline-flex;align-items:center;gap:6px;background:rgba(39,174,96,0.1);border:1px solid rgba(39,174,96,0.3);border-radius:20px;padding:6px 16px;font-size:0.78rem;font-weight:700;color:var(--green);margin-bottom:16px;margin-left:8px;">
            🔍 កំពុងស្កែន...
          </div>
          <div style="position:relative;display:inline-block;border-radius:16px;overflow:hidden;border:3px solid var(--teal);box-shadow:0 0 30px rgba(30,144,255,0.4);">
            <video id="cam-video" autoplay playsinline muted style="width:280px;height:220px;object-fit:cover;display:block;background:#000;"></video>
            <!-- Hidden canvas for jsQR processing -->
            <canvas id="qr-scan-canvas" style="display:none;"></canvas>
            <!-- Scan frame overlay -->
            <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:140px;height:140px;border:3px solid var(--teal);border-radius:8px;box-shadow:0 0 0 9999px rgba(0,0,0,0.35);pointer-events:none;"></div>
            <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:140px;height:140px;pointer-events:none;">
              <div style="position:absolute;top:0;left:0;width:20px;height:20px;border-top:4px solid var(--green);border-left:4px solid var(--green);border-radius:3px 0 0 0;"></div>
              <div style="position:absolute;top:0;right:0;width:20px;height:20px;border-top:4px solid var(--green);border-right:4px solid var(--green);border-radius:0 3px 0 0;"></div>
              <div style="position:absolute;bottom:0;left:0;width:20px;height:20px;border-bottom:4px solid var(--green);border-left:4px solid var(--green);border-radius:0 0 0 3px;"></div>
              <div style="position:absolute;bottom:0;right:0;width:20px;height:20px;border-bottom:4px solid var(--green);border-right:4px solid var(--green);border-radius:0 0 3px 0;"></div>
              <!-- Scan line animation -->
              <div id="scan-line" style="position:absolute;left:0;right:0;height:3px;background:linear-gradient(90deg,transparent,var(--green),transparent);animation:scanline 2s linear infinite;top:10px;"></div>
            </div>
          </div>
          <div style="margin-top:8px;font-size:0.78rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">ចង្អុល QR Code ទៅក្នុង frame បៃតង — ស្កែន Auto ភ្លាម!</div>
          <div style="margin-top:16px;">
            <button class="px-7 py-3 rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" onclick="closeCamera()" style="display:inline-block;">✕ បិទ Camera</button>
          </div>
          <div style="margin-top:12px;font-size:0.75rem;color:rgba(232,197,109,0.8);font-family:'Kantumruy Pro',sans-serif;background:rgba(232,197,109,0.08);border:1px solid rgba(232,197,109,0.2);border-radius:10px;padding:8px 14px;">
            ⚡ <strong>Demo Auto-Scan:</strong> ប្រព័ន្ធ Auto ស្កែន <strong>ក្នុង 3 វិនាទី</strong> — ឬចុច <button onclick="onCameraScanned()" style="background:var(--green);color:white;border:none;border-radius:10px;padding:3px 10px;font-size:0.72rem;font-weight:700;cursor:pointer;font-family:inherit;">✅ Simulate Scan</button> ភ្លាម
          </div>
        </div>
      </div>

      <!-- State C: Verifying -->
      <div id="qr-state-verifying" style="display:none;text-align:center;padding:40px 0;">
        <div class="size-14 border-[5px] border-white/10 border-t-green-500 rounded-full animate-[spin_.8s_linear_infinite] mx-auto mb-5"></div>
        <div style="font-size:1.1rem;font-weight:800;font-family:'Kantumruy Pro',sans-serif;margin-bottom:8px;">កំពុងផ្ទៀងផ្ទាត់...</div>
        <div style="font-size:0.85rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">Verifying payment · Please wait...</div>
      </div>

      <!-- State D: Payment Failed -->
      <div id="qr-state-failed" style="display:none;text-align:center;padding:40px 0;">
        <div style="font-size:4rem;margin-bottom:16px;">❌</div>
        <div style="font-size:1.4rem;font-weight:900;color:var(--accent);margin-bottom:8px;font-family:'Kantumruy Pro',sans-serif;">ការទូទាត់មិនជោគជ័យ!</div>
        <div style="font-size:0.9rem;color:var(--muted);margin-bottom:24px;font-family:'Kantumruy Pro',sans-serif;">អស់ 5 នាទី — គ្មាន QR Scan · Payment Failed<br>សូម Try Again</div>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
          <button class="px-10 py-[14px] rounded-full text-white font-black text-[0.95rem] border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(39,174,96,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(39,174,96,0.55)]" onclick="retryPayment()" style="background:var(--green);display:inline-block;">🔄 ព្យាយាមមើលទៀត (Try Again)</button>
          <button class="px-7 py-3 rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" onclick="goStep(3)" style="display:inline-block;">← ត្រឡប់</button>
        </div>
      </div>
    </div>

    <!-- STEP 5: Success (Pending Admin) -->
    <div class="panel" id="panel5">
      <div style="text-align:center;padding:20px 0;">
        <div style="font-size:4.5rem;margin-bottom:16px;">🎉</div>
        <h2 style="font-size:1.7rem;font-weight:900;color:var(--green);margin-bottom:12px;font-family:'Kantumruy Pro',sans-serif;" id="success-title">ការទូទាត់ជោគជ័យ!</h2>
        <p style="color:var(--muted);font-size:0.9rem;margin-bottom:24px;font-family:'Kantumruy Pro',sans-serif;" id="success-desc">ការកក់របស់អ្នកបានទទួល — Admin នឹងត្រួតពិនិត្យ និងបញ្ជាក់ក្នុងពេលឆាប់ៗ</p>
        
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(232,197,109,0.1);border:1px solid rgba(232,197,109,0.3);border-radius:20px;padding:10px 20px;font-size:0.82rem;color:var(--gold);font-family:'Kantumruy Pro',sans-serif;margin-bottom:24px;">
          ⏳ Status: Pending → Admin Review
        </div>

        <div id="success-box" style="text-align:left;"></div>
        
        <div style="display:flex;gap:12px;justify-content:center;margin-top:24px;flex-wrap:wrap;">
          <button class="px-10 py-[14px] rounded-full bg-hotel-accent text-white font-black text-[0.95rem] border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(201,168,76,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(201,168,76,0.55)]" onclick="showAccount()">👤 មើលការកក់របស់ខ្ញុំ</button>
          <button class="px-7 py-3 rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" onclick="resetBooking()" style="display:inline-block;">+ កក់ម្តងទៀត</button>
        </div>
      </div>
    </div>

  </div><!-- /booking-wrap -->
</section>

<!-- FEATURES -->
<section id="features" class="py-20 px-10 max-w-[1100px] mx-auto max-md:px-5">
  <p class="text-[0.72rem] font-black tracking-[4px] uppercase text-hotel-accent text-center mb-3">✨ WHY US</p>
  <h2 class="text-[clamp(2rem,4vw,3rem)] font-black text-center mb-12 text-white">ហេតុអ្វីជ្រើសយើង?</h2>
  <div class="grid grid-cols-3 max-md:grid-cols-1 gap-6">
    <div class="feat-card bg-white/[0.03] border border-white/[0.07] rounded-[22px] px-7 py-8 transition-all duration-300">
      <div class="text-[2.4rem] mb-4">⚡</div>
      <div class="text-base font-extrabold mb-2" style="font-family:'Kantumruy Pro',sans-serif;">រហ័ស & ងាយស្រួល</div>
      <div class="text-[0.85rem] text-hotel-muted leading-[1.65]" style="font-family:'Kantumruy Pro',sans-serif;">កក់បន្ទប់ក្នុងរយៈពេលតែ 3 ជំហាន — ជ្រើស, ទូទាត់, រង់ចាំ Admin បញ្ជាក់</div>
    </div>
    <div class="feat-card bg-white/[0.03] border border-white/[0.07] rounded-[22px] px-7 py-8 transition-all duration-300">
      <div class="text-[2.4rem] mb-4">🔒</div>
      <div class="text-base font-extrabold mb-2" style="font-family:'Kantumruy Pro',sans-serif;">ទូទាត់ QR Code</div>
      <div class="text-[0.85rem] text-hotel-muted leading-[1.65]" style="font-family:'Kantumruy Pro',sans-serif;">ទូទាត់តាម QR KHQR format — ស្គាន់បានជាមួយ ABA, ACLEDA, Wing, Pi Pay</div>
    </div>
    <div class="feat-card bg-white/[0.03] border border-white/[0.07] rounded-[22px] px-7 py-8 transition-all duration-300">
      <div class="text-[2.4rem] mb-4">🛡️</div>
      <div class="text-base font-extrabold mb-2" style="font-family:'Kantumruy Pro',sans-serif;">Admin ត្រួតពិនិត្យ</div>
      <div class="text-[0.85rem] text-hotel-muted leading-[1.65]" style="font-family:'Kantumruy Pro',sans-serif;">Admin ពិនិត្យការទូទាត់ — Accept ឬ Reject — Client ទទួលដំណឹងភ្លាម</div>
    </div>
  </div>
</section>

<!-- LUXURY GALLERY STRIP -->
<section style="padding:60px 40px; background:var(--primary);">
  <p class="text-[0.72rem] font-black tracking-[4px] uppercase text-hotel-accent text-center mb-[10px]">📸 GALLERY</p>
  <h2 class="text-[clamp(2rem,4vw,3rem)] font-black text-center mb-8">រូបភាពបន្ទប់ / Room Gallery</h2>
  <!-- Row 1: 3 large images -->
  <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:12px; margin-bottom:12px;">
    <div style="border-radius:16px; overflow:hidden; height:220px; position:relative;">
      <img src="https://images.unsplash.com/photo-1566665797739-167e4b9bfcf9?w=900&q=80" alt="Deluxe Room" style="width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s;">
      <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(15,52,96,0.7) 0%,transparent 50%);"></div>
      <div style="position:absolute;bottom:14px;left:16px;font-size:0.9rem;font-weight:800;font-family:'Kantumruy Pro',sans-serif;">🌟 Deluxe Room — $70/night</div>
    </div>
    <div style="border-radius:16px; overflow:hidden; height:220px; position:relative;">
      <img src="https://images.unsplash.com/photo-1571003123771-bd6a098f5042?w=600&q=80" alt="Suite VIP" style="width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s;">
      <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(15,52,96,0.7) 0%,transparent 50%);"></div>
      <div style="position:absolute;bottom:14px;left:16px;font-size:0.9rem;font-weight:800;font-family:'Kantumruy Pro',sans-serif;">👑 Suite VIP</div>
    </div>
    <div style="border-radius:16px; overflow:hidden; height:220px; position:relative;">
      <img src="https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80" alt="Standard Room" style="width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s;">
      <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(15,52,96,0.7) 0%,transparent 50%);"></div>
      <div style="position:absolute;bottom:14px;left:16px;font-size:0.9rem;font-weight:800;font-family:'Kantumruy Pro',sans-serif;">🛏️ Standard</div>
    </div>
  </div>
  <!-- Row 2: 4 smaller images -->
  <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:12px;">
    <div style="border-radius:14px; overflow:hidden; height:140px; position:relative;">
      <img src="https://images.unsplash.com/photo-1540541338287-41700207dee6?w=500&q=80" alt="Pool" style="width:100%;height:100%;object-fit:cover;display:block;">
      <div style="position:absolute;inset:0;background:rgba(15,52,96,0.35);"></div>
      <div style="position:absolute;bottom:10px;left:12px;font-size:0.75rem;font-weight:700;font-family:'Kantumruy Pro',sans-serif;">🏊 Pool</div>
    </div>
    <div style="border-radius:14px; overflow:hidden; height:140px; position:relative;">
      <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=500&q=80" alt="Restaurant" style="width:100%;height:100%;object-fit:cover;display:block;">
      <div style="position:absolute;inset:0;background:rgba(15,52,96,0.35);"></div>
      <div style="position:absolute;bottom:10px;left:12px;font-size:0.75rem;font-weight:700;font-family:'Kantumruy Pro',sans-serif;">🍽️ Restaurant</div>
    </div>
    <div style="border-radius:14px; overflow:hidden; height:140px; position:relative;">
      <img src="https://images.unsplash.com/photo-1501117716987-66b2f85e8e50?w=500&q=80" alt="AC Room" style="width:100%;height:100%;object-fit:cover;display:block;">
      <div style="position:absolute;inset:0;background:rgba(15,52,96,0.35);"></div>
      <div style="position:absolute;bottom:10px;left:12px;font-size:0.75rem;font-weight:700;font-family:'Kantumruy Pro',sans-serif;">🛏️ AC Room</div>
    </div>
    <div style="border-radius:14px; overflow:hidden; height:140px; position:relative;">
      <img src="https://images.unsplash.com/photo-1573843981267-be1480825de8?w=500&q=80" alt="Lobby" style="width:100%;height:100%;object-fit:cover;display:block;">
      <div style="position:absolute;inset:0;background:rgba(15,52,96,0.35);"></div>
      <div style="position:absolute;bottom:10px;left:12px;font-size:0.75rem;font-weight:700;font-family:'Kantumruy Pro',sans-serif;">🏨 Lobby</div>
    </div>
  </div>
  <div style="text-align:center;margin-top:28px;">
    <button class="btn-hero" onclick="bookNowOrAuth()" style="display:inline-block;">📅 ចុចកក់ឥឡូវ — Book Now</button>
  </div>
</section>

<!-- FOOTER -->
<footer style="background:var(--surface);border-top:1px solid rgba(255,255,255,0.06);padding:48px 40px 32px;">
  <div style="max-width:900px;margin:0 auto;">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:32px;margin-bottom:36px;">
      <div>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
          <div style="width:10px;height:10px;border-radius:50%;background:var(--accent);animation:pulse 2s infinite;"></div>
          <span style="font-size:1.1rem;font-weight:900;">Hotel Booking System</span>
          <span style="font-size:0.6rem;font-weight:900;background:var(--gold);color:var(--primary);padding:2px 8px;border-radius:10px;letter-spacing:1px;">DEMO</span>
        </div>
        <p style="font-size:0.82rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;line-height:1.7;max-width:280px;">
          🎓 គម្រោងបញ្ចប់ការសិក្សាឆ្នាំទី ៤<br>Final Year Project — សាកលវិទ្យាល័យ
        </p>
      </div>
      <div>
        <div style="font-size:0.65rem;font-weight:900;letter-spacing:3px;text-transform:uppercase;color:var(--muted);margin-bottom:12px;">Features</div>
        <div style="display:flex;flex-direction:column;gap:7px;font-size:0.82rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">
          <span>🏨 Room Booking System</span>
          <span>📲 QR Payment (Demo)</span>
          <span>👑 Admin Dashboard</span>
          <span>📋 Auto Invoice</span>
          <span>📅 Room Calendar</span>
        </div>
      </div>
    </div>
    <div style="border-top:1px solid rgba(255,255,255,0.06);padding-top:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <p style="font-size:0.75rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">
        © 2025 Hotel Booking System · Final Year Project · Built with HTML, CSS, JavaScript
      </p>
      <div style="display:flex;align-items:center;gap:6px;font-size:0.72rem;color:rgba(39,174,96,0.7);">
        <span style="width:6px;height:6px;border-radius:50%;background:var(--green);display:inline-block;animation:pulse 2s infinite;"></span>
        Demo Mode Active
      </div>
    </div>
  </div>
</footer>

</div><!-- /main-site -->

<!-- ═══ ACCOUNT DASHBOARD ═══ -->
<div id="account-panel" class="min-h-screen bg-hotel-primary pt-[110px] px-10 pb-[60px]">
  <div class="max-w-[900px] mx-auto">
    <div class="flex items-center gap-5 mb-10">
      <div class="size-[70px] rounded-full flex items-center justify-center text-[1.8rem] font-black shrink-0" style="background:linear-gradient(135deg,var(--accent),var(--teal));" id="acc-avatar-icon">U</div>
      <div>
        <div class="text-[1.5rem] font-black" style="font-family:'Kantumruy Pro',sans-serif;" id="acc-name">User Name</div>
        <div class="text-[0.85rem] text-hotel-muted mt-1" id="acc-email">user@email.com</div>
        <div style="margin-top:8px;display:flex;gap:8px;">
          <button class="rounded-full bg-hotel-accent text-white font-black border-0 cursor-pointer transition-all duration-[250ms] shadow-[0_4px_20px_rgba(201,168,76,0.4)] hover:-translate-y-0.5 hover:shadow-[0_8px_30px_rgba(201,168,76,0.55)]" style="padding:8px 20px;font-size:0.82rem;" onclick="scrollToBooking()">📅 + New Booking</button>
          <button class="rounded-full bg-white/6 text-hotel-muted font-bold border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" style="display:inline-block;padding:8px 20px;" onclick="showMainSite()">← Back</button>
        </div>
      </div>
    </div>

    <div class="text-base font-extrabold mb-[18px] pb-[10px] border-b border-white/[0.07]" style="font-family:'Kantumruy Pro',sans-serif;">📋 ការកក់របស់ខ្ញុំ / My Bookings</div>
    <div id="my-bookings-list">
      <div style="text-align:center;padding:40px;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">
        <div style="font-size:3rem;margin-bottom:12px;">📭</div>
        <div>មិនទាន់មានការកក់ — <a href="#booking" onclick="showMainSite();setTimeout(()=>scrollToBooking(),100);return false;" style="color:var(--accent);">កក់ម្តងដំបូង!</a></div>
      </div>
    </div>
  </div>
</div>

<!-- ═══ ADMIN PANEL ═══ -->
<div id="admin-panel" class="fixed inset-0 z-[300] bg-hotel-primary pt-[74px]">
  <div class="h-full overflow-y-auto">
  <div class="grid grid-cols-[260px_1fr] max-md:grid-cols-1 min-h-[calc(100vh-74px)]">
    <div class="bg-hotel-surface border-r border-white/[0.06] px-5 py-7 max-md:hidden" style="font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;">
      <h3 class="text-[0.65rem] font-black tracking-[3px] uppercase text-hotel-muted mb-4 px-2">ADMIN MENU</h3>
      <div class="sidebar-item active" onclick="adminNav('bookings',this)">
        <span class="si-icon">📋</span> Review Bookings
      </div>
      <div class="sidebar-item" onclick="adminNav('calendar',this)">
        <span class="si-icon">📅</span> Room Calendar
      </div>
      <div class="sidebar-item" onclick="adminNav('cancelreqs',this)" id="sidebar-cancelreqs">
        <span class="si-icon">📩</span> Cancel Requests
        <span id="cancel-req-count" style="display:none;margin-left:auto;background:var(--accent);color:white;border-radius:50%;width:18px;height:18px;font-size:0.6rem;font-weight:900;align-items:center;justify-content:center;">0</span>
      </div>
      <div class="sidebar-item" onclick="adminNav('rooms',this)">
        <span class="si-icon">🛏️</span> Manage Rooms
      </div>
      <div class="sidebar-item" onclick="adminNav('invoices',this)">
        <span class="si-icon">🧾</span> Invoices
      </div>
      <div style="margin-top:32px;padding:16px;background:rgba(201,168,76,0.08);border-radius:12px;">
        <div style="font-size:0.7rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-bottom:4px;">DEMO NOTE</div>
        <div style="font-size:0.75rem;color:var(--gold);font-family:'Kantumruy Pro',sans-serif;line-height:1.6;">
          Admin: admin@demo.com<br>Password: admin<br>ចុច Accept/Reject ដើម្បី Simulate
        </div>
      </div>
      <div style="margin-top:16px;">
        <button class="rounded-full bg-white/6 text-hotel-muted font-bold text-[0.85rem] border border-white/10 cursor-pointer transition-all duration-200 hover:bg-white/10 hover:text-white" style="display:block;width:100%;text-align:center;padding:12px 28px;" onclick="showMainSite()">← Back to Site</button>
      </div>
    </div>

    <div class="px-10 py-8 max-md:px-5" style="font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;">
      <!-- Notifications banner -->
      <div id="admin-notif-list" style="display:none;margin-bottom:16px;background:linear-gradient(135deg,rgba(30,144,255,0.1),rgba(30,144,255,0.05));border:1.5px solid rgba(30,144,255,0.35);border-radius:16px;padding:16px 20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
          <div style="font-weight:800;font-size:0.9rem;color:var(--teal);">🔔 Notifications — New Bookings</div>
          <button onclick="clearNotifications()" style="background:none;border:none;color:var(--muted);font-size:0.75rem;cursor:pointer;font-family:inherit;">✓ Mark all read</button>
        </div>
        <div id="notif-items"></div>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-4 max-md:grid-cols-2 gap-[18px] mb-8" id="admin-stats">
        <div class="bg-white/4 border border-white/8 rounded-2xl p-[22px]"><div class="text-[1.6rem] mb-[10px]">⏳</div><div class="text-[1.8rem] font-black text-hotel-gold" style="font-family:'Plus Jakarta Sans',sans-serif;" id="stat-pending">0</div><div class="text-[0.78rem] text-hotel-muted mt-1" style="font-family:'Kantumruy Pro',sans-serif;">Pending</div></div>
        <div class="bg-white/4 border border-white/8 rounded-2xl p-[22px]"><div class="text-[1.6rem] mb-[10px]">✅</div><div class="text-[1.8rem] font-black text-hotel-teal" style="font-family:'Plus Jakarta Sans',sans-serif;" id="stat-confirmed">0</div><div class="text-[0.78rem] text-hotel-muted mt-1" style="font-family:'Kantumruy Pro',sans-serif;">Confirmed</div></div>
        <div class="bg-white/4 border border-white/8 rounded-2xl p-[22px]"><div class="text-[1.6rem] mb-[10px]">💰</div><div class="text-[1.8rem] font-black text-green-500" style="font-family:'Plus Jakarta Sans',sans-serif;" id="stat-revenue">$0</div><div class="text-[0.78rem] text-hotel-muted mt-1" style="font-family:'Kantumruy Pro',sans-serif;">Total Revenue</div></div>
        <div class="bg-white/4 border border-white/8 rounded-2xl p-[22px]"><div class="text-[1.6rem] mb-[10px]">❌</div><div class="text-[1.8rem] font-black text-hotel-accent" style="font-family:'Plus Jakarta Sans',sans-serif;" id="stat-cancelled">0</div><div class="text-[0.78rem] text-hotel-muted mt-1" style="font-family:'Kantumruy Pro',sans-serif;">Cancelled</div></div>
      </div>

      <!-- Room Calendar section -->
      <div id="admin-calendar-section" style="display:none;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
          <div>
            <div style="font-size:1.4rem;font-weight:900;font-family:'Plus Jakarta Sans',sans-serif;">📅 Room Calendar</div>
            <div style="font-size:0.82rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-top:3px;">ពិនិត្យបន្ទប់ណារវល់ — ថ្ងៃណាខ្លះ / See which rooms are busy on which days</div>
          </div>
        </div>

        <!-- Summary cards row -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;" id="cal-room-summary">
          <!-- Generated by JS -->
        </div>

        <!-- Calendar view -->
        <div class="cal-wrap" id="cal-main-wrap">
          <div class="cal-header">
            <button class="cal-nav-btn" onclick="calShift(-1)">‹</button>
            <div>
              <div class="cal-month-label" id="cal-month-label">—</div>
              <div style="font-size:0.72rem;color:var(--muted);text-align:center;margin-top:2px;" id="cal-range-label"></div>
            </div>
            <button class="cal-nav-btn" onclick="calShift(1)">›</button>
          </div>
          <div class="cal-grid-wrap">
            <table class="cal-table" id="cal-table"></table>
          </div>
          <div class="cal-legend">
            <div class="cal-legend-item"><div class="cal-legend-dot" style="background:rgba(39,174,96,0.25);border:1px solid rgba(39,174,96,0.4);"></div>ទំនេរ (Free)</div>
            <div class="cal-legend-item"><div class="cal-legend-dot" style="background:rgba(201,168,76,0.4);border:1px solid rgba(201,168,76,0.5);"></div>Confirmed</div>
            <div class="cal-legend-item"><div class="cal-legend-dot" style="background:rgba(232,197,109,0.35);border:1px solid rgba(232,197,109,0.5);"></div>Pending / Paid</div>
            <div class="cal-legend-item"><div class="cal-legend-dot" style="background:rgba(30,144,255,0.3);border:1px solid rgba(30,144,255,0.5);"></div>ថ្ងៃនេះ (Today)</div>
          </div>
        </div>

        <!-- Booking list filtered by selected date -->
        <div id="cal-day-detail" style="display:none;margin-top:16px;">
          <div class="bg-white/[0.03] border border-white/[0.07] rounded-[18px] overflow-hidden p-5">
            <div class="text-base font-extrabold mb-4" style="font-family:'Plus Jakarta Sans',sans-serif;" id="cal-day-detail-title"></div>
            <div id="cal-day-detail-list"></div>
          </div>
        </div>
      </div>

      <!-- Bookings section -->
      <div id="admin-bookings-section">
        <div class="bg-white/[0.03] border border-white/[0.07] rounded-[18px] overflow-hidden">
          <div class="px-6 py-5 border-b border-white/[0.06] flex items-center justify-between">
            <div class="text-base font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">📋 Booking Requests — Review & Decide</div>
          </div>
          <div class="overflow-x-auto">
            <table>
              <thead>
                <tr>
                  <th>ID</th><th>Client</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Amount</th><th>Status</th><th>Action</th>
                </tr>
              </thead>
              <tbody id="bookings-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Rooms section -->
      <div id="admin-rooms-section" style="display:none;">
        <div class="bg-white/[0.03] border border-white/[0.07] rounded-[18px] overflow-hidden p-6">
          <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div class="text-base font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">🛏️ Manage Rooms</div>
            <button onclick="openAddRoom()" style="display:inline-flex;align-items:center;gap:8px;padding:10px 22px;border-radius:50px;background:var(--teal);color:white;border:none;font-weight:800;font-size:0.85rem;cursor:pointer;font-family:inherit;box-shadow:0 4px 18px rgba(30,144,255,0.4);transition:all .2s;" onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              ➕ Add New Room
            </button>
          </div>
          <div class="grid grid-cols-3 max-md:grid-cols-2 gap-[18px]" id="rooms-grid"></div>
        </div>
      </div>

      <!-- Cancel Requests section -->
      <div id="admin-cancelreqs-section" style="display:none;">
        <div class="bg-white/[0.03] border border-white/[0.07] rounded-[18px] overflow-hidden p-6">
          <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
              <div class="text-base font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">📩 Cancel Requests ពី Users</div>
              <div class="text-[0.78rem] text-hotel-muted mt-1" style="font-family:'Kantumruy Pro',sans-serif;">User បានស្នើសុំ Cancel — Admin ត្រូវ Review ហើយ OK ឬ NO</div>
            </div>
          </div>
          <div id="cancel-reqs-list"></div>
        </div>
      </div>

      <!-- Invoices section -->
      <div id="admin-invoices-section" style="display:none;">
        <div class="bg-white/[0.03] border border-white/[0.07] rounded-[18px] overflow-hidden">
          <div class="px-6 py-5 border-b border-white/[0.06] flex items-center justify-between"><div class="text-base font-extrabold" style="font-family:'Plus Jakarta Sans',sans-serif;">🧾 Invoices (D5: INVOICES)</div></div>
          <div class="overflow-x-auto">
            <table>
              <thead><tr><th>Invoice #</th><th>Client</th><th>Room</th><th>Check-in ⏰</th><th>Check-out ⏰</th><th>Nights</th><th>Price/Night</th><th>Total</th><th>Status</th></tr></thead>
              <tbody id="invoices-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</div><!-- /admin-layout -->
</div><!-- /admin-scroll-wrap -->
</div><!-- /admin-panel -->

<!-- ═══ AUTH MODAL ═══ -->
<div class="modal-overlay" id="auth-modal">
  <div class="modal-box">
    <div class="text-[1.5rem] font-black mb-1.5" style="font-family:'Kantumruy Pro',sans-serif;">🔐 Login / Register</div>
    <div class="text-[0.85rem] text-hotel-muted mb-7" style="font-family:'Kantumruy Pro',sans-serif;">
      🏨 Login ឬ Register ដើម្បីកក់បន្ទប់ · Login or create account to book
    </div>
    <div class="flex gap-1 bg-white/5 rounded-[12px] p-1 mb-6">
      <button class="modal-tab flex-1 py-[10px] rounded-[10px] border-0 bg-transparent text-hotel-muted font-bold text-[0.88rem] cursor-pointer transition-all duration-200 active" style="font-family:inherit;" onclick="switchTab('login')">🔑 Login</button>
      <button class="modal-tab flex-1 py-[10px] rounded-[10px] border-0 bg-transparent text-hotel-muted font-bold text-[0.88rem] cursor-pointer transition-all duration-200" style="font-family:inherit;" onclick="switchTab('register')">✏️ Register</button>
    </div>

    <!-- Login form -->
    <div id="form-login">
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2">Email</label><input type="email" id="auth-email" placeholder="your@email.com" class="w-full px-[18px] py-[14px] bg-white/[0.06] border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]" onkeydown="if(event.key==='Enter')doAuth()"></div>
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2">Password</label><input type="password" id="auth-pass" placeholder="Password" class="w-full px-[18px] py-[14px] bg-white/[0.06] border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]" onkeydown="if(event.key==='Enter')doAuth()"></div>
      <button class="w-full py-[15px] rounded-[12px] bg-hotel-accent text-white font-extrabold text-base border-0 cursor-pointer mt-2 transition-all duration-200 hover:opacity-[0.88] hover:-translate-y-px" style="font-family:inherit;" onclick="doAuth()">🔑 Login</button>
      <div class="bg-[rgba(232,197,109,0.08)] border border-[rgba(232,197,109,0.2)] rounded-[12px] p-4 mt-5 text-[0.8rem] text-hotel-gold leading-[1.7]" style="font-family:'Kantumruy Pro',sans-serif;">
        <strong class="block mb-1">🎓 Demo Credentials:</strong>
        👤 User: user@demo.com / 1234<br>
        🔐 Admin: admin@demo.com / admin<br>
        ឬ Register account ថ្មី (email ណាក៏បាន)
      </div>
    </div>

    <!-- Register form -->
    <div id="form-register" style="display:none;">
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2">ឈ្មោះ / Name</label><input type="text" id="reg-name" placeholder="ឈ្មោះពេញ" class="w-full px-[18px] py-[14px] bg-white/[0.06] border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></div>
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2">Email</label><input type="email" id="reg-email" placeholder="your@email.com" class="w-full px-[18px] py-[14px] bg-white/[0.06] border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></div>
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2">Password</label><input type="password" id="reg-pass" placeholder="Password (min 4 chars)" class="w-full px-[18px] py-[14px] bg-white/[0.06] border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.92rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]"></div>
      <button class="w-full py-[15px] rounded-[12px] bg-hotel-accent text-white font-extrabold text-base border-0 cursor-pointer mt-2 transition-all duration-200 hover:opacity-[0.88] hover:-translate-y-px" style="font-family:inherit;" onclick="doRegister()">✅ Register</button>
    </div>

    <div id="auth-err" class="bg-[rgba(201,168,76,0.1)] border border-[rgba(201,168,76,0.3)] rounded-[10px] px-3 py-3 text-hotel-accent text-[0.83rem] mt-3" style="display:none;font-family:'Kantumruy Pro',sans-serif;"></div>
    <div class="mt-4 text-center">
      <button onclick="closeAuth()" class="bg-transparent border-0 text-hotel-muted text-[0.82rem] cursor-pointer font-[inherit]">✕ បិទ</button>
    </div>
  </div>
</div>

<!-- ═══ ROOM SCHEDULE MODAL (PUBLIC) ═══ -->
<div id="schedule-modal" style="position:fixed;inset:0;z-index:1500;background:rgba(0,0,0,0.85);backdrop-filter:blur(14px);display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .3s;">
  <div id="schedule-box" style="background:linear-gradient(145deg,#0D1F3C,#132743);border:1px solid rgba(255,255,255,0.12);border-radius:24px;width:100%;max-width:500px;max-height:88vh;overflow-y:auto;box-shadow:0 32px 80px rgba(0,0,0,0.7);transform:scale(0.94) translateY(16px);transition:all .35s cubic-bezier(.16,1,.3,1);">
    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;padding:22px 24px 16px;border-bottom:1px solid rgba(255,255,255,0.07);position:sticky;top:0;background:linear-gradient(145deg,#0D1F3C,#132743);z-index:2;border-radius:24px 24px 0 0;">
      <div>
        <div style="font-size:1.1rem;font-weight:900;font-family:'Plus Jakarta Sans',sans-serif;" id="sched-room-title">📅 Room Schedule</div>
        <div style="font-size:0.75rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-top:2px;">ថ្ងៃដែលបន្ទប់រវល់ — Dates already booked</div>
      </div>
      <button onclick="closeScheduleModal()" style="width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);color:white;font-size:1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s;font-family:inherit;">✕</button>
    </div>
    <!-- Room info strip -->
    <div style="display:flex;align-items:center;gap:14px;padding:16px 24px;background:rgba(255,255,255,0.02);border-bottom:1px solid rgba(255,255,255,0.06);" id="sched-room-info"></div>
    <!-- Booking slots — dates only, NO guest info -->
    <div style="padding:20px 24px;" id="sched-slots-list"></div>
    <!-- Book this room CTA -->
    <div style="padding:0 24px 22px;">
      <button id="sched-book-btn" onclick="closeScheduleModal()" style="width:100%;padding:13px;border-radius:12px;background:var(--accent);color:white;font-weight:800;font-size:0.92rem;border:none;cursor:pointer;font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;transition:all .2s;">📅 កក់បន្ទប់នេះ — Book This Room</button>
    </div>
  </div>
</div>

<!-- ═══ CONFIRM DIALOG ═══ -->
<div id="confirm-dialog">
  <div class="cd-box">
    <div class="px-7 pt-7 pb-5 text-center border-b border-white/[0.07]">
      <div class="cd-icon-wrap" id="cd-icon-wrap">✅</div>
      <div class="cd-title" id="cd-title">Confirm Booking?</div>
      <div class="text-[0.85rem] text-hotel-muted leading-[1.6]" id="cd-subtitle" style="font-family:'Kantumruy Pro',sans-serif;">សូមបញ្ជាក់ Action នេះ</div>
      <div class="mt-4 bg-white/[0.04] border border-white/[0.08] rounded-[12px] px-4 py-[14px] text-left" id="cd-booking-card"></div>
    </div>
    <div class="grid grid-cols-2">
      <button class="cd-btn cd-btn-cancel-action" onclick="closeConfirmDialog()">✕ ត្រឡប់ / Back</button>
      <button class="cd-btn cd-btn-confirm-yes" id="cd-yes-btn" onclick="">✅ យល់ព្រម / Yes</button>
    </div>
  </div>
</div>



<!-- ═══ USER CANCEL REQUEST MODAL ═══ -->
<div id="user-cancel-modal">
  <div class="ucm-box">
    <div class="text-[2.8rem] text-center mb-2.5">📝</div>
    <div class="text-[1.15rem] font-black text-hotel-gold text-center mb-1.5" style="font-family:'Plus Jakarta Sans',sans-serif;">Request Cancel Booking</div>
    <div class="text-[0.82rem] text-hotel-muted text-center mb-[18px] leading-[1.6]" style="font-family:'Kantumruy Pro',sans-serif;">សរសេរហេតុផលហេតុអ្វីចង់ Cancel<br>Admin នឹង Review ហើយ Reply ភ្លាម</div>
    <div class="bg-[rgba(232,197,109,0.06)] border border-[rgba(232,197,109,0.15)] rounded-[12px] px-4 py-3 mb-4 text-[0.82rem]" id="ucm-booking-info"></div>
    <label class="block text-[0.7rem] font-extrabold tracking-[1px] uppercase text-hotel-muted mb-[7px]">ហេតុផល / Reason for Cancellation</label>
    <textarea id="ucm-reason-text" placeholder="ឧ: ផែនការបានផ្លាស់ប្តូរ / Plans changed, Emergency, Wrong dates selected..." class="w-full px-[15px] py-[13px] bg-white/5 border-[1.5px] border-[rgba(232,197,109,0.25)] rounded-[12px] text-white text-[0.88rem] resize-none h-[95px] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-gold focus:shadow-[0_0_0_4px_rgba(232,197,109,0.1)]" style="font-family:'Kantumruy Pro','Plus Jakarta Sans',sans-serif;"></textarea>
    <div class="grid grid-cols-2 gap-[10px] mt-4">
      <button class="py-[13px] rounded-[12px] bg-white/[0.07] text-hotel-muted border border-white/10 text-[0.88rem] font-bold cursor-pointer font-[inherit] transition-all duration-200 hover:bg-white/[0.12] hover:text-white" onclick="closeUserCancelModal()">← ត្រឡប់</button>
      <button class="py-[13px] rounded-[12px] bg-hotel-gold text-hotel-primary border-0 text-[0.88rem] font-black cursor-pointer font-[inherit] transition-all duration-200 hover:opacity-[0.88] hover:-translate-y-px" onclick="submitUserCancelRequest()">📨 ផ្ញើទៅ Admin</button>
    </div>
  </div>
</div>

<!-- ═══ ADMIN CANCEL REVIEW MODAL ═══ -->
<div id="admin-cancel-review-modal">
  <div class="acrm-box">
    <div class="px-6 pt-[22px] pb-4 border-b border-white/[0.07]">
      <div class="text-[1.1rem] font-black text-hotel-gold mb-1" style="font-family:'Plus Jakarta Sans',sans-serif;">📋 Cancel Request ពី User</div>
      <div class="text-[0.8rem] text-hotel-muted" style="font-family:'Kantumruy Pro',sans-serif;">User បានស្នើសុំ Cancel — Admin ត្រូវ Review</div>
    </div>
    <div class="px-6 py-5">
      <div id="acrm-booking-info"></div>
      <div class="bg-[rgba(232,197,109,0.07)] border border-[rgba(232,197,109,0.2)] rounded-[12px] px-4 py-[14px] mb-[18px]">
        <div class="text-[0.68rem] font-black tracking-[1.5px] uppercase text-hotel-gold mb-1.5">📩 ហេតុផល Cancel ពី User</div>
        <div class="text-[0.88rem] text-white/90 leading-[1.6]" id="acrm-user-reason-text" style="font-family:'Kantumruy Pro',sans-serif;">—</div>
      </div>
      <div id="acrm-no-reason-wrap" style="display:none;">
        <label class="block text-[0.7rem] font-extrabold tracking-[1px] uppercase text-hotel-muted mt-[14px] mb-[7px]">✍️ ហេតុផល NO Cancel (ផ្ញើទៅ User)</label>
        <textarea class="acrm-textarea show w-full px-[15px] py-[13px] bg-white/5 border-[1.5px] border-[rgba(201,168,76,0.25)] rounded-[12px] text-white text-[0.88rem] resize-none h-[85px] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.1)]" id="acrm-no-reason-text" placeholder="ឧ: ការកក់ Confirmed ហើយ មិនអាច Cancel / Booking already confirmed, payment processed..." style="font-family:'Kantumruy Pro','Plus Jakarta Sans',sans-serif;"></textarea>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-[10px] px-6 pb-6 mt-1">
      <button class="acrm-btn-no py-[13px] rounded-[12px] bg-[rgba(201,168,76,0.12)] text-hotel-accent border border-[rgba(201,168,76,0.3)] text-[0.88rem] font-extrabold cursor-pointer font-[inherit] transition-all duration-200 hover:bg-[rgba(201,168,76,0.25)]" onclick="adminReviewCancelNo()">❌ NO — មិន Cancel</button>
      <button class="py-[13px] rounded-[12px] bg-green-500 text-white border-0 text-[0.88rem] font-black cursor-pointer font-[inherit] transition-all duration-200 hover:opacity-[0.88]" onclick="adminReviewCancelOK()">✅ OK — យល់ព្រម Cancel</button>
    </div>
  </div>
</div>

<!-- ═══ CANCEL REASON MODAL ═══ -->
<div id="cancel-reason-modal">
  <div class="crm-box">
    <div class="text-[3rem] text-center mb-3">❌</div>
    <div class="text-[1.2rem] font-black text-red-400 text-center mb-1.5" style="font-family:'Plus Jakarta Sans','Kantumruy Pro',sans-serif;">Cancel / Reject Booking?</div>
    <div class="text-[0.82rem] text-hotel-muted text-center mb-5 leading-[1.6]" style="font-family:'Kantumruy Pro',sans-serif;">Admin ត្រូវសរសេរហេតុផល Cancel ដើម្បីផ្ញើទៅ User<br>Please write a reason to send to the guest.</div>
    <div class="bg-[rgba(201,168,76,0.06)] border border-[rgba(201,168,76,0.15)] rounded-[12px] px-4 py-[14px] mb-5 text-[0.82rem]" id="crm-booking-info"></div>
    <label class="block text-[0.72rem] font-extrabold tracking-[1px] uppercase text-hotel-muted mb-2 font-[inherit]">ហេតុផល Cancel / Reason for Cancellation</label>
    <textarea id="crm-reason-text" placeholder="ឧទាហរណ៍: បន្ទប់ជួសជុលបន្ទាន់ / Room under urgent repair, Double booking error, Maintenance required..." class="w-full px-4 py-[14px] bg-white/5 border-[1.5px] border-[rgba(201,168,76,0.25)] rounded-[12px] text-white text-[0.9rem] resize-none h-[100px] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-accent focus:shadow-[0_0_0_4px_rgba(201,168,76,0.12)]" style="font-family:'Kantumruy Pro','Plus Jakarta Sans',sans-serif;"></textarea>
    <div class="grid grid-cols-2 gap-3 mt-5">
      <button class="py-[14px] rounded-[12px] bg-white/[0.07] text-hotel-muted border border-white/10 text-[0.9rem] font-bold cursor-pointer font-[inherit] transition-all duration-200 hover:bg-white/[0.12] hover:text-white" onclick="closeCancelReasonModal()">← ត្រឡប់ / Back</button>
      <button class="py-[14px] rounded-[12px] bg-hotel-accent text-white border-0 text-[0.9rem] font-extrabold cursor-pointer font-[inherit] transition-all duration-200 hover:opacity-[0.88] hover:-translate-y-px" onclick="confirmCancelWithReason()">❌ Cancel Booking</button>
    </div>
  </div>
</div>

<!-- ═══ ROOM MANAGEMENT MODAL ═══ -->
<div id="room-mgmt-modal">
  <div class="rmm-box">
    <div class="flex items-center justify-between px-6 py-[22px] border-b border-white/[0.07] sticky top-0 z-[2] rounded-t-[24px]" style="background:linear-gradient(145deg,#0D1F3C,#132743);">
      <div class="text-[1.1rem] font-black" id="rmm-title" style="font-family:'Plus Jakarta Sans',sans-serif;">➕ Add New Room</div>
      <button class="size-[34px] rounded-full bg-white/[0.08] border border-white/[0.12] text-white text-base cursor-pointer flex items-center justify-center transition-all duration-200 font-[inherit]" onclick="closeRoomMgmtModal()">✕</button>
    </div>
    <div class="p-6">
      <input type="hidden" id="rmm-mode" value="add">
      <input type="hidden" id="rmm-room-id" value="">
      <div class="grid grid-cols-2 gap-[14px]">
        <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">ឈ្មោះខ្មែរ / Khmer Name</label><input type="text" id="rmm-name" placeholder="ឧ: បន្ទប់ VIP" class="w-full px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]"></div>
        <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">English Name</label><input type="text" id="rmm-name-en" placeholder="e.g. VIP Room" class="w-full px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]"></div>
      </div>
      <div class="grid grid-cols-2 gap-[14px]">
        <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">💲 Price / Night ($)</label><input type="number" id="rmm-price" placeholder="e.g. 80" min="1" class="w-full px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]"></div>
        <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">🎭 Icon (Emoji)</label><input type="text" id="rmm-icon" placeholder="e.g. 🛏️ ❄️ 🌟 👑" class="w-full px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]"></div>
      </div>
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">📝 Description</label><textarea id="rmm-desc" placeholder="e.g. AC, TV, mini-fridge, private bathroom..." class="w-full px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 resize-none h-[70px] placeholder:text-hotel-muted focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]"></textarea></div>
      <div class="mb-4">
        <label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">🖼️ Image</label>
        <div class="flex gap-2 items-center">
          <input type="text" id="rmm-img" placeholder="https://images.unsplash.com/..." class="flex-1 px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 placeholder:text-hotel-muted focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]">
          <label for="rmm-img-file" class="px-4 py-[11px] rounded-[12px] bg-[rgba(30,144,255,0.15)] text-hotel-teal border-[1.5px] border-[rgba(30,144,255,0.35)] text-[0.82rem] font-bold cursor-pointer whitespace-nowrap transition-all duration-200 hover:bg-[rgba(30,144,255,0.28)]">📁 Upload</label>
          <input type="file" id="rmm-img-file" accept="image/*" class="hidden" onchange="handleRoomImageUpload(event)">
        </div>
        <div id="rmm-img-preview" style="display:none;" class="mt-[10px] rounded-[10px] overflow-hidden border-[1.5px] border-white/10 max-h-[140px]">
          <img id="rmm-img-preview-img" src="" alt="Preview" class="w-full max-h-[140px] object-cover block">
        </div>
      </div>
      <div class="mb-4"><label class="block text-[0.72rem] font-bold tracking-[0.8px] uppercase text-hotel-muted mb-2 font-[inherit]">✅ Availability</label>
        <select id="rmm-avail" class="w-full px-4 py-3 bg-white/5 border-[1.5px] border-white/10 rounded-[12px] text-white text-[0.9rem] font-[inherit] outline-none transition-all duration-200 appearance-none focus:border-hotel-teal focus:shadow-[0_0_0_4px_rgba(30,144,255,0.12)]">
          <option value="true">✅ Available (ទំនេរ)</option>
          <option value="false">❌ Unavailable</option>
        </select>
      </div>
    </div>
    <div class="flex gap-[10px] px-6 pb-6">
      <button class="flex-1 py-[13px] rounded-[12px] bg-white/[0.07] text-hotel-muted border border-white/10 font-bold cursor-pointer font-[inherit] transition-all duration-200 hover:bg-white/[0.12] hover:text-white" onclick="closeRoomMgmtModal()">✕ Cancel</button>
      <button class="flex-[2] py-[13px] rounded-[12px] bg-hotel-teal text-white border-0 font-extrabold cursor-pointer font-[inherit] transition-all duration-200 hover:opacity-[0.88]" onclick="saveRoomMgmt()" id="rmm-save-btn">💾 Save Room</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<!-- No external QR lib needed - using canvas drawing -->

<script>
/* ══════════════════════════════════════════════
   SERVER-BACKED STATE — data stored in MySQL
   Loaded from Laravel API; auth via Fortify.
   ════════════════════════════════════════════ */

/* Current authenticated user — injected by Blade, null when guest */
@php
$_u = auth()->user();
$_serverUserData = $_u ? ['id' => 'u'.$_u->id, '_dbId' => $_u->id, 'name' => $_u->name, 'email' => $_u->email, 'role' => $_u->role] : null;
@endphp
const _serverUser = @json($_serverUserData);

/* CSRF token for fetch() requests */
const _csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/* In-memory cache populated from API on page load */
const DB = {
  rooms:          [],
  bookings:       [],
  payments:       [],
  invoices:       [],
  cancelRequests: [],
  roomDates:      {},
};

/* ══ Build per-room date index from DB.bookings (non-cancelled only).
   Call this after any mutation so roomDates stays in sync. ══ */
function buildRoomDates() {
  DB.roomDates = {};
  DB.rooms.forEach(r => { DB.roomDates[r.id] = []; });
  DB.bookings.forEach(b => {
    if (b.status === 'cancelled') return;
    if (!DB.roomDates[b.roomId]) DB.roomDates[b.roomId] = [];
    DB.roomDates[b.roomId].push({ from: b.checkin, to: b.checkout, bookingId: b.id, status: b.status });
  });
}

/* ══ API helper — fetch JSON from Laravel routes with CSRF + session auth ══ */
async function callApi(method, url, body = null) {
  const opts = {
    method,
    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': _csrf },
    credentials: 'same-origin',
  };
  if (body !== null) opts.body = JSON.stringify(body);
  const res = await fetch(url, opts);
  if (res.status === 204) return null;
  const json = await res.json().catch(() => ({ message: 'Server error' }));
  if (!res.ok) throw new Error(json.message || 'Request failed ('+res.status+')');
  return json;
}

/* saveToStorage — no-op: mutations now go to MySQL via callApi() */
function saveToStorage() { buildRoomDates(); }

/* loadFromServer — fetch all data from API and populate DB cache */
async function loadFromServer() {
  try {
    const [rooms, publicDates] = await Promise.all([
      callApi('GET', '/api/rooms'),
      callApi('GET', '/api/room-dates').catch(() => ({})),
    ]);
    DB.rooms = rooms ?? [];
    // Seed roomDates from public endpoint — includes ALL active bookings across all users
    DB.roomDates = {};
    DB.rooms.forEach(r => { DB.roomDates[r.id] = []; });
    Object.entries(publicDates).forEach(([roomId, ranges]) => {
      DB.roomDates[roomId] = ranges || [];
    });
  } catch(e) {
    DB.rooms = [];
    buildRoomDates();
  }

  if (!currentUser) return;

  if (currentUser.role === 'admin') {
    try {
      const [bookings, cancelRequests] = await Promise.all([
        callApi('GET', '/api/admin/bookings'),
        callApi('GET', '/api/admin/cancel-requests'),
      ]);
      DB.bookings        = bookings        ?? [];
      DB.cancelRequests  = cancelRequests  ?? [];
    } catch(e) { /* non-fatal */ }
    buildRoomDates(); // Admin has all bookings — rebuild from full dataset
  } else {
    try {
      const [bookings, invoices] = await Promise.all([
        callApi('GET', '/api/bookings'),
        callApi('GET', '/api/invoices'),
      ]);
      DB.bookings = bookings ?? [];
      DB.invoices = invoices ?? [];
      // Keep publicDates in DB.roomDates — don't rebuild from own-bookings-only
    } catch(e) { /* non-fatal */ }
  }
}

/* ══ State ══ */
let currentUser = null;
let lang = 'km';
let currentStep = 1;
let selectedRoom = null;
let currentBookingId = null;
let pendingGoStep = null; // step to go after login
let _postLoginAction = null; // 'scroll' = scroll to booking after login

/* ══ Lang strings ══ */
const T = {
  km: { book:'កក់បន្ទប់ឥឡូវ', desc:'ជ្រើសរើសបន្ទប់ · ទូទាត់ QR · Admin បញ្ជាក់' },
  en: { book:'Book Now', desc:'Choose room · Pay via QR · Admin confirms' }
};

function setLang(l) {
  lang = l;
  document.querySelectorAll('.lang-btn').forEach(b => b.classList.remove('active'));
  document.querySelector(`.lang-btn[onclick="setLang('${l}')"]`).classList.add('active');
  document.getElementById('cta-book-txt').textContent = T[l].book;
  document.getElementById('hero-desc').textContent = T[l].desc;
}

/* ══════ AUTH ══════ */
function showAuth(tab='login') {
  const modal = document.getElementById('auth-modal');
  if (!modal) return;
  switchTab(tab);
  modal.classList.add('show');
  // Force pointer-events in case CSS transition is stuck
  modal.style.pointerEvents = 'all';
  modal.style.opacity = '1';
  const errEl = document.getElementById('auth-err');
  if (errEl) errEl.style.display = 'none';
  // Focus first input after animation
  setTimeout(() => {
    const inp = modal.querySelector('input');
    if (inp) inp.focus();
  }, 200);
}

function closeAuth() {
  const modal = document.getElementById('auth-modal');
  if (!modal) return;
  modal.classList.remove('show');
  modal.style.pointerEvents = '';
  modal.style.opacity = '';
  pendingGoStep = null;
  _postLoginAction = null;
}

function switchTab(t) {
  document.getElementById('form-login').style.display = t==='login' ? 'block' : 'none';
  document.getElementById('form-register').style.display = t==='register' ? 'block' : 'none';
  document.querySelectorAll('.modal-tab').forEach((b,i) => b.classList.toggle('active', (i===0&&t==='login')||(i===1&&t==='register')));
}

async function doAuth() {
  const email = document.getElementById('auth-email').value.trim().toLowerCase();
  const pass  = document.getElementById('auth-pass').value;
  if (!email || !pass) { showAuthErr('⚠️ បំពេញ Email និង Password!'); return; }
  try {
    await callApi('POST', '/login', { email, password: pass });
    window.location.reload();
  } catch(e) {
    showAuthErr('❌ Email ឬ Password មិនត្រឹមត្រូវ!');
  }
}

async function doRegister() {
  const name  = document.getElementById('reg-name').value.trim();
  const email = document.getElementById('reg-email').value.trim().toLowerCase();
  const pass  = document.getElementById('reg-pass').value;
  if (!name)  { showAuthErr('⚠️ សូមបំពេញឈ្មោះ!'); return; }
  if (!email || !email.includes('@')) { showAuthErr('⚠️ Email មិនត្រឹមត្រូវ!'); return; }
  if (pass.length < 4) { showAuthErr('⚠️ Password ត្រូវ 4 តួ ឡើងលើ!'); return; }
  try {
    await callApi('POST', '/register', { name, email, password: pass, password_confirmation: pass });
    window.location.reload();
  } catch(e) {
    showAuthErr('❌ ' + (e.message || 'Registration failed'));
  }
}

function loginSuccess(user) {
  currentUser = user;
  closeAuth();
  updateNav();
  showToast('✅ Welcome, ' + user.name + '!');
  if (user.role === 'admin') {
    showAdminPanel();
  } else {
    if (pendingGoStep) { const s = pendingGoStep; pendingGoStep = null; goStep(s); }
    else if (_postLoginAction === 'scroll') { _postLoginAction = null; scrollToBooking(); }
    else { refreshLoginHint(); }
  }
}

async function doLogout() {
  try { await callApi('POST', '/logout'); } catch(e) { /* ignore */ }
  window.location.reload();
}

function updateNav() {
  const isUser  = currentUser && currentUser.role === 'user';
  const isAdmin = currentUser && currentUser.role === 'admin';
  // nav-guest: show when not logged in
  document.getElementById('nav-guest').style.display  = (!currentUser) ? 'block' : 'none';
  // nav-user: show when logged in as user
  document.getElementById('nav-user').style.display   = isUser  ? 'block' : 'none';
  // nav-admin: show when logged in as admin
  document.getElementById('nav-admin').style.display  = isAdmin ? 'block' : 'none';
  if (isUser) {
    document.getElementById('nav-username').textContent = currentUser.name;
    document.getElementById('nav-avatar').textContent   = currentUser.name[0].toUpperCase();
    refreshLoginHint();
  }
}

function refreshLoginHint() {
  const hint = document.getElementById('login-hint');
  if (hint) hint.style.display = currentUser ? 'none' : 'block';
}

/* ══════ NAVIGATION ══════ */
function showMainSite() {
  document.getElementById('main-site').style.display = 'block';
  document.getElementById('account-panel').style.display = 'none';
  document.getElementById('admin-panel').style.display = 'none';
}
function showAccount() {
  document.getElementById('main-site').style.display = 'none';
  document.getElementById('account-panel').style.display = 'block';
  document.getElementById('admin-panel').style.display = 'none';
  renderMyBookings();
}
function showAdminPanel() {
  document.getElementById('main-site').style.display = 'none';
  document.getElementById('account-panel').style.display = 'none';
  document.getElementById('admin-panel').style.display = 'block';
  renderAdminBookings();
  renderAdminStats();
  renderAdminRooms();
  renderAdminNotifications();
}

function scrollToBooking() {
  showMainSite();
  setTimeout(() => document.getElementById('booking').scrollIntoView({behavior:'smooth'}), 50);
}

/* ══════ DATE CONFLICT CHECK (uses roomDates index — each room is fully isolated) ══════ */
// Returns true if room has an active booking overlapping [ci, co).
// Uses DB.roomDates so each room's dates are checked independently.
function isRoomBooked(roomId, ci, co) {
  if (!ci || !co) return false;
  const newIn  = parseLocalDate(ci);
  const newOut = parseLocalDate(co);
  const ranges = DB.roomDates[roomId] || [];
  return ranges.some(range => {
    const bIn  = parseLocalDate(range.from);
    const bOut = parseLocalDate(range.to);
    // newIn < bOut (strict): checkout day of existing booking is FREE for new check-in
    // newOut > bIn: new booking must end after existing check-in
    return newIn < bOut && newOut > bIn;
  });
}

// Get the conflicting range for a room (for error display)
function getConflictInfo(roomId, ci, co) {
  if (!ci || !co) return null;
  const newIn  = parseLocalDate(ci);
  const newOut = parseLocalDate(co);
  const ranges = DB.roomDates[roomId] || [];
  const hit = ranges.find(range => {
    const bIn  = parseLocalDate(range.from);
    const bOut = parseLocalDate(range.to);
    return newIn < bOut && newOut > bIn;
  });
  if (!hit) return null;
  // Return the full booking object so callers can show dates
  return DB.bookings.find(b => b.id === hit.bookingId) || { checkin: hit.from, checkout: hit.to };
}

/* ══════ ROOM GRID ══════ */
// Only return FUTURE bookings (checkout after today) so past bookings don't inflate the count
function getRoomBookedSlots(roomId) {
  return DB.bookings.filter(b =>
    b.roomId === roomId &&
    b.status !== 'cancelled' &&
    b.checkout > today  // today = 'YYYY-MM-DD' string set at init
  );
}

/* Format date DD-MMM-YYYY for display */
function fmtDate(ds) {
  if (!ds) return '';
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const [y, m, d] = ds.split('-');
  return `${months[parseInt(m)-1]} ${parseInt(d)}, ${y}`;
}

function fmtDateKH(ds) {
  if (!ds) return '';
  const months = ['មករា','កុម្ភៈ','មីនា','មេសា','ឧសភា','មិថុនា','កក្កដា','សីហា','កញ្ញា','តុលា','វិច្ឆិកា','ធ្នូ'];
  const [y, m, d] = ds.split('-');
  return `${parseInt(d)} ${months[parseInt(m)-1]} ${y}`;
}

/* Parse a YYYY-MM-DD string as LOCAL midnight (never UTC).
   new Date('2026-06-19') = UTC midnight → wrong in timezones behind UTC.
   new Date(2026, 5, 19)  = local midnight → always correct. */
function parseLocalDate(ds) {
  const [y, m, d] = ds.split('-');
  return new Date(parseInt(y), parseInt(m) - 1, parseInt(d));
}

/* Convert a Date object back to YYYY-MM-DD using LOCAL date parts.
   d.toISOString() gives UTC date → wrong in timezones behind UTC. */
function toLocalDateStr(d) {
  if (!d) return '';
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

/* ══════════════════════════════════════
   CUSTOM CALENDAR DATE PICKER
   Blocks sold-out dates per room with red ✕
══════════════════════════════════════ */
let calPicker = {
  year:  0,
  month: 0,         // 0-based
  ciDate: null,     // selected check-in  (Date object)
  coDate: null,     // selected check-out (Date object)
  clickCount: 0,    // 0=none, 1=ci chosen
  focusRoomId: null // which room's bookings to highlight
};

/* Get all booked date strings [YYYY-MM-DD] for one specific room.
   Uses DB.roomDates so room1's blocked dates never affect room2.
   Includes checkout date — new guests must start the day AFTER checkout. */
function getRoomBlockedDates(roomId) {
  const blocked = new Set();
  const ranges  = DB.roomDates[roomId] || [];
  ranges.forEach(range => {
    let cur       = parseLocalDate(range.from);
    const end     = parseLocalDate(range.to); // checkout date NOT blocked — new guest can check in same day
    while (cur < end) {
      blocked.add(toLocalDateStr(cur));
      cur.setDate(cur.getDate() + 1);
    }
  });
  return blocked;
}

/* Get ALL rooms' blocked dates merged (for cross-room view when no room selected) */
function getAllBlockedDates() {
  const sets = DB.rooms.map(r => getRoomBlockedDates(r.id));
  // A date is blocked only if ALL rooms are blocked on it
  if (sets.length === 0) return new Set();
  return new Set([...sets[0]].filter(d => sets.every(s => s.has(d))));
}

/* Init the calendar picker */
function initCalPicker() {
  const now = new Date();
  calPicker.year  = now.getFullYear();
  calPicker.month = now.getMonth();
  calPicker.focusRoomId = DB.rooms[0]?.id || null;

  // Build room tabs — data-room-id lets selectRoom() match and activate the right tab
  const tabsEl = document.getElementById('cal-room-tabs');
  if (tabsEl) {
    tabsEl.innerHTML = DB.rooms.map(r =>
      `<button class="cal-room-tab${calPicker.focusRoomId===r.id?' active':''}"
         data-room-id="${r.id}"
         onclick="calSetRoom('${r.id}',this)">${r.icon} ${r.nameEn}</button>`
    ).join('') +
    `<button class="cal-room-tab" data-room-id="all" onclick="calSetRoom(null,this)" style="margin-left:4px;">🔍 All</button>`;
  }
  renderCalPicker();
}

/* Switch calendar to a different room tab.
   Clears selected dates so each room starts with a fresh date pick — no cross-room confusion. */
function calSetRoom(roomId, btn) {
  calPicker.focusRoomId = roomId;
  // Clear dates — each room tab gets its own fresh date selection
  calPicker.ciDate    = null;
  calPicker.coDate    = null;
  calPicker.clickCount = 0;
  selectedRoom = null;
  const ciEl = document.getElementById('inp-checkin');
  const coEl = document.getElementById('inp-checkout');
  if (ciEl) ciEl.value = '';
  if (coEl) coEl.value = '';
  const hint = document.getElementById('date-range-hint');
  if (hint) hint.innerHTML = '';
  const disp = document.getElementById('cal-selected-display');
  if (disp) disp.style.display = 'none';
  document.querySelectorAll('.cal-room-tab').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  renderCalPicker();
  renderRoomGrid();
}

function calPickerShift(dir) {
  calPicker.month += dir;
  if (calPicker.month > 11) { calPicker.month = 0;  calPicker.year++; }
  if (calPicker.month < 0)  { calPicker.month = 11; calPicker.year--; }
  renderCalPicker();
}

function renderCalPicker() {
  const { year, month, ciDate, coDate, focusRoomId } = calPicker;
  const monthNames = ['January','February','March','April','May','June',
                      'July','August','September','October','November','December'];
  const titleEl = document.getElementById('cal-month-title');
  if (titleEl) titleEl.textContent = monthNames[month] + ' ' + year;

  // Get blocked dates for selected room
  const blocked = focusRoomId ? getRoomBlockedDates(focusRoomId) : new Set();

  const today     = new Date(); today.setHours(0,0,0,0);
  const firstDay  = new Date(year, month, 1);
  const daysInMo  = new Date(year, month+1, 0).getDate();
  const startDow  = firstDay.getDay(); // 0=Sun

  const grid = document.getElementById('cal-picker-grid');
  if (!grid) return;

  let html = '';

  // Empty cells before first day
  for (let i = 0; i < startDow; i++) {
    html += `<div class="cal-day empty"></div>`;
  }

  for (let d = 1; d <= daysInMo; d++) {
    const mm  = String(month+1).padStart(2,'0');
    const dd  = String(d).padStart(2,'0');
    const ds  = `${year}-${mm}-${dd}`;
    const dt  = new Date(year, month, d);

    const isPast    = dt < today;
    const isToday   = dt.getTime() === today.getTime();
    const isBlocked = blocked.has(ds);

    // Range highlighting
    const isCi = ciDate && dt.getTime() === ciDate.getTime();
    const isCo = coDate && dt.getTime() === coDate.getTime();
    const inRange = ciDate && coDate && dt > ciDate && dt < coDate;

    // Check if this day falls inside a booked range (sold out)
    let cls = 'cal-day';
    if (!isPast && !isBlocked) cls += ' avail';
    if (isPast)    cls += ' past';
    if (isToday)   cls += ' today';
    if (isBlocked) cls += ' sold-out';
    if (isCi)      cls += ' selected-ci';
    if (isCo)      cls += ' selected-co';
    if (inRange) {
      cls += isBlocked ? ' in-range sold-out' : ' in-range';
    }

    const onclick = isPast ? '' :
                    isBlocked ? `showRoomLockedAlert('${ds}', '${focusRoomId}')` :
                    `calDayClick('${ds}')`;

    const bookedLabel = '';

    html += `
      <div class="${cls}" onclick="${onclick}" title="${ds}${isBlocked?' — Sold Out':''}">
        <span class="cal-day-num">${d}</span>
        ${bookedLabel}
      </div>`;
  }

  grid.innerHTML = html;
  updateCalDisplay();
}

function calDayClick(ds) {
  const dt = parseLocalDate(ds); // local midnight — avoids UTC-offset off-by-1
  const { focusRoomId } = calPicker;
  const blocked = focusRoomId ? getRoomBlockedDates(focusRoomId) : new Set();

  if (calPicker.clickCount === 0 || calPicker.coDate) {
    // First click → set check-in, clear check-out
    calPicker.ciDate    = dt;
    calPicker.coDate    = null;
    calPicker.clickCount = 1;
    // Clear stale inputs and hint — but keep selectedRoom (user already picked a room)
    const _ci = document.getElementById('inp-checkin');
    const _co = document.getElementById('inp-checkout');
    if (_ci) _ci.value = '';
    if (_co) _co.value = '';
    const _hint = document.getElementById('date-range-hint');
    if (_hint) _hint.innerHTML = '';
    renderRoomGrid();
  } else {
    // Second click → set check-out
    if (dt <= calPicker.ciDate) {
      // Clicked before or same as check-in → restart date selection only
      calPicker.ciDate    = dt;
      calPicker.coDate    = null;
      calPicker.clickCount = 1;
      const _ci2 = document.getElementById('inp-checkin');
      const _co2 = document.getElementById('inp-checkout');
      if (_ci2) _ci2.value = '';
      if (_co2) _co2.value = '';
      const _hint2 = document.getElementById('date-range-hint');
      if (_hint2) _hint2.innerHTML = '';
      renderRoomGrid();
    } else {
      // Check if any blocked date is between ci and co
      const ci = calPicker.ciDate;
      const co = dt;
      let hasBlockedInRange = false;
      let cur = new Date(ci); cur.setDate(cur.getDate()+1);
      while (cur < co) {
        if (blocked.has(toLocalDateStr(cur))) {
          hasBlockedInRange = true; break;
        }
        cur.setDate(cur.getDate()+1);
      }
      if (hasBlockedInRange) {
        // Blocked date inside the range — clear dates only, keep room selected
        const hint = document.getElementById('date-range-hint');
        if (hint) {
          hint.style.display = 'block';
          hint.innerHTML = `<span style="color:var(--accent);">🚫 ជ្រើស Date ផ្សេង — មានថ្ងៃ Sold Out ក្នុង Range!</span>`;
          setTimeout(() => { hint.innerHTML = ''; }, 3000);
        }
        calPicker.ciDate    = dt;
        calPicker.coDate    = null;
        calPicker.clickCount = 1;
        const _bci = document.getElementById('inp-checkin');
        const _bco = document.getElementById('inp-checkout');
        if (_bci) _bci.value = '';
        if (_bco) _bco.value = '';
        renderRoomGrid();
      } else {
        calPicker.coDate    = co;
        calPicker.clickCount = 0;
        // WRITE to hidden inputs so all existing logic works
        commitCalDates();
      }
    }
  }
  renderCalPicker();
}

function showRoomLockedAlert(date, roomId) {
  const room = DB.rooms.find(r => r.id === roomId);
  const name = room ? (lang === 'km' ? room.name : room.nameEn) : roomId;
  showToast('🔒 ' + name + ' — ' + fmtDate(date) + ' មានការកក់រួចហើយ! សាកល្បង Room ផ្សេង ឬ Date ផ្សេង', true);
}

function commitCalDates() {
  const { ciDate, coDate } = calPicker;
  const toStr = d => d ? toLocalDateStr(d) : '';
  const ci = toStr(ciDate), co = toStr(coDate);

  const inCi = document.getElementById('inp-checkin');
  const inCo = document.getElementById('inp-checkout');
  if (inCi) inCi.value = ci;
  if (inCo) inCo.value = co;

  // Update date-range-hint
  if (ci && co) {
    const nights = Math.round((coDate - ciDate) / 86400000);
    const hint   = document.getElementById('date-range-hint');
    if (hint) {
      hint.style.display = 'block';
      hint.innerHTML = `✅ <strong style="color:var(--teal);">${fmtDate(ci)} → ${fmtDate(co)}</strong> &nbsp;·&nbsp; <span style="color:var(--gold);">${nights} night${nights!==1?'s':''}</span>`;
    }
  }
  renderRoomGrid();
}

function updateCalDisplay() {
  const { ciDate, coDate } = calPicker;
  const toStr = d => d ? fmtDate(toLocalDateStr(d)) : '—';
  const dispEl  = document.getElementById('cal-selected-display');
  const ciEl    = document.getElementById('cal-ci-display');
  const coEl    = document.getElementById('cal-co-display');
  const nightEl = document.getElementById('cal-nights-display');

  if (!dispEl) return;
  dispEl.style.display = ciDate ? 'block' : 'none';
  if (ciEl)    ciEl.textContent    = toStr(ciDate);
  if (coEl)    coEl.textContent    = coDate ? toStr(coDate) : '— (ជ្រើស Check-out)';
  if (nightEl) nightEl.textContent = (ciDate && coDate)
    ? Math.round((coDate-ciDate)/86400000) + ' nights'
    : '—';
}

/* onStep1DateChange is kept for compatibility — now a no-op since calendar handles it */
function onStep1DateChange() {
  renderRoomGrid();
}

function renderRoomGrid() {
  const ci   = document.getElementById('inp-checkin')  ? document.getElementById('inp-checkin').value  : '';
  const co   = document.getElementById('inp-checkout') ? document.getElementById('inp-checkout').value : '';
  const grid = document.getElementById('room-grid');

  grid.innerHTML = DB.rooms.map(r => {
    const adminUnavail = !r.available;
    // Only block if BOTH dates are chosen AND there's a conflict
    const dateConflict = (ci && co && new Date(co) > new Date(ci)) ? isRoomBooked(r.id, ci, co) : false;
    const blocked      = adminUnavail || dateConflict;
    const isSelected   = selectedRoom && selectedRoom.id === r.id;
    const bookedSlots  = getRoomBookedSlots(r.id);

    // Status badge
    let badgeHtml;
    if (adminUnavail) {
      badgeHtml = '<span class="avail-badge no">🚫 Admin បិទ</span>';
    } else if (dateConflict) {
      badgeHtml = '<span class="avail-badge no">❌ Booked</span>';
    } else if (isSelected) {
      badgeHtml = '<span class="avail-badge" style="background:rgba(30,144,255,0.18);color:var(--teal);border-color:rgba(30,144,255,0.4);">✓ ជ្រើសរើស</span>';
    } else {
      badgeHtml = '<span class="avail-badge">✅ ទំនេរ</span>';
    }

    // "View Schedule" button — shows booked dates only, NO count/guest info
    const hasSelectedDates = !!(ci && co && new Date(co) > new Date(ci));
    const schedBtn = bookedSlots.length > 0
      ? `<button onclick="event.stopPropagation();showScheduleModal('${r.id}')"
           style="display:inline-flex;align-items:center;gap:5px;margin-top:10px;padding:6px 14px;background:rgba(30,144,255,0.12);border:1px solid rgba(30,144,255,0.3);border-radius:20px;color:var(--teal);font-size:0.72rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;"
           onmouseover="this.style.background='rgba(30,144,255,0.22)'" onmouseout="this.style.background='rgba(30,144,255,0.12)'">
           📅 មើលតារាង${hasSelectedDates ? ' (' + bookedSlots.length + ')' : ''}
         </button>`
      : `<div style="margin-top:10px;font-size:0.72rem;color:var(--green);font-family:'Kantumruy Pro',sans-serif;">✨ Free !</div>`;

    const clickAction = !blocked
      ? `selectRoom('${r.id}',event)`
      : adminUnavail
        ? `showToast('🚫 Admin បិទបន្ទប់នេះ', true)`
        : `showToast('❌ ${r.name} មានការកក់ Date ${fmtDate(ci)} → ${fmtDate(co)}! ជ្រើស Date ផ្សេង', true)`;

    const imgHtml = r.img ? `
      <div style="position:relative;height:120px;margin:-22px -18px 14px;overflow:hidden;border-radius:14px 14px 0 0;">
        <img src="${r.img}" alt="${r.nameEn}" style="width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s;${blocked?'filter:grayscale(55%);opacity:0.55;':''}">
        <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(15,52,96,0.7) 0%,transparent 60%);"></div>
        <div style="position:absolute;bottom:8px;left:10px;">${badgeHtml}</div>
        ${blocked?'<div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:1.6rem;">🔒</div>':''}
      </div>` : `<div style="margin-bottom:8px;">${badgeHtml}</div>`;

    return `
    <div class="room-opt ${blocked?'unavailable':''} ${isSelected?'selected':''}"
         onclick="${clickAction}" style="cursor:${blocked?'not-allowed':'pointer'};padding:22px 18px;">
      ${imgHtml}
      <span class="room-opt-icon">${r.icon}</span>
      <div class="room-opt-name">${r.name}</div>
      <div class="room-opt-price">$${r.price} / ${r.unit}</div>
      <div class="room-opt-desc">${r.desc}</div>
      ${schedBtn}
    </div>`;
  }).join('');
}

/* Clicking a room card:
   1. Marks that room as selected
   2. Switches the calendar to show ONLY that room's blocked dates
   3. Clears any stale dates so user picks fresh dates for this room */
function selectRoom(id, evt) {
  if (evt) evt.stopPropagation();
  selectedRoom = DB.rooms.find(r => r.id === id);
  if (!selectedRoom) return;

  // Switch calendar tab to this room
  calPicker.focusRoomId = id;
  calPicker.ciDate      = null;
  calPicker.coDate      = null;
  calPicker.clickCount  = 0;

  // Clear date inputs and hint
  const ciEl = document.getElementById('inp-checkin');
  const coEl = document.getElementById('inp-checkout');
  if (ciEl) ciEl.value = '';
  if (coEl) coEl.value = '';
  const hint = document.getElementById('date-range-hint');
  if (hint) hint.innerHTML = '';
  const disp = document.getElementById('cal-selected-display');
  if (disp) disp.style.display = 'none';

  // Activate the matching calendar tab button
  document.querySelectorAll('.cal-room-tab').forEach(b => {
    b.classList.toggle('active', b.dataset.roomId === id);
  });

  renderCalPicker();
  renderRoomGrid();
  showToast(`${selectedRoom.icon} ${selectedRoom.name} — ជ្រើស Date ចូល/ចេញ`);
}

/* ══════ ROOM SCHEDULE MODAL (PUBLIC) ══════ */
/* Shows ONLY booked DATE RANGES — NO guest names, NO amounts, NO private info */
function showScheduleModal(roomId) {
  const r = DB.rooms.find(r => r.id === roomId);
  if (!r) return;
  const slots = getRoomBookedSlots(roomId);

  document.getElementById('sched-room-title').textContent = `📅 ${r.name} — ថ្ងៃដែលបន្ទប់រវល់`;
  document.getElementById('sched-room-info').innerHTML = `
    <img src="${r.img}" style="width:48px;height:48px;border-radius:10px;object-fit:cover;">
    <div>
      <div style="font-size:0.95rem;font-weight:800;font-family:'Plus Jakarta Sans',sans-serif;">${r.icon} ${r.name}</div>
      <div style="font-size:0.75rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">${r.nameEn} · $${r.price}/night</div>
    </div>
    <div style="margin-left:auto;text-align:right;">
      <div style="font-size:0.7rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">ការកក់សរុប</div>
      <div style="font-size:1.2rem;font-weight:900;color:var(--accent);">${slots.length}</div>
    </div>`;

  const list = document.getElementById('sched-slots-list');
  if (slots.length === 0) {
    list.innerHTML = `<div style="text-align:center;padding:32px 0;">
      <div style="font-size:3rem;margin-bottom:12px;">✨</div>
      <div style="font-size:1rem;font-weight:800;color:var(--green);font-family:'Kantumruy Pro',sans-serif;">គ្មានការកក់ — Free all days!</div>
      <div style="font-size:0.8rem;color:var(--muted);margin-top:6px;">អ្នកអាចកក់បាន</div>
    </div>`;
  } else {
    // Sort by checkin date
    const sorted = [...slots].sort((a,b) => a.checkin.localeCompare(b.checkin));
    list.innerHTML = `
      <div style="font-size:0.75rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-bottom:14px;padding:8px 12px;background:rgba(201,168,76,0.06);border-radius:8px;border-left:3px solid var(--accent);">
        ⚠️ ថ្ងៃខាងក្រោម បន្ទប់មានការកក់ — ជ្រើស Date ផ្សេងពីខាងក្រោម
      </div>
      ${sorted.map((b,i) => {
        const nights = Math.round((new Date(b.checkout)-new Date(b.checkin))/86400000);
        const isConf = b.status === 'confirmed';
        // Show ONLY dates — no name, no amount, no private info
        return `<div style="display:flex;align-items:center;gap:14px;padding:12px 14px;margin-bottom:8px;background:rgba(255,255,255,0.03);border:1px solid ${isConf?'rgba(201,168,76,0.25)':'rgba(232,197,109,0.2)'};border-radius:12px;">
          <div style="width:32px;height:32px;border-radius:8px;background:${isConf?'rgba(201,168,76,0.2)':'rgba(232,197,109,0.15)'};display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">${isConf?'🔴':'🟡'}</div>
          <div style="flex:1;">
            <div style="font-size:0.88rem;font-weight:800;font-family:'Plus Jakarta Sans',sans-serif;color:var(--white);">
              ${fmtDate(b.checkin)} &nbsp;→&nbsp; ${fmtDate(b.checkout)}
            </div>
            <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;font-family:'Kantumruy Pro',sans-serif;">${nights} nights · ${isConf?'✅ Confirmed':'⏳ Pending'}</div>
          </div>
          <div style="font-size:0.68rem;padding:3px 10px;border-radius:20px;font-weight:800;${isConf?'background:rgba(201,168,76,0.15);color:#fb7185;':'background:rgba(232,197,109,0.15);color:var(--gold);}'}">
            ${isConf?'Booked':'Pending'}
          </div>
        </div>`;
      }).join('')}
      <div style="margin-top:14px;padding:10px 14px;background:rgba(39,174,96,0.07);border:1px solid rgba(39,174,96,0.2);border-radius:10px;font-size:0.75rem;color:var(--green);font-family:'Kantumruy Pro',sans-serif;">
        ✅ ថ្ងៃក្រៅពីខាងលើ — ទំនេរ និងអាចកក់បាន
      </div>`;
  }

  // Update book button to select this room and go to booking
  document.getElementById('sched-book-btn').onclick = () => {
    closeScheduleModal();
    selectedRoom = r;
    document.querySelectorAll('.room-opt').forEach(o => o.classList.remove('selected'));
    showToast('✅ បានជ្រើស ' + r.name + ' — ជ្រើស Date ហើយ Login');
    if (!currentUser) { pendingGoStep = 2; showAuth('login'); }
    else scrollToBooking();
  };

  const modal = document.getElementById('schedule-modal');
  modal.classList.add('show');
  modal.style.opacity = '1';
  modal.style.pointerEvents = 'all';
  document.getElementById('schedule-box').style.transform = 'scale(1) translateY(0)';
  document.body.style.overflow = 'hidden';
}

function closeScheduleModal() {
  const modal = document.getElementById('schedule-modal');
  modal.style.opacity = '0';
  modal.style.pointerEvents = 'none';
  document.getElementById('schedule-box').style.transform = 'scale(0.94) translateY(16px)';
  document.body.style.overflow = '';
}

/* ══════ BOOKING STEPS ══════ */
function goStep(n) {
  if (n !== 4 && camTimerInterval) { clearInterval(camTimerInterval); camTimerInterval = null; }
  if (n !== 4 && camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }

  if (n >= 2 && !currentUser) { pendingGoStep = n; showAuth('login'); return; }

  if (n === 2) {
    if (!selectedRoom) { showToast('⚠️ សូមជ្រើសបន្ទប់មួយ!', true); return; }
    const ci = document.getElementById('inp-checkin').value;
    const co = document.getElementById('inp-checkout').value;
    if (!ci) { showToast('⚠️ សូមជ្រើសថ្ងៃចូល Check-in ជាមុន!', true); return; }
    if (!co) { showToast('⚠️ សូមជ្រើសថ្ងៃចេញ Check-out!', true); return; }
    if (new Date(co) <= new Date(ci)) { showToast('⚠️ ថ្ងៃចេញត្រូវក្រោយថ្ងៃចូល!', true); return; }
    // ── HARD DOUBLE-BOOKING BLOCK ── check right before moving to step 2
    if (isRoomBooked(selectedRoom.id, ci, co)) {
      const conf = getConflictInfo(selectedRoom.id, ci, co);
      showToast(`🚫 ${selectedRoom.name} មានការកក់ ${conf ? fmtDate(conf.checkin)+'→'+fmtDate(conf.checkout) : ''}! ជ្រើស Date ផ្សេង`, true);
      // Reset calendar and room selection so user picks fresh dates
      calPicker.ciDate = null; calPicker.coDate = null; calPicker.clickCount = 0;
      selectedRoom = null;
      const _h = document.getElementById('date-range-hint');
      if (_h) _h.innerHTML = '';
      document.getElementById('inp-checkin').value = '';
      document.getElementById('inp-checkout').value = '';
      renderCalPicker(); renderRoomGrid();
      return;
    }
    // Pre-fill user info
    if (currentUser) {
      document.getElementById('inp-email').value = currentUser.email;
      document.getElementById('inp-name').value  = currentUser.name;
    }
    // Show step2 date summary
    const nights = Math.round((new Date(co)-new Date(ci))/86400000);
    const s2room = document.getElementById('step2-room-name');
    const s2date = document.getElementById('step2-date-info');
    if (s2room) s2room.textContent = selectedRoom.icon + ' ' + selectedRoom.name;
    if (s2date) s2date.textContent = fmtDate(ci) + ' → ' + fmtDate(co) + ' · ' + nights + ' night' + (nights!==1?'s':'');
  }

  if (n === 3) {
    const name  = document.getElementById('inp-name').value.trim();
    const email = document.getElementById('inp-email').value.trim();
    const ci    = document.getElementById('inp-checkin').value;
    const co    = document.getElementById('inp-checkout').value;
    if (!name)  { showToast('⚠️ សូមបំពេញឈ្មោះ!', true); return; }
    if (!email) { showToast('⚠️ សូមបំពេញ Email!', true); return; }
    if (!ci || !co) { showToast('⚠️ Date ត្រូវការ — ត្រឡប់ Step 1!', true); goStep(1); return; }
    // ── FINAL DOUBLE-BOOKING CHECK before confirm ──
    if (selectedRoom && isRoomBooked(selectedRoom.id, ci, co)) {
      const conf = getConflictInfo(selectedRoom.id, ci, co);
      showToast(`🚫 BLOCKED! ${selectedRoom.name} ត្រូវបានកក់ ${conf ? fmtDate(conf.checkin)+'→'+fmtDate(conf.checkout) : ''}! ត្រឡប់ Step 1`, true);
      renderRoomGrid(); goStep(1); return;
    }
    buildConfirmBox();
  }
  if (n === 4) { createAndShowQR(); return; }
  if (n === 5) { buildSuccessBox(); }

  for (let i = 1; i <= 5; i++) document.getElementById('panel'+i).classList.remove('active');
  document.getElementById('panel'+n).classList.add('active');
  currentStep = n;
  updateStepUI(n);
  document.getElementById('booking').scrollIntoView({behavior:'smooth'});
}

function updateStepUI(n) {
  for (let i = 1; i <= 5; i++) {
    const s = document.getElementById('s'+i);
    const dot = s.querySelector('.step-dot');
    s.classList.remove('active','done');
    if (i < n) { s.classList.add('done'); dot.textContent = '✓'; }
    else if (i === n) { s.classList.add('active'); dot.textContent = i < 5 ? i : '✓'; }
    else dot.textContent = i < 5 ? i : '✓';
    const line = document.getElementById('line'+i);
    if (line) line.classList.toggle('done', i < n);
  }
}

function calcNights() {
  const ci = document.getElementById('inp-checkin').value;
  const co = document.getElementById('inp-checkout').value;
  if (!ci || !co) return 1;
  const d = (new Date(co) - new Date(ci)) / 86400000;
  return d > 0 ? d : 1;
}

function buildConfirmBox() {
  const nights = calcNights();
  const total  = selectedRoom.price * nights;
  const ci     = document.getElementById('inp-checkin').value;
  const co     = document.getElementById('inp-checkout').value;
  const name   = document.getElementById('inp-name').value;
  const email  = document.getElementById('inp-email').value;
  const phone  = document.getElementById('inp-phone').value;
  const guests = document.getElementById('inp-guests').value;
  document.getElementById('confirm-box').innerHTML = `
    <div class="summary-card">
      <div class="sum-header">
        <div class="sum-icon">${selectedRoom.icon}</div>
        <div>
          <div class="sum-service-name">${selectedRoom.name}</div>
          <div class="sum-price-big">$${total}</div>
        </div>
      </div>
      <div class="sum-row"><span class="sum-key">ឈ្មោះ / Name</span><span class="sum-val">${name}</span></div>
      <div class="sum-row"><span class="sum-key">Email</span><span class="sum-val">${email}</span></div>
      <div class="sum-row"><span class="sum-key">ទូរស័ព្ទ / Phone</span><span class="sum-val">${phone || '—'}</span></div>
      <div class="sum-row"><span class="sum-key">ចំនួន / Guests</span><span class="sum-val">${guests} នាក់</span></div>
      <div class="sum-row"><span class="sum-key">✅ Check-in</span><span class="sum-val" style="line-height:1.6;">${fmtDate(ci)}<br><span style="color:var(--teal);font-size:0.78rem;">⏰ 10:00 AM</span></span></div>
      <div class="sum-row"><span class="sum-key">🚪 Check-out</span><span class="sum-val" style="line-height:1.6;">${fmtDate(co)}<br><span style="color:var(--gold);font-size:0.78rem;">⏰ 10:00 AM</span></span></div>
      <div class="sum-row"><span class="sum-key">🌙 Nights</span><span class="sum-val">${nights} យប់</span></div>
      <div class="sum-row"><span class="sum-key">💵 Price/Night</span><span class="sum-val">$${selectedRoom.price}</span></div>
      <div class="sum-total-row"><span class="sum-total-label">💰 Total</span><span class="sum-total-price">$${total}</span></div>
    </div>`;
}

async function createAndShowQR() {
  const ci = document.getElementById('inp-checkin').value;
  const co = document.getElementById('inp-checkout').value;
  if (!selectedRoom || !ci || !co) { showToast('⚠️ ព័ត៌មានមិនគ្រប់គ្រាន់ — ត្រឡប់ Step 1', true); goStep(1); return; }

  showToast('⏳ កំពុងបង្កើត Booking...');
  try {
    const booking = await callApi('POST', '/api/bookings', {
      roomId:     selectedRoom.id,
      guestName:  document.getElementById('inp-name').value,
      guestEmail: document.getElementById('inp-email').value,
      guestPhone: document.getElementById('inp-phone').value || '',
      guests:     parseInt(document.getElementById('inp-guests').value) || 1,
      checkin:    ci,
      checkout:   co,
    });
    DB.bookings.push(booking);
    currentBookingId = booking.id;
    buildRoomDates();
    /* Activate step 4 UI now that booking exists */
    for (let i = 1; i <= 5; i++) document.getElementById('panel'+i).classList.remove('active');
    for (let i = 1; i <= 5; i++) {
      const dot = document.getElementById('s'+i)?.querySelector('.step-dot');
      if (dot) { dot.classList.remove('active','done'); if (i < 4) dot.classList.add('done'); else if (i === 4) dot.classList.add('active'); }
    }
    document.getElementById('panel4').classList.add('active');
    renderQR();
  } catch(e) {
    showToast('⚠️ ' + e.message, true);
    goStep(1);
  }
}

function createBooking() { /* replaced by createAndShowQR() */ }

function renderQR() {
  const booking = DB.bookings.find(b => b.id === currentBookingId);
  if (!booking) return;
  document.getElementById('qr-amount-show').textContent = '$' + booking.amount;
  document.getElementById('qr-booking-id').textContent = 'Booking ' + booking.id + ' · ' + booking.roomName;
  document.getElementById('qr-state-main').style.display = 'block';
  document.getElementById('qr-state-camera').style.display = 'none';
  document.getElementById('qr-state-verifying').style.display = 'none';
  document.getElementById('qr-state-failed').style.display = 'none';
  const canvas = document.getElementById('qr-canvas');
  drawFallbackQR(canvas, booking.amount);
}

function drawFallbackQR(canvas, amount) {
  canvas.style.display = 'block';
  const ctx = canvas.getContext('2d');
  const W = 200;
  ctx.fillStyle = '#fff'; ctx.fillRect(0,0,W,W);
  ctx.fillStyle = '#111';
  const s = 7, o = 12;
  // Top-left finder
  [[0,0],[0,1],[0,2],[0,3],[0,4],[0,5],[0,6],
   [1,0],[1,6],[2,0],[2,2],[2,3],[2,4],[2,6],
   [3,0],[3,2],[3,3],[3,4],[3,6],[4,0],[4,2],[4,3],[4,4],[4,6],
   [5,0],[5,6],[6,0],[6,1],[6,2],[6,3],[6,4],[6,5],[6,6]
  ].forEach(([r,c])=>ctx.fillRect(o+c*s,o+r*s,s-1,s-1));
  // Top-right finder
  [[0,0],[0,1],[0,2],[0,3],[0,4],[0,5],[0,6],
   [1,0],[1,6],[2,0],[2,6],[3,0],[3,6],[4,0],[4,6],[5,0],[5,6],
   [6,0],[6,1],[6,2],[6,3],[6,4],[6,5],[6,6]
  ].forEach(([r,c])=>ctx.fillRect(o+(c+16)*s,o+r*s,s-1,s-1));
  // Bottom-left finder
  [[0,0],[0,1],[0,2],[0,3],[0,4],[0,5],[0,6],
   [1,0],[1,6],[2,0],[2,6],[3,0],[3,6],[4,0],[4,6],[5,0],[5,6],
   [6,0],[6,1],[6,2],[6,3],[6,4],[6,5],[6,6]
  ].forEach(([r,c])=>ctx.fillRect(o+c*s,o+(r+16)*s,s-1,s-1));
  // Random data dots
  const seed = (amount||50)*137;
  for(let i=0;i<80;i++){
    const rx=(seed*i*31+i*17)%14+8, ry=(seed*i*53+i*7)%14+8;
    if((rx<8&&ry<8)||(rx>14&&ry<8)||(rx<8&&ry>14)) continue;
    ctx.fillRect(o+rx*s,o+ry*s,s-1,s-1);
  }
  // ABA/KHQR label
  ctx.fillStyle='#C9A84C'; ctx.font='bold 10px sans-serif'; ctx.textAlign='center';
  ctx.fillText('🏦 KHQR · ABA BANK',W/2,W-4);
}

/* ══════ CAMERA + PAYMENT FLOW ══════ */
let camStream = null;
let camTimerInterval = null;
let camScanInterval = null;
let camAutoSimTimer = null; // auto-simulate after 3s
let camSecondsLeft = 300; // 5 minutes
let scanSucceeded = false;

function openCamera() {
  // Show camera state, hide main QR state
  document.getElementById('qr-state-main').style.display = 'none';
  document.getElementById('qr-state-camera').style.display = 'block';
  document.getElementById('qr-state-verifying').style.display = 'none';
  document.getElementById('qr-state-failed').style.display = 'none';

  // Reset scan state
  scanSucceeded = false;
  camSecondsLeft = 300;
  updateTimerDisplay();
  updateScanStatus('scanning');

  const video = document.getElementById('cam-video');

  if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
      .then(stream => {
        camStream = stream;
        video.srcObject = stream;
        video.addEventListener('loadedmetadata', () => {
          startQRScanning(video);
        }, { once: true });
        // Auto-simulate payment after 3 seconds (demo mode)
        camAutoSimTimer = setTimeout(() => {
          if (!scanSucceeded) {
            scanSucceeded = true;
            stopQRScanning();
            updateScanStatus('found');
            showToast('✅ Demo: QR បានស្កែនដោយស្វ័យប្រវត្តិ!');
            setTimeout(() => onCameraScanned(), 600);
          }
        }, 3000);
      })
      .catch(() => {
        video.style.background = 'linear-gradient(135deg,#132743,#0D1F3C)';
        showToast('⚠️ Camera ពុំអាចប្រើ — Auto-simulate ក្នុង 3 វិនាទី...', true);
        updateScanStatus('nocam');
        // Auto-simulate even without camera
        camAutoSimTimer = setTimeout(() => {
          if (!scanSucceeded) {
            scanSucceeded = true;
            onCameraScanned();
          }
        }, 3000);
      });
  } else {
    showToast('⚠️ Browser មិន Support Camera — សូមចុច "Simulate Scan"', true);
    updateScanStatus('nocam');
  }

  // Start 5-minute countdown
  camTimerInterval = setInterval(() => {
    camSecondsLeft--;
    updateTimerDisplay();
    if (camSecondsLeft <= 0) {
      clearInterval(camTimerInterval);
      stopQRScanning();
      paymentFailed();
    }
  }, 1000);
}

function startQRScanning(video) {
  const canvas = document.getElementById('qr-scan-canvas');
  const ctx = canvas.getContext('2d');

  camScanInterval = setInterval(() => {
    if (scanSucceeded) return;
    if (video.readyState !== video.HAVE_ENOUGH_DATA) return;

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

    if (typeof jsQR !== 'undefined') {
      const code = jsQR(imageData.data, imageData.width, imageData.height, {
        inversionAttempts: 'dontInvert'
      });
      if (code && code.data) {
        // QR detected!
        scanSucceeded = true;
        stopQRScanning();
        updateScanStatus('found');
        showToast('✅ QR Code បានស្កែន: ' + code.data.substring(0, 40));
        setTimeout(() => onCameraScanned(), 600);
      }
    }
  }, 250); // scan every 250ms
}

function stopQRScanning() {
  if (camScanInterval) { clearInterval(camScanInterval); camScanInterval = null; }
}

function updateScanStatus(state) {
  const el = document.getElementById('scan-status');
  if (!el) return;
  if (state === 'scanning') {
    el.style.background = 'rgba(39,174,96,0.1)';
    el.style.borderColor = 'rgba(39,174,96,0.3)';
    el.style.color = 'var(--green)';
    el.innerHTML = '🔍 កំពុងស្កែន...';
  } else if (state === 'found') {
    el.style.background = 'rgba(39,174,96,0.2)';
    el.style.borderColor = 'var(--green)';
    el.style.color = 'var(--green)';
    el.innerHTML = '✅ QR បានរក!';
  } else if (state === 'nocam') {
    el.style.background = 'rgba(232,197,109,0.1)';
    el.style.borderColor = 'rgba(232,197,109,0.3)';
    el.style.color = 'var(--gold)';
    el.innerHTML = '⚠️ Camera ពុំអាចប្រើ';
  }
}

function updateTimerDisplay() {
  const m = Math.floor(camSecondsLeft / 60);
  const s = camSecondsLeft % 60;
  const el = document.getElementById('cam-timer');
  if (el) {
    el.textContent = m + ':' + (s < 10 ? '0' : '') + s;
    // Turn red when < 60s
    el.parentElement.style.color = camSecondsLeft < 60 ? 'var(--accent)' : '';
  }
}

function closeCamera() {
  clearInterval(camTimerInterval);
  if (camAutoSimTimer) { clearTimeout(camAutoSimTimer); camAutoSimTimer = null; }
  stopQRScanning();
  if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
  document.getElementById('qr-state-camera').style.display = 'none';
  document.getElementById('qr-state-main').style.display = 'block';
}

function paymentFailed() {
  stopQRScanning();
  if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
  document.getElementById('qr-state-camera').style.display = 'none';
  document.getElementById('qr-state-main').style.display = 'none';
  document.getElementById('qr-state-verifying').style.display = 'none';
  document.getElementById('qr-state-failed').style.display = 'block';
  showToast('❌ ការទូទាត់ Timeout — 5 នាទីផុតហើយ!', true);
}

function retryPayment() {
  // Reset to QR main state and open camera again
  document.getElementById('qr-state-failed').style.display = 'none';
  document.getElementById('qr-state-main').style.display = 'block';
}

function instantDemoPay() {
  document.getElementById('qr-state-main').style.display = 'none';
  document.getElementById('qr-state-verifying').style.display = 'block';
  showToast('⚡ Demo: ទូទាត់ ⚡ ភ្លាម!');
  setTimeout(async () => {
    try {
      await callApi('POST', '/api/payments', { bookingId: currentBookingId, method: 'KHQR-Demo' });
      const b = DB.bookings.find(b => b.id === currentBookingId);
      if (b) { b.status = 'paid'; notifyAdmin(b); }
    } catch(e) { /* optimistic — show success anyway for demo */ }
    goStep(5);
  }, 1500);
}

function onCameraScanned() {
  // User clicked "Scanned" or auto-detected — stop timer, stop camera, show verifying
  clearInterval(camTimerInterval);
  if (camAutoSimTimer) { clearTimeout(camAutoSimTimer); camAutoSimTimer = null; }
  stopQRScanning();
  if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
  document.getElementById('qr-state-camera').style.display = 'none';
  document.getElementById('qr-state-main').style.display = 'none';
  document.getElementById('qr-state-verifying').style.display = 'block';

  setTimeout(async () => {
    try {
      await callApi('POST', '/api/payments', { bookingId: currentBookingId, method: 'KHQR' });
      const b = DB.bookings.find(b => b.id === currentBookingId);
      if (b) { b.status = 'paid'; notifyAdmin(b); }
    } catch(e) { /* optimistic */ }
    goStep(5);
  }, 1800);
}

/* ══════ ADMIN NOTIFICATION ══════ */
const ADMIN_EMAIL = 'ngeabthany771@gmail.com';

function notifyAdmin(booking) {
  // 1) In-app notification badge on admin nav
  addAdminNotification(booking);

  // 2) Show a mailto link popup so user can also email admin
  showAdminEmailAlert(booking);
}

function addAdminNotification(booking) {
  // Push into in-app admin notification list
  DB.notifications = DB.notifications || [];
  DB.notifications.unshift({
    id: 'N' + Date.now(),
    bookingId: booking.id,
    msg: `🆕 Booking ${booking.id} — ${booking.userName} — ${booking.roomName} — $${booking.amount} — PAID`,
    time: new Date().toLocaleString(),
    read: false
  });
  // Update notification badge count
  updateNotifBadge();
}

function updateNotifBadge() {
  const count = (DB.notifications || []).filter(n => !n.read).length;
  let badge = document.getElementById('notif-badge');
  if (count > 0) {
    if (badge) { badge.textContent = count; badge.style.display = 'flex'; }
  } else {
    if (badge) badge.style.display = 'none';
  }
}

function showAdminEmailAlert(booking) {
  // Create a floating notification popup
  const popup = document.createElement('div');
  popup.id = 'admin-notif-popup';
  popup.style.cssText = `
    position:fixed;bottom:24px;right:24px;z-index:9999;
    background:linear-gradient(135deg,#132743,#0D1F3C);
    border:1.5px solid var(--teal);border-radius:20px;
    padding:20px 24px;max-width:340px;box-shadow:0 12px 48px rgba(30,144,255,0.35);
    animation:slideUp .4s ease;
  `;
  const subject = encodeURIComponent(`[Hotel Booking] New Payment — ${booking.id}`);
  const body = encodeURIComponent(
    `🏨 Hotel Booking System — New Payment Received\n\n` +
    `Booking ID: ${booking.id}\n` +
    `Guest Name: ${booking.userName}\n` +
    `Email: ${booking.userEmail}\n` +
    `Phone: ${booking.userPhone || '—'}\n` +
    `Room: ${booking.roomName}\n` +
    `Check-in: ${booking.checkin}\n` +
    `Check-out: ${booking.checkout}\n` +
    `Nights: ${booking.nights}\n` +
    `Amount: $${booking.amount}\n` +
    `Payment: KHQR ✅\n` +
    `Status: PAID — Waiting Admin Review\n` +
    `Date: ${new Date().toLocaleString()}\n\n` +
    `Please login to Admin Dashboard to Accept or Reject this booking.\n` +
    `Hotel Booking Demo System`
  );
  const mailtoLink = `mailto:${ADMIN_EMAIL}?subject=${subject}&body=${body}`;

  popup.innerHTML = `
    <div style="display:flex;align-items:flex-start;gap:12px;">
      <div style="font-size:2rem;flex-shrink:0;">🔔</div>
      <div style="flex:1;">
        <div style="font-weight:800;font-size:0.95rem;color:var(--teal);margin-bottom:4px;">Admin បានទទួលការជូនដំណឹង!</div>
        <div style="font-size:0.78rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-bottom:10px;line-height:1.5;">
          Booking <strong style="color:var(--white);">${booking.id}</strong> — <strong style="color:var(--gold);">$${booking.amount}</strong><br>
          Admin: <span style="color:var(--teal);">${ADMIN_EMAIL}</span>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="${mailtoLink}" target="_blank"
             style="padding:8px 16px;background:var(--teal);color:white;border-radius:20px;font-size:0.78rem;font-weight:800;text-decoration:none;display:inline-block;">
            📧 Send Email to Admin
          </a>
          <button onclick="document.getElementById('admin-notif-popup').remove()"
                  style="padding:8px 14px;background:rgba(255,255,255,0.08);color:var(--muted);border:none;border-radius:20px;font-size:0.78rem;cursor:pointer;font-family:inherit;">
            ✕ បិទ
          </button>
        </div>
        <div style="margin-top:8px;font-size:0.7rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">
          🖥️ Admin Dashboard ក៏ទទួល Notification ដែរ
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(popup);

  // Auto-remove after 12 seconds
  setTimeout(() => { if (popup.parentNode) popup.remove(); }, 12000);
}

// Add slideUp animation for popup
const styleEl = document.createElement('style');
styleEl.textContent = `
  @keyframes slideUp {
    from { opacity:0; transform:translateY(30px); }
    to   { opacity:1; transform:translateY(0); }
  }
`;
document.head.appendChild(styleEl);

function buildSuccessBox() {
  const booking = DB.bookings.find(b => b.id === currentBookingId);
  if (!booking) return;
  const nights = booking.nights;
  const ppn    = Math.round(booking.amount / nights);
  const ciKH   = fmtDateKH(booking.checkin);
  const coKH   = fmtDateKH(booking.checkout);
  const ciEN   = fmtDate(booking.checkin);
  const coEN   = fmtDate(booking.checkout);
  const sep    = `<div style="border-top:1px solid rgba(255,255,255,0.1);margin:8px 0;"></div>`;

  document.getElementById('success-box').innerHTML = `
    <div style="display:flex;align-items:center;gap:14px;background:rgba(255,255,255,0.04);border-radius:14px;padding:14px 16px;margin-bottom:12px;">
      <div style="font-size:2.2rem;">${booking.roomIcon}</div>
      <div>
        <div style="font-size:1rem;font-weight:800;">${booking.roomName}</div>
        <div style="font-size:1.4rem;font-weight:900;color:var(--green);">$${booking.amount}</div>
        <div style="font-size:0.72rem;color:var(--muted);font-family:monospace;">${booking.id}</div>
      </div>
      <div style="margin-left:auto;"><span class="status-pill pending" style="font-size:0.7rem;">⏳ Pending</span></div>
    </div>

    <div style="background:rgba(30,144,255,0.07);border:1.5px solid rgba(30,144,255,0.22);border-radius:14px;padding:18px;margin-bottom:10px;font-family:'Kantumruy Pro',sans-serif;font-size:0.85rem;">
      <div style="font-size:1rem;font-weight:800;color:var(--teal);margin-bottom:10px;">🎉 ការកក់បានជោគជ័យ!</div>
      ${sep}
      <div style="line-height:2;">
        <div>✅ ថ្ងៃចូល &nbsp;&nbsp;&nbsp;: <strong>${ciKH}</strong></div>
        <div style="padding-left:1.4em;color:var(--teal);font-size:0.8rem;">⏰ វេលា : 10:00 AM</div>
        <div>🚪 ថ្ងៃចេញ &nbsp;: <strong>${coKH}</strong></div>
        <div style="padding-left:1.4em;color:var(--gold);font-size:0.8rem;">⏰ វេលា : 10:00 AM</div>
        <div>🌙 រយៈពេល : <strong>${nights} យប់</strong></div>
        <div>💵 តម្លៃ/យប់ : <strong>$${ppn}</strong></div>
        <div>💰 សរុប &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <strong style="color:var(--green);">$${booking.amount}</strong></div>
      </div>
      ${sep}
      <div style="color:var(--gold);font-weight:700;margin-bottom:4px;">⚠️ សូមចំណាំ:</div>
      <div style="line-height:1.9;font-size:0.8rem;">
        <div>• ចូលបន្ទប់ FROM <strong style="color:var(--teal);">⏰ 10:00 AM</strong></div>
        <div>• ចេញបន្ទប់ BY <strong style="color:var(--accent);">⏰ 10:00 AM</strong></div>
        <div>• លើសម៉ោង គិតថ្លៃបន្ថែម!</div>
      </div>
    </div>

    <div style="background:rgba(39,174,96,0.06);border:1.5px solid rgba(39,174,96,0.2);border-radius:14px;padding:18px;font-size:0.85rem;">
      <div style="font-size:1rem;font-weight:800;color:var(--green);margin-bottom:10px;">🎉 Booking Successful!</div>
      ${sep}
      <div style="line-height:2;">
        <div>✅ Check-in &nbsp; : <strong>${ciEN}</strong></div>
        <div style="padding-left:1.4em;color:var(--teal);font-size:0.8rem;">⏰ Time : 10:00 AM</div>
        <div>🚪 Check-out : <strong>${coEN}</strong></div>
        <div style="padding-left:1.4em;color:var(--gold);font-size:0.8rem;">⏰ Time : 10:00 AM</div>
        <div>🌙 Nights &nbsp;&nbsp;&nbsp;&nbsp;: <strong>${nights} night${nights !== 1 ? 's' : ''}</strong></div>
        <div>💵 Price/Night : <strong>$${ppn}</strong></div>
        <div>💰 Total &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <strong style="color:var(--green);">$${booking.amount}</strong></div>
      </div>
      ${sep}
      <div style="color:var(--gold);font-weight:700;margin-bottom:4px;">⚠️ Please Note:</div>
      <div style="line-height:1.9;font-size:0.8rem;">
        <div>• Check-in FROM &nbsp;<strong style="color:var(--teal);">⏰ 10:00 AM</strong></div>
        <div>• Check-out BY &nbsp;&nbsp;<strong style="color:var(--accent);">⏰ 10:00 AM</strong></div>
        <div>• Late checkout fee after 10:00 AM!</div>
      </div>
    </div>

    <div style="margin-top:10px;display:flex;align-items:center;gap:8px;padding:10px 14px;background:rgba(255,255,255,0.03);border-radius:10px;font-size:0.8rem;">
      <span>💳</span>
      <span style="color:var(--green);font-weight:700;">✅ Paid via QR</span>
      <span style="color:var(--muted);">·</span>
      <span style="color:var(--muted);font-family:monospace;">${booking.id}</span>
      <span style="color:var(--muted);">·</span>
      <span style="color:var(--muted);">👤 ${booking.userName}</span>
    </div>`;
}

function renderAdminNotifications() {
  const notifs = DB.notifications || [];
  const listEl = document.getElementById('admin-notif-list');
  const itemsEl = document.getElementById('notif-items');
  if (!listEl || !itemsEl) return;
  if (notifs.length === 0) { listEl.style.display = 'none'; return; }
  listEl.style.display = 'block';
  itemsEl.innerHTML = notifs.map(n => `
    <div style="display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.05);${n.read ? 'opacity:0.5;' : ''}">
      <div style="font-size:1.2rem;flex-shrink:0;">${n.read ? '📭' : '🆕'}</div>
      <div style="flex:1;">
        <div style="font-size:0.82rem;font-weight:700;color:${n.read ? 'var(--muted)' : 'var(--white)'};">${n.msg}</div>
        <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;">⏰ ${n.time}</div>
      </div>
    </div>
  `).join('');
  // Mark all as read when admin opens panel
  notifs.forEach(n => n.read = true);
  updateNotifBadge();
}

function clearNotifications() {
  DB.notifications = [];
  renderAdminNotifications();
  updateNotifBadge();
}

function resetBooking() {
  selectedRoom = null;
  currentBookingId = null;
  ['inp-name','inp-email','inp-phone','inp-note','inp-checkin','inp-checkout'].forEach(id => { const el = document.getElementById(id); if(el) el.value=''; });
  document.getElementById('inp-guests').value = '2';
  // Reset custom calendar picker state
  calPicker.ciDate = null; calPicker.coDate = null; calPicker.clickCount = 0;
  const disp = document.getElementById('cal-selected-display');
  if (disp) disp.style.display = 'none';
  const hint2 = document.getElementById('date-range-hint');
  if (hint2) { hint2.style.display = 'none'; hint2.innerHTML = ''; }
  if (typeof renderCalPicker === 'function') renderCalPicker();
  renderRoomGrid();
  goStep(1);
}

/* ══════ MY BOOKINGS ══════ */
function renderMyBookings() {
  if (!currentUser) return;
  const myList = DB.bookings.filter(b => b.userId === currentUser.id);
  const el = document.getElementById('my-bookings-list');
  document.getElementById('acc-name').textContent = currentUser.name;
  document.getElementById('acc-email').textContent = currentUser.email;
  document.getElementById('acc-avatar-icon').textContent = currentUser.name[0].toUpperCase();
  if (myList.length === 0) {
    el.innerHTML = `<div style="text-align:center;padding:40px;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;"><div style="font-size:3rem;margin-bottom:12px;">📭</div><div>មិនទាន់មានការកក់ — <a href="#" onclick="showMainSite();setTimeout(()=>scrollToBooking(),100);return false;" style="color:var(--accent);">កក់ម្តងដំបូង!</a></div></div>`;
    return;
  }
  el.innerHTML = [...myList].reverse().map(b => {
    const sClass = {pending:'pending',paid:'pending',confirmed:'confirmed',cancelled:'cancelled'}[b.status] || 'pending';
    const sLabel = {pending:'⏳ Pending',paid:'⏳ Payment Received — Admin Review',confirmed:'✅ Confirmed',cancelled:'❌ Cancelled'}[b.status] || b.status;
    const canCancel = b.status === 'pending' || b.status === 'paid' || b.status === 'confirmed';
    const cr = DB.cancelRequests.find(x => x.bookingId === b.id) || null;

    // Show cancel reason from Admin if booking was cancelled
    const cancelReasonHtml = (b.status === 'cancelled' && b._cancelReason)
      ? `<div style="margin-top:10px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.25);border-radius:10px;padding:10px 14px;display:flex;align-items:flex-start;gap:8px;">
          <span style="font-size:1rem;flex-shrink:0;">📩</span>
          <div>
            <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:#f87171;margin-bottom:3px;">ហេតុផល Cancel ពី Admin</div>
            <div style="font-size:0.82rem;color:rgba(255,255,255,0.85);font-family:'Kantumruy Pro',sans-serif;line-height:1.5;">${b._cancelReason}</div>
          </div>
        </div>`
      : '';

    // Show confirmed message
    const confirmedHtml = b.status === 'confirmed'
      ? `<div style="margin-top:10px;background:rgba(39,174,96,0.08);border:1px solid rgba(39,174,96,0.25);border-radius:10px;padding:10px 14px;display:flex;align-items:center;gap:8px;">
          <span>🎉</span>
          <div style="font-size:0.82rem;color:rgba(39,174,96,0.9);font-family:'Kantumruy Pro',sans-serif;">ការកក់ត្រូវបាន Admin យល់ព្រម! Invoice បានបង្កើត។</div>
        </div>`
      : '';

    // Show Refund Notice if admin approved cancel and refund is pending
    const refundHtml = (b._refundInfo && b.status === 'cancelled')
      ? `<div style="margin-top:12px;background:linear-gradient(135deg,rgba(30,144,255,0.1),rgba(30,144,255,0.05));border:1.5px solid rgba(30,144,255,0.35);border-radius:14px;padding:16px 18px;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
            <span style="font-size:1.4rem;">💸</span>
            <div>
              <div style="font-size:0.85rem;font-weight:900;color:var(--teal);">Refund \$${b._refundInfo.amount} — រង់ចាំទទួល</div>
              <div style="font-size:0.72rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">Admin នឹង Transfer ប្រាក់ត្រឡប់មក</div>
            </div>
          </div>
          <div style="background:rgba(30,144,255,0.08);border:1px solid rgba(30,144,255,0.2);border-radius:10px;padding:12px 14px;">
            <div style="font-size:0.7rem;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:var(--teal);margin-bottom:8px;">📲 Contact Admin តាម Telegram</div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
              <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#2AABEE,#229ED9);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">✈️</div>
              <div>
                <div style="font-size:0.92rem;font-weight:800;color:white;">${b._refundInfo.name}</div>
                <div style="font-size:0.82rem;color:var(--teal);font-weight:700;">${b._refundInfo.telegram || '@NgeabThany'}</div>
                <div style="font-size:0.78rem;color:var(--muted);">📱 ${b._refundInfo.phone || '081 622 271'}</div>
              </div>
            </div>
            <a href="https://t.me/${(b._refundInfo.telegram||'NgeabThany').replace(/@/g,'')}" target="_blank"
               style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:20px;background:linear-gradient(135deg,#2AABEE,#229ED9);color:white;font-size:0.82rem;font-weight:800;text-decoration:none;transition:all .2s;"
               onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              ✈️ Open Telegram
            </a>
          </div>
        </div>`
      : '';

    return `<div class="my-booking-card" style="display:block;padding:22px;">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
        <div style="flex:1;">
          <div class="mbc-room">${b.roomIcon} ${b.roomName}</div>
          <div class="mbc-dates">✅ Check-in &nbsp;: ${fmtDate(b.checkin)} ⏰ 10:00 AM</div>
          <div class="mbc-dates">🚪 Check-out : ${fmtDate(b.checkout)} ⏰ 10:00 AM</div>
          <div class="mbc-dates">🌙 ${b.nights} night${b.nights > 1 ? 's' : ''} &nbsp;·&nbsp; 💵 $${b.amount}</div>
          <div style="margin-top:8px;"><span class="status-pill ${sClass}">${sLabel}</span></div>
          ${cancelReasonHtml}
          ${confirmedHtml}
          ${canCancel && !cr ? `<div class="mbc-actions" style="margin-top:10px;">
            <button class="mbc-cancel-btn" onclick="openUserCancelModal('${b.id}')" style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:20px;background:rgba(232,197,109,0.12);color:var(--gold);border:1px solid rgba(232,197,109,0.3);font-size:0.8rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;">
              📝 ស្នើសុំ Cancel
            </button>
          </div>` : ''}
          ${cr && cr.status === 'pending' ? `<div style="margin-top:10px;background:rgba(232,197,109,0.07);border:1px solid rgba(232,197,109,0.2);border-radius:10px;padding:10px 14px;display:flex;align-items:flex-start;gap:8px;">
            <span>⏳</span>
            <div>
              <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--gold);margin-bottom:3px;">Cancel Request — រង់ចាំ Admin</div>
              <div style="font-size:0.8rem;color:rgba(255,255,255,0.7);font-family:'Kantumruy Pro',sans-serif;">${cr.userReason}</div>
            </div>
          </div>` : ''}
          ${cr && cr.status === 'refused' ? `<div style="margin-top:10px;background:rgba(201,168,76,0.07);border:1px solid rgba(201,168,76,0.2);border-radius:10px;padding:10px 14px;display:flex;align-items:flex-start;gap:8px;">
            <span>❌</span>
            <div>
              <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--accent);margin-bottom:3px;">Admin បដិសេធ Cancel Request</div>
              <div style="font-size:0.8rem;color:rgba(255,255,255,0.7);font-family:'Kantumruy Pro',sans-serif;">${cr.adminReason}</div>
            </div>
          </div>` : ''}
          ${refundHtml}
        </div>
      </div>
    </div>`;
  }).join('');
}

function clientCancelBooking(bid) {
  // Per flowchart: Client cannot cancel/edit directly — must Contact Admin
  showToast('📞 Please Contact Admin to cancel Booking ' + bid, false);
}

/* ══════ CONFIRM DIALOG ══════ */
let _pendingDecide = null;

function showConfirmDialog(bid, decision) {
  const booking = DB.bookings.find(b => b.id === bid);
  if (!booking) return;
  _pendingDecide = { bid, decision };
  const isConfirm = decision === 'accept';
  const wrap   = document.getElementById('cd-icon-wrap');
  const title  = document.getElementById('cd-title');
  const sub    = document.getElementById('cd-subtitle');
  const card   = document.getElementById('cd-booking-card');
  const yesBtn = document.getElementById('cd-yes-btn');

  if (isConfirm) {
    wrap.className = 'cd-icon-wrap confirm-type'; wrap.textContent = '✅';
    title.className = 'cd-title confirm-type'; title.textContent = 'Confirm Booking?';
    sub.textContent = 'តើអ្នកពិតជាចង់ Confirm? Invoice នឹង Auto-generate ភ្លាម!';
    yesBtn.className = 'cd-btn cd-btn-confirm-yes';
    yesBtn.textContent = '✅ Confirm — យល់ព្រម';
    yesBtn.style.background = 'var(--green)';
    yesBtn.onclick = executeDecide;
  } else {
    wrap.className = 'cd-icon-wrap cancel-type'; wrap.textContent = '❌';
    title.className = 'cd-title cancel-type'; title.textContent = 'Cancel / Reject Booking?';
    sub.textContent = 'Admin ត្រូវសរសេរហេតុផល Cancel ជូន User!';
    yesBtn.className = 'cd-btn cd-btn-cancel-yes';
    yesBtn.textContent = '❌ Next — សរសេរហេតុផល';
    yesBtn.style.background = 'var(--accent)';
    yesBtn.onclick = function() {
      closeConfirmDialog();
      showCancelReasonModal(bid, decision);
    };
  }

  card.innerHTML = `
    <div class="cd-booking-row"><span class="cd-booking-key">Booking ID</span><span class="cd-booking-val" style="color:var(--teal);font-family:monospace;">${booking.id}</span></div>
    <div class="cd-booking-row"><span class="cd-booking-key">ភ្ញៀវ / Guest</span><span class="cd-booking-val">${booking.userName}</span></div>
    <div class="cd-booking-row"><span class="cd-booking-key">បន្ទប់ / Room</span><span class="cd-booking-val">${booking.roomIcon} ${booking.roomName}</span></div>
    <div class="cd-booking-row"><span class="cd-booking-key">Check-in → Check-out</span><span class="cd-booking-val">${booking.checkin} → ${booking.checkout}</span></div>
    <div class="cd-booking-row"><span class="cd-booking-key">Amount</span><span class="cd-booking-val" style="color:var(--accent);">$${booking.amount} · ${booking.nights || 1} nights</span></div>`;

  document.getElementById('confirm-dialog').classList.add('show');
  document.body.style.overflow = 'hidden';
}

function closeConfirmDialog() {
  document.getElementById('confirm-dialog').classList.remove('show');
  document.body.style.overflow = ''; _pendingDecide = null;
}

function executeDecide() {
  if (!_pendingDecide) return;
  const { bid, decision } = _pendingDecide;
  closeConfirmDialog();
  adminDecide(bid, decision);
}

async function adminDecide(bid, decision) {
  const booking = DB.bookings.find(b => b.id === bid);
  if (!booking) return;
  /* Optimistic local update */
  if (decision === 'accept') {
    booking.status = 'confirmed';
    showToast('✅ Booking ' + bid + ' Confirmed! Invoice generated.');
  } else {
    booking.status = 'cancelled';
    showToast('❌ Booking ' + bid + ' Cancelled.');
  }
  buildRoomDates();
  renderAdminBookings(); renderAdminStats(); renderRoomGrid(); renderCalendar();
  if (typeof renderCalPicker === 'function') renderCalPicker();
  /* Persist to server */
  try {
    const updated = await callApi('PATCH', '/api/admin/bookings/' + bid, { action: decision });
    /* Merge server-updated booking back into local cache */
    const idx = DB.bookings.findIndex(b => b.id === bid);
    if (idx !== -1 && updated) DB.bookings[idx] = updated;
    buildRoomDates();
    renderAdminBookings(); renderAdminStats(); renderRoomGrid(); renderCalendar();
    if (typeof renderCalPicker === 'function') renderCalPicker();
  } catch(e) {
    showToast('⚠️ Server error: ' + e.message, true);
  }
}

/* ══════ ROOM CALENDAR ══════ */
let calStartDay = null;
function initCalendar() {
  const now = new Date();
  calStartDay = new Date(now.getFullYear(), now.getMonth(), 1);
  renderCalendar();
}
function calShift(dir) {
  calStartDay.setMonth(calStartDay.getMonth() + dir);
  renderCalendar();
}
function renderCalendar() {
  if (!calStartDay) { initCalendar(); return; }
  const year = calStartDay.getFullYear(), month = calStartDay.getMonth();
  const daysInMonth = new Date(year, month+1, 0).getDate();
  const todayStr = toLocalDateStr(new Date());
  const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  const el_month = document.getElementById('cal-month-label');
  const el_range = document.getElementById('cal-range-label');
  if (el_month) el_month.textContent = monthNames[month] + ' ' + year;
  if (el_range) el_range.textContent = '01 – ' + daysInMonth + ' ' + monthNames[month];
  renderCalRoomSummary(year, month, daysInMonth);
  const table = document.getElementById('cal-table');
  if (!table) return;
  const days = [];
  for (let d = 1; d <= daysInMonth; d++) {
    const dd = String(d).padStart(2,'0'), mm = String(month+1).padStart(2,'0');
    days.push(`${year}-${mm}-${dd}`);
  }
  let thead = '<thead><tr><th class="cal-room-label">Room</th>';
  days.forEach(day => {
    const d = parseInt(day.split('-')[2]);
    const dow = ['Su','Mo','Tu','We','Th','Fr','Sa'][parseLocalDate(day).getDay()];
    const isT = day === todayStr;
    thead += `<th class="${isT?'today-col':''}">${d}<br><span style="font-size:0.58rem;font-weight:400;">${dow}</span></th>`;
  });
  thead += '</tr></thead>';
  let tbody = '<tbody>';
  DB.rooms.forEach(r => {
    tbody += `<tr><td class="cal-room-label"><span class="rl-icon">${r.icon}</span>${r.nameEn}</td>`;
    days.forEach(day => {
      const isT = day === todayStr;
      const bks = DB.bookings.filter(b => b.roomId===r.id && b.status!=='cancelled' && day>=b.checkin && day<b.checkout);
      let cc = 'cal-cell' + (isT?' today-col-cell':'');
      let tip = '', dot = '';
      if (bks.length > 0) {
        const bk = bks[0];
        cc += bk.status==='confirmed' ? ' booked-confirmed' : ' booked-pending';
        if (day===bk.checkin) cc += ' range-start';
        const ld = toLocalDateStr(new Date(parseLocalDate(bk.checkout).getTime()-86400000));
        if (day===ld) cc += ' range-end';
        tip = `<div class="cal-tooltip">${bk.id} · ${bk.userName}<br>${bk.checkin}→${bk.checkout}<br>$${bk.amount} · ${bk.status}</div>`;
        dot = `<div class="cal-book-dot" style="cursor:pointer;" onclick="showCalDayDetail('${day}')"></div>`;
      } else {
        cc += ' free'; dot = `<div class="cal-book-dot"></div>`;
      }
      tbody += `<td class="${cc}">${dot}${tip}</td>`;
    });
    tbody += '</tr>';
  });
  tbody += '</tbody>';
  table.innerHTML = thead + tbody;
}
function renderCalRoomSummary(year, month, daysInMonth) {
  const grid = document.getElementById('cal-room-summary');
  if (!grid) return;
  const mm = String(month+1).padStart(2,'0');
  grid.innerHTML = DB.rooms.map(r => {
    const bks = DB.bookings.filter(b => b.roomId===r.id && b.status!=='cancelled' &&
      (b.checkin.startsWith(`${year}-${mm}`) || b.checkout.startsWith(`${year}-${mm}`) ||
       (b.checkin<=`${year}-${mm}-01` && b.checkout>=`${year}-${mm}-${String(daysInMonth).padStart(2,'0')}`)));
    const bookedDays = new Set();
    bks.forEach(b => {
      let cur = parseLocalDate(b.checkin), end = parseLocalDate(b.checkout);
      while(cur<end){const ds=toLocalDateStr(cur);if(ds.startsWith(`${year}-${mm}`))bookedDays.add(ds);cur.setDate(cur.getDate()+1);}
    });
    const pct = Math.round((bookedDays.size/daysInMonth)*100);
    const conf = bks.filter(b=>b.status==='confirmed').length;
    const pend = bks.filter(b=>b.status!=='confirmed').length;
    const barColor = pct>60?'var(--accent)':pct>30?'var(--gold)':'var(--green)';
    return `<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:16px;position:relative;overflow:hidden;">
      <div style="position:absolute;top:0;left:0;height:3px;width:${pct}%;background:${barColor};border-radius:14px 0 0 0;"></div>
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
        <img src="${r.img}" style="width:36px;height:36px;border-radius:8px;object-fit:cover;">
        <div><div style="font-size:0.82rem;font-weight:800;font-family:'Plus Jakarta Sans',sans-serif;">${r.nameEn}</div><div style="font-size:0.68rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">${r.name}</div></div>
      </div>
      <div style="font-size:1.8rem;font-weight:900;color:${barColor};">${pct}%</div>
      <div style="font-size:0.7rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">${bookedDays.size}/${daysInMonth} days booked</div>
      <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;">
        ${conf>0?`<span style="font-size:0.65rem;padding:2px 7px;border-radius:8px;background:rgba(39,174,96,0.15);color:var(--green);font-weight:700;">${conf} confirmed</span>`:''}
        ${pend>0?`<span style="font-size:0.65rem;padding:2px 7px;border-radius:8px;background:rgba(232,197,109,0.15);color:var(--gold);font-weight:700;">${pend} pending</span>`:''}
        ${bks.length===0?`<span style="font-size:0.65rem;padding:2px 7px;border-radius:8px;background:rgba(39,174,96,0.1);color:var(--green);font-weight:700;">✅ Free all month</span>`:''}
      </div>
    </div>`;
  }).join('');
}
function showCalDayDetail(day) {
  const bks = DB.bookings.filter(b => b.status!=='cancelled' && day>=b.checkin && day<b.checkout);
  const detail = document.getElementById('cal-day-detail');
  const title  = document.getElementById('cal-day-detail-title');
  const list   = document.getElementById('cal-day-detail-list');
  if (!detail) return;
  title.innerHTML = `📅 <span style="color:var(--teal);">${day}</span> — ${bks.length} booking${bks.length!==1?'s':''}`;
  list.innerHTML = bks.length===0
    ? `<div style="text-align:center;padding:20px;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">✅ គ្មានការកក់ — All rooms free!</div>`
    : bks.map(b=>{
        const sc={confirmed:'confirmed',paid:'paid',pending:'pending'}[b.status]||'pending';
        const sl={confirmed:'✅ Confirmed',paid:'💳 Paid',pending:'⏳ Pending'}[b.status]||b.status;
        return `<div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
          <div style="font-size:1.5rem;">${b.roomIcon}</div>
          <div style="flex:1;"><div style="font-size:0.88rem;font-weight:800;">${b.userName} — ${b.roomName}</div>
          <div style="font-size:0.75rem;color:var(--muted);margin-top:2px;">${b.checkin} → ${b.checkout} · ${b.nights} nights</div></div>
          <div style="text-align:right;"><div style="font-size:1rem;font-weight:900;color:var(--accent);">$${b.amount}</div>
          <span class="status-pill ${sc}" style="font-size:0.65rem;padding:3px 8px;margin-top:4px;">${sl}</span></div>
        </div>`;
      }).join('');
  detail.style.display = 'block';
  detail.scrollIntoView({behavior:'smooth',block:'nearest'});
}

/* ══════ ADMIN ══════ */
function adminNav(section, el) {
  document.querySelectorAll('.sidebar-item').forEach(s => s.classList.remove('active'));
  el.classList.add('active');
  document.getElementById('admin-bookings-section').style.display    = section==='bookings'    ? 'block' : 'none';
  document.getElementById('admin-rooms-section').style.display       = section==='rooms'       ? 'block' : 'none';
  document.getElementById('admin-invoices-section').style.display    = section==='invoices'    ? 'block' : 'none';
  document.getElementById('admin-calendar-section').style.display    = section==='calendar'    ? 'block' : 'none';
  document.getElementById('admin-cancelreqs-section').style.display  = section==='cancelreqs' ? 'block' : 'none';
  if (section==='invoices')    renderAdminInvoices();
  if (section==='calendar')    { initCalendar(); }
  if (section==='cancelreqs')  renderCancelRequests();
}

function renderAdminStats() {
  const pending   = DB.bookings.filter(b => b.status==='pending'||b.status==='paid').length;
  const confirmed = DB.bookings.filter(b => b.status==='confirmed').length;
  const cancelled = DB.bookings.filter(b => b.status==='cancelled').length;
  const revenue   = DB.bookings.filter(b => b.status==='confirmed').reduce((a,b)=>a+b.amount,0);
  document.getElementById('stat-pending').textContent   = pending;
  document.getElementById('stat-confirmed').textContent = confirmed;
  document.getElementById('stat-revenue').textContent   = '$'+revenue;
  document.getElementById('stat-cancelled').textContent = cancelled;
}

function renderAdminBookings() {
  const tbody = document.getElementById('bookings-tbody');
  if (DB.bookings.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--muted);padding:30px;font-family:\'Kantumruy Pro\',sans-serif;">មិនទាន់មានការកក់</td></tr>';
    return;
  }
  tbody.innerHTML = [...DB.bookings].reverse().map(b => {
    const sClass = {pending:'pending',paid:'paid',confirmed:'confirmed',cancelled:'cancelled'}[b.status]||'pending';
    const sLabel = {pending:'⏳ Pending',paid:'💳 Paid',confirmed:'✅ Confirmed',cancelled:'❌ Cancelled'}[b.status];

    let actionHtml = '';
    const hasCancelReq = DB.cancelRequests.some(cr => cr.bookingId === b.id && cr.status === 'pending');
    if (b.status === 'pending' || b.status === 'paid') {
      actionHtml = `<div style="display:flex;flex-direction:column;gap:5px;">
        <button class="action-btn action-accept" onclick="showConfirmDialog('${b.id}','accept')">✅ Accept</button>
        <button class="action-btn action-reject" onclick="showConfirmDialog('${b.id}','reject')">❌ Reject</button>
        ${hasCancelReq ? `<div class="cancel-req-badge" onclick="openAdminCancelReview('${b.id}')">📩 Cancel Request!</div>` : ''}
      </div>`;
    } else if (b.status === 'confirmed') {
      actionHtml = `<div style="display:flex;flex-direction:column;gap:5px;">
        <button class="action-btn action-reject" onclick="showConfirmDialog('${b.id}','cancel')">🚫 Cancel</button>
        ${hasCancelReq ? `<div class="cancel-req-badge" onclick="openAdminCancelReview('${b.id}')">📩 Cancel Request!</div>` : ''}
      </div>`;
    } else {
      actionHtml = '<span style="color:var(--muted);font-size:0.8rem;">—</span>';
    }

    return `<tr>
      <td style="font-family:monospace;font-size:0.8rem;color:var(--teal);">${b.id}</td>
      <td><div class="td-name">${b.userName}</div><div style="font-size:0.75rem;color:var(--muted);">${b.userEmail}</div></td>
      <td class="td-room">${b.roomIcon} ${b.roomName}</td>
      <td>${b.checkin}</td><td>${b.checkout}</td>
      <td class="td-amount">$${b.amount}</td>
      <td><span class="status-pill ${sClass}">${sLabel}</span></td>
      <td>${actionHtml}</td>
    </tr>`;
  }).join('');
}

function renderAdminRooms() {
  const grid = document.getElementById('rooms-grid');
  grid.innerHTML = DB.rooms.map(r => `
    <div class="room-manage-card" style="padding:0;overflow:hidden;">
      <div style="position:relative;height:110px;overflow:hidden;">
        <img src="${r.img||''}" alt="${r.nameEn}" style="width:100%;height:100%;object-fit:cover;display:block;${!r.available ? 'filter:grayscale(70%);opacity:0.7;' : ''}">
        <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(15,52,96,0.75) 0%,transparent 60%);"></div>
        <button class="avail-toggle ${r.available?'on':''}" id="toggle-${r.id}" onclick="toggleRoom('${r.id}')" style="position:absolute;top:10px;right:10px;"></button>
      </div>
      <div style="padding:14px 16px;">
        <div class="rm-icon">${r.icon}</div>
        <div class="rm-name">${r.name}</div>
        <div class="rm-price">$${r.price}/night</div>
        <div class="rm-avail">${r.available ? '✅ Available (ទំនេរ)' : '❌ Unavailable'}</div>
        <div style="display:flex;gap:8px;margin-top:12px;">
          <button onclick="openEditRoom('${r.id}')" style="flex:1;padding:7px 0;border-radius:8px;background:rgba(30,144,255,0.15);color:var(--teal);border:1px solid rgba(30,144,255,0.3);font-size:0.75rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;" onmouseover="this.style.background='rgba(30,144,255,0.3)'" onmouseout="this.style.background='rgba(30,144,255,0.15)'">✏️ Edit</button>
          <button onclick="deleteRoom('${r.id}')" style="flex:1;padding:7px 0;border-radius:8px;background:rgba(201,168,76,0.12);color:var(--accent);border:1px solid rgba(201,168,76,0.25);font-size:0.75rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;" onmouseover="this.style.background='rgba(201,168,76,0.28)'" onmouseout="this.style.background='rgba(201,168,76,0.12)'">🗑️ Delete</button>
        </div>
      </div>
    </div>`).join('');
}

async function toggleRoom(rid) {
  const room = DB.rooms.find(r => r.id === rid);
  if (!room) return;
  room.available = !room.available; // optimistic
  renderAdminRooms(); renderRoomGrid();
  showToast((room.available ? '✅ ' : '❌ ') + room.name + ' ' + (room.available ? 'Available' : 'Unavailable'));
  try {
    await callApi('PUT', '/api/admin/rooms/' + room._dbId, {
      name: room.name, nameEn: room.nameEn, icon: room.icon, price: room.price,
      desc: room.desc, img: room.img, available: room.available,
    });
  } catch(e) {
    room.available = !room.available; // revert on error
    renderAdminRooms(); renderRoomGrid();
    showToast('⚠️ ' + e.message, true);
  }
}

function renderAdminInvoices() {
  const tbody = document.getElementById('invoices-tbody');
  if (DB.invoices.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px;">No invoices yet</td></tr>';
    return;
  }
  tbody.innerHTML = DB.invoices.map(inv => {
    const ciStr = inv.checkin  ? `${fmtDate(inv.checkin)}<br><span style="color:var(--teal);font-size:0.72rem;">⏰ ${inv.checkinTime  || '10:00 AM'}</span>`  : inv.date;
    const coStr = inv.checkout ? `${fmtDate(inv.checkout)}<br><span style="color:var(--gold);font-size:0.72rem;">⏰ ${inv.checkoutTime || '10:00 AM'}</span>` : '—';
    const nights = inv.nights || '—';
    const ppn    = inv.pricePerNight ? `$${inv.pricePerNight}` : '—';
    return `<tr>
      <td style="font-family:monospace;color:var(--teal);">${inv.id}</td>
      <td>${inv.clientName}</td>
      <td>${inv.roomIcon || ''} ${inv.roomName}</td>
      <td style="line-height:1.6;">${ciStr}</td>
      <td style="line-height:1.6;">${coStr}</td>
      <td style="text-align:center;">${nights}</td>
      <td>${ppn}</td>
      <td class="td-amount">$${inv.amount}</td>
      <td><span class="status-pill confirmed">✅ Paid</span></td>
    </tr>`;
  }).join('');
}

/* ══════ TOAST ══════ */
function showToast(msg, isErr=false) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast' + (isErr ? ' err' : '') + ' show';
  setTimeout(() => t.classList.remove('show'), 3200);
}

function showAuthErr(msg) {
  const el = document.getElementById('auth-err');
  el.textContent = msg; el.style.display = 'block';
}

/* ══════ BOOK NOW → AUTH GATE ══════ */
function bookNowOrAuth() {
  if (currentUser) {
    scrollToBooking();
  } else {
    // Show a stylish auth modal prompting login/register before booking
    pendingGoStep = null; // will just scroll after login
    _postLoginAction = 'scroll';
    showAuth('login');
  }
}

/* ══════ HERO BACKGROUND SLIDESHOW ══════ */
(function initSlideshow() {
  const slides = document.querySelectorAll('.hero-bg-slide');
  const dots   = document.querySelectorAll('.slide-dot');
  let current = 0;
  setInterval(() => {
    slides[current].classList.remove('active');
    dots[current].classList.remove('active');
    current = (current + 1) % slides.length;
    slides[current].classList.add('active');
    if (dots[current]) dots[current].classList.add('active');
  }, 3000);
})();

/* ══════ INIT ══════ */
const today = toLocalDateStr(new Date());

/* Set currentUser from server-injected Blade variable */
currentUser = _serverUser;
updateNav();

/* If admin is logged in, go straight to admin panel */
if (currentUser?.role === 'admin') {
  showAdminPanel();
}

/* Load data from MySQL, then render */
(async function initApp() {
  await loadFromServer();
  initCalPicker();
  renderRoomGrid();
  if (currentUser?.role === 'admin') {
    renderAdminBookings(); renderAdminStats(); renderAdminRooms();
    updateCancelReqBadge(); updateNotifBadge();
  }
})();

// Click outside modal to close
document.getElementById('auth-modal').addEventListener('click', function(e) {
  if (e.target === this) closeAuth();
});
document.getElementById('confirm-dialog').addEventListener('click', function(e) {
  if (e.target === this) closeConfirmDialog();
});
document.getElementById('schedule-modal').addEventListener('click', function(e) {
  if (e.target === this) closeScheduleModal();
});


/* ══════ CANCEL REQUESTS TABLE ══════ */
function renderCancelRequests() {
  const list = document.getElementById('cancel-reqs-list');
  if (!list) return;

  const reqs = DB.cancelRequests.filter(cr => cr.status === 'pending');
  const done = DB.cancelRequests.filter(cr => cr.status !== 'pending');

  // Update sidebar badge
  updateCancelReqBadge();

  if (reqs.length === 0 && done.length === 0) {
    list.innerHTML = `<div style="text-align:center;padding:48px 0;">
      <div style="font-size:3.5rem;margin-bottom:14px;">✅</div>
      <div style="font-size:1rem;font-weight:800;color:var(--green);font-family:'Kantumruy Pro',sans-serif;">គ្មាន Cancel Request</div>
      <div style="font-size:0.82rem;color:var(--muted);margin-top:6px;">Users ទាំងអស់ Happy! 😊</div>
    </div>`;
    return;
  }

  let html = '';

  // Pending requests
  if (reqs.length > 0) {
    html += `<div style="font-size:0.7rem;font-weight:900;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:14px;display:flex;align-items:center;gap:8px;">
      <span style="width:8px;height:8px;border-radius:50%;background:var(--gold);animation:pulse 1.5s infinite;display:inline-block;"></span>
      រង់ចាំ Review (${reqs.length})
    </div>`;
    html += reqs.map(cr => {
      const b = DB.bookings.find(x => x.id === cr.bookingId) || {};
      return `
      <div style="background:rgba(232,197,109,0.06);border:1.5px solid rgba(232,197,109,0.25);border-radius:16px;padding:20px 22px;margin-bottom:14px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
          <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap;">
              <span style="font-family:monospace;font-size:0.82rem;color:var(--teal);font-weight:700;">${b.id||''}</span>
              <span style="font-size:0.78rem;font-weight:700;">${b.userName||''}</span>
              <span style="font-size:0.75rem;color:var(--muted);">${b.userEmail||''}</span>
              <span class="status-pill pending" style="font-size:0.65rem;padding:3px 8px;">${b.roomIcon||''} ${b.roomName||''}</span>
            </div>
            <div style="font-size:0.8rem;color:var(--muted);margin-bottom:10px;">
              📅 ${b.checkin||''} → ${b.checkout||''} · ${b.nights||0} nights · <strong style="color:var(--accent);">$${b.amount||0}</strong>
            </div>
            <div style="background:rgba(232,197,109,0.08);border:1px solid rgba(232,197,109,0.2);border-radius:10px;padding:10px 14px;">
              <div style="font-size:0.68rem;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:5px;">📩 ហេតុផល Cancel ពី User</div>
              <div style="font-size:0.88rem;color:rgba(255,255,255,0.9);font-family:'Kantumruy Pro',sans-serif;line-height:1.6;">${cr.userReason}</div>
              <div style="font-size:0.7rem;color:var(--muted);margin-top:6px;">⏰ ${cr.requestedAt||''}</div>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;gap:8px;min-width:130px;">
            <button onclick="quickCancelOK('${b.id||''}')" style="padding:10px 16px;border-radius:10px;background:var(--green);color:white;border:none;font-size:0.82rem;font-weight:800;cursor:pointer;font-family:inherit;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:6px;" onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              ✅ OK — Cancel
            </button>
            <button onclick="quickCancelNO('${b.id||''}')" style="padding:10px 16px;border-radius:10px;background:rgba(201,168,76,0.15);color:var(--accent);border:1.5px solid rgba(201,168,76,0.35);font-size:0.82rem;font-weight:800;cursor:pointer;font-family:inherit;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:6px;" onmouseover="this.style.background='rgba(201,168,76,0.28)'" onmouseout="this.style.background='rgba(201,168,76,0.15)'">
              ❌ NO — Refuse
            </button>
          </div>
        </div>
        <!-- NO Reason field — hidden by default -->
        <div id="no-reason-wrap-${b.id||''}" style="display:none;margin-top:14px;">
          <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--accent);margin-bottom:7px;">✍️ ហេតុផល NO Cancel ផ្ញើទៅ User</div>
          <textarea id="no-reason-text-${b.id||''}" style="width:100%;padding:12px 14px;background:rgba(255,255,255,0.05);border:1.5px solid rgba(201,168,76,0.3);border-radius:12px;color:white;font-size:0.85rem;font-family:'Kantumruy Pro',sans-serif;resize:none;height:80px;outline:none;" placeholder="ឧ: ការកក់ Confirmed ហើយ · Payment Processed · មិនអាច Cancel បាន..."></textarea>
          <div style="display:flex;gap:10px;margin-top:10px;">
            <button onclick="cancelNoReasonBack('${b.id||''}')" style="flex:1;padding:10px;border-radius:10px;background:rgba(255,255,255,0.07);color:var(--muted);border:1px solid rgba(255,255,255,0.1);font-size:0.82rem;font-weight:700;cursor:pointer;font-family:inherit;">← ត្រឡប់</button>
            <button onclick="confirmCancelNO('${b.id||''}')" style="flex:2;padding:10px;border-radius:10px;background:var(--accent);color:white;border:none;font-size:0.82rem;font-weight:800;cursor:pointer;font-family:inherit;">✉️ ផ្ញើ & Refuse Cancel</button>
          </div>
        </div>
      </div>`;
    }).join('');
  }

  // Done requests (approved/refused)
  if (done.length > 0) {
    html += `<div style="font-size:0.7rem;font-weight:900;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin:20px 0 14px;display:flex;align-items:center;gap:8px;">
      <span>📋</span> Reviewed រួចហើយ (${done.length})
    </div>`;
    html += done.map(cr => {
      const b = DB.bookings.find(x => x.id === cr.bookingId) || {};
      const approved = cr.status === 'approved';
      return `<div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.07);border-radius:14px;padding:16px 20px;margin-bottom:10px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
        <div style="flex:1;">
          <div style="font-size:0.82rem;font-weight:700;">${b.id||cr.bookingId} · ${b.userName||''} · ${b.roomIcon||''} ${b.roomName||''}</div>
          <div style="font-size:0.75rem;color:var(--muted);margin-top:4px;font-family:'Kantumruy Pro',sans-serif;">User: "${cr.userReason}"</div>
          ${!approved && cr.adminReason ? `<div style="font-size:0.75rem;color:var(--accent);margin-top:4px;font-family:'Kantumruy Pro',sans-serif;">Admin NO: "${cr.adminReason}"</div>` : ''}
        </div>
        <span class="status-pill ${approved?'cancelled':'confirmed'}" style="font-size:0.7rem;padding:4px 10px;">${approved?'✅ Approved Cancel':'❌ Refused'}</span>
      </div>`;
    }).join('');
  }

  list.innerHTML = html;
}

function updateCancelReqBadge() {
  const count = DB.cancelRequests.filter(cr => cr.status === 'pending').length;
  const badge = document.getElementById('cancel-req-count');
  const sidebarItem = document.getElementById('sidebar-cancelreqs');
  if (badge) {
    if (count > 0) {
      badge.textContent = count;
      badge.style.display = 'inline-flex';
      if (sidebarItem) sidebarItem.style.color = 'var(--gold)';
    } else {
      badge.style.display = 'none';
      if (sidebarItem) sidebarItem.style.color = '';
    }
  }
}

function quickCancelOK(bid) {
  const b = DB.bookings.find(x => x.id === bid);
  if (!b) return;
  const cr = DB.cancelRequests.find(x => x.bookingId === bid);
  if (cr) { cr.status = 'approved'; }
  b.status = 'cancelled';
  b._cancelReason = 'Admin បានយល់ព្រម Cancel Request របស់អ្នក ✅';
  b._refundInfo = { amount: b.amount, status: 'pending', telegram: '@NgeabThany', phone: '081 622 271', name: 'Ngeab Thany' };
  saveToStorage();
  renderCancelRequests();
  renderAdminBookings();
  renderAdminStats();
  renderRoomGrid();
  renderMyBookings();
  if (typeof renderCalPicker === 'function') renderCalPicker();
  showToast('✅ Cancel Approved — Booking ' + bid + ' Cancelled!');
  alert('🎉 Admin បានយល់ព្រម Cancel ការកក់របស់អ្នក!\n\n📋 Booking: ' + b.id + '\n🛏️ Room: ' + b.roomName + '\n💰 Refund: $' + b.amount + '\n\n💸 សូម Contact Telegram ខាងក្រោម ដើម្បីទទួលប្រាក់វិញ:\n✈️ Telegram: @NgeabThany\n📱 Phone: 081 622 271');
}

function quickCancelNO(bid) {
  const wrap = document.getElementById('no-reason-wrap-' + bid);
  if (wrap) wrap.style.display = 'block';
  const textarea = document.getElementById('no-reason-text-' + bid);
  if (textarea) setTimeout(() => textarea.focus(), 100);
}

function cancelNoReasonBack(bid) {
  const wrap = document.getElementById('no-reason-wrap-' + bid);
  if (wrap) wrap.style.display = 'none';
}

function confirmCancelNO(bid) {
  const reason = document.getElementById('no-reason-text-' + bid)?.value.trim();
  if (!reason) {
    const ta = document.getElementById('no-reason-text-' + bid);
    if (ta) { ta.style.borderColor = 'var(--accent)'; setTimeout(() => ta.style.borderColor = '', 2000); }
    showToast('⚠️ សូមសរសេរហេតុផល!', true);
    return;
  }
  const b = DB.bookings.find(x => x.id === bid);
  if (!b) return;
  const cr = DB.cancelRequests.find(x => x.bookingId === bid);
  if (cr) { cr.status = 'refused'; cr.adminReason = reason; }
  saveToStorage();
  renderCancelRequests();
  renderAdminBookings();
  showToast('📨 ហេតុផល NO Cancel បានផ្ញើទៅ User: ' + b.userName + '!');
}

/* ══════ CANCEL REASON MODAL ══════ */
let _cancelPending = null;

function showCancelReasonModal(bid, action) {
  const booking = DB.bookings.find(b => b.id === bid);
  if (!booking) return;
  _cancelPending = { bid, action };
  document.getElementById('crm-booking-info').innerHTML = `
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;padding:4px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
      <span style="color:var(--muted);">Booking ID</span><span style="color:var(--teal);font-family:monospace;font-weight:700;">${booking.id}</span>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:4px;padding:4px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
      <span style="color:var(--muted);">Guest</span><span style="font-weight:700;">${booking.userName}</span>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:4px 0;">
      <span style="color:var(--muted);">Room</span><span style="font-weight:700;">${booking.roomIcon} ${booking.roomName}</span>
    </div>`;
  document.getElementById('crm-reason-text').value = '';
  document.getElementById('crm-reason-text').style.borderColor = '';
  const modal = document.getElementById('cancel-reason-modal');
  modal.classList.add('show');
  setTimeout(() => document.getElementById('crm-reason-text').focus(), 200);
}

function closeCancelReasonModal() {
  document.getElementById('cancel-reason-modal').classList.remove('show');
  _cancelPending = null;
}

function confirmCancelWithReason() {
  if (!_cancelPending) return;
  const reason = document.getElementById('crm-reason-text').value.trim();
  if (!reason) {
    document.getElementById('crm-reason-text').style.borderColor = 'var(--accent)';
    document.getElementById('crm-reason-text').placeholder = '⚠️ សូមសរសេរហេតុផល! Please write a reason!';
    setTimeout(() => {
      document.getElementById('crm-reason-text').style.borderColor = '';
      document.getElementById('crm-reason-text').placeholder = 'ឧទាហរណ៍: បន្ទប់ជួសជុលបន្ទាន់ / Room under urgent repair...';
    }, 2500);
    return;
  }
  const { bid, action } = _cancelPending;
  const booking = DB.bookings.find(b => b.id === bid);
  if (booking) booking._cancelReason = reason;
  closeCancelReasonModal();
  adminDecide(bid, action); // adminDecide calls saveToStorage() internally
  showToast('📨 ហេតុផលបានផ្ញើ: ' + reason.substring(0, 45) + (reason.length > 45 ? '...' : ''));
}

/* ══════ ROOM CRUD ══════ */
function openAddRoom() {
  document.getElementById('rmm-title').textContent = '➕ Add New Room';
  document.getElementById('rmm-mode').value = 'add';
  document.getElementById('rmm-room-id').value = '';
  document.getElementById('rmm-name').value = '';
  document.getElementById('rmm-name-en').value = '';
  document.getElementById('rmm-price').value = '';
  document.getElementById('rmm-icon').value = '';
  document.getElementById('rmm-desc').value = '';
  document.getElementById('rmm-img').value = '';
  document.getElementById('rmm-avail').value = 'true';
  document.getElementById('rmm-save-btn').textContent = '💾 Save Room';
  document.getElementById('rmm-img-preview').style.display = 'none';
  document.getElementById('rmm-img-file').value = '';
  document.getElementById('room-mgmt-modal').classList.add('show');
}

async function handleRoomImageUpload(event) {
  const file = event.target.files[0];
  if (!file) return;
  showToast('⏳ កំពុង Upload រូបភាព...');
  const formData = new FormData();
  formData.append('image', file);
  try {
    const res = await fetch('/api/admin/upload-image', {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': _csrf },
      credentials: 'same-origin',
      body: formData,
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Upload failed');
    document.getElementById('rmm-img').value = data.url;
    document.getElementById('rmm-img-preview-img').src = data.url;
    document.getElementById('rmm-img-preview').style.display = 'block';
    showToast('✅ រូបភាពបាន Upload! ចុច Save Room ដើម្បីរក្សាទុក');
  } catch(e) {
    showToast('⚠️ Upload failed: ' + e.message, true);
  }
}


function openEditRoom(rid) {
  const r = DB.rooms.find(r => r.id === rid);
  if (!r) return;
  document.getElementById('rmm-title').textContent = '✏️ Edit — ' + r.name;
  document.getElementById('rmm-mode').value = 'edit';
  document.getElementById('rmm-room-id').value = rid;
  document.getElementById('rmm-name').value = r.name;
  document.getElementById('rmm-name-en').value = r.nameEn;
  document.getElementById('rmm-price').value = r.price;
  document.getElementById('rmm-icon').value = r.icon;
  document.getElementById('rmm-desc').value = r.desc;
  document.getElementById('rmm-img').value = r.img || '';
  document.getElementById('rmm-avail').value = r.available ? 'true' : 'false';
  document.getElementById('rmm-save-btn').textContent = '✅ Update Room';
  document.getElementById('rmm-img-file').value = '';
  const prevImg = document.getElementById('rmm-img-preview');
  const prevImgEl = document.getElementById('rmm-img-preview-img');
  if (r.img) { prevImgEl.src = r.img; prevImg.style.display = 'block'; }
  else { prevImg.style.display = 'none'; }
  document.getElementById('room-mgmt-modal').classList.add('show');
}

function closeRoomMgmtModal() {
  document.getElementById('room-mgmt-modal').classList.remove('show');
}

async function saveRoomMgmt() {
  const mode   = document.getElementById('rmm-mode').value;
  const name   = document.getElementById('rmm-name').value.trim();
  const nameEn = document.getElementById('rmm-name-en').value.trim();
  const price  = parseFloat(document.getElementById('rmm-price').value);
  const icon   = document.getElementById('rmm-icon').value.trim() || '🛏️';
  const desc   = document.getElementById('rmm-desc').value.trim();
  const img    = document.getElementById('rmm-img').value.trim();
  const avail  = document.getElementById('rmm-avail').value === 'true';
  if (!name || !nameEn || !price || price < 1) {
    showToast('⚠️ សូមបំពេញ Name + Price! Fill required fields!', true); return;
  }
  closeRoomMgmtModal();
  try {
    if (mode === 'add') {
      const room = await callApi('POST', '/api/admin/rooms', { name, nameEn, icon, price, desc, img, available: avail });
      DB.rooms.push(room);
      showToast('✅ Room "' + name + '" បានបន្ថែម!');
    } else {
      const rid  = document.getElementById('rmm-room-id').value;
      const dbId = (DB.rooms.find(r => r.id === rid)?._dbId) ?? rid.replace('r','');
      const room = await callApi('PUT', '/api/admin/rooms/' + dbId, { name, nameEn, icon, price, desc, img, available: avail });
      const idx  = DB.rooms.findIndex(r => r.id === rid);
      if (idx !== -1) DB.rooms[idx] = room;
      showToast('✅ Room "' + name + '" បានកែ!');
    }
  } catch(e) {
    showToast('⚠️ ' + e.message, true); return;
  }
  renderAdminRooms(); renderRoomGrid();
  if (typeof initCalPicker === 'function') initCalPicker();
}

async function deleteRoom(rid) {
  const r = DB.rooms.find(r => r.id === rid);
  if (!r) return;
  const hasActive = DB.bookings.some(b => b.roomId === rid && b.status !== 'cancelled');
  if (hasActive) { showToast('⚠️ មិនអាចលុប — មានការកក់ Active! Cancel bookings first.', true); return; }
  if (!confirm('លុប Room "' + r.name + '"? Cannot be undone!')) return;
  try {
    await callApi('DELETE', '/api/admin/rooms/' + r._dbId);
    DB.rooms = DB.rooms.filter(x => x.id !== rid);
    renderAdminRooms(); renderRoomGrid();
    showToast('🗑️ Room "' + r.name + '" បានលុប!');
  } catch(e) {
    showToast('⚠️ ' + e.message, true);
  }
}


/* ══════ USER CANCEL REQUEST ══════ */
let _userCancelBid = null;

function openUserCancelModal(bid) {
  const b = DB.bookings.find(x => x.id === bid);
  if (!b) return;
  _userCancelBid = bid;
  document.getElementById('ucm-booking-info').innerHTML = `
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:4px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
      <span style="color:var(--muted);">Booking</span><span style="color:var(--teal);font-family:monospace;font-weight:700;">${b.id}</span>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:4px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
      <span style="color:var(--muted);">បន្ទប់</span><span style="font-weight:700;">${b.roomIcon} ${b.roomName}</span>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:4px 0;">
      <span style="color:var(--muted);">ថ្ងៃ</span><span style="font-weight:700;">${b.checkin} → ${b.checkout}</span>
    </div>`;
  document.getElementById('ucm-reason-text').value = '';
  document.getElementById('ucm-reason-text').style.borderColor = '';
  document.getElementById('user-cancel-modal').classList.add('show');
  setTimeout(() => document.getElementById('ucm-reason-text').focus(), 200);
}

function closeUserCancelModal() {
  document.getElementById('user-cancel-modal').classList.remove('show');
  _userCancelBid = null;
}

function submitUserCancelRequest() {
  const reason = document.getElementById('ucm-reason-text').value.trim();
  if (!reason) {
    document.getElementById('ucm-reason-text').style.borderColor = 'var(--gold)';
    document.getElementById('ucm-reason-text').placeholder = '⚠️ សូមសរសេរហេតុផល! Please write a reason!';
    setTimeout(() => {
      document.getElementById('ucm-reason-text').style.borderColor = '';
      document.getElementById('ucm-reason-text').placeholder = 'ឧ: ផែនការបានផ្លាស់ប្តូរ / Plans changed...';
    }, 2500);
    return;
  }
  const b = DB.bookings.find(x => x.id === _userCancelBid);
  if (!b) return;
  closeUserCancelModal();
  showToast('⏳ កំពុងផ្ញើ Cancel Request...');
  callApi('POST', '/api/cancel-requests', { bookingId: b.id, reason })
    .then(() => {
      DB.cancelRequests.push({ id: 'CR-'+Date.now(), bookingId: b.id, userId: b.userId, userReason: reason, status: 'pending', adminReason: '' });
      renderMyBookings();
      showToast('📨 Cancel Request បានផ្ញើទៅ Admin! រង់ចាំ Review...');
      addAdminNotification({ id: b.id, userName: b.userName, roomName: b.roomName, amount: b.amount, _isCancelReq: true });
      updateNotifBadge(); renderAdminBookings(); updateCancelReqBadge();
    })
    .catch(e => showToast('⚠️ ' + e.message, true));
}

/* ══════ ADMIN CANCEL REVIEW ══════ */
let _adminReviewBid = null;
let _adminNoMode = false;

function openAdminCancelReview(bid) {
  const b = DB.bookings.find(x => x.id === bid);
  const cr = DB.cancelRequests.find(x => x.bookingId === bid);
  if (!b || !cr) return;
  _adminReviewBid = bid;
  _adminNoMode = false;
  document.getElementById('acrm-booking-info').innerHTML = `
    <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:12px 16px;margin-bottom:12px;">
      <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:3px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
        <span style="color:var(--muted);">Booking ID</span><span style="color:var(--teal);font-family:monospace;font-weight:700;">${b.id}</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:3px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
        <span style="color:var(--muted);">Guest</span><span style="font-weight:700;">${b.userName}</span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:3px 0;">
        <span style="color:var(--muted);">Room</span><span style="font-weight:700;">${b.roomIcon} ${b.roomName} · $${b.amount}</span>
      </div>
    </div>`;
  document.getElementById('acrm-user-reason-text').textContent = cr.userReason;
  document.getElementById('acrm-no-reason-wrap').style.display = 'none';
  document.getElementById('acrm-no-reason-text').value = '';
  document.getElementById('admin-cancel-review-modal').classList.add('show');
}

function closeAdminCancelReview() {
  document.getElementById('admin-cancel-review-modal').classList.remove('show');
  _adminReviewBid = null;
}

async function adminReviewCancelOK() {
  const cr = DB.cancelRequests.find(x => x.bookingId === _adminReviewBid);
  const b  = DB.bookings.find(x => x.id === _adminReviewBid);
  if (!b || !cr) return;
  /* Optimistic update */
  cr.status = 'approved'; b.status = 'cancelled';
  closeAdminCancelReview();
  renderAdminBookings(); renderAdminStats(); renderRoomGrid(); renderCancelRequests(); renderMyBookings();
  if (typeof renderCalPicker === 'function') renderCalPicker();
  showToast('✅ Cancel Request Approved — Booking ' + b.id + ' Cancelled!');
  alert('🎉 Admin បានយល់ព្រម Cancel ការកក់របស់អ្នក!\n\n📋 Booking: ' + b.id + '\n🛏️ Room: ' + b.roomName + '\n💰 Refund: $' + b.amount + '\n\n💸 Contact: Telegram @NgeabThany · Phone 081 622 271');
  /* Persist */
  try { await callApi('PATCH', '/api/admin/cancel-requests/' + cr._dbId, { action: 'approved' }); }
  catch(e) { showToast('⚠️ Server: ' + e.message, true); }
}

function adminReviewCancelNo() {
  const wrap     = document.getElementById('acrm-no-reason-wrap');
  const textarea = document.getElementById('acrm-no-reason-text');
  if (wrap.style.display === 'none') {
    wrap.style.display = 'block';
    setTimeout(() => textarea.focus(), 100);
    document.querySelector('.acrm-btn-no').textContent = '✉️ ផ្ញើ & Refuse';
    document.querySelector('.acrm-btn-no').onclick = adminConfirmRefuse;
  }
}

async function adminConfirmRefuse() {
  const reason = document.getElementById('acrm-no-reason-text').value.trim();
  if (!reason) {
    document.getElementById('acrm-no-reason-text').style.borderColor = 'var(--accent)';
    document.getElementById('acrm-no-reason-text').placeholder = '⚠️ សូមសរសេរហេតុផល!';
    setTimeout(() => { document.getElementById('acrm-no-reason-text').style.borderColor = ''; }, 2000);
    return;
  }
  const cr = DB.cancelRequests.find(x => x.bookingId === _adminReviewBid);
  if (!cr) return;
  /* Optimistic */
  cr.status = 'refused'; cr.adminReason = reason;
  closeAdminCancelReview();
  renderAdminBookings(); renderMyBookings(); renderCancelRequests();
  showToast('📨 ហេតុផល NO Cancel បានផ្ញើទៅ User!');
  document.querySelector('.acrm-btn-no').textContent = '❌ NO — មិន Cancel';
  document.querySelector('.acrm-btn-no').onclick = adminReviewCancelNo;
  /* Persist */
  try { await callApi('PATCH', '/api/admin/cancel-requests/' + cr._dbId, { action: 'refused', reason }); }
  catch(e) { showToast('⚠️ Server: ' + e.message, true); }
}

// Close on outside click
document.getElementById('user-cancel-modal').addEventListener('click', function(e){ if(e.target===this) closeUserCancelModal(); });
document.getElementById('admin-cancel-review-modal').addEventListener('click', function(e){ if(e.target===this) closeAdminCancelReview(); });

// Close modals on outside click
document.getElementById('cancel-reason-modal').addEventListener('click', function(e){ if(e.target===this) closeCancelReasonModal(); });
document.getElementById('room-mgmt-modal').addEventListener('click', function(e){ if(e.target===this) closeRoomMgmtModal(); });

</script>
</body>
</html>
