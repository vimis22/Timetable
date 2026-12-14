/* Classroom Requests: searchable room picker and preferred-time filtering per request. */
function filterAvailableTimes(requestId) {
    const roomSelect = document.getElementById('room-' + requestId);
    const timeSelect = document.getElementById('time-' + requestId);
    if (!roomSelect || !timeSelect || !roomSelect.selectedOptions.length) return;
    const allowed = roomSelect.selectedOptions[0].dataset.freePreferences.split(',').filter(Boolean);
    Array.from(timeSelect.options).forEach(option => {
        option.disabled = !allowed.includes(option.value);
        option.hidden = option.disabled;
    });
    if (timeSelect.selectedOptions.length && timeSelect.selectedOptions[0].disabled) {
        const firstAvailable = Array.from(timeSelect.options).find(option => !option.disabled);
        if (firstAvailable) timeSelect.value = firstAvailable.value;
    }
}
function setupRoomSearch(requestId) {
    const select = document.getElementById('room-' + requestId);
    const input = document.getElementById('room-search-' + requestId);
    const list = document.getElementById('room-suggestions-' + requestId);
    const help = document.getElementById('room-selected-' + requestId);
    if (!select || !input || !list) return;

    const options = Array.from(select.options).filter(option => option.value !== '');

    function closeSuggestions() {
        list.classList.remove('open');
        input.setAttribute('aria-expanded', 'false');
    }

    function chooseRoom(option) {
        select.value = option.value;
        input.value = option.dataset.building + ' — Room ' + option.dataset.room;
        const misses = option.dataset.misses;
        help.textContent = option.dataset.match + '% match · Capacity ' +
            option.dataset.capacity + ' · Free preference(s): ' +
            option.dataset.freeLabel +
            (misses ? ' · Does not meet: ' + misses : ' · All recorded requirements match');
        select.dispatchEvent(new Event('change', { bubbles: true }));
        closeSuggestions();
    }

    function renderSuggestions() {
        const query = input.value.trim().toLowerCase();
        const matches = options.filter(option =>
            (option.dataset.search || option.textContent).toLowerCase().includes(query)
        ).slice(0, 30);

        list.innerHTML = '';
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'room-no-results';
            empty.textContent = 'No matching available classrooms found.';
            list.appendChild(empty);
        } else {
            matches.forEach(option => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'room-suggestion';
                button.setAttribute('role', 'option');

                const title = document.createElement('strong');
                title.textContent = option.dataset.building + ' — Room ' + option.dataset.room;

                const detail = document.createElement('small');
                detail.textContent = 'Capacity: ' + option.dataset.capacity +
                    ' · Free preference(s): ' + option.dataset.freeLabel;

                const match = document.createElement('small');
                match.className = 'match';
                match.textContent = option.dataset.match + '% match' +
                    (option.dataset.misses ? ' · Misses: ' + option.dataset.misses : '');

                button.append(title, detail, match);
                button.addEventListener('click', () => chooseRoom(option));
                list.appendChild(button);
            });
        }
        list.classList.add('open');
        input.setAttribute('aria-expanded', 'true');
    }

    input.addEventListener('input', renderSuggestions);
    input.addEventListener('focus', renderSuggestions);
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeSuggestions();
    });
    document.addEventListener('click', event => {
        if (!list.contains(event.target) && event.target !== input) closeSuggestions();
    });
}

document.querySelectorAll('select[id^="room-"]').forEach(select => {
    const requestId = select.id.replace('room-', '');
    setupRoomSearch(requestId);
    filterAvailableTimes(requestId);
    const roomSelect = document.getElementById('room-' + requestId);
    const roomSearch = document.getElementById('room-search-' + requestId);
    if (roomSelect && roomSearch && roomSelect.form) {
        roomSelect.form.addEventListener('submit', event => {
            if (!roomSelect.value) {
                event.preventDefault();
                alert('Please search for and select a classroom before confirming allocation.');
                roomSearch.focus();
            }
        });
    }
});
