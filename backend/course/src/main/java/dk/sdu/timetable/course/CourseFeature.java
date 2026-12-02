package dk.sdu.timetable.course;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.event.SchedulePublished;
import dk.sdu.timetable.api.event.ScheduleUnpublished;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RequirementQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.course.data.CourseOfferingRepository;
import dk.sdu.timetable.course.data.CourseRepository;
import dk.sdu.timetable.course.data.CourseTypeRepository;
import dk.sdu.timetable.course.data.JdbcCourseOfferingRepository;
import dk.sdu.timetable.course.data.JdbcCourseRepository;
import dk.sdu.timetable.course.data.JdbcCourseTypeRepository;
import dk.sdu.timetable.course.data.JdbcSemesterRepository;
import dk.sdu.timetable.course.data.JdbcTeachesRepository;
import dk.sdu.timetable.course.data.SemesterRepository;
import dk.sdu.timetable.course.data.TeachesRepository;
import dk.sdu.timetable.course.domain.CourseQueryService;
import dk.sdu.timetable.course.domain.DefaultCourseService;
import dk.sdu.timetable.course.domain.DefaultSemesterService;
import dk.sdu.timetable.course.domain.DefaultTeachingService;
import dk.sdu.timetable.course.domain.ScheduleStatus;
import dk.sdu.timetable.course.web.CourseHandlers;

/**
 * Entry point of the course module.
 */
public final class CourseFeature implements Feature {

    private CourseRepository courses;
    private CourseTypeRepository types;
    private SemesterRepository semesters;
    private CourseOfferingRepository offerings;
    private TeachesRepository teaches;

    @Override
    public String id() {
        return "course";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V200__course.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        courses = new JdbcCourseRepository(ctx.db());
        types = new JdbcCourseTypeRepository(ctx.db());
        semesters = new JdbcSemesterRepository(ctx.db());
        offerings = new JdbcCourseOfferingRepository(ctx.db());
        teaches = new JdbcTeachesRepository(ctx.db());
        ctx.publish(CourseQuery.class, new CourseQueryService(courses, types, semesters, offerings, teaches));
    }

    @Override
    public void start(FeatureContext ctx) {
        var courseService = new DefaultCourseService(courses, courseId -> semesters.getAllSemesters().stream()
                .anyMatch(s -> offerings.getCourseOfferingByCourseIdAndSemesterId(courseId, s.id()).isPresent()));
        var semesterService = new DefaultSemesterService(semesters, offerings, courses, ctx.events());
        var teachingService = new DefaultTeachingService(teaches, offerings, () -> ctx.find(UserDirectory.class), ctx.events());

        new CourseHandlers(courseService, semesterService, teachingService, courses, semesters, offerings, teaches,
                () -> ctx.find(UserDirectory.class), () -> ctx.find(RequirementQuery.class)).register(ctx.router());

        // The scheduling module publishes/unpublishes schedules; the semester table belongs to this module.
        ctx.events().subscribe(SchedulePublished.class, e -> setStatus(e.semesterCode(), ScheduleStatus.PUBLISHED));
        ctx.events().subscribe(ScheduleUnpublished.class, e -> setStatus(e.semesterCode(), ScheduleStatus.DRAFT));
    }

    @Override
    public void stop() {
    }

    private void setStatus(String code, ScheduleStatus status) {
        semesters.getSemesterByCode(SemesterCode.of(code))
                .ifPresent(semester -> semesters.updateSemesterScheduleStatusById(semester.id(), status));
    }
}
