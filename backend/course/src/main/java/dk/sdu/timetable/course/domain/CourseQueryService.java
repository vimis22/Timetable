package dk.sdu.timetable.course.domain;

import dk.sdu.timetable.api.model.CourseOfferingRef;
import dk.sdu.timetable.api.model.CourseRef;
import dk.sdu.timetable.api.model.CourseTypeRef;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SemesterRef;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.course.data.CourseOfferingRepository;
import dk.sdu.timetable.course.data.CourseRepository;
import dk.sdu.timetable.course.data.CourseTypeRepository;
import dk.sdu.timetable.course.data.SemesterRepository;
import dk.sdu.timetable.course.data.TeachesRepository;
import java.util.List;
import java.util.Optional;

/**
 * Read access to courses, semesters and offerings for other modules.
 */
public final class CourseQueryService implements CourseQuery {

    private final CourseRepository courses;
    private final CourseTypeRepository types;
    private final SemesterRepository semesters;
    private final CourseOfferingRepository offerings;
    private final TeachesRepository teaches;

    public CourseQueryService(CourseRepository courses, CourseTypeRepository types, SemesterRepository semesters,
                              CourseOfferingRepository offerings, TeachesRepository teaches) {
        this.courses = courses;
        this.types = types;
        this.semesters = semesters;
        this.offerings = offerings;
        this.teaches = teaches;
    }

    @Override
    public List<CourseTypeRef> getAllCourseTypes() {
        return types.getAllCourseTypes().stream().map(t -> new CourseTypeRef(t.id(), t.name())).toList();
    }

    @Override
    public Optional<CourseRef> getCourseById(int courseId) {
        return courses.getCourseById(courseId).map(CourseQueryService::toRef);
    }

    @Override
    public Optional<CourseOfferingRef> getCourseOfferingById(int courseOfferingId) {
        return offerings.getCourseOfferingById(courseOfferingId).map(this::toRef);
    }

    @Override
    public Optional<SemesterRef> getSemesterByCode(SemesterCode code) {
        return semesters.getSemesterByCode(code).map(CourseQueryService::toRef);
    }

    @Override
    public List<CourseOfferingRef> getCourseOfferingBySemesterCode(SemesterCode code) {
        return semesters.getSemesterByCode(code)
                .map(semester -> offerings.getCourseOfferingBySemesterIdAndIsMuted(semester.id(), false))
                .orElse(List.of()).stream().map(this::toRef).toList();
    }

    @Override
    public List<CourseOfferingRef> getCourseOfferingByTeacherIdAndSemesterCode(int teacherId, SemesterCode code) {
        return semesters.getSemesterByCode(code)
                .map(semester -> teaches.getTeachesByTeacherIdAndSemesterId(teacherId, semester.id()))
                .orElse(List.of()).stream()
                .flatMap(t -> offerings.getCourseOfferingById(t.courseOfferingId()).stream())
                .map(this::toRef).toList();
    }

    @Override
    public List<Integer> getTeachesByCourseOfferingId(int courseOfferingId) {
        return teaches.getTeachesByCourseOfferingId(courseOfferingId).stream().map(Teaches::teacherId).toList();
    }

    @Override
    public boolean existsTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        return teaches.existsTeachesByTeacherIdAndCourseOfferingId(teacherId, courseOfferingId);
    }

    @Override
    public List<CourseTypeRef> getHasTypeByCourseId(int courseId) {
        return types.getCourseTypeByCourseId(courseId).stream().map(t -> new CourseTypeRef(t.id(), t.name())).toList();
    }

    private CourseOfferingRef toRef(CourseOffering offering) {
        Course course = courses.getCourseById(offering.courseId()).orElseThrow();
        Semester semester = semesters.getSemesterById(offering.semesterId()).orElseThrow();
        return new CourseOfferingRef(offering.id(), course.id(), course.code(), course.name(), semester.id(),
                semester.code(), offering.studentCount(), offering.muted());
    }

    private static CourseRef toRef(Course course) {
        return new CourseRef(course.id(), course.code(), course.name(), course.department(), course.ects());
    }

    private static SemesterRef toRef(Semester s) {
        return new SemesterRef(s.id(), s.code(), s.term(), s.year(), s.startDate(), s.endDate(),
                s.requirementsDeadline(), s.scheduleStatus().name());
    }
}
