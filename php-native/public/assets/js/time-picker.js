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

    const columns = document.createElement('div');
    columns.className = 'clock-popup-columns';
    const hourColumn = document.createElement('section');
    const minuteColumn = document.createElement('section');
    hourColumn.className = minuteColumn.className = 'clock-popup-column';

    const hourTitle = document.createElement('strong');
    hourTitle.textContent = 'ساعت';
    const minuteTitle = document.createElement('strong');
    minuteTitle.textContent = 'دقیقه';

    const hours = document.createElement('div');
    const minutes = document.createElement('div');
    hours.className = 'clock-choice-grid clock-hour-grid';
    minutes.className = 'clock-choice-grid clock-minute-grid';

    let selectedHour = '08';
    let selectedMinute = '00';

    function makeChoice(value, type) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'clock-choice';
        button.textContent = DateTime.toPersian(value);
        button.dataset.value = value;
        button.addEventListener('click', () => {
            if (type === 'hour') selectedHour = value;
            else selectedMinute = value;
            renderSelection();
        });
        return button;
    }
    for (let n = 0; n < 24; n++) hours.appendChild(makeChoice(String(n).padStart(2, '0'), 'hour'));
    for (let n = 0; n < 60; n += 10) minutes.appendChild(makeChoice(String(n).padStart(2, '0'), 'minute'));

    hourColumn.append(hourTitle, hours);
    minuteColumn.append(minuteTitle, minutes);
    columns.append(hourColumn, minuteColumn);

    const preview = document.createElement('div');
    preview.className = 'clock-popup-preview';
    const previewLabel = document.createElement('span');
    previewLabel.textContent = 'ساعت انتخاب‌شده';
    const previewValue = document.createElement('strong');
    preview.append(previewLabel, previewValue);

    const footer = document.createElement('div');
    footer.className = 'clock-picker-footer';
    const hint = document.createElement('span');
    hint.textContent = 'قالب ۲۴ ساعته';
    const confirm = document.createElement('button');
    confirm.type = 'button';
    confirm.textContent = 'تأیید ساعت';
    footer.append(hint, confirm);
    panel.append(columns, preview, footer);
    wrap.appendChild(panel);

    function renderSelection() {
        hours.querySelectorAll('.clock-choice').forEach(button => {
            const active = button.dataset.value === selectedHour;
            button.classList.toggle('selected', active);
            button.setAttribute('aria-pressed', String(active));
        });
        minutes.querySelectorAll('.clock-choice').forEach(button => {
            const active = button.dataset.value === selectedMinute;
            button.classList.toggle('selected', active);
            button.setAttribute('aria-pressed', String(active));
        });
        previewValue.textContent = DateTime.toPersian(selectedHour + ':' + selectedMinute);
    }
    function close() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }
    function open() {
        const current = DateTime.parseTime(hidden.value || input.value);
        const [h, m] = (current || '08:00').split(':');
        selectedHour = h;
        selectedMinute = m;
        renderSelection();
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }
    function apply() {
        const time = selectedHour + ':' + selectedMinute;
        input.value = DateTime.toPersian(time);
        hidden.value = time;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        close();
    }

    input.readOnly = true;
    input.setAttribute('aria-haspopup', 'dialog');
    input.setAttribute('aria-label', 'ساعت حرکت؛ برای انتخاب، پنجره ساعت را باز کن');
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