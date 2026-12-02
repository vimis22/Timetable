package dk.sdu.timetable.systemlog;

import dk.sdu.timetable.api.event.ChangeRequestDecided;
import dk.sdu.timetable.api.event.ChangeRequestSubmitted;
import dk.sdu.timetable.api.event.CourseOfferingCreated;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.event.RequirementsSubmitted;
import dk.sdu.timetable.api.event.SchedulePublished;
import dk.sdu.timetable.api.event.SessionCancelled;
import dk.sdu.timetable.api.event.SessionMoved;
import dk.sdu.timetable.api.event.TeacherAbsenceRegistered;
import dk.sdu.timetable.api.event.TeacherAssigned;
import dk.sdu.timetable.systemlog.data.LogEntryRepository;
import dk.sdu.timetable.systemlog.domain.LogEntryInfo;

/**
 * Subscribes to domain events and stores them in the log (the history of the system).
 */
final class AuditListener {

    private final LogEntryRepository repository;

    AuditListener(LogEntryRepository repository) {
        this.repository = repository;
    }

    void subscribe(EventBus events) {
        events.subscribe(CourseOfferingCreated.class, e -> save("COURSE_OFFERING_CREATED", "course_offering", e.courseOfferingId(), null));
        events.subscribe(TeacherAssigned.class, e -> save("TEACHER_ASSIGNED", "course_offering", e.courseOfferingId(), "teacher " + e.teacherId()));
        events.subscribe(RequirementsSubmitted.class, e -> save("REQUIREMENT_SUBMITTED", "requirement", e.requirementId(), "teacher " + e.teacherId()));
        events.subscribe(ChangeRequestSubmitted.class, e -> save("CHANGE_REQUEST_SUBMITTED", "change_request", e.changeRequestId(), "teacher " + e.teacherId()));
        events.subscribe(ChangeRequestDecided.class, e -> save("CHANGE_REQUEST_DECIDED", "change_request", e.changeRequestId(), e.status().name()));
        events.subscribe(TeacherAbsenceRegistered.class, e -> save("TEACHER_ABSENCE_REGISTERED", "teacher_absence", e.teacherAbsenceId(), "teacher " + e.teacherId()));
        events.subscribe(SessionMoved.class, e -> save("SESSION_MOVED", "session", e.sessionId(), null));
        events.subscribe(SessionCancelled.class, e -> save("SESSION_CANCELLED", "session", e.sessionId(), null));
        events.subscribe(SchedulePublished.class, e -> save("SCHEDULE_PUBLISHED", "semester", null, e.semesterCode()));
    }

    private void save(String action, String entityType, Integer entityId, String details) {
        repository.createLogEntry(new LogEntryInfo(null, action, entityType, entityId, details));
    }
}
