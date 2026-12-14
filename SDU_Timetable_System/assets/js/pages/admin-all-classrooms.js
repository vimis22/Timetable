/* All Classrooms: building/search filter and the per-classroom occupancy timetable modal. */
(function () {
    const buildingFilter = document.getElementById('buildingFilter');
    const searchInput = document.getElementById('classroomSearch');
    const classroomGrid = document.getElementById('classroomGrid');
    const resultsInfo = document.getElementById('classroomResultsInfo');
    const noResults = document.getElementById('noClassroomsMessage');
    if (!buildingFilter || !searchInput || !classroomGrid) return;

    const classroomButtons = Array.from(classroomGrid.querySelectorAll('.classroom-button'));
    function filterClassrooms() {
        const selectedBuilding = buildingFilter.value.trim().toLowerCase();
        const searchTerm = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;
        classroomButtons.forEach(function (button) {
            const building = (button.dataset.building || '').toLowerCase();
            const searchData = (button.dataset.search || '').toLowerCase();
            // When searching, search across every building and ignore the selected building.
            // The building dropdown filters the list only when the search box is empty.
            const show = searchTerm !== ''
                      ? searchData.includes(searchTerm)
                      : (selectedBuilding === '' || building === selectedBuilding);
            button.hidden = !show;
            if (show) visibleCount++;
        });
        resultsInfo.textContent = visibleCount + (visibleCount === 1 ? ' classroom found' : ' classrooms found');
        noResults.hidden = visibleCount !== 0;
    }
    buildingFilter.addEventListener('change', filterClassrooms);
    searchInput.addEventListener('input', filterClassrooms);
    const occupancyModal = document.getElementById('classroomOccupancyModal');
    const closeOccupancyButton = document.getElementById('closeOccupancyModal');
    const occupancyTitle = document.getElementById('occupancyModalTitle');
    const occupancySubtitle = document.getElementById('occupancyModalSubtitle');
    const occupancySemester = document.getElementById('occupancySemester');
    const occupancyGrid = document.getElementById('occupancyGrid');
    const occupiedHoursValue = document.getElementById('occupiedHoursValue');
    const availableHoursValue = document.getElementById('availableHoursValue');
    const occupancyPercentValue = document.getElementById('occupancyPercentValue');
    let allocationData = [];
    try {
        const allocationDataElement = document.getElementById('classroomAllocationData');
        allocationData = allocationDataElement ? JSON.parse(allocationDataElement.textContent || '[]') : [];
    } catch (error) {
        allocationData = [];
    }

    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const slots = [
        { value: 'morning', label: '08:00–12:00' },
        { value: 'afternoon', label: '12:00–16:00' }
    ];
    let selectedClassroomId = null;

    function renderOccupancyTimetable() {
        if (!occupancyGrid || selectedClassroomId === null) return;
        const semester = occupancySemester ? occupancySemester.value : '';
        const roomAllocations = allocationData.filter(function (item) {
            return String(item.classroom_id) === String(selectedClassroomId)
                && String(item.semester || '').toLowerCase() === semester.toLowerCase();
        });

        occupancyGrid.innerHTML = '';
        let occupiedSlots = 0;
        days.forEach(function (day) {
            const dayColumn = document.createElement('div');
            dayColumn.className = 'occupancy-day';
            const heading = document.createElement('h3');
            heading.textContent = day;
            dayColumn.appendChild(heading);

            slots.forEach(function (slot) {
                const allocation = roomAllocations.find(function (item) {
                    return item.day === day && item.slot === slot.value;
                });
                const slotBox = document.createElement('div');
                slotBox.className = 'occupancy-slot ' + (allocation ? 'occupied' : 'available');

                const time = document.createElement('div');
                time.className = 'slot-time';
                time.textContent = slot.label;
                slotBox.appendChild(time);

                if (allocation) {
                    occupiedSlots++;
                    const code = document.createElement('div');
                    code.className = 'slot-course';
                    code.textContent = allocation.course_code || 'Course allocated';
                    slotBox.appendChild(code);
                    if (allocation.course_name) {
                        const name = document.createElement('div');
                        name.className = 'slot-course-name';
                        name.textContent = allocation.course_name;
                        slotBox.appendChild(name);
                    }
                    if (allocation.lecturer_name) {
                        const lecturer = document.createElement('div');
                        lecturer.className = 'slot-lecturer';
                        lecturer.textContent = allocation.lecturer_name;
                        slotBox.appendChild(lecturer);
                    }
                } else {
                    const available = document.createElement('div');
                    available.textContent = 'Available';
                    slotBox.appendChild(available);
                }
                dayColumn.appendChild(slotBox);
            });
            occupancyGrid.appendChild(dayColumn);
        });

        const occupiedHours = occupiedSlots * 4;
        const totalHours = 40;
        occupiedHoursValue.textContent = occupiedHours + ' / ' + totalHours;
        availableHoursValue.textContent = String(totalHours - occupiedHours);
        occupancyPercentValue.textContent = Math.round(occupiedHours / totalHours * 100) + '%';
    }

    function openOccupancyModal(button) {
        selectedClassroomId = button.dataset.classroomId;
        const roomNumber = button.dataset.roomNumber || 'Classroom';
        const building = button.dataset.building || '';
        occupancyTitle.textContent = 'Classroom ' + roomNumber;
        occupancySubtitle.textContent = building ? building + ' · Classroom occupancy timetable' : 'Classroom occupancy timetable';
        renderOccupancyTimetable();
        occupancyModal.classList.add('open');
        document.body.style.overflow = 'hidden';
        closeOccupancyButton.focus();
    }

    function closeOccupancyModal() {
        occupancyModal.classList.remove('open');
        document.body.style.overflow = '';
    }

    classroomButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            openOccupancyModal(button);
        });
    });
    if (closeOccupancyButton) closeOccupancyButton.addEventListener('click', closeOccupancyModal);
    if (occupancyModal) {
        occupancyModal.addEventListener('click', function (event) {
            if (event.target === occupancyModal) closeOccupancyModal();
        });
    }
    if (occupancySemester) occupancySemester.addEventListener('change', renderOccupancyTimetable);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && occupancyModal && occupancyModal.classList.contains('open')) closeOccupancyModal();
    });
    filterClassrooms();
})();
