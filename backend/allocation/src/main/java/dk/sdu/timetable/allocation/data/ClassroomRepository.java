package dk.sdu.timetable.allocation.data;

import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.Set;
import dk.sdu.timetable.allocation.domain.Classroom;
import dk.sdu.timetable.allocation.domain.ClassroomInfo;

/**
 * SQL for classroom, classroom_room_type and classroom_equipment.
 */
public interface ClassroomRepository {
    Classroom createClassroom(ClassroomInfo info);
    Optional<Classroom> getClassroomById(int classroomId);
    List<Classroom> getAllClassrooms();
    List<Classroom> getClassroomByBuildingId(int buildingId);
    void updateClassroomById(int classroomId, ClassroomInfo info);
    void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds);
    void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId);
    void deleteClassroomById(int classroomId);
}
