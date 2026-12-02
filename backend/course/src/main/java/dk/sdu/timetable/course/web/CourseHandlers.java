package dk.sdu.timetable.course.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.query.RequirementQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.course.data.CourseOfferingRepository;
import dk.sdu.timetable.course.data.CourseRepository;
import dk.sdu.timetable.course.data.SemesterRepository;
import dk.sdu.timetable.course.data.TeachesRepository;
import dk.sdu.timetable.course.domain.Course;
import dk.sdu.timetable.course.domain.CourseInfo;
import dk.sdu.timetable.course.domain.CourseOffering;
import dk.sdu.timetable.course.domain.CourseService;
import dk.sdu.timetable.course.domain.Semester;
import dk.sdu.timetable.course.domain.SemesterInfo;
import dk.sdu.timetable.course.domain.SemesterService;
import dk.sdu.timetable.course.domain.TeachingService;
import java.time.LocalDate;
import java.util.HashSet;
import java.util.List;
import java.util.Optional;
import java.util.function.Supplier;

/**
 * HTTP endpoints of the course module (/api/course/...).
 * Reads come straight from the repositories; every change goes through a service (where the rules are).
 */
public final class CourseHandlers {

    // ---- JSON shapes used by the React frontend
    record LecturerView(int id, String fullName, String username, String email) {
    }

    record OfferingView(int courseId, String code, String name, String department, Double credits,
                        String semester, boolean muted, LecturerView lecturer) {
    }

    record CatalogView(int id, String code, String name, String department, Double credits) {
    }

    record MyCourseView(int courseId, String code, String name, String semester, boolean requirementsSubmitted) {
    }

    record NewCourseBody(String code, String name, String department, Double credits, String semester) {
    }

    record SetupBody(String semester, List<Integer> offeredCourseIds) {
    }

    record AssignBody(int courseId, int lecturerId, String semester) {
    }

    record MuteBody(int courseId, String semester, boolean muted) {
    }

    private final CourseService courseService;
    private final SemesterService semesterService;
    private final TeachingService teachingService;
    private final CourseRepository courses;
    private final SemesterRepository semesters;
    private final CourseOfferingRepository offerings;
    private final TeachesRepository teaches;
    private final Supplier<Optional<UserDirectory>> users;
    private final Supplier<Optional<RequirementQuery>> requirements;

    public CourseHandlers(CourseService courseService, SemesterService semesterService, TeachingService teachingService,
                          CourseRepository courses, SemesterRepository semesters, CourseOfferingRepository offerings,
                          TeachesRepository teaches, Supplier<Optional<UserDirectory>> users,
                          Supplier<Optional<RequirementQuery>> requirements) {
        this.courseService = courseService;
        this.semesterService = semesterService;
        this.teachingService = teachingService;
        this.courses = courses;
        this.semesters = semesters;
        this.offerings = offerings;
        this.teaches = teaches;
        this.users = users;
        this.requirements = requirements;
    }

    public void register(Router router) {
        Access admin = Access.roles(Role.ADMIN);
        Access adminOrPlanner = Access.roles(Role.ADMIN, Role.PLANNER);
        Access teacher = Access.roles(Role.TEACHER);

        // Admin
        router.post("/courses", admin, this::addCourse);
        router.get("/courses", adminOrPlanner, request -> courses.getAllCourses().stream().map(CourseHandlers::toCatalog).toList());
        router.delete("/courses/{id}", admin, request -> {
            courseService.deleteCourseById(Integer.parseInt(request.pathParam("id")));
            return Response.noContent();
        });
        router.get("/semesters", adminOrPlanner, request -> semesters.getAllSemesters().stream().map(Semester::code).toList());
        router.post("/semesters/setup", admin, this::setUpSemester);
        router.get("/offerings", adminOrPlanner, this::listOfferings);
        router.put("/offerings/muted", admin, this::setMuted);
        router.post("/assignments", admin, this::assignTeacher);

        // Teacher
        router.get("/mine/semesters", teacher, request -> semesters.getAllSemesters().stream()
                .filter(s -> !teaches.getTeachesByTeacherIdAndSemesterId(request.user().id(), s.id()).isEmpty())
                .map(Semester::code).toList());
        router.get("/mine", teacher, this::myCourses);
    }

    private Object addCourse(Request request) {
        NewCourseBody body = request.body(NewCourseBody.class);
        Semester semester = semesterFor(body.semester());
        String code = body.code() == null ? "" : body.code().trim().toUpperCase();
        Course course = courses.getCourseByCode(code).orElse(null);
        if (course == null) {
            course = courseService.createCourse(new CourseInfo(code, body.name(), body.department(), body.credits()));
        } else if (!course.name().equals(body.name().trim()) || !course.department().equals(body.department().trim())) {
            throw HttpException.conflict("This course code already exists with different course details. "
                    + "Please use the existing details or choose another course code.");
        }
        semesterService.createCourseOfferingByCourseIdAndSemesterId(course.id(), semester.id());
        return Response.created(toCatalog(course));
    }

    private Object setUpSemester(Request request) {
        SetupBody body = request.body(SetupBody.class);
        SemesterCode code = SemesterCode.of(body.semester());
        if (code.ordinal() <= currentSemester().ordinal()) {
            throw HttpException.badRequest("Choose an upcoming semester only. Current or past semesters cannot be selected.");
        }
        semesterService.createCourseOfferingBySemesterIdAndCourseIds(semesterFor(body.semester()).id(),
                new HashSet<>(body.offeredCourseIds()));
        return Response.noContent();
    }

    private Object listOfferings(Request request) {
        Optional<Semester> semester = semesters.getSemesterByCode(SemesterCode.of(request.query("semester").orElse(null)));
        boolean muted = request.query("muted").map(Boolean::parseBoolean).orElse(false);
        if (semester.isEmpty()) return List.of();
        return offerings.getCourseOfferingBySemesterIdAndIsMuted(semester.get().id(), muted).stream()
                .map(offering -> toView(offering, semester.get())).toList();
    }

    private Object setMuted(Request request) {
        MuteBody body = request.body(MuteBody.class);
        CourseOffering offering = offering(body.courseId(), body.semester());
        if (body.muted()) semesterService.muteCourseOfferingById(offering.id());
        else semesterService.unmuteCourseOfferingById(offering.id());
        return Response.noContent();
    }

    private Object assignTeacher(Request request) {
        AssignBody body = request.body(AssignBody.class);
        teachingService.createTeachesByTeacherIdAndCourseOfferingId(body.lecturerId(), offering(body.courseId(), body.semester()).id());
        return Response.noContent();
    }

    private Object myCourses(Request request) {
        int teacherId = request.user().id();
        Optional<Semester> semester = semesters.getSemesterByCode(SemesterCode.of(request.query("semester").orElse(null)));
        if (semester.isEmpty()) return List.of();
        return teaches.getTeachesByTeacherIdAndSemesterId(teacherId, semester.get().id()).stream()
                .flatMap(t -> offerings.getCourseOfferingById(t.courseOfferingId()).stream())
                .map(offering -> {
                    Course course = courses.getCourseById(offering.courseId()).orElseThrow();
                    boolean submitted = requirements.get()
                            .map(q -> q.getRequirementByCourseOfferingId(offering.id()).stream().anyMatch(r -> r.teacherId() == teacherId))
                            .orElse(false);
                    return new MyCourseView(course.id(), course.code(), course.name(), semester.get().code(), submitted);
                })
                .sorted((a, b) -> a.code().compareTo(b.code()))
                .toList();
    }

    // ---- helpers

    private CourseOffering offering(int courseId, String semesterCode) {
        Semester semester = semesters.getSemesterByCode(SemesterCode.of(semesterCode))
                .orElseThrow(() -> HttpException.notFound("Semester not found."));
        return offerings.getCourseOfferingByCourseIdAndSemesterId(courseId, semester.id())
                .orElseThrow(() -> HttpException.notFound("The course is not offered in " + semesterCode + "."));
    }

    /** Finds the semester, or creates it with default dates the first time it is used. */
    private Semester semesterFor(String value) {
        SemesterCode code = SemesterCode.of(value);
        return semesters.getSemesterByCode(code).orElseGet(() -> {
            boolean autumn = code.term().equals("Autumn");
            LocalDate start = autumn ? LocalDate.of(code.year(), 9, 1) : LocalDate.of(code.year(), 2, 1);
            LocalDate end = autumn ? LocalDate.of(code.year(), 12, 20) : LocalDate.of(code.year(), 6, 20);
            return semesterService.createSemester(new SemesterInfo(code.term(), code.year(), start, end, null));
        });
    }

    private OfferingView toView(CourseOffering offering, Semester semester) {
        Course course = courses.getCourseById(offering.courseId()).orElseThrow();
        LecturerView lecturer = teaches.getTeachesByCourseOfferingId(offering.id()).stream().findFirst()
                .flatMap(t -> users.get().flatMap(directory -> directory.getUserById(t.teacherId())))
                .map(CourseHandlers::toLecturer).orElse(null);
        return new OfferingView(course.id(), course.code(), course.name(), course.department(), course.ects(),
                semester.code(), offering.muted(), lecturer);
    }

    private static LecturerView toLecturer(UserRef user) {
        return new LecturerView(user.id(), user.fullName(), user.username(), user.email());
    }

    private static CatalogView toCatalog(Course course) {
        return new CatalogView(course.id(), course.code(), course.name(), course.department(), course.ects());
    }

    /** August onwards counts as the autumn semester. */
    private static SemesterCode currentSemester() {
        LocalDate today = LocalDate.now();
        return SemesterCode.of(today.getMonthValue() >= 8 ? "Autumn" : "Winter", today.getYear());
    }
}
