

/* ══════════════════════════════════════════════
   DATABASE (In-Memory — D1:USERS, D2:BOOKINGS, D3:ROOMS, D4:PAYMENTS, D5:INVOICES)
   ════════════════════════════════════════════ */
const DB = {
  /* ══ D1: USERS ══ */
  users: [
    { id:'u1', name:'សុខ ដារ៉ា', email:'user@demo.com', pass:'1234', role:'user' },
    { id:'u2', name:'ចាន់ សុភា', email:'sopha@demo.com', pass:'1234', role:'user' },
    { id:'u3', name:'លីម វណ្ណា', email:'vanna@demo.com', pass:'1234', role:'user' },
    { id:'u4', name:'គង់ បូរ៉ា', email:'bora@demo.com', pass:'1234', role:'user' },
    { id:'u5', name:'ហេង ស្រីនិច', email:'srey@demo.com', pass:'1234', role:'user' },
    { id:'u6', name:'នូ មករា', email:'makara@demo.com', pass:'1234', role:'user' },
    { id:'admin1', name:'Admin', email:'admin@demo.com', pass:'admin', role:'admin' }
  ],

  /* ══ D3: ROOMS ══ */
  rooms: [
    { id:'r1', name:'បន្ទប់ធម្មតា', nameEn:'Normal Room', icon:'🛏️', price:25, unit:'night', available:true, desc:'Fan, shared bathroom', img:'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600&q=80' },
    { id:'r2', name:'បន្ទប់ AC', nameEn:'AC Room', icon:'❄️', price:45, unit:'night', available:true, desc:'Air-con, private bathroom', img:'https://images.unsplash.com/photo-1631049421450-348ccd7f8949?w=600&q=80' },
    { id:'r3', name:'Deluxe Room', nameEn:'Deluxe Room', icon:'🌟', price:70, unit:'night', available:true, desc:'AC, TV, mini-fridge', img:'https://images.unsplash.com/photo-1618773928121-c32242e63f39?w=600&q=80' },
    { id:'r4', name:'Suite VIP', nameEn:'Suite VIP', icon:'👑', price:120, unit:'night', available:true, desc:'Full luxury suite', img:'https://images.unsplash.com/photo-1578774296842-c45e472b3028?w=600&q=80' }
  ],

  /* ══ D2: BOOKINGS ══ status: pending → paid → confirmed | cancelled
     Fresh start — no active bookings. All rooms are free for new bookings. */
  bookings: [],

  /* ══ D4: PAYMENTS ══ */
  payments: [],

  /* ══ D5: INVOICES ══ */
  invoices: [],

  nextBookingId: 1001,

  /* ══ D6: ROOM DATES — per-room index of booked ranges (rebuilt from bookings, never persisted) ══
     Structure: { roomId: [{ from, to, bookingId, status }] }
     Each room's date ranges are completely separate — no cross-room confusion. */
  roomDates: {}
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

/* ══ localStorage persistence — sync bookings/rooms/users across tabs ══ */
const STORAGE_KEY = 'hotel_db_v3'; // bumped to fresh start — all rooms free

function saveToStorage() {
  buildRoomDates(); // keep index in sync after every mutation
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({
      bookings:      DB.bookings,
      users:         DB.users,
      rooms:         DB.rooms,
      payments:      DB.payments,
      invoices:      DB.invoices,
      nextBookingId: DB.nextBookingId
    }));
  } catch(e) {}
}

function loadFromStorage() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const saved = JSON.parse(raw);
      if (Array.isArray(saved.bookings))           DB.bookings      = saved.bookings;
      if (Array.isArray(saved.users))              DB.users         = saved.users;
      if (Array.isArray(saved.rooms))              DB.rooms         = saved.rooms;
      if (Array.isArray(saved.payments))           DB.payments      = saved.payments;
      if (Array.isArray(saved.invoices))           DB.invoices      = saved.invoices;
      if (typeof saved.nextBookingId === 'number') DB.nextBookingId = saved.nextBookingId;
    }
  } catch(e) {}
  buildRoomDates(); // always rebuild per-room index regardless of whether localStorage had data
}

// Sync state when another tab writes to localStorage
window.addEventListener('storage', function(e) {
  if (e.key !== STORAGE_KEY) return;
  loadFromStorage(); // already calls buildRoomDates() internally
  // Re-render whatever is currently visible
  renderRoomGrid();
  if (typeof renderCalPicker === 'function') renderCalPicker();
  if (currentUser?.role === 'admin') {
    renderAdminBookings(); renderAdminStats(); renderAdminRooms();
    updateCancelReqBadge(); updateNotifBadge();
  }
  if (currentUser?.role === 'user') { renderMyBookings(); }
});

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

function doAuth() {
  const email = document.getElementById('auth-email').value.trim().toLowerCase();
  const pass  = document.getElementById('auth-pass').value;
  const user  = DB.users.find(u => u.email === email && u.pass === pass);
  if (!user) { showAuthErr('❌ Email ឬ Password មិនត្រឹមត្រូវ!'); return; }
  loginSuccess(user);
}

function doRegister() {
  const name  = document.getElementById('reg-name').value.trim();
  const email = document.getElementById('reg-email').value.trim().toLowerCase();
  const pass  = document.getElementById('reg-pass').value;
  if (!name) { showAuthErr('⚠️ សូមបំពេញឈ្មោះ!'); return; }
  if (!email || !email.includes('@')) { showAuthErr('⚠️ Email មិនត្រឹមត្រូវ!'); return; }
  if (pass.length < 4) { showAuthErr('⚠️ Password ត្រូវ 4 តួ ឡើងលើ!'); return; }
  if (email === 'admin@demo.com') { showAuthErr('❌ Admin email មិនអនុញ្ញាត!'); return; }
  if (DB.users.find(u => u.email === email)) { showAuthErr('❌ Email នេះបានប្រើហើយ!'); return; }
  const newUser = { id:'u'+Date.now(), name, email, pass, role:'user' };
  DB.users.push(newUser);
  saveToStorage();
  loginSuccess(newUser);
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

function doLogout() {
  currentUser = null;
  updateNav();
  showMainSite();
  currentStep = 1;
  resetBooking();
  showToast('👋 បានចេញ Logout!');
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

    const clickable = !isPast && !isBlocked;
    const onclick   = clickable ? `calDayClick('${ds}')` : '';

    // Show room icon if this specific date is booked for the focused room
    const bookedLabel = isBlocked
      ? `<span style="font-size:0.45rem;line-height:1;color:#fb7185;display:block;margin-top:1px;">SOLD</span>`
      : '';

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
      badgeHtml = '<span class="avail-badge" style="background:rgba(15,163,177,0.18);color:var(--teal);border-color:rgba(15,163,177,0.4);">✓ ជ្រើសរើស</span>';
    } else {
      badgeHtml = '<span class="avail-badge">✅ ទំនេរ</span>';
    }

    // "View Schedule" button — shows booked dates only, NO count/guest info
    const hasSelectedDates = !!(ci && co && new Date(co) > new Date(ci));
    const schedBtn = bookedSlots.length > 0
      ? `<button onclick="event.stopPropagation();showScheduleModal('${r.id}')"
           style="display:inline-flex;align-items:center;gap:5px;margin-top:10px;padding:6px 14px;background:rgba(15,163,177,0.12);border:1px solid rgba(15,163,177,0.3);border-radius:20px;color:var(--teal);font-size:0.72rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;"
           onmouseover="this.style.background='rgba(15,163,177,0.22)'" onmouseout="this.style.background='rgba(15,163,177,0.12)'">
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
      <div style="font-size:0.75rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;margin-bottom:14px;padding:8px 12px;background:rgba(233,69,96,0.06);border-radius:8px;border-left:3px solid var(--accent);">
        ⚠️ ថ្ងៃខាងក្រោម បន្ទប់មានការកក់ — ជ្រើស Date ផ្សេងពីខាងក្រោម
      </div>
      ${sorted.map((b,i) => {
        const nights = Math.round((new Date(b.checkout)-new Date(b.checkin))/86400000);
        const isConf = b.status === 'confirmed';
        // Show ONLY dates — no name, no amount, no private info
        return `<div style="display:flex;align-items:center;gap:14px;padding:12px 14px;margin-bottom:8px;background:rgba(255,255,255,0.03);border:1px solid ${isConf?'rgba(233,69,96,0.25)':'rgba(245,166,35,0.2)'};border-radius:12px;">
          <div style="width:32px;height:32px;border-radius:8px;background:${isConf?'rgba(233,69,96,0.2)':'rgba(245,166,35,0.15)'};display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">${isConf?'🔴':'🟡'}</div>
          <div style="flex:1;">
            <div style="font-size:0.88rem;font-weight:800;font-family:'Plus Jakarta Sans',sans-serif;color:var(--white);">
              ${fmtDate(b.checkin)} &nbsp;→&nbsp; ${fmtDate(b.checkout)}
            </div>
            <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;font-family:'Kantumruy Pro',sans-serif;">${nights} nights · ${isConf?'✅ Confirmed':'⏳ Pending'}</div>
          </div>
          <div style="font-size:0.68rem;padding:3px 10px;border-radius:20px;font-weight:800;${isConf?'background:rgba(233,69,96,0.15);color:#fb7185;':'background:rgba(245,166,35,0.15);color:var(--gold);}'}">
            ${isConf?'Booked':'Pending'}
          </div>
        </div>`;
      }).join('')}
      <div style="margin-top:14px;padding:10px 14px;background:rgba(34,197,94,0.07);border:1px solid rgba(34,197,94,0.2);border-radius:10px;font-size:0.75rem;color:var(--green);font-family:'Kantumruy Pro',sans-serif;">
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
  if (n === 4) { createBooking(); renderQR(); }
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

function createBooking() {
  const ci  = document.getElementById('inp-checkin').value;
  const co  = document.getElementById('inp-checkout').value;

  // Final guard — prevent double-booking even if user reached step 4
  if (!selectedRoom || !ci || !co) { showToast('⚠️ ព័ត៌មានមិនគ្រប់គ្រាន់ — ត្រឡប់ Step 1', true); goStep(1); return; }
  if (isRoomBooked(selectedRoom.id, ci, co)) {
    const conf = getConflictInfo(selectedRoom.id, ci, co);
    showToast(`🚫 BLOCKED! ${selectedRoom.name} ត្រូវបានកក់ ${conf ? fmtDate(conf.checkin)+'→'+fmtDate(conf.checkout) : ''}! ជ្រើស Date ផ្សេង`, true);
    calPicker.ciDate = null; calPicker.coDate = null; calPicker.clickCount = 0;
    selectedRoom = null;
    const _h = document.getElementById('date-range-hint');
    if (_h) _h.innerHTML = '';
    document.getElementById('inp-checkin').value = '';
    document.getElementById('inp-checkout').value = '';
    renderCalPicker(); renderRoomGrid(); goStep(1); return;
  }

  const nights = calcNights();
  const total  = selectedRoom.price * nights;
  const bid = 'BK-' + DB.nextBookingId++;
  currentBookingId = bid;
  const booking = {
    id: bid,
    userId: currentUser.id,
    userName: document.getElementById('inp-name').value,
    userEmail: document.getElementById('inp-email').value,
    userPhone: document.getElementById('inp-phone').value,
    roomId: selectedRoom.id,
    roomName: selectedRoom.name,
    roomIcon: selectedRoom.icon,
    guests: document.getElementById('inp-guests').value,
    checkin: ci,
    checkout: co,
    nights,
    amount: total,
    status: 'pending',
    createdAt: new Date().toLocaleString()
  };
  DB.bookings.push(booking);
  saveToStorage();
}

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
  ctx.fillStyle='#E94560'; ctx.font='bold 10px sans-serif'; ctx.textAlign='center';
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
        video.style.background = 'linear-gradient(135deg,#0F3460,#16213E)';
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
    el.style.background = 'rgba(34,197,94,0.1)';
    el.style.borderColor = 'rgba(34,197,94,0.3)';
    el.style.color = 'var(--green)';
    el.innerHTML = '🔍 កំពុងស្កែន...';
  } else if (state === 'found') {
    el.style.background = 'rgba(34,197,94,0.2)';
    el.style.borderColor = 'var(--green)';
    el.style.color = 'var(--green)';
    el.innerHTML = '✅ QR បានរក!';
  } else if (state === 'nocam') {
    el.style.background = 'rgba(245,166,35,0.1)';
    el.style.borderColor = 'rgba(245,166,35,0.3)';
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
  // Skip camera entirely — go straight to verifying then success
  document.getElementById('qr-state-main').style.display = 'none';
  document.getElementById('qr-state-verifying').style.display = 'block';
  showToast('⚡ Demo: ទូទាត់ ⚡ ភ្លាម!');
  setTimeout(() => {
    const booking = DB.bookings.find(b => b.id === currentBookingId);
    if (booking) {
      booking.status = 'paid';
      DB.payments.push({ bookingId: booking.id, amount: booking.amount, method:'KHQR-Demo', paidAt: new Date().toLocaleString() });
      saveToStorage();
      notifyAdmin(booking);
    }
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

  setTimeout(() => {
    const booking = DB.bookings.find(b => b.id === currentBookingId);
    if (booking) {
      booking.status = 'paid';
      DB.payments.push({ bookingId: booking.id, amount: booking.amount, method:'KHQR', paidAt: new Date().toLocaleString() });
      saveToStorage();
      notifyAdmin(booking);
    }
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
    background:linear-gradient(135deg,#0F3460,#16213E);
    border:1.5px solid var(--teal);border-radius:20px;
    padding:20px 24px;max-width:340px;box-shadow:0 12px 48px rgba(15,163,177,0.35);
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

    <div style="background:rgba(15,163,177,0.07);border:1.5px solid rgba(15,163,177,0.22);border-radius:14px;padding:18px;margin-bottom:10px;font-family:'Kantumruy Pro',sans-serif;font-size:0.85rem;">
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

    <div style="background:rgba(34,197,94,0.06);border:1.5px solid rgba(34,197,94,0.2);border-radius:14px;padding:18px;font-size:0.85rem;">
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
    const canCancel = b.status === 'pending' || b.status === 'paid';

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
      ? `<div style="margin-top:10px;background:rgba(34,197,94,0.08);border:1px solid rgba(34,197,94,0.25);border-radius:10px;padding:10px 14px;display:flex;align-items:center;gap:8px;">
          <span>🎉</span>
          <div style="font-size:0.82rem;color:rgba(34,197,94,0.9);font-family:'Kantumruy Pro',sans-serif;">ការកក់ត្រូវបាន Admin យល់ព្រម! Invoice បានបង្កើត។</div>
        </div>`
      : '';

    // Show Refund Notice if admin approved cancel and refund is pending
    const refundHtml = (b._refundInfo && b.status === 'cancelled')
      ? `<div style="margin-top:12px;background:linear-gradient(135deg,rgba(15,163,177,0.1),rgba(15,163,177,0.05));border:1.5px solid rgba(15,163,177,0.35);border-radius:14px;padding:16px 18px;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
            <span style="font-size:1.4rem;">💸</span>
            <div>
              <div style="font-size:0.85rem;font-weight:900;color:var(--teal);">Refund \$${b._refundInfo.amount} — រង់ចាំទទួល</div>
              <div style="font-size:0.72rem;color:var(--muted);font-family:'Kantumruy Pro',sans-serif;">Admin នឹង Transfer ប្រាក់ត្រឡប់មក</div>
            </div>
          </div>
          <div style="background:rgba(15,163,177,0.08);border:1px solid rgba(15,163,177,0.2);border-radius:10px;padding:12px 14px;">
            <div style="font-size:0.7rem;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:var(--teal);margin-bottom:8px;">📲 Contact Admin តាម Telegram</div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
              <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#2AABEE,#229ED9);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;">✈️</div>
              <div>
                <div style="font-size:0.92rem;font-weight:800;color:white;">${b._refundInfo.name}</div>
                <div style="font-size:0.82rem;color:var(--teal);font-weight:700;">${b._refundInfo.telegram}</div>
              </div>
            </div>
            <a href="https://t.me/${b._refundInfo.telegram.replace(/-/g,'')}" target="_blank"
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
          <div class="mbc-dates">📅 ${b.checkin} → ${b.checkout} · ${b.nights} nights</div>
          <div style="margin-top:8px;"><span class="status-pill ${sClass}">${sLabel}</span></div>
          ${cancelReasonHtml}
          ${confirmedHtml}
          ${canCancel && !b._cancelRequest ? `<div class="mbc-actions" style="margin-top:10px;">
            <button class="mbc-cancel-btn" onclick="openUserCancelModal('${b.id}')" style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:20px;background:rgba(245,166,35,0.12);color:var(--gold);border:1px solid rgba(245,166,35,0.3);font-size:0.8rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;">
              📝 ស្នើសុំ Cancel
            </button>
          </div>` : ''}
          ${b._cancelRequest && b._cancelRequest.status === 'pending' ? `<div style="margin-top:10px;background:rgba(245,166,35,0.07);border:1px solid rgba(245,166,35,0.2);border-radius:10px;padding:10px 14px;display:flex;align-items:flex-start;gap:8px;">
            <span>⏳</span>
            <div>
              <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--gold);margin-bottom:3px;">Cancel Request — រង់ចាំ Admin</div>
              <div style="font-size:0.8rem;color:rgba(255,255,255,0.7);font-family:'Kantumruy Pro',sans-serif;">${b._cancelRequest.userReason}</div>
            </div>
          </div>` : ''}
          ${b._cancelRequest && b._cancelRequest.status === 'refused' ? `<div style="margin-top:10px;background:rgba(233,69,96,0.07);border:1px solid rgba(233,69,96,0.2);border-radius:10px;padding:10px 14px;display:flex;align-items:flex-start;gap:8px;">
            <span>❌</span>
            <div>
              <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--accent);margin-bottom:3px;">Admin បដិសេធ Cancel Request</div>
              <div style="font-size:0.8rem;color:rgba(255,255,255,0.7);font-family:'Kantumruy Pro',sans-serif;">${b._cancelRequest.adminReason}</div>
            </div>
          </div>` : ''}
          ${refundHtml}
        </div>
        <div class="mbc-amount" style="flex-shrink:0;">$${b.amount}</div>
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

function adminDecide(bid, decision) {
  const booking = DB.bookings.find(b => b.id === bid);
  if (!booking) return;
  if (decision === 'accept') {
    booking.status = 'confirmed';
    const _nights = booking.nights || 1;
    const inv = {
      id:           'INV-'+(DB.invoices.length+1001),
      bookingId:    bid,
      clientName:   booking.userName,
      roomName:     booking.roomName,
      roomIcon:     booking.roomIcon,
      checkin:      booking.checkin,
      checkout:     booking.checkout,
      checkinTime:  '10:00 AM',
      checkoutTime: '10:00 AM',
      nights:       _nights,
      pricePerNight: Math.round(booking.amount / _nights),
      amount:       booking.amount,
      date:         new Date().toLocaleDateString(),
      status:       'paid'
    };
    DB.invoices.push(inv);
    showToast('✅ Booking ' + bid + ' Confirmed! Invoice generated.');
  } else if (decision === 'reject' || decision === 'cancel') {
    booking.status = 'cancelled';
    const reason = booking._cancelReason || 'ការកក់ត្រូវបានបដិសេធ / Cancelled by admin';
    showToast('❌ Booking ' + bid + ' Cancelled. Reason: ' + reason.substring(0,50));
  }
  saveToStorage();
  renderAdminBookings(); renderAdminStats(); renderRoomGrid(); renderCalendar();
  // Also refresh the booking calendar picker (blocked dates may change)
  if (typeof renderCalPicker === 'function') renderCalPicker();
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
        ${conf>0?`<span style="font-size:0.65rem;padding:2px 7px;border-radius:8px;background:rgba(34,197,94,0.15);color:var(--green);font-weight:700;">${conf} confirmed</span>`:''}
        ${pend>0?`<span style="font-size:0.65rem;padding:2px 7px;border-radius:8px;background:rgba(245,166,35,0.15);color:var(--gold);font-weight:700;">${pend} pending</span>`:''}
        ${bks.length===0?`<span style="font-size:0.65rem;padding:2px 7px;border-radius:8px;background:rgba(34,197,94,0.1);color:var(--green);font-weight:700;">✅ Free all month</span>`:''}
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
    const hasCancelReq = b._cancelRequest && b._cancelRequest.status === 'pending';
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
          <button onclick="openEditRoom('${r.id}')" style="flex:1;padding:7px 0;border-radius:8px;background:rgba(15,163,177,0.15);color:var(--teal);border:1px solid rgba(15,163,177,0.3);font-size:0.75rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;" onmouseover="this.style.background='rgba(15,163,177,0.3)'" onmouseout="this.style.background='rgba(15,163,177,0.15)'">✏️ Edit</button>
          <button onclick="deleteRoom('${r.id}')" style="flex:1;padding:7px 0;border-radius:8px;background:rgba(233,69,96,0.12);color:var(--accent);border:1px solid rgba(233,69,96,0.25);font-size:0.75rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s;" onmouseover="this.style.background='rgba(233,69,96,0.28)'" onmouseout="this.style.background='rgba(233,69,96,0.12)'">🗑️ Delete</button>
        </div>
      </div>
    </div>`).join('');
}

function toggleRoom(rid) {
  const room = DB.rooms.find(r => r.id === rid);
  if (!room) return;
  room.available = !room.available;
  renderAdminRooms();
  renderRoomGrid();
  showToast((room.available ? '✅ ' : '❌ ') + room.name + ' ' + (room.available ? 'Available' : 'Unavailable'));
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
loadFromStorage();   // loads from localStorage if available
buildRoomDates();    // always build per-room date index from current DB.bookings
initCalPicker();     // sets calPicker.year/month to today's date, builds room tabs
renderRoomGrid();
updateNav();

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

  const reqs = DB.bookings.filter(b => b._cancelRequest && b._cancelRequest.status === 'pending');
  const done = DB.bookings.filter(b => b._cancelRequest && b._cancelRequest.status !== 'pending');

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
    html += reqs.map(b => `
      <div style="background:rgba(245,166,35,0.06);border:1.5px solid rgba(245,166,35,0.25);border-radius:16px;padding:20px 22px;margin-bottom:14px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
          <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap;">
              <span style="font-family:monospace;font-size:0.82rem;color:var(--teal);font-weight:700;">${b.id}</span>
              <span style="font-size:0.78rem;font-weight:700;">${b.userName}</span>
              <span style="font-size:0.75rem;color:var(--muted);">${b.userEmail}</span>
              <span class="status-pill pending" style="font-size:0.65rem;padding:3px 8px;">${b.roomIcon} ${b.roomName}</span>
            </div>
            <div style="font-size:0.8rem;color:var(--muted);margin-bottom:10px;">
              📅 ${b.checkin} → ${b.checkout} · ${b.nights} nights · <strong style="color:var(--accent);">$${b.amount}</strong>
            </div>
            <div style="background:rgba(245,166,35,0.08);border:1px solid rgba(245,166,35,0.2);border-radius:10px;padding:10px 14px;">
              <div style="font-size:0.68rem;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:5px;">📩 ហេតុផល Cancel ពី User</div>
              <div style="font-size:0.88rem;color:rgba(255,255,255,0.9);font-family:'Kantumruy Pro',sans-serif;line-height:1.6;">${b._cancelRequest.userReason}</div>
              <div style="font-size:0.7rem;color:var(--muted);margin-top:6px;">⏰ ${b._cancelRequest.requestedAt || ''}</div>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;gap:8px;min-width:130px;">
            <button onclick="quickCancelOK('${b.id}')" style="padding:10px 16px;border-radius:10px;background:var(--green);color:white;border:none;font-size:0.82rem;font-weight:800;cursor:pointer;font-family:inherit;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:6px;" onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              ✅ OK — Cancel
            </button>
            <button onclick="quickCancelNO('${b.id}')" style="padding:10px 16px;border-radius:10px;background:rgba(233,69,96,0.15);color:var(--accent);border:1.5px solid rgba(233,69,96,0.35);font-size:0.82rem;font-weight:800;cursor:pointer;font-family:inherit;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:6px;" onmouseover="this.style.background='rgba(233,69,96,0.28)'" onmouseout="this.style.background='rgba(233,69,96,0.15)'">
              ❌ NO — Refuse
            </button>
          </div>
        </div>
        <!-- NO Reason field — hidden by default -->
        <div id="no-reason-wrap-${b.id}" style="display:none;margin-top:14px;">
          <div style="font-size:0.7rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--accent);margin-bottom:7px;">✍️ ហេតុផល NO Cancel ផ្ញើទៅ User</div>
          <textarea id="no-reason-text-${b.id}" style="width:100%;padding:12px 14px;background:rgba(255,255,255,0.05);border:1.5px solid rgba(233,69,96,0.3);border-radius:12px;color:white;font-size:0.85rem;font-family:'Kantumruy Pro',sans-serif;resize:none;height:80px;outline:none;" placeholder="ឧ: ការកក់ Confirmed ហើយ · Payment Processed · មិនអាច Cancel បាន..."></textarea>
          <div style="display:flex;gap:10px;margin-top:10px;">
            <button onclick="cancelNoReasonBack('${b.id}')" style="flex:1;padding:10px;border-radius:10px;background:rgba(255,255,255,0.07);color:var(--muted);border:1px solid rgba(255,255,255,0.1);font-size:0.82rem;font-weight:700;cursor:pointer;font-family:inherit;">← ត្រឡប់</button>
            <button onclick="confirmCancelNO('${b.id}')" style="flex:2;padding:10px;border-radius:10px;background:var(--accent);color:white;border:none;font-size:0.82rem;font-weight:800;cursor:pointer;font-family:inherit;">✉️ ផ្ញើ & Refuse Cancel</button>
          </div>
        </div>
      </div>`).join('');
  }

  // Done requests (approved/refused)
  if (done.length > 0) {
    html += `<div style="font-size:0.7rem;font-weight:900;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin:20px 0 14px;display:flex;align-items:center;gap:8px;">
      <span>📋</span> Reviewed រួចហើយ (${done.length})
    </div>`;
    html += done.map(b => {
      const approved = b._cancelRequest.status === 'approved';
      return `<div style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.07);border-radius:14px;padding:16px 20px;margin-bottom:10px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
        <div style="flex:1;">
          <div style="font-size:0.82rem;font-weight:700;">${b.id} · ${b.userName} · ${b.roomIcon} ${b.roomName}</div>
          <div style="font-size:0.75rem;color:var(--muted);margin-top:4px;font-family:'Kantumruy Pro',sans-serif;">User: "${b._cancelRequest.userReason}"</div>
          ${!approved && b._cancelRequest.adminReason ? `<div style="font-size:0.75rem;color:var(--accent);margin-top:4px;font-family:'Kantumruy Pro',sans-serif;">Admin NO: "${b._cancelRequest.adminReason}"</div>` : ''}
        </div>
        <span class="status-pill ${approved?'cancelled':'confirmed'}" style="font-size:0.7rem;padding:4px 10px;">${approved?'✅ Approved Cancel':'❌ Refused'}</span>
      </div>`;
    }).join('');
  }

  list.innerHTML = html;
}

function updateCancelReqBadge() {
  const count = DB.bookings.filter(b => b._cancelRequest && b._cancelRequest.status === 'pending').length;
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
  b._cancelRequest.status = 'approved';
  b.status = 'cancelled';
  b._cancelReason = 'Admin បានយល់ព្រម Cancel Request របស់អ្នក ✅';
  b._refundInfo = { amount: b.amount, status: 'pending', telegram: '081 622 271', name: 'Ngeab Thany' };
  saveToStorage();
  renderCancelRequests();
  renderAdminBookings();
  renderAdminStats();
  renderRoomGrid();
  if (typeof renderCalPicker === 'function') renderCalPicker();
  showToast('✅ Cancel Approved — Booking ' + bid + ' Cancelled! Refund Notice sent to user.');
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
  b._cancelRequest.status = 'refused';
  b._cancelRequest.adminReason = reason;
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

function handleRoomImageUpload(event) {
  const file = event.target.files[0];
  if (!file) return;
  // Use FileReader so the base64 data URL persists across tabs and page reloads
  const reader = new FileReader();
  reader.onload = function(e) {
    const url = e.target.result; // base64 data URL — survives localStorage storage
    document.getElementById('rmm-img').value = url;
    document.getElementById('rmm-img-preview-img').src = url;
    document.getElementById('rmm-img-preview').style.display = 'block';
  };
  reader.readAsDataURL(file);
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

function saveRoomMgmt() {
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
  if (mode === 'add') {
    DB.rooms.push({ id:'r'+Date.now(), name, nameEn, icon, price, unit:'night', available:avail, desc, img });
    showToast('✅ Room "' + name + '" បានបន្ថែម!');
  } else {
    const rid = document.getElementById('rmm-room-id').value;
    const r = DB.rooms.find(r => r.id === rid);
    if (r) { r.name=name; r.nameEn=nameEn; r.icon=icon; r.price=price; r.available=avail; r.desc=desc; r.img=img; }
    showToast('✅ Room "' + name + '" បានកែ!');
  }
  saveToStorage();
  closeRoomMgmtModal();
  renderAdminRooms();
  renderRoomGrid();
  if (typeof initCalPicker === 'function') initCalPicker();
}

function deleteRoom(rid) {
  const r = DB.rooms.find(r => r.id === rid);
  if (!r) return;
  const hasActive = DB.bookings.some(b => b.roomId === rid && b.status !== 'cancelled');
  if (hasActive) { showToast('⚠️ មិនអាចលុប — មានការកក់ Active! Cancel bookings first.', true); return; }
  if (confirm('លុប Room "' + r.name + '"? Cannot be undone!')) {
    DB.rooms = DB.rooms.filter(x => x.id !== rid);
    saveToStorage();
    renderAdminRooms(); renderRoomGrid();
    showToast('🗑️ Room "' + r.name + '" បានលុប!');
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
  b._cancelRequest = { status: 'pending', userReason: reason, adminReason: '', requestedAt: new Date().toLocaleString() };
  saveToStorage();
  closeUserCancelModal();
  renderMyBookings();
  showToast('📨 Cancel Request បានផ្ញើទៅ Admin! រង់ចាំ Review...');
  // Notify admin
  addAdminNotification({ id: b.id, userName: b.userName, roomName: b.roomName, amount: b.amount, _isCancelReq: true });
  updateNotifBadge();
  renderAdminBookings();
  updateCancelReqBadge();
}

/* ══════ ADMIN CANCEL REVIEW ══════ */
let _adminReviewBid = null;
let _adminNoMode = false;

function openAdminCancelReview(bid) {
  const b = DB.bookings.find(x => x.id === bid);
  if (!b || !b._cancelRequest) return;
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
  document.getElementById('acrm-user-reason-text').textContent = b._cancelRequest.userReason;
  document.getElementById('acrm-no-reason-wrap').style.display = 'none';
  document.getElementById('acrm-no-reason-text').value = '';
  document.getElementById('admin-cancel-review-modal').classList.add('show');
}

function closeAdminCancelReview() {
  document.getElementById('admin-cancel-review-modal').classList.remove('show');
  _adminReviewBid = null;
}

function adminReviewCancelOK() {
  // Admin APPROVES cancel request → cancel the booking
  const b = DB.bookings.find(x => x.id === _adminReviewBid);
  if (!b) return;
  // Ask for cancel reason to send to user
  if (!_adminNoMode) {
    // Show reason field before final confirm
    b._cancelRequest.status = 'approved';
    b.status = 'cancelled';
    b._cancelReason = 'Admin បានយល់ព្រម Cancel Request របស់អ្នក ✅';
    b._refundInfo = { amount: b.amount, status: 'pending', telegram: '081 622 271', name: 'Ngeab Thany' };
    saveToStorage();
    closeAdminCancelReview();
    renderAdminBookings(); renderAdminStats(); renderRoomGrid();
    if (typeof renderCalPicker === 'function') renderCalPicker();
    showToast('✅ Cancel Request Approved — Booking ' + b.id + ' Cancelled!');
  }
}

function adminReviewCancelNo() {
  // Admin REFUSES cancel request — must write reason
  const wrap = document.getElementById('acrm-no-reason-wrap');
  const textarea = document.getElementById('acrm-no-reason-text');
  if (wrap.style.display === 'none') {
    // Show the reason field
    wrap.style.display = 'block';
    setTimeout(() => textarea.focus(), 100);
    // Change NO button to confirm
    document.querySelector('.acrm-btn-no').textContent = '✉️ ផ្ញើ & Refuse';
    document.querySelector('.acrm-btn-no').onclick = adminConfirmRefuse;
  }
}

function adminConfirmRefuse() {
  const reason = document.getElementById('acrm-no-reason-text').value.trim();
  if (!reason) {
    document.getElementById('acrm-no-reason-text').style.borderColor = 'var(--accent)';
    document.getElementById('acrm-no-reason-text').placeholder = '⚠️ សូមសរសេរហេតុផល!';
    setTimeout(() => { document.getElementById('acrm-no-reason-text').style.borderColor = ''; }, 2000);
    return;
  }
  const b = DB.bookings.find(x => x.id === _adminReviewBid);
  if (!b) return;
  b._cancelRequest.status = 'refused';
  b._cancelRequest.adminReason = reason;
  saveToStorage();
  closeAdminCancelReview();
  renderAdminBookings(); renderMyBookings();
  showToast('📨 ហេតុផល NO Cancel បានផ្ញើទៅ User!');
  // Reset button
  document.querySelector('.acrm-btn-no').textContent = '❌ NO — មិន Cancel';
  document.querySelector('.acrm-btn-no').onclick = adminReviewCancelNo;
}

// Close on outside click
document.getElementById('user-cancel-modal').addEventListener('click', function(e){ if(e.target===this) closeUserCancelModal(); });
document.getElementById('admin-cancel-review-modal').addEventListener('click', function(e){ if(e.target===this) closeAdminCancelReview(); });

// Close modals on outside click
document.getElementById('cancel-reason-modal').addEventListener('click', function(e){ if(e.target===this) closeCancelReasonModal(); });
document.getElementById('room-mgmt-modal').addEventListener('click', function(e){ if(e.target===this) closeRoomMgmtModal(); });

