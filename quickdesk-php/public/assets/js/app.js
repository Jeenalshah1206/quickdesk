const QD_BASE = window.QD_BASE || '';

// Confirm dialogs + prevent double-submit (double-click creating two tokens).
document.addEventListener('submit', function (event) {
  const form = event.target;
  if (form.matches('[data-confirm]') && !window.confirm(form.dataset.confirm || 'Are you sure?')) {
    event.preventDefault();
    return;
  }
  // Preserve the clicked button's name/value (e.g. admin action=call):
  // a disabled button is not submitted, so copy it into a hidden field first.
  const submitter = event.submitter;
  if (submitter && submitter.name) {
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = submitter.name;
    hidden.value = submitter.value;
    form.appendChild(hidden);
  }
  form.querySelectorAll('button[type="submit"], button:not([type])').forEach((btn) => {
    btn.disabled = true;
    btn.textContent = 'Please wait…';
  });
});
document.querySelectorAll('[data-dismiss]').forEach((el) => {
  el.addEventListener('click', () => el.remove());
});

/* Booking page: show seats left per slot, disable full / past / closed slots. */
(function () {
  const form = document.querySelector('[data-booking-form]');
  if (!form) return;
  const dateInput = form.querySelector('input[name="booking_date"]');
  const slotSelect = form.querySelector('select[name="time_slot"]');
  const hint = form.querySelector('[data-slot-hint]');
  if (!dateInput || !slotSelect) return;

  function selectedService() {
    const radio = form.querySelector('input[name="service_id"]:checked');
    return radio ? radio.value : '';
  }
  async function refreshSlots() {
    const serviceId = selectedService();
    const date = dateInput.value;
    if (!serviceId || !date) {
      if (hint) hint.textContent = 'Select a service and date to see seats left.';
      return;
    }
    try {
      const res = await fetch(QD_BASE + '/api/slot-availability.php?service_id=' +
        encodeURIComponent(serviceId) + '&date=' + encodeURIComponent(date),
        { headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error('unavailable');
      const data = await res.json();
      const bySlot = {};
      data.slots.forEach((s) => { bySlot[s.slot] = s; });
      let anyOpen = false;
      slotSelect.querySelectorAll('option[value]').forEach((opt) => {
        if (!opt.value) return;
        const info = bySlot[opt.value];
        if (!info) return;
        if (info.closed) {
          opt.disabled = true;
          opt.textContent = opt.value + ' — closed / already started';
        } else if (info.seats_left <= 0) {
          opt.disabled = true;
          opt.textContent = opt.value + ' — FULL';
        } else {
          opt.disabled = false;
          anyOpen = true;
          opt.textContent = opt.value + ' — ' + info.seats_left + ' seat' + (info.seats_left === 1 ? '' : 's') + ' left';
        }
        if (opt.disabled && opt.selected) slotSelect.value = '';
      });
      if (hint) hint.textContent = anyOpen
        ? 'Seats update for the selected service and date. Closed on Sundays.'
        : 'No slots are open for this service on this date. Try another date.';
    } catch (e) {
      if (hint) hint.textContent = 'Seat availability could not be loaded; the server will still check capacity when you confirm.';
    }
  }
  form.addEventListener('change', function (event) {
    if (event.target.name === 'service_id' || event.target.name === 'booking_date') refreshSlots();
  });
  refreshSlots();
})();

/* Dashboard: poll token status, alert the student when their token is called. */
(function () {
  const panel = document.querySelector('[data-live-queue]');
  if (!panel) return;
  const alertBox = panel.querySelector('[data-call-alert]');
  const enableBtn = panel.querySelector('[data-enable-alerts]');
  const notified = new Set(JSON.parse(sessionStorage.getItem('qd-notified') || '[]'));

  if (enableBtn) {
    if (!('Notification' in window)) {
      enableBtn.textContent = 'Alerts show on this page';
      enableBtn.disabled = true;
    } else if (Notification.permission === 'granted') {
      enableBtn.textContent = 'Call alerts on';
      enableBtn.disabled = true;
    } else {
      enableBtn.addEventListener('click', async function () {
        const permission = await Notification.requestPermission();
        enableBtn.textContent = permission === 'granted' ? 'Call alerts on' : 'Alerts show on this page';
        enableBtn.disabled = true;
      });
    }
  }

  let known = {};
  async function poll(first) {
    try {
      const res = await fetch(QD_BASE + '/api/booking-status.php', { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      let changed = false;
      let justCalled = false;
      data.bookings.forEach((b) => {
        if (known[b.id] && known[b.id] !== b.status) changed = true;
        known[b.id] = b.status;
        if (b.status === 'called' && !notified.has(b.id)) {
          notified.add(b.id);
          sessionStorage.setItem('qd-notified', JSON.stringify(Array.from(notified)));
          const text = 'Your token ' + b.token_code + ' (' + b.service_name + ') has been called. Please report to the Student Service Corner counter now.';
          if (alertBox) { alertBox.textContent = text; alertBox.hidden = false; }
          if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Quick Desk — token called', { body: text });
          }
          justCalled = true;
        }
      });
      // Refresh queue positions/status when something changed (unless we just showed the call alert).
      if (changed && !first && !justCalled) window.location.reload();
    } catch (e) { /* keep polling quietly */ }
  }
  poll(true);
  setInterval(function () { poll(false); }, 5000);
})();


/* Homepage service search (Brew & Bliss style search pill). */
(function () {
  const input = document.querySelector('[data-service-search]');
  if (!input) return;
  const cards = Array.from(document.querySelectorAll('[data-service-card]'));
  const clear = document.querySelector('[data-search-clear]');
  function apply() {
    const q = input.value.trim().toLowerCase();
    cards.forEach((card) => {
      card.style.display = (!q || (card.dataset.name || '').includes(q)) ? '' : 'none';
    });
  }
  input.addEventListener('input', apply);
  if (clear) clear.addEventListener('click', function () { input.value = ''; apply(); input.focus(); });
})();
