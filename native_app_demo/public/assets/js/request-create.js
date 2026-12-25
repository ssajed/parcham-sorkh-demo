(() => {
'use strict';
const form = document.getElementById('request-form');
if (!form) return;
const steps = [...document.querySelectorAll('.form-step')];
const indicators = [...document.querySelectorAll('[data-step-indicator]')];
const nextButton = document.getElementById('next-button');
const previousButton = document.getElementById('previous-button');
const submitButton = document.getElementById('submit-button');
const stepCount = document.getElementById('step-count');
const alertBox = document.getElementById('form-alert');
let currentStep = 1;
const field = name => form.elements.namedItem(name);
const value = name => (field(name)?.value || '').trim();
const selected = () => [...form.querySelectorAll('input[name="movement_types[]"]:checked')].map(input => input.value);
const hasOut = () => selected().includes('out');
const hasBack = () => selected().includes('back');
function showAlert(message) { alertBox.textContent = message; alertBox.hidden = false; }
function clearAlert() { alertBox.hidden = true; alertBox.textContent = ''; }
function syncMovements() {
    document.querySelectorAll('.journey-option').forEach(option => option.classList.toggle('selected', option.querySelector('input').checked));
    document.getElementById('out-editor').hidden = !hasOut();
    document.getElementById('back-editor').hidden = !hasBack();
    const groups = {
        out: ['out_origin_label', 'out_destination', 'out_date_display', 'out_time_display', 'out_people'],
        back: ['back_origin', 'back_destination_label', 'back_date_display', 'back_time_display', 'back_people']
    };
    Object.entries(groups).forEach(([direction, names]) => names.forEach(name => {
        const input = field(name);
        if (input) input.required = selected().includes(direction);
    }));
}
function setStep(step) {
    currentStep = step;
    steps.forEach(item => item.classList.toggle('active', Number(item.dataset.step) === step));
    indicators.forEach(item => {
        const number = Number(item.dataset.stepIndicator);
        item.classList.toggle('active', number === step);
        item.classList.toggle('done', number < step);
    });
    stepCount.textContent = 'مرحله ' + step + ' از ۳';
    previousButton.hidden = step === 1;
    nextButton.hidden = step === 3;
    submitButton.hidden = step !== 3;
    clearAlert();
    if (step === 3) renderReview();
}
function validateCurrentStep() {
    if (currentStep === 1) {
        if (!selected().length) { showAlert('حداقل یکی از گزینه‌های رفت یا برگشت را انتخاب کن.'); return false; }
        return true;
    }
    if (currentStep !== 2) return true;
    for (const direction of selected()) {
        const names = direction === 'out'
            ? ['out_origin_label', 'out_destination', 'out_date_display', 'out_time_display', 'out_people']
            : ['back_origin', 'back_destination_label', 'back_date_display', 'back_time_display', 'back_people'];
        for (const name of names) {
            const input = field(name);
            if (!input || !input.value.trim() || !input.checkValidity()) {
                input?.focus();
                showAlert('لطفاً مبدأ، مقصد، تاریخ، ساعت و تعداد همراه‌جویان حرکت ' + (direction === 'out' ? 'رفت' : 'برگشت') + ' را کامل کن.');
                return false;
            }
        }
        const dateISO = window.ParchamDateTime?.parseJalali(value(direction + '_date_display'));
        const time24 = window.ParchamDateTime?.parseTime(value(direction + '_time_display'));
        if (!dateISO) { field(direction + '_date_display').focus(); showAlert('تاریخ را از تقویم انتخاب کن.'); return false; }
        if (!time24) { field(direction + '_time_display').focus(); showAlert('ساعت حرکت را به‌درستی انتخاب کن.'); return false; }
        field(direction + '_date').value = dateISO;
        field(direction + '_time').value = time24;
        const departure = new Date(dateISO + 'T' + time24 + ':00+03:30');
        if (Number.isNaN(departure.getTime()) || departure <= new Date()) {
            field(direction + '_date_display').focus();
            showAlert('تاریخ و ساعت حرکت باید در آینده باشد.');
            return false;
        }
    }
    if (hasOut() && hasBack()) {
        const out = new Date(value('out_date') + 'T' + value('out_time') + ':00+03:30');
        const back = new Date(value('back_date') + 'T' + value('back_time') + ':00+03:30');
        if (back <= out) { field('back_date_display').focus(); showAlert('زمان حرکت برگشت باید بعد از حرکت رفت باشد.'); return false; }
    }
    return true;
}
function escapeHtml(input) {
    return String(input).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
}
function formattedDate(name) {
    const raw = value(name);
    return raw ? (window.ParchamDateTime?.formatJalali(raw) || raw) : '—';
}
function routeCard(title, direction) {
    const originName = direction === 'out' ? 'out_origin_label' : 'back_origin';
    const destinationName = direction === 'out' ? 'out_destination' : 'back_destination_label';
    return '<article class="review-card"><div class="review-card-head"><strong>' + title + '</strong><span>حرکت مستقل</span></div>' +
        '<div class="review-route"><div class="review-place"><small>مبدأ</small><strong>' + escapeHtml(value(originName)) + '</strong></div>' +
        '<div class="review-arrow">←</div><div class="review-place"><small>مقصد</small><strong>' + escapeHtml(value(destinationName)) + '</strong></div></div>' +
        '<div class="review-meta"><span>تاریخ: <b>' + escapeHtml(formattedDate(direction + '_date')) + '</b></span>' +
        '<span>ساعت: <b>' + escapeHtml(window.ParchamDateTime?.formatTime(value(direction + '_time')) || value(direction + '_time')) + '</b></span>' +
        '<span>افراد: <b>' + escapeHtml(value(direction + '_people')) + ' نفر</b></span></div></article>';
}
function renderReview() {
    let html = '';
    if (hasOut()) html += routeCard('حرکت رفت', 'out');
    if (hasBack()) html += routeCard('حرکت برگشت', 'back');
    if (value('notes')) html += '<p class="review-notes"><b>توضیحات:</b> ' + escapeHtml(value('notes')) + '</p>';
    document.getElementById('review-content').innerHTML = html;
}
document.querySelectorAll('input[name="movement_types[]"]').forEach(input => input.addEventListener('change', syncMovements));
nextButton.addEventListener('click', () => {
    if (!validateCurrentStep()) return;
    setStep(Math.min(3, currentStep + 1));
    document.getElementById('form-title').scrollIntoView({behavior:'smooth', block:'start'});
});
previousButton.addEventListener('click', () => setStep(Math.max(1, currentStep - 1)));
form.addEventListener('submit', event => {
    if (currentStep !== 3 || !validateCurrentStep()) {
        event.preventDefault();
        if (currentStep < 3) showAlert('برای ثبت درخواست، مراحل فرم را کامل کن.');
    }
});
syncMovements();
setStep(1);
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    navigator.serviceWorker.register('../sw.js').catch(() => {});
}
})();