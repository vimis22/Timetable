/* Course Requirements page behaviour. */

/* Request Changes modal and its preferred-time picker (shown after submission). */
(function () {
    /* Request Changes modal */
    const requestModal = document.getElementById('requestModal');
    const openRequestButton = document.getElementById('openRequestModal');
    const closeRequestButton = document.getElementById('closeRequestModal');
    const cancelRequestButton = document.getElementById('cancelRequestModal');

    function closeRequestModal() {
        if (requestModal) {
            requestModal.classList.remove('open');
        }
    }

    if (openRequestButton && requestModal) {
        openRequestButton.addEventListener('click', () => {
            requestModal.classList.add('open');
        });
    }

    /* Allow My Courses to open this existing modal directly */
    if (requestModal && new URLSearchParams(window.location.search).get('open_request') === '1') {
        requestModal.classList.add('open');
    }

    if (closeRequestButton) {
        closeRequestButton.addEventListener('click', closeRequestModal);
    }

    if (cancelRequestButton) {
        cancelRequestButton.addEventListener('click', closeRequestModal);
    }

    if (requestModal) {
        requestModal.addEventListener('click', event => {
            if (event.target === requestModal) {
                closeRequestModal();
            }
        });
    }

    /* Preferred-time selection inside the Request Changes modal */
    const requestTypeSelect = document.getElementById('request_type');
    const requestTimesSection = document.getElementById('requestTimesSection');
    const requestTimeGrid = document.getElementById('requestTimeGrid');
    const requestTimesHidden = document.getElementById('requested_times');
    const requestTimeCount = document.getElementById('requestTimeCount');
    const requestClearTimesButton = document.getElementById('requestClearTimes');
    const requestChangeForm = document.getElementById('requestChangeForm');

    let requestPreferredTimes = [];
    const requestDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const requestSlots = [
        { value: 'morning', label: '08:00–12:00' },
        { value: 'afternoon', label: '12:00–16:00' }
    ];

    function updateRequestTimes() {
        if (!requestTimeGrid || !requestTimesHidden) return;
        requestTimeGrid.innerHTML = '';

        requestDays.forEach(day => {
            const dayCard = document.createElement('div');
            dayCard.className = 'request-time-day';
            const heading = document.createElement('h3');
            heading.textContent = day;
            dayCard.appendChild(heading);

            requestSlots.forEach(slot => {
                const index = requestPreferredTimes.findIndex(time => time.day === day && time.slot === slot.value);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'request-time-slot' + (index >= 0 ? ' priority-' + (index + 1) : '');
                button.setAttribute('aria-pressed', index >= 0 ? 'true' : 'false');
                const rank = ['1st', '2nd', '3rd'][index];
                button.innerHTML = slot.label + (index >= 0 ? '<small>' + rank + ' Priority</small>' : '');
                button.addEventListener('click', () => toggleRequestTime(day, slot.value));
                dayCard.appendChild(button);
            });
            requestTimeGrid.appendChild(dayCard);
        });

        requestTimesHidden.value = JSON.stringify(requestPreferredTimes);
        if (requestTimeCount) {
            if (!requestPreferredTimes.length) {
                requestTimeCount.textContent = '0 of 3 preferred times selected';
            } else {
                requestTimeCount.innerHTML = '<b>' + requestPreferredTimes.length + ' of 3 preferred times selected</b><br>' +
                    requestPreferredTimes.map((time, index) => {
                        const slot = requestSlots.find(item => item.value === time.slot);
                        return ['1st', '2nd', '3rd'][index] + ' priority: ' + time.day + ' · ' + slot.label;
                    }).join('<br>');
            }
        }
    }

    function toggleRequestTime(day, slot) {
        const index = requestPreferredTimes.findIndex(time => time.day === day && time.slot === slot);
        if (index >= 0) {
            requestPreferredTimes.splice(index, 1);
        } else {
            if (requestPreferredTimes.length >= 3) {
                alert('You have selected all three preferred times. Remove one first to choose another.');
                return;
            }
            requestPreferredTimes.push({ day: day, slot: slot });
        }
        updateRequestTimes();
    }

    if (requestClearTimesButton) {
        requestClearTimesButton.addEventListener('click', () => {
            requestPreferredTimes = [];
            updateRequestTimes();
        });
    }

    function updateRequestTimesVisibility() {
        if (!requestTypeSelect || !requestTimesSection) return;

        const showTimes = requestTypeSelect.value === 'Preferred time change';
        requestTimesSection.style.display = showTimes ? 'block' : 'none';

        if (!showTimes) {
            requestPreferredTimes = [];
            updateRequestTimes();
        }
    }

    if (requestTypeSelect) {
        requestTypeSelect.addEventListener('change', updateRequestTimesVisibility);
    }

    if (requestChangeForm) {
        requestChangeForm.addEventListener('submit', event => {
            if (
                requestTypeSelect &&
                requestTypeSelect.value === 'Preferred time change' &&
                requestPreferredTimes.length !== 3
            ) {
                event.preventDefault();
                alert('Please select exactly three new preferred teaching times.');
            }
        });
    }

    updateRequestTimes();
    updateRequestTimesVisibility();
})();

/* First-time requirements form (shown only before submission). */
(function () {
    /* Preferred teaching times: colour-coded priority grid */
    const mainTimeGrid = document.getElementById('mainTimeGrid');
    const mainTimeStatus = document.getElementById('mainTimeStatus');
    const hiddenTimes = document.getElementById('preferred_times');

    if (!mainTimeGrid || !mainTimeStatus || !hiddenTimes) return;
    const mainTimeDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const mainTimeSlots = [
        { value: 'morning', label: '08:00–12:00' },
        { value: 'afternoon', label: '12:00–16:00' }
    ];

    let preferredTimes = [];
    try {
        const initiallySavedTimes = JSON.parse(hiddenTimes.value || '[]');
        if (Array.isArray(initiallySavedTimes)) {
            preferredTimes = initiallySavedTimes.filter(time =>
                time && mainTimeDays.includes(time.day) &&
                mainTimeSlots.some(slot => slot.value === time.slot)
            ).slice(0, 3);
        }
    } catch (error) {
        preferredTimes = [];
    }

    function updateMainPreferredTimes() {
        mainTimeGrid.innerHTML = '';

        mainTimeDays.forEach(day => {
            const dayCard = document.createElement('div');
            dayCard.className = 'main-time-day';

            const heading = document.createElement('h3');
            heading.textContent = day;
            dayCard.appendChild(heading);

            mainTimeSlots.forEach(slot => {
                const index = preferredTimes.findIndex(time =>
                    time.day === day && time.slot === slot.value
                );

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'main-time-slot' +
                    (index >= 0 ? ' priority-' + (index + 1) : '');
                button.setAttribute('aria-pressed', index >= 0 ? 'true' : 'false');
                button.innerHTML = slot.label + (index >= 0
                    ? '<small>' + ['1st', '2nd', '3rd'][index] + ' Priority</small>'
                    : '');
                button.addEventListener('click', () => toggleMainPreferredTime(day, slot.value));
                dayCard.appendChild(button);
            });

            mainTimeGrid.appendChild(dayCard);
        });

        hiddenTimes.value = JSON.stringify(preferredTimes);

        if (preferredTimes.length === 0) {
            mainTimeStatus.textContent = '0 of 3 preferred times selected';
        } else {
            mainTimeStatus.innerHTML = '<b>' + preferredTimes.length +
                ' of 3 preferred times selected</b><br>' +
                preferredTimes.map((time, index) => {
                    const slot = mainTimeSlots.find(item => item.value === time.slot);
                    return ['1st', '2nd', '3rd'][index] + ' priority: ' +
                        time.day + ' · ' + slot.label;
                }).join('<br>');
        }
    }

    function toggleMainPreferredTime(day, slot) {
        const index = preferredTimes.findIndex(time =>
            time.day === day && time.slot === slot
        );

        if (index >= 0) {
            preferredTimes.splice(index, 1);
        } else {
            if (preferredTimes.length >= 3) {
                alert('You have selected all three preferred times. Remove one first to choose another.');
                return;
            }
            preferredTimes.push({ day: day, slot: slot });
        }

        updateMainPreferredTimes();
    }

    updateMainPreferredTimes();

    /* Equipment quantity fields */
    const quantityContainer =
        document.getElementById('equipmentQuantities');

    function updateEquipmentQuantities() {

        quantityContainer.innerHTML = '';

        document.querySelectorAll(
            'input[name="equipment[]"]:checked'
        ).forEach(input => {

            const row = document.createElement('div');
            row.className = 'quantity-row';

            const label = document.createElement('label');
            label.textContent = input.value + ' quantity';

            const quantity = document.createElement('input');
            quantity.type = 'number';
            quantity.min = '1';
            quantity.max = '100';
            quantity.name =
                'equipment_quantities[' + input.value + ']';
            quantity.value = '1';

            row.appendChild(label);
            row.appendChild(quantity);
            quantityContainer.appendChild(row);
        });
    }

    document.querySelectorAll(
        'input[name="equipment[]"]'
    ).forEach(input => {
        input.addEventListener('change', updateEquipmentQuantities);
    });

    updateEquipmentQuantities();

})();
