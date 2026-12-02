package dk.sdu.timetable.allocation.domain;

import dk.sdu.timetable.allocation.data.BuildingRepository;
import dk.sdu.timetable.allocation.data.ClassroomRepository;
import dk.sdu.timetable.allocation.data.RoomTypeRepository;
import dk.sdu.timetable.api.http.HttpException;
import java.util.Map;
import java.util.Set;
import java.util.function.IntPredicate;

/**
 * Building and classroom rules.
 */
public final class DefaultClassroomService implements ClassroomService {

    private final BuildingRepository buildings;
    private final ClassroomRepository classrooms;
    private final RoomTypeRepository roomTypes;
    private final IntPredicate isClassroomInUse;

    public DefaultClassroomService(BuildingRepository buildings, ClassroomRepository classrooms,
                                   RoomTypeRepository roomTypes, IntPredicate isClassroomInUse) {
        this.buildings = buildings;
        this.classrooms = classrooms;
        this.roomTypes = roomTypes;
        this.isClassroomInUse = isClassroomInUse;
    }

    @Override
    public Building createBuilding(BuildingInfo info) {
        if (info.name() == null || info.name().isBlank()) throw HttpException.badRequest("The building needs a name.");
        boolean exists = buildings.getAllBuildings().stream().anyMatch(b -> b.name().equalsIgnoreCase(info.name().trim()));
        if (exists) throw HttpException.conflict("The building " + info.name() + " already exists.");
        return buildings.createBuilding(new BuildingInfo(info.name().trim(), info.campus()));
    }

    @Override
    public Classroom createClassroom(ClassroomInfo info) {
        validate(info);
        boolean exists = classrooms.getClassroomByBuildingId(info.buildingId()).stream()
                .anyMatch(c -> c.roomNumber().equalsIgnoreCase(info.roomNumber().trim()));
        if (exists) throw HttpException.conflict("Room " + info.roomNumber() + " already exists in this building.");
        return classrooms.createClassroom(info);
    }

    @Override
    public void updateClassroomById(int classroomId, ClassroomInfo info) {
        find(classroomId);
        validate(info);
        classrooms.updateClassroomById(classroomId, info);
    }

    @Override
    public void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds) {
        find(classroomId);
        classrooms.updateClassroomTypeByClassroomId(classroomId, roomTypeIds);
    }

    @Override
    public void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId) {
        find(classroomId);
        if (quantityByEquipmentId.values().stream().anyMatch(q -> q == null || q < 1)) {
            throw HttpException.badRequest("Every quantity must be at least 1.");
        }
        classrooms.updateContainsByClassroomId(classroomId, quantityByEquipmentId);
    }

    @Override
    public void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds) {
        roomTypes.updateSuitableRoomByCourseTypeId(courseTypeId, roomTypeIds);
    }

    @Override
    public void deleteClassroomById(int classroomId) {
        Classroom classroom = find(classroomId);
        if (isClassroomInUse.test(classroomId)) {
            throw HttpException.conflict("Room " + classroom.roomNumber() + " is used in the schedule and cannot be deleted.");
        }
        classrooms.deleteClassroomById(classroomId);
    }

    private Classroom find(int classroomId) {
        return classrooms.getClassroomById(classroomId).orElseThrow(() -> HttpException.notFound("Classroom not found."));
    }

    private void validate(ClassroomInfo info) {
        if (info.roomNumber() == null || info.roomNumber().isBlank()) throw HttpException.badRequest("The classroom needs a room number.");
        if (info.capacity() == null || info.capacity() < 1) throw HttpException.badRequest("The capacity must be at least 1.");
        if (buildings.getBuildingById(info.buildingId()).isEmpty()) throw HttpException.badRequest("Please choose a valid building.");
    }
}
