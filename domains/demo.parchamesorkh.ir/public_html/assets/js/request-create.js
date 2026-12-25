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
const pickupMaps = {};
let leafletPromise = null;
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
    setTimeout(() => Object.values(pickupMaps).forEach(map => map.invalidateSize()), 120);
}
function setStep(step) {
    currentStep = step;
    if (step === 2) setTimeout(async () => {
        const ready = await ensureLeaflet();
        if (ready) initPickupMaps();
        else selected().forEach(direction => showMapLoadError(direction));
    }, 180);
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
        const mapPoint = direction === 'out' ? 'origin' : 'destination';
        const lat = value(direction + '_' + mapPoint + '_lat'), lng = value(direction + '_' + mapPoint + '_lng');
        if (!lat || !lng || !Number.isFinite(Number(lat)) || !Number.isFinite(Number(lng))) {
            showAlert((direction === 'out' ? 'مبدأ حرکت رفت' : 'مقصد حرکت برگشت') + ' را روی نقشه انتخاب کن.');
            document.getElementById(direction + '-pickup-map')?.scrollIntoView({behavior:'smooth',block:'center'});
            return false;
        }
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

const reverseLookupSequence = {out: 0, back: 0};
async function reversePickup(lat, lng, direction) {
    const sequence = ++reverseLookupSequence[direction];
    const input = field(direction === 'out' ? 'out_origin_label' : 'back_destination_label');
    if (!input) return;
    input.placeholder = 'در حال دریافت نشانی...';
    try {
        const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&accept-language=fa&lat='
            + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng);
        const response = await fetch(url, {headers: {'Accept': 'application/json'}});
        if (!response.ok) throw new Error('Reverse geocoding failed');
        const data = await response.json();
        if (sequence !== reverseLookupSequence[direction]) return;
        const address = data.address || {};
        const parts = [
            address.road || address.pedestrian || address.footway || address.path,
            address.neighbourhood || address.suburb || address.quarter,
            address.city_district || address.city || address.town || address.village
        ].filter(Boolean);
        const readableAddress = parts.length
            ? [...new Set(parts)].join('، ')
            : String(data.display_name || data.name || '').split(',').slice(0, 4).map(part => part.trim()).filter(Boolean).join('، ');
        if (readableAddress) {
            input.value = readableAddress.slice(0, 255);
            input.dispatchEvent(new Event('change', {bubbles: true}));
        } else {
            input.value = '';
            input.placeholder = direction === 'out' ? 'نام مبدأ را وارد کن' : 'نشانی مقصد را وارد کن';
        }
    } catch (_) {
        if (sequence === reverseLookupSequence[direction]) {
            input.placeholder = direction === 'out' ? 'نشانی دریافت نشد؛ نام مبدأ را دستی وارد کن' : 'نشانی دریافت نشد؛ نام مقصد را دستی وارد کن';
        }
    }
}
function ensureLeaflet() {
    if (window.L) return Promise.resolve(true);
    if (leafletPromise) return leafletPromise;
    leafletPromise = new Promise(resolve => {
        const sources = [
            'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'
        ];
        const trySource = index => {
            if (window.L) { resolve(true); return; }
            if (index >= sources.length) { resolve(false); return; }
            const script = document.createElement('script');
            script.src = sources[index];
            script.async = true;
            script.onload = () => window.L ? resolve(true) : trySource(index + 1);
            script.onerror = () => trySource(index + 1);
            document.head.appendChild(script);
        };
        trySource(0);
    });
    return leafletPromise;
}
function showMapLoadError(direction) {
    const node = document.getElementById(direction + '-pickup-map');
    if (!node) return;
    node.innerHTML = '<div class="map-load-error"><strong>نقشه بارگذاری نشد</strong><span>اتصال اینترنت یا دسترسی به سرویس نقشه را بررسی کن و دوباره تلاش کن.</span><button type="button" class="map-retry">تلاش دوباره</button></div>';
    node.querySelector('.map-retry')?.addEventListener('click', async () => {
        leafletPromise = null;
        node.innerHTML = '';
        const ready = await ensureLeaflet();
        if (ready) initPickupMaps();
        else showMapLoadError(direction);
    });
}
function initPickupMaps() {
    if (!window.L || currentStep !== 2) return;
    selected().forEach(direction => {
        const node = document.getElementById(direction + '-pickup-map');
        if (!node || pickupMaps[direction]) return;
        const defaultCenter = [38.24885283620614,48.29541163167278];
        const savedLat = Number(document.body.dataset.homeLat || '');
        const savedLng = Number(document.body.dataset.homeLng || '');
        const hasSavedHome = document.body.dataset.homeLat !== '' && document.body.dataset.homeLng !== ''
            && Number.isFinite(savedLat) && Number.isFinite(savedLng)
            && savedLat >= 38.13 && savedLat <= 38.36 && savedLng >= 48.13 && savedLng <= 48.47;
        const start = hasSavedHome ? [savedLat,savedLng] : defaultCenter;
        const map = L.map(node, {scrollWheelZoom:false}).setView(start,hasSavedHome?16:14);
        let tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
            maxZoom:19,attribution:'© OpenStreetMap'
        }).addTo(map);
        let tileErrors = 0;
        tileLayer.on('tileerror', () => {
            tileErrors++;
            if (tileErrors >= 3 && tileLayer._url.includes('tile.openstreetmap.org')) {
                map.removeLayer(tileLayer);
                tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png',{
                    maxZoom:20,attribution:'© OpenStreetMap France'
                }).addTo(map);
            }
        });
        let marker = null;
        const status = document.getElementById(direction + '-map-selection');
        if (hasSavedHome) {
            const mapPoint = direction === 'out' ? 'origin' : 'destination';
            field(direction + '_' + mapPoint + '_lat').value = savedLat.toFixed(7);
            field(direction + '_' + mapPoint + '_lng').value = savedLng.toFixed(7);
            marker = L.marker(start,{draggable:true}).addTo(map);
            const savedLabel = document.body.dataset.homeAddress || 'آدرس خانه ذخیره‌شده';
            const labelField = field(direction === 'out' ? 'out_origin_label' : 'back_destination_label');
            if (labelField) labelField.value = savedLabel;
            status.textContent = 'آدرس خانه به‌عنوان ' + (direction === 'out' ? 'مبدأ رفت' : 'مقصد برگشت') + ' انتخاب شد؛ در صورت نیاز نقطه را تغییر بده.';
        }
        const update = async point => {
            const lat = Number(point.lat).toFixed(7), lng = Number(point.lng).toFixed(7);
            const mapPoint = direction === 'out' ? 'origin' : 'destination';
            field(direction + '_' + mapPoint + '_lat').value = lat;
            field(direction + '_' + mapPoint + '_lng').value = lng;
            if (marker) marker.setLatLng([lat,lng]);
            else marker = L.marker([lat,lng],{draggable:true}).addTo(map);
            marker.off('dragend').on('dragend', e => update(e.target.getLatLng()));
            status.textContent = (direction === 'out' ? 'مبدأ' : 'مقصد') + ' انتخاب شد: ' + lat + '، ' + lng;
            await reversePickup(lat,lng,direction);
        };
        if (marker) marker.on('dragend', e => update(e.target.getLatLng()));
        map.on('click',e=>update(e.latlng));
        pickupMaps[direction]=map;
        setTimeout(()=>map.invalidateSize(),250);
    });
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