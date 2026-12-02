package dk.sdu.timetable.requests.web;

import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.http.Request;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.BuildingRef;
import dk.sdu.timetable.api.model.CourseOfferingRef;
import dk.sdu.timetable.api.model.CourseTypeRef;
import dk.sdu.timetable.api.model.EquipmentRef;
import dk.sdu.timetable.api.model.RequestStatus;
import dk.sdu.timetable.api.model.RoomTypeRef;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SemesterRef;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.requests.domain.ChangeRequest;
import dk.sdu.timetable.requests.domain.ChangeRequestInfo;
import dk.sdu.timetable.requests.domain.ChangeRequestService;
import dk.sdu.timetable.requests.domain.ChangeRequestType;
import dk.sdu.timetable.requests.domain.PreferredTime;
import dk.sdu.timetable.requests.domain.RequestedTime;
import dk.sdu.timetable.requests.domain.Requirement;
import dk.sdu.timetable.requests.domain.RequirementInfo;
import dk.sdu.timetable.requests.domain.RequirementService;
import dk.sdu.timetable.requests.web.TimeMapper.TimeView;
import java.time.LocalDateTime;
import java.util.Comparator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.function.Supplier;
import java.util.stream.Stream;

/**
 * HTTP endpoints of the requests module (/api/requests/...).
 * Translates between the frontend's names (building, room type, equipment) and the ids used in the database.
 */
public final class RequestHandlers {

    // ---- JSON shapes used by the React frontend
    record CourseView(int courseId, String code, String name, String semester) {
    }

    record ContextView(CourseView course, boolean submitted, LocalDateTime deadline, List<String> buildings) {
    }

    record RequirementView(List<TimeView> preferredTimes, String classroomType, Integer minimumCapacity,
                           Map<String, Integer> equipment, String preferredBuilding, Integer seatColumns,
                           String specialRequirements) {
    }

    record RequirementBody(int courseId, String semester, List<TimeView> preferredTimes, String classroomType,
                           Integer minimumCapacity, Map<String, Integer> equipment, String preferredBuilding,
                           Integer seatColumns, String specialRequirements) {
    }

    record ChangeRequestBody(int courseId, String semester, String type, String reason, List<TimeView> requestedTimes) {
    }

    record LecturerView(int id, String fullName, String username) {
    }

    record ChangeRequestView(int id, CourseView course, LecturerView lecturer, String type, String reason,
                             List<TimeView> requestedTimes, String status, String adminResponse,
                             LocalDateTime submittedAt, LocalDateTime reviewedAt) {
    }

    record DecisionBody(String decision, String response) {
    }

    private static final Map<ChangeRequestType, String> TYPE_NAMES = Map.of(
            ChangeRequestType.CLASSROOM_CHANGE, "Classroom change",
            ChangeRequestType.TIME_CHANGE, "Preferred time change",
            ChangeRequestType.OTHER, "Other");

    private final RequirementService requirementService;
    private final ChangeRequestService changeRequestService;
    private final Supplier<CourseQuery> courses;
    private final Supplier<RoomQuery> rooms;
    private final Supplier<Optional<UserDirectory>> users;

    public RequestHandlers(RequirementService requirementService, ChangeRequestService changeRequestService,
                           Supplier<CourseQuery> courses, Supplier<RoomQuery> rooms, Supplier<Optional<UserDirectory>> users) {
        this.requirementService = requirementService;
        this.changeRequestService = changeRequestService;
        this.courses = courses;
        this.rooms = rooms;
        this.users = users;
    }

    public void register(Router router) {
        Access teacher = Access.roles(Role.TEACHER);
        Access planner = Access.roles(Role.PLANNER);

        router.post("/requirements", teacher, this::submitRequirement);
        router.post("/change-requests", teacher, this::submitChangeRequest);
        router.get("/requirements/context", teacher, this::context);
        router.get("/requirements", teacher, this::myRequirement);
        router.get("/change-requests/mine", teacher, request ->
                changeRequestService.getChangeRequestByTeacherId(request.user().id()).stream().map(this::toView).toList());
        router.get("/change-requests", Access.roles(Role.PLANNER, Role.ADMIN), request -> Stream.of(RequestStatus.values())
                .flatMap(status -> changeRequestService.getChangeRequestByStatus(status).stream())
                .sorted(Comparator.comparing((ChangeRequest r) -> r.status() != RequestStatus.PENDING)
                        .thenComparing(ChangeRequest::submittedAt, Comparator.reverseOrder()))
                .map(this::toView).toList());
        router.post("/change-requests/{id}/decision", planner, this::decide);
    }

    private Object submitRequirement(Request request) {
        RequirementBody body = request.body(RequirementBody.class);
        CourseOfferingRef offering = myOffering(request, body.courseId(), body.semester());
        Map<Integer, Integer> equipment = new LinkedHashMap<>();
        if (body.equipment() != null) body.equipment().forEach((name, quantity) -> equipment.put(equipmentId(name), quantity));
        RequirementInfo info = new RequirementInfo(request.user().id(), offering.id(), defaultCourseType(body.courseId()),
                roomTypeId(body.classroomType()), buildingId(body.preferredBuilding()), body.minimumCapacity(),
                body.seatColumns(), body.specialRequirements(), TimeMapper.toSlots(body.preferredTimes()), equipment);
        requirementService.createRequirement(info);
        return Response.created(null);
    }

    private Object submitChangeRequest(Request request) {
        ChangeRequestBody body = request.body(ChangeRequestBody.class);
        Requirement requirement = myRequirements(request, body.courseId(), body.semester()).stream().findFirst()
                .orElseThrow(() -> HttpException.badRequest("You must submit your course requirements before requesting a change."));
        ChangeRequestType type = TYPE_NAMES.entrySet().stream().filter(e -> e.getValue().equals(body.type()))
                .map(Map.Entry::getKey).findFirst()
                .orElseThrow(() -> HttpException.badRequest("Please choose a request type and explain why you need the change."));
        changeRequestService.createChangeRequest(new ChangeRequestInfo(requirement.id(), request.user().id(), type,
                body.reason(), TimeMapper.toSlots(body.requestedTimes())));
        return Response.created(null);
    }

    private Object context(Request request) {
        int courseId = Integer.parseInt(request.query("courseId").orElse("0"));
        String semester = request.query("semester").orElse("");
        CourseOfferingRef offering = myOffering(request, courseId, semester);
        LocalDateTime deadline = courses.get().getSemesterByCode(SemesterCode.of(semester))
                .map(SemesterRef::requirementsDeadline).orElse(null);
        boolean submitted = !requirementService.getRequirementByTeacherIdAndCourseOfferingId(request.user().id(), offering.id()).isEmpty();
        List<String> buildings = rooms.get().getAllBuildings().stream().map(BuildingRef::name).toList();
        return new ContextView(toCourse(offering), submitted, deadline, buildings);
    }

    private Object myRequirement(Request request) {
        int courseId = Integer.parseInt(request.query("courseId").orElse("0"));
        return myRequirements(request, courseId, request.query("semester").orElse("")).stream().findFirst()
                .map(this::toView).orElse(null);
    }

    private Object decide(Request request) {
        int id = Integer.parseInt(request.pathParam("id"));
        DecisionBody body = request.body(DecisionBody.class);
        int plannerId = request.user().id();
        switch (body.decision() == null ? "" : body.decision()) {
            case "Approved" -> changeRequestService.approveChangeRequestById(id, plannerId, body.response());
            case "Rejected" -> changeRequestService.rejectChangeRequestById(id, plannerId, body.response());
            default -> throw HttpException.badRequest("Invalid request.");
        }
        return Response.noContent();
    }

    // ---- helpers

    private CourseOfferingRef myOffering(Request request, int courseId, String semester) {
        return courses.get().getCourseOfferingByTeacherIdAndSemesterCode(request.user().id(), SemesterCode.of(semester)).stream()
                .filter(offering -> offering.courseId() == courseId).findFirst()
                .orElseThrow(() -> HttpException.forbidden("You are not assigned to this course."));
    }

    private List<Requirement> myRequirements(Request request, int courseId, String semester) {
        return requirementService.getRequirementByTeacherIdAndCourseOfferingId(request.user().id(),
                myOffering(request, courseId, semester).id());
    }

    /** The form has no course type yet, so a requirement is saved for the course's first type (e.g. Lecture). */
    private int defaultCourseType(int courseId) {
        return courses.get().getHasTypeByCourseId(courseId).stream().findFirst()
                .or(() -> courses.get().getAllCourseTypes().stream().findFirst())
                .map(CourseTypeRef::id)
                .orElseThrow(() -> HttpException.badRequest("No course types exist yet. Ask the administrator to add them."));
    }

    private Integer roomTypeId(String name) {
        if (name == null || name.isBlank()) return null;
        return rooms.get().getAllRoomTypes().stream().filter(t -> t.name().equals(name)).map(RoomTypeRef::id).findFirst()
                .orElseThrow(() -> HttpException.badRequest("Unknown classroom type: " + name));
    }

    private Integer buildingId(String name) {
        if (name == null || name.isBlank()) return null;
        return rooms.get().getAllBuildings().stream().filter(b -> b.name().equals(name)).map(BuildingRef::id).findFirst()
                .orElseThrow(() -> HttpException.badRequest("Please select a valid preferred building."));
    }

    private int equipmentId(String name) {
        return rooms.get().getAllEquipment().stream().filter(e -> e.name().equals(name)).map(EquipmentRef::id).findFirst()
                .orElseThrow(() -> HttpException.badRequest("Unknown equipment: " + name));
    }

    private RequirementView toView(Requirement r) {
        String roomType = r.roomTypeId() == null ? null : rooms.get().getAllRoomTypes().stream()
                .filter(t -> t.id() == r.roomTypeId()).map(RoomTypeRef::name).findFirst().orElse(null);
        String building = r.buildingId() == null ? null : rooms.get().getAllBuildings().stream()
                .filter(b -> b.id() == r.buildingId()).map(BuildingRef::name).findFirst().orElse(null);
        Map<Integer, String> equipmentNames = new LinkedHashMap<>();
        rooms.get().getAllEquipment().forEach(e -> equipmentNames.put(e.id(), e.name()));
        Map<String, Integer> equipment = new LinkedHashMap<>();
        r.equipment().forEach(e -> equipment.put(equipmentNames.get(e.equipmentId()), e.quantity()));
        return new RequirementView(TimeMapper.toViews(r.preferredTimes().stream().map(PreferredTime::slot).toList()),
                roomType, r.minimumCapacity(), equipment, building, r.seatColumns(),
                r.specialRequirements() == null ? "" : r.specialRequirements());
    }

    private ChangeRequestView toView(ChangeRequest request) {
        Requirement requirement = requirementService.getRequirementById(request.requirementId()).orElseThrow();
        CourseOfferingRef offering = courses.get().getCourseOfferingById(requirement.courseOfferingId()).orElseThrow();
        LecturerView lecturer = users.get().flatMap(d -> d.getUserById(requirement.teacherId()))
                .map(u -> new LecturerView(u.id(), u.fullName(), u.username()))
                .orElse(new LecturerView(requirement.teacherId(), "Unknown", ""));
        String status = request.status().name().charAt(0) + request.status().name().substring(1).toLowerCase();
        return new ChangeRequestView(request.id(), toCourse(offering), lecturer, TYPE_NAMES.get(request.requestType()),
                request.reason(), TimeMapper.toViews(request.requestedTimes().stream().map(RequestedTime::slot).toList()),
                status, request.adminResponse(), request.submittedAt(), request.reviewedAt());
    }

    private static CourseView toCourse(CourseOfferingRef offering) {
        return new CourseView(offering.courseId(), offering.courseCode(), offering.courseName(), offering.semesterCode());
    }
}
