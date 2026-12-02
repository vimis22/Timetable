package dk.sdu.timetable.allocation.data;

import dk.sdu.timetable.allocation.domain.Classroom;
import dk.sdu.timetable.allocation.domain.ClassroomInfo;
import dk.sdu.timetable.allocation.domain.RoomType;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.Set;

/**
 * SQL for classroom, classroom_room_type and classroom_equipment.
 */
public interface ClassroomRepository {
    Classroom createClassroom(ClassroomInfo info);
    Optional<Classroom> getClassroomById(int classroomId);
    List<Classroom> getAllClassrooms();
    List<Classroom> getClassroomByBuildingId(int buildingId);
    List<RoomType> getClassroomTypeByClassroomId(int classroomId);              // Classroom_Type
    Map<Integer, Integer> getContainsByClassroomId(int classroomId);            // Contains: equipment id -> quantity
    void updateClassroomById(int classroomId, ClassroomInfo info);
    void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds);
    void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId);
    void deleteClassroomById(int classroomId);
}
