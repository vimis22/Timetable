package dk.sdu.timetable.notifications.domain;

import dk.sdu.timetable.api.event.ChangeRequestDecided;
import dk.sdu.timetable.api.event.ChangeRequestSubmitted;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.event.SchedulePublished;
import dk.sdu.timetable.api.event.SessionCancelled;
import dk.sdu.timetable.api.event.SessionMoved;
import dk.sdu.timetable.api.event.TeacherAbsenceRegistered;
import dk.sdu.timetable.api.event.TeacherAssigned;
import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.notifications.data.NotificationRepository;
import java.util.List;
import java.util.Optional;
import java.util.function.Supplier;

/**
 * Turns domain events into notifications for the right users.
 */
public final class NotificationListener {

    private final NotificationRepository notifications;
    private final Supplier<Optional<UserDirectory>> users;
    private final Supplier<Optional<CourseQuery>> courses;

    public NotificationListener(NotificationRepository notifications, Supplier<Optional<UserDirectory>> users,
                                Supplier<Optional<CourseQuery>> courses) {
        this.notifications = notifications;
        this.users = users;
        this.courses = courses;
    }

    public void subscribe(EventBus events) {
        events.subscribe(TeacherAssigned.class, e -> notify(e.teacherId(), null, null, "New course",
                "You have been assigned to " + courseName(e.courseOfferingId()) + ".", "TEACHER_ASSIGNED"));
        events.subscribe(ChangeRequestSubmitted.class, e -> usersWithRole(Role.PLANNER).forEach(planner ->
                notify(planner.id(), e.changeRequestId(), null, "New change request",
                        "A teacher has sent a change request that needs review.", "CHANGE_REQUEST_SUBMITTED")));
        events.subscribe(ChangeRequestDecided.class, e -> {
            String word = e.status() == RequestStatus.APPROVED ? "approved" : "rejected";
            notify(e.teacherId(), e.changeRequestId(), null, "Change request " + word,
                    "Your change request has been " + word + ". See My Requests.", "CHANGE_REQUEST_DECIDED");
        });
        events.subscribe(SessionMoved.class, e -> notify(e.teacherId(), null, e.sessionId(), "Session moved",
                "One of your sessions has a new time or classroom.", "SESSION_MOVED"));
        events.subscribe(SessionCancelled.class, e -> notify(e.teacherId(), null, e.sessionId(), "Session cancelled",
                "One of your sessions has been cancelled.", "SESSION_CANCELLED"));
        events.subscribe(TeacherAbsenceRegistered.class, e -> usersWithRole(Role.PLANNER).forEach(planner ->
                notify(planner.id(), null, null, "Teacher absence",
                        "A teacher has registered an absence. Check the schedule for conflicts.", "TEACHER_ABSENT")));
        events.subscribe(SchedulePublished.class, e -> usersWithRole(Role.TEACHER).forEach(teacher ->
                notify(teacher.id(), null, null, "Schedule published",
                        "The schedule for " + e.semesterCode() + " has been published.", "SCHEDULE_PUBLISHED")));
    }

    private void notify(int userId, Integer changeRequestId, Integer sessionId, String title, String message, String type) {
        notifications.createNotification(new NotificationInfo(userId, changeRequestId, sessionId, title, message, type));
    }

    private List<UserRef> usersWithRole(Role role) {
        return users.get().map(directory -> directory.getUserByRole(role)).orElse(List.of());
    }

    private String courseName(int courseOfferingId) {
        return courses.get().flatMap(q -> q.getCourseOfferingById(courseOfferingId))
                .map(o -> o.courseCode() + " " + o.courseName() + " (" + o.semesterCode() + ")")
                .orElse("a course");
    }
}
