(() => {
'use strict';

const DateTime = window.ParchamDateTime;
if (!DateTime) return;

const formatter = new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', {
    year: 'numeric', month: 'numeric', day: 'numeric', timeZone: 'Asia/Tehran'
});
const monthFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
    year: 'numeric', month: 'long', timeZone: 'UTC'
});
const weekdays = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
const partsOf = date => Object.fromEntries(formatter.formatToParts(date)
    .filter(part => ['year', 'month', 'day'].includes(part.type))
    .map(part => [part.type, Number(part.value)]));
const todayParts = partsOf(new Date());
const todayISO = DateTime.parseJalali(todayParts.year + '/' + todayParts.month + '/' + todayParts.day);

function monthDays(year, month) {
    const days = [];
    for (let day = 1; day <= 31; day++) {
        const iso = DateTime.parseJalali(year + '/' + month + '/' + day);
        if (!iso) break;
        days.push({ day, iso });
    }
    return days;
}

function shiftMonth(year, month, amount) {
    const date = new Date(Date.UTC(year, month - 1 + amount, 1));
    return { year: date.getUTCFullYear(), month: date.getUTCMonth() + 1 };
}

function buildPicker(input) {
    const wrap = input.closest('.jalali-date-picker');
    if (!wrap) return;
    const hidden = wrap.parentElement.querySelector('input[type="hidden"]');
    if (!hidden) return;

    const trigger = wrap.querySelector('[data-calendar-trigger]');
    const panel = document.createElement('div');
    panel.className = 'jalali-calendar';
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'انتخاب تاریخ شمسی');
    wrap.appendChild(panel);

    let view = { year: todayParts.year, month: todayParts.month };

    function close() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }

    function render() {
        const firstISO = DateTime.parseJalali(view.year + '/' + view.month + '/1');
        const firstDate = new Date(firstISO + 'T12:00:00Z');
        const offset = (firstDate.getUTCDay() + 1) % 7;
        const days = monthDays(view.year, view.month);
        const title = monthFormatter.format(firstDate);
        const cells = [];
        for (let i = 0; i < offset; i++) cells.push('<span class="calendar-empty" aria-hidden="true"></span>');
        for (const item of days) {
            const selected = hidden.value === item.iso;
            const disabled = item.iso < todayISO;
            cells.push('<button type="button" class="calendar-day' + (selected ? ' selected' : '') + '" data-date="' + item.iso + '"' + (disabled ? ' disabled aria-disabled="true"' : '') + (selected ? ' aria-pressed="true"' : '') + '>' + DateTime.toPersian(item.day) + '</button>');
        }

        panel.innerHTML =
            '<div class="calendar-head">' +
                '<button type="button" class="calendar-nav" data-month="-1" aria-label="ماه قبل">›</button>' +
                '<strong>' + title + '</strong>' +
                '<button type="button" class="calendar-nav" data-month="1" aria-label="ماه بعد">‹</button>' +
            '</div>' +
            '<div class="calendar-weekdays">' + weekdays.map(day => '<span>' + day + '</span>').join('') + '</div>' +
            '<div class="calendar-days">' + cells.join('') + '</div>' +
            '<div class="calendar-foot"><span>تاریخ را از تقویم انتخاب کن</span><button type="button" data-calendar-close>بستن</button></div>';

        panel.querySelectorAll('[data-month]').forEach(button => button.addEventListener('click', () => {
            view = shiftMonth(view.year, view.month, Number(button.dataset.month));
            render();
        }));
        panel.querySelectorAll('[data-date]').forEach(button => button.addEventListener('click', () => {
            const iso = button.dataset.date;
            input.value = DateTime.formatJalali(iso);
            hidden.value = iso;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        }));
        panel.querySelector('[data-calendar-close]').addEventListener('click', close);
    }

    function open() {
        const selected = hidden.value ? partsOf(new Date(hidden.value + 'T12:00:00Z')) : null;
        if (selected && DateTime.formatJalali(hidden.value)) {
            view = { year: selected.year, month: selected.month };
        } else {
            view = { year: todayParts.year, month: todayParts.month };
        }
        render();
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }

    input.readOnly = true;
    input.setAttribute('aria-haspopup', 'dialog');
    input.setAttribute('aria-label', 'تاریخ حرکت؛ برای انتخاب تقویم را باز کن');
    input.addEventListener('click', open);
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); open(); }
    });
    trigger.addEventListener('click', open);
    trigger.setAttribute('aria-expanded', 'false');
    document.addEventListener('pointerdown', event => {
        if (!wrap.contains(event.target)) close();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) { close(); trigger.focus(); }
    });
}

document.querySelectorAll('[data-jalali-picker]').forEach(buildPicker);
})();