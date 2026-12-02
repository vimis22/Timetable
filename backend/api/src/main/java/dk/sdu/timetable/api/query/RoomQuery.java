package dk.sdu.timetable.api.query;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.api.model.BuildingRef;
import dk.sdu.timetable.api.model.ClassroomRef;
import dk.sdu.timetable.api.model.EquipmentRef;
import dk.sdu.timetable.api.model.RoomTypeRef;

/**
 * Read access to buildings, classrooms and equipment. Implemented by allocation; used by requests, scheduling, conflicts.
 */
public interface RoomQuery {
    Optional<ClassroomRef> getClassroomById(int classroomId);
    List<ClassroomRef> getAllClassrooms();
    List<ClassroomRef> getClassroomByTeacherId(int teacherId);   // "My Classroom" (from the schedule)
    List<BuildingRef> getAllBuildings();
    List<RoomTypeRef> getAllRoomTypes();
    List<EquipmentRef> getAllEquipment();
    boolean existsSuitableRoomByClassroomIdAndCourseTypeId(int classroomId, int courseTypeId);   // experiment -> laboratory
}
