package dk.sdu.timetable.course.domain;

import dk.sdu.timetable.api.event.CourseOfferingCreated;
import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.course.data.CourseOfferingRepository;
import dk.sdu.timetable.course.data.CourseRepository;
import dk.sdu.timetable.course.data.SemesterRepository;
import java.time.LocalDateTime;
import java.util.Set;

/**
 * Semester and course offering rules.
 */
public final class DefaultSemesterService implements SemesterService {

    private final SemesterRepository semesters;
    private final CourseOfferingRepository offerings;
    private final CourseRepository courses;
    private final EventBus events;

    public DefaultSemesterService(SemesterRepository semesters, CourseOfferingRepository offerings,
                                  CourseRepository courses, EventBus events) {
        this.semesters = semesters;
        this.offerings = offerings;
        this.courses = courses;
        this.events = events;
    }

    @Override
    public Semester createSemester(SemesterInfo info) {
        SemesterCode code = SemesterCode.of(info.term(), info.year());
        if (semesters.getSemesterByCode(code).isPresent()) {
            throw HttpException.conflict("The semester " + code + " already exists.");
        }
        if (info.startDate() != null && info.endDate() != null && !info.endDate().isAfter(info.startDate())) {
            throw HttpException.badRequest("The semester must end after it starts.");
        }
        return semesters.createSemester(info);
    }

    @Override
    public CourseOffering createCourseOfferingByCourseIdAndSemesterId(int courseId, int semesterId) {
        Course course = courses.getCourseById(courseId).orElseThrow(() -> HttpException.notFound("Course not found."));
        Semester semester = findSemester(semesterId);
        if (offerings.getCourseOfferingByCourseIdAndSemesterId(courseId, semesterId).isPresent()) {
            throw HttpException.conflict(course.code() + " is already listed for " + semester.code() + ".");
        }
        CourseOffering offering = offerings.createCourseOffering(new CourseOfferingInfo(courseId, semesterId, null));
        events.publish(new CourseOfferingCreated(offering.id(), LocalDateTime.now()));
        return offering;
    }

    /** Every catalog course gets an offering; the ones not chosen are muted. */
    @Override
    public void createCourseOfferingBySemesterIdAndCourseIds(int semesterId, Set<Integer> courseIds) {
        findSemester(semesterId);
        for (Course course : courses.getAllCourses()) {
            boolean offered = courseIds.contains(course.id());
            var existing = offerings.getCourseOfferingByCourseIdAndSemesterId(course.id(), semesterId);
            if (existing.isPresent()) {
                offerings.updateCourseOfferingIsMutedById(existing.get().id(), !offered);
            } else {
                CourseOffering offering = offerings.createCourseOffering(new CourseOfferingInfo(course.id(), semesterId, null));
                if (!offered) offerings.updateCourseOfferingIsMutedById(offering.id(), true);
                events.publish(new CourseOfferingCreated(offering.id(), LocalDateTime.now()));
            }
        }
    }

    @Override
    public void updateSemesterById(int semesterId, SemesterInfo info) {
        findSemester(semesterId);
        semesters.updateSemesterById(semesterId, info);
    }

    @Override
    public void updateCourseOfferingById(int courseOfferingId, CourseOfferingInfo info) {
        findOffering(courseOfferingId);
        if (info.studentCount() != null && info.studentCount() < 0) {
            throw HttpException.badRequest("The student count cannot be negative.");
        }
        offerings.updateCourseOfferingById(courseOfferingId, info);
    }

    @Override
    public void muteCourseOfferingById(int courseOfferingId) {
        findOffering(courseOfferingId);
        offerings.updateCourseOfferingIsMutedById(courseOfferingId, true);
    }

    @Override
    public void unmuteCourseOfferingById(int courseOfferingId) {
        findOffering(courseOfferingId);
        offerings.updateCourseOfferingIsMutedById(courseOfferingId, false);
    }

    private Semester findSemester(int semesterId) {
        return semesters.getSemesterById(semesterId).orElseThrow(() -> HttpException.notFound("Semester not found."));
    }

    private CourseOffering findOffering(int courseOfferingId) {
        return offerings.getCourseOfferingById(courseOfferingId)
                .orElseThrow(() -> HttpException.notFound("Course offering not found."));
    }
}
