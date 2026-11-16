(() => {
'use strict';
const cards = [...document.querySelectorAll('[data-movement-card]')];
const search = document.getElementById('route-search');
const date = document.getElementById('date-filter');
const people = document.getElementById('people-filter');
const direction = document.getElementById('direction-filter');
const reset = document.getElementById('reset-filters');
const count = document.getElementById('result-count');
const empty = document.getElementById('empty-state');
const toast = document.getElementById('demo-toast');
const closeToast = document.getElementById('toast-close');
const normalize = value => value.trim().toLocaleLowerCase('fa');

function applyFilters() {
    const query = normalize(search.value);
    const selectedDate = date.value.trim() ? window.ParchamDateTime?.parseJalali(date.value) : '';
    let visible = 0;
    cards.forEach(card => {
        const matches = (!query || normalize(card.dataset.search).includes(query))
            && (!date.value.trim() || (selectedDate && card.dataset.date === selectedDate))
            && (!people.value || card.dataset.people === people.value)
            && (!direction.value || card.dataset.direction === direction.value);
        card.hidden = !matches;
        if (matches) visible++;
    });
    count.textContent = visible.toLocaleString('fa-IR') + ' حرکت';
    empty.hidden = visible !== 0;
}
[search, date, people, direction].forEach(control => {
    control.addEventListener(control === search ? 'input' : 'change', applyFilters);
});
reset.addEventListener('click', () => {
    search.value = '';
    date.value = '';
    people.value = '';
    direction.value = '';
    applyFilters();
    search.focus();
});

let toastTimeout;
function showDemoMessage() {
    toast.hidden = false;
    window.clearTimeout(toastTimeout);
    toastTimeout = window.setTimeout(() => { toast.hidden = true; }, 6500);
}
document.querySelectorAll('[data-interest]').forEach(button => {
    button.addEventListener('click', showDemoMessage);
});
closeToast.addEventListener('click', () => { toast.hidden = true; });
})();