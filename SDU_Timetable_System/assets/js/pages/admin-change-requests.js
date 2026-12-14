/* Change Requests: only offer preferred times at which the chosen classroom is free. */
function filterChangeTimes(requestId) {
    const roomSelect = document.getElementById('room-' + requestId);
    const timeSelect = document.getElementById('time-' + requestId);
    if (!roomSelect || !timeSelect || !roomSelect.selectedOptions.length) return;
    const free = roomSelect.selectedOptions[0].dataset.freeTimes.split(',').filter(v => v !== '');
    Array.from(timeSelect.options).forEach(option => {
        const allowed = free.includes(option.value);
        option.disabled = !allowed;
        option.hidden = !allowed;
    });
    const selected = timeSelect.selectedOptions[0];
    if (selected && selected.disabled) {
        const firstAvailable = Array.from(timeSelect.options).find(option => !option.disabled);
        if (firstAvailable) timeSelect.value = firstAvailable.value;
    }
}
document.querySelectorAll('select[id^="room-"]').forEach(select => {
    filterChangeTimes(select.id.replace('room-', ''));
});
