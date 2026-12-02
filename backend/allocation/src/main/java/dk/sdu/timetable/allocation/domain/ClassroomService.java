package dk.sdu.timetable.allocation.domain;

import java.util.Map;
import java.util.Set;

/**
 * Building and classroom use cases. Called by: Admin, Planner.
 */
public interface ClassroomService {
    Building createBuilding(BuildingInfo info);
    Classroom createClassroom(ClassroomInfo info);
    void updateClassroomById(int classroomId, ClassroomInfo info);
    void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds);   // Classroom_Type
    void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId);   // Contains
    void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds);   // Suitable_Room
    void deleteClassroomById(int classroomId);   // blocked if sessions use it
}
