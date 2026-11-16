(() => {
'use strict';

const toLatin = value => String(value ?? '').replace(/[۰-۹٠-٩]/g, digit => {
    const code = digit.charCodeAt(0);
    return String(code >= 0x06f0 && code <= 0x06f9 ? code - 0x06f0 : code - 0x0660);
});
const toPersian = value => String(value ?? '').replace(/[0-9]/g, digit => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);
const formatter = new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', {
    year: 'numeric', month: 'numeric', day: 'numeric', timeZone: 'UTC'
});

function persianParts(date) {
    const parts = formatter.formatToParts(date);
    return Object.fromEntries(parts.filter(part => ['year', 'month', 'day'].includes(part.type)).map(part => [part.type, Number(part.value)]));
}

function parseJalali(value) {
    const normalized = toLatin(value).trim().replace(/[.\-]/g, '/');
    const match = normalized.match(/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/);
    if (!match) return null;

    const [, yearText, monthText, dayText] = match;
    const year = Number(yearText);
    const month = Number(monthText);
    const day = Number(dayText);
    if (year < 1300 || year > 1500 || month < 1 || month > 12 || day < 1 || day > 31) return null;

    const start = Date.UTC(year + 621, 2, 18, 12);
    const end = Date.UTC(year + 622, 2, 23, 12);
    for (let timestamp = start; timestamp <= end; timestamp += 86400000) {
        const date = new Date(timestamp);
        const parts = persianParts(date);
        if (parts.year === year && parts.month === month && parts.day === day) {
            return date.toISOString().slice(0, 10);
        }
    }
    return null;
}

function formatJalali(isoDate) {
    const match = String(isoDate ?? '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!match) return '';
    const date = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]), 12));
    return new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
        year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'UTC'
    }).format(date);
}

function parseTime(value) {
    const normalized = toLatin(value).trim();
    return /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(normalized) ? normalized : null;
}

window.ParchamDateTime = Object.freeze({
    toLatin,
    toPersian,
    parseJalali,
    formatJalali,
    parseTime,
    formatTime: value => toPersian(value)
});
})();