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
    panel.setAttribute('aria-label', 'انتخاب ساعت حرکت امروز');

    const title = document.createElement('strong');
    title.textContent = 'ساعت‌های قابل انتخاب امروز';
    const choices = document.createElement('div');
    choices.className = 'clock-choice-grid evening-time-grid';
    let selected = '18:00';

    for (let hour = 18; hour <= 22; hour++) {
        for (let minute = 0; minute < 60; minute += 10) {
            if (hour === 22 && minute > 0) continue;
            const value = String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'clock-choice';
            button.dataset.value = value;
            button.textContent = DateTime.toPersian(value);
            button.addEventListener('click', () => {
                selected = value;
                render();
            });
            choices.appendChild(button);
        }
    }

    const footer = document.createElement('div');
    footer.className = 'clock-picker-footer';
    const hint = document.createElement('span');
    hint.textContent = 'امروز · هر ۱۰ دقیقه';
    const confirm = document.createElement('button');
    confirm.type = 'button';
    confirm.textContent = 'تأیید ساعت';
    footer.append(hint, confirm);
    panel.append(title, choices, footer);
    wrap.appendChild(panel);

    function render() {
        choices.querySelectorAll('.clock-choice').forEach(button => {
            const active = button.dataset.value === selected;
            button.classList.toggle('selected', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }
    function close() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }
    function open() {
        const current = DateTime.parseTime(hidden.value || input.value);
        selected = current && /^(18|19|20|21|22):(00|10|20|30|40|50)$/.test(current) ? current : '18:00';
        if (selected.startsWith('22:') && selected !== '22:00') selected = '22:00';
        render();
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }
    function apply() {
        input.value = DateTime.toPersian(selected);
        hidden.value = selected;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        close();
    }
    input.readOnly = true;
    input.setAttribute('aria-haspopup', 'dialog');
    input.setAttribute('aria-label', 'ساعت حرکت امروز؛ از ۱۸ تا ۲۲، هر ۱۰ دقیقه');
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