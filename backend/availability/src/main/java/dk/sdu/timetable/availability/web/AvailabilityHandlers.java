package dk.sdu.timetable.availability.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.api.query.AvailabilityQuery;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.availability.data.TeacherAbsenceRepository;
import dk.sdu.timetable.availability.domain.AvailabilityService;
import dk.sdu.timetable.availability.domain.ClassroomClosureInfo;
import dk.sdu.timetable.availability.domain.TeacherAbsenceInfo;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;

/**
 * HTTP endpoints of the availability module (/api/availability/...).
 */
public final class AvailabilityHandlers {

    record PeriodBody(LocalDateTime startAt, LocalDateTime endAt, String reason) {
    }

    record WeekBody(List<WeeklySlot> slots) {
    }

    private final AvailabilityService service;
    private final AvailabilityQuery query;
    private final TeacherAbsenceRepository absences;

    public AvailabilityHandlers(AvailabilityService service, AvailabilityQuery query, TeacherAbsenceRepository absences) {
        this.service = service;
        this.query = query;
        this.absences = absences;
    }

    public void register(Router router) {
        Access teacher = Access.roles(Role.TEACHER);
        Access planning = Access.roles(Role.PLANNER, Role.ADMIN);

        // Teacher: own week and absences
        router.post("/mine/absences", teacher, request -> {
            PeriodBody body = request.body(PeriodBody.class);
            return Response.created(service.createTeacherAbsence(
                    new TeacherAbsenceInfo(request.user().id(), body.startAt(), body.endAt(), body.reason())));
        });
        router.get("/mine/week", teacher, request -> query.getTeacherAvailabilityByTeacherId(request.user().id()));
        router.get("/mine/absences", teacher, request -> query.getTeacherAbsenceByTeacherIdAndPeriod(
                request.user().id(), from(request), to(request)));
        router.put("/mine/week", teacher, request -> {
            service.updateTeacherAvailabilityByTeacherId(request.user().id(), request.body(WeekBody.class).slots());
            return Response.noContent();
        });
        router.delete("/mine/absences/{id}", teacher, request -> {
            int id = Integer.parseInt(request.pathParam("id"));
            boolean own = absences.getTeacherAbsenceById(id).map(a -> a.teacherId() == request.user().id()).orElse(false);
            if (!own) throw HttpException.notFound("Absence not found.");
            service.deleteTeacherAbsenceById(id);
            return Response.noContent();
        });

        // Planner/Admin: classrooms, and read teachers
        router.post("/classrooms/{id}/closures", planning, request -> {
            PeriodBody body = request.body(PeriodBody.class);
            return Response.created(service.createClassroomClosure(
                    new ClassroomClosureInfo(id(request), body.startAt(), body.endAt(), body.reason())));
        });
        router.get("/teachers/{id}/week", planning, request -> query.getTeacherAvailabilityByTeacherId(id(request)));
        router.get("/teachers/{id}/absences", planning, request -> query.getTeacherAbsenceByTeacherIdAndPeriod(id(request), from(request), to(request)));
        router.get("/classrooms/{id}/week", planning, request -> query.getClassroomAvailabilityByClassroomId(id(request)));
        router.get("/classrooms/{id}/closures", planning, request -> query.getClassroomClosureByClassroomIdAndPeriod(id(request), from(request), to(request)));
        router.put("/classrooms/{id}/week", planning, request -> {
            service.updateClassroomAvailabilityByClassroomId(id(request), request.body(WeekBody.class).slots());
            return Response.noContent();
        });
        router.delete("/closures/{id}", planning, request -> {
            service.deleteClassroomClosureById(id(request));
            return Response.noContent();
        });
    }

    private static int id(Request request) {
        return Integer.parseInt(request.pathParam("id"));
    }

    private static LocalDate from(Request request) {
        return request.query("from").map(LocalDate::parse).orElse(LocalDate.now().minusMonths(1));
    }

    private static LocalDate to(Request request) {
        return request.query("to").map(LocalDate::parse).orElse(LocalDate.now().plusYears(1));
    }
}
