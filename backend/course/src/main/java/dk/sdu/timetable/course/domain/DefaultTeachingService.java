package dk.sdu.timetable.course.domain;

import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.event.TeacherAssigned;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.course.data.CourseOfferingRepository;
import dk.sdu.timetable.course.data.TeachesRepository;
import java.time.LocalDateTime;
import java.util.Optional;
import java.util.function.Supplier;

/**
 * Assigning teachers to course offerings.
 */
public final class DefaultTeachingService implements TeachingService {

    private final TeachesRepository teaches;
    private final CourseOfferingRepository offerings;
    private final Supplier<Optional<UserDirectory>> users;
    private final EventBus events;

    public DefaultTeachingService(TeachesRepository teaches, CourseOfferingRepository offerings,
                                  Supplier<Optional<UserDirectory>> users, EventBus events) {
        this.teaches = teaches;
        this.offerings = offerings;
        this.users = users;
        this.events = events;
    }

    @Override
    public void createTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        CourseOffering offering = offerings.getCourseOfferingById(courseOfferingId)
                .orElseThrow(() -> HttpException.notFound("Course offering not found."));
        if (offering.muted()) throw HttpException.badRequest("A muted course offering cannot get a teacher.");
        boolean isTeacher = users.get().flatMap(directory -> directory.getUserById(teacherId))
                .map(user -> user.role() == Role.TEACHER).orElse(false);
        if (!isTeacher) throw HttpException.badRequest("Please select a valid teacher.");
        if (!teaches.getTeachesByCourseOfferingId(courseOfferingId).isEmpty()) {
            throw HttpException.conflict("This course already has a teacher for the selected semester.");
        }
        teaches.createTeachesByTeacherIdAndCourseOfferingId(teacherId, courseOfferingId);
        events.publish(new TeacherAssigned(teacherId, courseOfferingId, LocalDateTime.now()));
    }

    @Override
    public void deleteTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        if (!teaches.existsTeachesByTeacherIdAndCourseOfferingId(teacherId, courseOfferingId)) {
            throw HttpException.notFound("This teacher is not assigned to the course offering.");
        }
        teaches.deleteTeachesByTeacherIdAndCourseOfferingId(teacherId, courseOfferingId);
    }
}
