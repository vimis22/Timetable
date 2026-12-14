/* All Courses: course details popup (view/edit, mute, delete), filters/search and lecturer assignment modal. */
const selectedSemester = document.querySelector('[data-selected-semester]').dataset.selectedSemester;
// Course details popup and offering controls.
const courseDetailsModal = document.getElementById('courseDetailsModal');
let activeCourseDetails = null;
function openCourseDetails(row) {
    if (!row) return;
    try { activeCourseDetails = JSON.parse(row.dataset.courseDetails || '{}'); } catch (_) { return; }
    const c = activeCourseDetails;
    document.getElementById('courseDetailsTitle').textContent = c.course_code + ' — Course Details';
    const fields = [
        {label:'Course ID', value:c.course_id},
        {label:'Course Code', value:c.course_code, name:'course_code', required:true},
        {label:'Course Name', value:c.course_name, name:'course_name', required:true},
        {label:'Department', value:c.department, name:'department', type:'suggest', required:true},
        {label:'Academic Term', value:c.term_number, name:'term_number', type:'number'},
        {label:'Term Parity (calculated automatically)', value:c.term_parity},
        {label:'Course Type', value:c.course_type, name:'course_type', required:true},
        {label:'Credits', value:c.credits, name:'credits', type:'number', step:'0.5', required:true},
        {label:'Course Capacity (Students)', value:c.student_capacity},
        {label:'Semester Offering', value:c.semester},
        {label:'Assigned Lecturer', value:c.lecturer_name},
        {label:'Lecturer Username', value:c.lecturer_username},
        {label:'Lecturer Email', value:c.lecturer_email},
        {label:'Offering Status', value:c.muted ? 'Muted (not currently offered)' : 'Currently offered'}
    ];
    const grid = document.getElementById('courseDetailsGrid');
    grid.replaceChildren();
    fields.forEach(field => {
        const item = document.createElement('div'); item.className = 'course-detail-item';
        const labelEl = document.createElement('span'); labelEl.textContent = field.label;
        let valueEl;
        if (field.name) {
            if (field.type === 'suggest') {
                valueEl = document.createElement('input');
                valueEl.type = 'text';
                valueEl.setAttribute('list', 'courseDepartmentSuggestions');
                valueEl.setAttribute('autocomplete', 'off');
                valueEl.className = 'course-edit-input';
                valueEl.value = field.value == null ? '' : String(field.value);
            } else {
                valueEl = document.createElement('input');
                valueEl.type = field.type || 'text';
                if (field.step) valueEl.step = field.step;
                if (field.name === 'term_number') { valueEl.min = '1'; valueEl.max = '20'; }
                if (field.name === 'credits') { valueEl.min = '0.5'; valueEl.max = '30'; }
                valueEl.className = 'course-edit-input';
                valueEl.value = field.value == null ? '' : String(field.value);
            }
            valueEl.name = field.name;
            valueEl.required = Boolean(field.required);
            valueEl.disabled = true;
            valueEl.dataset.courseEditField = '1';
        } else {
            valueEl = document.createElement('strong');
            valueEl.textContent = field.value == null || field.value === '' ? '—' : String(field.value);
        }
        item.append(labelEl, valueEl); grid.appendChild(item);
    });
    document.getElementById('courseEditId').value = c.course_id;
    setCourseEditMode(false);

    // Classroom & Schedule: show every allocation recorded for this course/semester.
    const scheduleItem = document.createElement('div');
    scheduleItem.className = 'course-detail-item course-allocation-item';
    scheduleItem.style.gridColumn = '1 / -1';

    const scheduleLabel = document.createElement('span');
    scheduleLabel.textContent = 'Classroom & Schedule';
    scheduleItem.appendChild(scheduleLabel);

    const allocations = Array.isArray(c.allocations) ? c.allocations : [];
    if (allocations.length === 0) {
        const notAllocated = document.createElement('strong');
        notAllocated.textContent = 'Not allocated yet';
        scheduleItem.appendChild(notAllocated);
    } else {
        const allocationList = document.createElement('div');
        allocationList.className = 'course-allocation-list';

        allocations.forEach(allocation => {
            const allocationRow = document.createElement('div');
            allocationRow.className = 'course-allocation-row';

            const room = document.createElement('strong');
            room.textContent = allocation.room_number ? String(allocation.room_number) : 'Room not specified';

            const building = document.createElement('span');
            const buildingParts = [allocation.building_name, allocation.campus].filter(Boolean);
            building.textContent = buildingParts.length ? buildingParts.join(' · ') : 'Building not specified';

            const day = document.createElement('span');
            day.textContent = allocation.day || 'Day not specified';

            const time = document.createElement('span');
            const slotTimes = {
                morning: '08:00–12:00',
                afternoon: '12:00–16:00'
            };
            time.textContent = slotTimes[String(allocation.slot || '').toLowerCase()] || (allocation.slot || 'Time not specified');

            allocationRow.append(room, building, day, time);
            allocationList.appendChild(allocationRow);
        });
        scheduleItem.appendChild(allocationList);
    }
    grid.appendChild(scheduleItem);

    document.getElementById('courseActionId').value = c.course_id;
    document.getElementById('courseCapacityId').value = c.course_id;
    document.getElementById('courseCapacityInput').value = c.student_capacity == null ? '' : c.student_capacity;
    document.getElementById('courseDeleteId').value = c.course_id;
    document.getElementById('courseMuteAction').value = c.muted ? 'unmute_course' : 'mute_course';
    document.getElementById('courseMuteButton').textContent = c.muted ? 'Unmute' : 'Mute';
    courseDetailsModal.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeCourseDetails() { courseDetailsModal.classList.remove('open'); document.body.style.overflow = ''; }
function setCourseEditMode(editing) {
    document.querySelectorAll('#courseDetailsGrid [data-course-edit-field]').forEach(field => field.disabled = !editing);
    document.querySelectorAll('#courseDetailsGrid .course-detail-item').forEach(item => {
        if (item.querySelector('[data-course-edit-field]')) item.classList.toggle('editing', editing);
    });
    document.getElementById('courseEditActions').classList.toggle('visible', editing);
    document.getElementById('courseEditButtonWrap').style.display = editing ? 'none' : 'flex';
    document.getElementById('courseCapacityInput').disabled = editing;
    document.querySelectorAll('#courseMuteForm button, #courseDeleteForm button').forEach(button => button.disabled = editing);
}
document.getElementById('editCourseButton').addEventListener('click', () => setCourseEditMode(true));
document.getElementById('cancelCourseEdit').addEventListener('click', () => {
    if (activeCourseDetails) openCourseDetails(document.getElementById('course-row-' + activeCourseDetails.course_id));
});

function confirmCourseMute() {
    if (!activeCourseDetails) return false;
    const isMuted = activeCourseDetails.muted;
    return confirm((isMuted ? 'Restore ' : 'Mute ') + activeCourseDetails.course_code + (isMuted ? ' to the offered courses list?' : ' for ' + selectedSemester + '? It will remain stored and can be restored later.'));
}
function confirmCourseDelete() {
    if (!activeCourseDetails) return false;
    return confirm('Permanently delete ' + activeCourseDetails.course_code + ' from the course catalog? Its lecturer assignments, requirements, change requests, offerings, classroom requests, and classroom allocations will also be deleted. Lecturer accounts, classrooms, and other courses will remain. This cannot be undone.');
}
document.querySelectorAll('tr[data-course-details] [data-open-course]').forEach(button => button.addEventListener('click', () => openCourseDetails(button.closest('tr'))));
courseDetailsModal.addEventListener('click', event => { if (event.target === courseDetailsModal) closeCourseDetails(); });

// Course search suggestions: search within the currently selected semester.
const courseSearchInput = document.getElementById('courseSearchInput');
const courseSearchSuggestions = document.getElementById('courseSearchSuggestions');
const courseRows = Array.from(document.querySelectorAll('tbody tr[data-course-search]'));
const departmentFilter = document.getElementById('departmentFilter');
function applyDepartmentFilter() {
    if (!departmentFilter) return;
    const selectedDepartment = departmentFilter.value;
    courseRows.forEach(row => {
        row.hidden = selectedDepartment !== '' && row.dataset.courseDepartment !== selectedDepartment;
    });
}
if (departmentFilter) departmentFilter.addEventListener('change', () => { applyDepartmentFilter(); closeCourseSuggestions(); });
applyDepartmentFilter();
function closeCourseSuggestions() {
    if (courseSearchSuggestions) {
        courseSearchSuggestions.classList.remove('open');
        courseSearchSuggestions.innerHTML = '';
    }
}
function showCourseSuggestions() {
    if (!courseSearchInput || !courseSearchSuggestions) return;
    const query = courseSearchInput.value.trim().toLowerCase();
    courseSearchSuggestions.innerHTML = '';
    if (!query) {
        closeCourseSuggestions();
        return;
    }
    const selectedDepartment = departmentFilter ? departmentFilter.value : '';
    const matches = courseRows.filter(row => (selectedDepartment === '' || row.dataset.courseDepartment === selectedDepartment) && row.dataset.courseSearch.includes(query)).slice(0, 12);
    if (!matches.length) {
        const empty = document.createElement('div');
        empty.className = 'course-search-empty';
        empty.textContent = 'No courses match your search and selected department.';
        courseSearchSuggestions.appendChild(empty);
    } else {
        matches.forEach(row => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'course-suggestion';
            button.setAttribute('role', 'option');
            const code = row.querySelector('.course-code')?.textContent || '';
            const name = row.querySelector('.course-name')?.textContent || '';
            const strong = document.createElement('strong');
            strong.textContent = code;
            const span = document.createElement('span');
            span.textContent = name;
            button.append(strong, span);
            button.addEventListener('click', () => {
                closeCourseSuggestions();
                courseSearchInput.value = code + ' — ' + name;
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                row.classList.remove('course-row-highlight');
                void row.offsetWidth;
                row.classList.add('course-row-highlight');
                setTimeout(() => row.classList.remove('course-row-highlight'), 2300);
            });
            courseSearchSuggestions.appendChild(button);
        });
    }
    courseSearchSuggestions.classList.add('open');
}
if (courseSearchInput) {
    courseSearchInput.addEventListener('input', showCourseSuggestions);
    courseSearchInput.addEventListener('focus', showCourseSuggestions);
    courseSearchInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeCourseSuggestions();
        if (event.key === 'Enter') {
            const firstSuggestion = courseSearchSuggestions.querySelector('.course-suggestion');
            if (firstSuggestion) { event.preventDefault(); firstSuggestion.click(); }
        }
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('#courseSearchArea')) closeCourseSuggestions();
    });
}

const assignModal = document.getElementById('assignModal');
const lecturerSearch = document.getElementById('lecturerSearch');
let changingLecturer = false;
let activeCourseDepartment = '';
function openAssignModal(courseId, courseName, isChange = false) {
    changingLecturer = Boolean(isChange);
    const courseRow = document.getElementById('course-row-' + courseId);
    activeCourseDepartment = (courseRow?.dataset.courseDepartment || '').trim();
    document.getElementById('modalTitle').textContent = changingLecturer ? 'Change Lecturer' : 'Assign Lecturer';
    document.getElementById('modalCourseName').textContent = courseName;
    document.getElementById('lecturerModalHelp').innerHTML = changingLecturer
        ? 'Choose the replacement lecturer. Their name, username, and email will be fetched automatically from the lecturer account.'
        : 'Lecturers from this course’s department are listed below. Search by name, username, or email, then select <strong>Assign</strong>.';
    document.querySelectorAll('.modal-course-id').forEach(input => input.value = courseId);
    document.querySelectorAll('.lecturer-option form button').forEach(button => {
        button.textContent = changingLecturer ? 'Change to this lecturer' : 'Assign';
    });
    lecturerSearch.value = '';
    filterLecturers();
    assignModal.classList.add('open');
    document.body.style.overflow = 'hidden';
    lecturerSearch.focus();
}
// Explicit globals used by the Assign/Change buttons and popup forms.
window.openAssignModal = openAssignModal;

// Use data attributes and a normal event listener. This avoids HTML attribute
// quoting problems when course names contain quotation marks or apostrophes.
document.querySelectorAll('.js-open-lecturer-modal').forEach(button => {
    button.addEventListener('click', () => {
        const courseId = Number(button.dataset.courseId);
        const courseName = button.dataset.courseName || '';
        const isChange = button.dataset.change === '1';
        if (!Number.isInteger(courseId) || courseId <= 0) {
            alert('Could not identify this course. Please refresh the page and try again.');
            return;
        }
        openAssignModal(courseId, courseName, isChange);
    });
});

function confirmLecturerSelection(button) {
    const lecturerName = button.closest('.lecturer-option')?.querySelector('.lecturer-info strong')?.textContent || 'this lecturer';
    return confirm(changingLecturer
        ? 'Change the course lecturer to ' + lecturerName + ' for ' + selectedSemester + '?'
        : 'Assign this course to ' + lecturerName + ' for ' + selectedSemester + '?');
}
window.confirmLecturerSelection = confirmLecturerSelection;
function closeAssignModal() {
    assignModal.classList.remove('open');
    document.body.style.overflow = '';
}
window.closeAssignModal = closeAssignModal;
function filterLecturers() {
    const search = lecturerSearch.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.lecturer-option').forEach(option => {
        const sameDepartment = (option.dataset.department || '').trim() === activeCourseDepartment;
        const match = sameDepartment && option.dataset.search.includes(search);
        option.style.display = match ? 'flex' : 'none';
        if (match) shown++;
    });
    let noResults = document.getElementById('lecturerNoResults');
    if (!noResults) {
        noResults = document.createElement('div');
        noResults.id = 'lecturerNoResults';
        noResults.className = 'no-results';
        noResults.textContent = 'No lecturers match your search.';
        document.getElementById('lecturerList').appendChild(noResults);
    }
    noResults.style.display = shown ? 'none' : 'block';
}
lecturerSearch.addEventListener('input', filterLecturers);
assignModal.addEventListener('click', event => { if (event.target === assignModal) closeAssignModal(); });
document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeAssignModal(); closeCourseDetails(); } });
