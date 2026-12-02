package dk.sdu.timetable.allocation.web;

import dk.sdu.timetable.allocation.domain.BuildingInfo;
import dk.sdu.timetable.allocation.domain.ClassroomInfo;
import dk.sdu.timetable.allocation.domain.ClassroomService;
import dk.sdu.timetable.allocation.domain.EquipmentInfo;
import dk.sdu.timetable.allocation.domain.EquipmentService;
import dk.sdu.timetable.allocation.domain.EquipmentTypeInfo;
import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.http.Response;
import dk.sdu.timetable.api.http.Router;
import dk.sdu.timetable.api.model.ClassroomRef;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.security.Role;
import java.util.HashSet;
import java.util.List;
import java.util.Map;

/**
 * HTTP endpoints of the allocation module (/api/allocation/...).
 */
public final class RoomHandlers {

    // ---- JSON shapes used by the React frontend (Classrooms page)
    record Boards(boolean whiteboard, boolean smartboard, boolean blackboard) {
    }

    record ClassroomView(int id, String roomNumber, String building, Integer capacity, Integer projectorCount,
                         Integer seatColumns, Boolean videoConferencing, Boards boards) {
    }

    record BuildingBody(String name, String campus) {
    }

    record ClassroomBody(int buildingId, String roomNumber, Integer floor, Integer capacity, Integer seatColumns, String description) {

        ClassroomInfo toInfo() {
            return new ClassroomInfo(buildingId, roomNumber, floor, capacity, seatColumns, description);
        }
    }

    record IdsBody(List<Integer> ids) {
    }

    record EquipmentBody(Map<Integer, Integer> quantityByEquipmentId) {
    }

    record NameBody(String name) {
    }

    record NewEquipmentBody(String name, String description, int equipmentTypeId) {
    }

    private final ClassroomService classrooms;
    private final EquipmentService equipment;
    private final RoomQuery query;

    public RoomHandlers(ClassroomService classrooms, EquipmentService equipment, RoomQuery query) {
        this.classrooms = classrooms;
        this.equipment = equipment;
        this.query = query;
    }

    public void register(Router router) {
        Access manage = Access.roles(Role.ADMIN, Role.PLANNER);

        router.post("/buildings", manage, request -> {
            BuildingBody body = request.body(BuildingBody.class);
            return Response.created(classrooms.createBuilding(new BuildingInfo(body.name(), body.campus())));
        });
        router.post("/classrooms", manage, request -> Response.created(classrooms.createClassroom(request.body(ClassroomBody.class).toInfo())));
        router.post("/equipment-types", manage, request ->
                Response.created(equipment.createEquipmentType(new EquipmentTypeInfo(request.body(NameBody.class).name()))));
        router.post("/equipment", manage, request -> {
            NewEquipmentBody body = request.body(NewEquipmentBody.class);
            return Response.created(equipment.createEquipment(new EquipmentInfo(body.name(), body.description(), body.equipmentTypeId())));
        });

        router.get("/classrooms", Access.LOGGED_IN, request -> {
            boolean mine = request.query("scope").map("mine"::equals).orElse(false);
            List<ClassroomRef> rooms = mine ? query.getClassroomByTeacherId(request.user().id()) : query.getAllClassrooms();
            return rooms.stream().map(RoomHandlers::toView).toList();
        });
        router.get("/classrooms/details", Access.LOGGED_IN, request -> query.getAllClassrooms());
        router.get("/buildings", Access.LOGGED_IN, request -> query.getAllBuildings());
        router.get("/room-types", Access.LOGGED_IN, request -> query.getAllRoomTypes());
        router.get("/equipment", Access.LOGGED_IN, request -> query.getAllEquipment());

        router.put("/classrooms/{id}", manage, request -> {
            classrooms.updateClassroomById(id(request.pathParam("id")), request.body(ClassroomBody.class).toInfo());
            return Response.noContent();
        });
        router.put("/classrooms/{id}/room-types", manage, request -> {
            classrooms.updateClassroomTypeByClassroomId(id(request.pathParam("id")), new HashSet<>(request.body(IdsBody.class).ids()));
            return Response.noContent();
        });
        router.put("/classrooms/{id}/equipment", manage, request -> {
            classrooms.updateContainsByClassroomId(id(request.pathParam("id")), request.body(EquipmentBody.class).quantityByEquipmentId());
            return Response.noContent();
        });
        router.put("/course-types/{id}/suitable-room-types", manage, request -> {
            classrooms.updateSuitableRoomByCourseTypeId(id(request.pathParam("id")), new HashSet<>(request.body(IdsBody.class).ids()));
            return Response.noContent();
        });

        router.delete("/classrooms/{id}", manage, request -> {
            classrooms.deleteClassroomById(id(request.pathParam("id")));
            return Response.noContent();
        });
        router.delete("/equipment/{id}", manage, request -> {
            equipment.deleteEquipmentById(id(request.pathParam("id")));
            return Response.noContent();
        });
    }

    private static ClassroomView toView(ClassroomRef room) {
        Map<String, Integer> e = room.equipment();
        return new ClassroomView(room.id(), room.roomNumber(), room.buildingName(), room.capacity(),
                e.getOrDefault("Projector", 0), room.seatColumns(), e.containsKey("Video conferencing"),
                new Boards(e.containsKey("Whiteboard"), e.containsKey("Smartboard"), e.containsKey("Blackboard")));
    }

    private static int id(String value) {
        return Integer.parseInt(value);
    }
}
