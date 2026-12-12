{{-- Calendar day click -> fill the block/unblock form below.
     Booked/pending days are plain links and need no JS. No-ops
     when the calendar or form is absent. --}}
<script>
(function () {
    var form = document.getElementById('block-form');
    var dateInput = document.getElementById('block-date');
    var dateToInput = document.getElementById('block-date-to');
    var stateSelect = document.getElementById('blocked');
    var days = document.querySelectorAll('button[data-calendar-day]');
    if (!form || !dateInput || !stateSelect || days.length === 0) return;

    var selectedClasses = ['ring-2', 'ring-emerald-700', 'ring-offset-1'];

    days.forEach(function (day) {
        day.addEventListener('click', function () {
            dateInput.value = day.getAttribute('data-date');
            if (dateToInput) dateToInput.value = '';
            stateSelect.value = day.getAttribute('data-action') === 'unblock' ? '0' : '1';
            dateInput.dispatchEvent(new Event('change', { bubbles: true }));
            stateSelect.dispatchEvent(new Event('change', { bubbles: true }));

            days.forEach(function (other) {
                other.classList.remove.apply(other.classList, selectedClasses);
                other.setAttribute('aria-pressed', 'false');
            });
            day.classList.add.apply(day.classList, selectedClasses);
            day.setAttribute('aria-pressed', 'true');

            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            dateInput.focus({ preventScroll: true });
        });
    });
})();
</script>
