(() => {
'use strict';
const DateTime = window.ParchamDateTime;
if (!DateTime) return;

function buildPicker(input) {
    const wrap = input.closest('.clock-time-picker');
    const hidden = wrap?.parentElement.querySelector('input[type="hidden"]');
    const trigger = wrap?.querySelector('[data-clock-trigger]');
    if (!wrap || !hidden || !trigger) return;

    const panel = document.createElement('div');
    panel.className = 'clock-picker-panel';
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'انتخاب ساعت ۲۴ ساعته');

    const hour = document.createElement('select');
    hour.className = 'clock-select';
    hour.setAttribute('aria-label', 'ساعت');
    for (let n = 0; n < 24; n++) {
        const option = document.createElement('option');
        option.value = String(n).padStart(2, '0');
        option.textContent = DateTime.toPersian(option.value);
        hour.appendChild(option);
    }

    const minute = document.createElement('select');
    minute.className = 'clock-select';
    minute.setAttribute('aria-label', 'دقیقه');
    for (let n = 0; n < 60; n++) {
        const option = document.createElement('option');
        option.value = String(n).padStart(2, '0');
        option.textContent = DateTime.toPersian(option.value);
        minute.appendChild(option);
    }

    const separator = document.createElement('span');
    separator.className = 'clock-separator';
    separator.textContent = ':';

    const columns = document.createElement('div');
    columns.className = 'clock-columns';
    const hourColumn = document.createElement('label');
    hourColumn.textContent = 'ساعت';
    hourColumn.appendChild(hour);
    const minuteColumn = document.createElement('label');
    minuteColumn.textContent = 'دقیقه';
    minuteColumn.appendChild(minute);
    columns.append(hourColumn, separator, minuteColumn);

    const footer = document.createElement('div');
    footer.className = 'clock-picker-footer';
    const hint = document.createElement('span');
    hint.textContent = 'قالب ۲۴ ساعته';
    const confirm = document.createElement('button');
    confirm.type = 'button';
    confirm.textContent = 'تأیید ساعت';
    footer.append(hint, confirm);
    panel.append(columns, footer);
    wrap.appendChild(panel);

    function close() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }
    function open() {
        const current = DateTime.parseTime(hidden.value || input.value);
        const [h, m] = (current || '08:00').split(':');
        hour.value = h;
        minute.value = m;
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }
    function apply() {
        const time = hour.value + ':' + minute.value;
        input.value = DateTime.toPersian(time);
        hidden.value = time;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        close();
    }

    input.readOnly = true;
    input.setAttribute('aria-haspopup', 'dialog');
    input.setAttribute('aria-label', 'ساعت حرکت؛ برای انتخاب، بازه ۲۴ ساعته را باز کن');
    input.addEventListener('click', open);
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); open(); }
    });
    trigger.setAttribute('aria-expanded', 'false');
    trigger.addEventListener('click', open);
    confirm.addEventListener('click', apply);
    document.addEventListener('pointerdown', event => {
        if (!wrap.contains(event.target)) close();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) { close(); trigger.focus(); }
    });
}
document.querySelectorAll('[data-clock-picker]').forEach(buildPicker);
})();