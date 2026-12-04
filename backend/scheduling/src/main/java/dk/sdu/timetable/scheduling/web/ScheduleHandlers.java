package dk.sdu.timetable.scheduling.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.CourseOfferingRef;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SemesterRef;
import dk.sdu.timetable.api.model.SessionRef;
import dk.sdu.timetable.api.model.UserRef;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.scheduling.domain.ScheduleService;
import dk.sdu.timetable.scheduling.domain.SessionMoveInfo;
import dk.sdu.timetable.scheduling.domain.SessionSeriesInfo;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.time.LocalTime;
import java.util.Optional;
import java.util.function.Supplier;

/**
 * HTTP endpoints of the scheduling module (/api/scheduling/...).
 */
public final class ScheduleHandlers {

    /** validFrom/validTo may be left out: then the semester's dates are used. */
    record SeriesBody(int courseOfferingId, int courseTypeId, int classroomId, int teacherId, int weekday,
                      LocalTime startTime, LocalTime endTime, LocalDate validFrom, LocalDate validTo) {
    }

    record MoveBody(LocalDateTime startAt, LocalDateTime endAt, int classroomId, String reason) {
    }

    record ReasonBody(String reason) {
    }

    record SemesterBody(String semester) {
    }

    /** A session with readable names, for the planner's schedule page. */
    record SessionView(int id, int sessionSeriesId, int courseOfferingId, int courseTypeId, int teacherId,
                       String courseCode, String courseName, int classroomId, String classroom,
                       String teacher, LocalDateTime startAt, LocalDateTime endAt, String status, boolean modified) {
    }

    private final ScheduleService service;
    private final ScheduleQuery query;
    private final Supplier<CourseQuery> courses;
    private final Supplier<Optional<RoomQuery>> rooms;
    private final Supplier<Optional<UserDirectory>> users;

    public ScheduleHandlers(ScheduleService service, ScheduleQuery query, Supplier<CourseQuery> courses,
                            Supplier<Optional<RoomQuery>> rooms, Supplier<Optional<UserDirectory>> users) {
        this.service = service;
        this.query = query;
        this.courses = courses;
        this.rooms = rooms;
        this.users = users;
    }

    public void register(Router router) {
        Access planner = Access.roles(Role.PLANNER);

        router.post("/series", planner, request -> Response.created(service.createSessionSeries(toInfo(request, request.body(SeriesBody.class)))));
        router.post("/sessions/{id}/cancel", planner, request -> {
            service.cancelSessionById(id(request), request.body(ReasonBody.class).reason());
            return Response.noContent();
        });
        router.post("/sessions/{id}/restore", planner, request -> {
            service.restoreSessionById(id(request));
            return Response.noContent();
        });
        router.post("/publish", planner, request -> {
            service.publishScheduleBySemesterCode(SemesterCode.of(request.body(SemesterBody.class).semester()));
            return Response.noContent();
        });
        router.post("/unpublish", planner, request -> {
            service.unpublishScheduleBySemesterCode(SemesterCode.of(request.body(SemesterBody.class).semester()));
            return Response.noContent();
        });

        router.get("/sessions", Access.roles(Role.PLANNER, Role.ADMIN), request ->
                query.getSessionBySemesterCode(SemesterCode.of(request.query("semester").orElse(null))));
        router.get("/sessions/view", Access.roles(Role.PLANNER, Role.ADMIN), request ->
                query.getSessionBySemesterCode(SemesterCode.of(request.query("semester").orElse(null))).stream()
                        .map(this::toView).toList());
        router.get("/mine", Access.roles(Role.TEACHER), request -> query.getSessionByTeacherIdAndPeriod(request.user().id(),
                request.query("from").map(LocalDate::parse).orElse(LocalDate.now()),
                request.query("to").map(LocalDate::parse).orElse(LocalDate.now().plusWeeks(2))));

        // "All future sessions" from the given date (default: today).
        router.put("/series/{id}", planner, request -> {
            LocalDate fromDate = request.query("fromDate").map(LocalDate::parse).orElse(LocalDate.now());
            service.updateSessionSeriesByIdAndFromDate(id(request), toInfo(request, request.body(SeriesBody.class)), fromDate);
            return Response.noContent();
        });
        // "Only this time" - returns the conflicts after the move.
        router.put("/sessions/{id}/move", planner, request -> {
            MoveBody body = request.body(MoveBody.class);
            return service.moveSessionById(id(request), new SessionMoveInfo(body.startAt(), body.endAt(), body.classroomId(), body.reason()));
        });

        router.delete("/series/{id}", planner, request -> {
            service.deleteSessionSeriesById(id(request));
            return Response.noContent();
        });
    }

    private SessionSeriesInfo toInfo(Request request, SeriesBody body) {
        CourseOfferingRef offering = courses.get().getCourseOfferingById(body.courseOfferingId())
                .orElseThrow(() -> HttpException.notFound("Course offering not found."));
        SemesterRef semester = courses.get().getSemesterByCode(SemesterCode.of(offering.semesterCode())).orElseThrow();
        return new SessionSeriesInfo(body.courseOfferingId(), body.courseTypeId(), body.classroomId(), body.teacherId(),
                request.user().id(), body.weekday(), body.startTime(), body.endTime(),
                body.validFrom() != null ? body.validFrom() : semester.startDate(),
                body.validTo() != null ? body.validTo() : semester.endDate());
    }

    private SessionView toView(SessionRef s) {
        CourseOfferingRef offering = courses.get().getCourseOfferingById(s.courseOfferingId()).orElseThrow();
        String room = rooms.get().flatMap(r -> r.getClassroomById(s.classroomId()))
                .map(c -> c.roomNumber() + " (" + c.buildingName() + ")").orElse("Room " + s.classroomId());
        String teacher = users.get().flatMap(u -> u.getUserById(s.teacherId())).map(UserRef::fullName).orElse("Teacher " + s.teacherId());
        return new SessionView(s.id(), s.sessionSeriesId(), s.courseOfferingId(), s.courseTypeId(), s.teacherId(),
                offering.courseCode(), offering.courseName(), s.classroomId(), room,
                teacher, s.startAt(), s.endAt(), s.status(), s.modified());
    }

    private static int id(Request request) {
        return Integer.parseInt(request.pathParam("id"));
    }
}
