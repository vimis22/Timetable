package dk.sdu.timetable.availability.data;

import java.util.List;
import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * SQL for classroom_availability.
 */
public interface ClassroomAvailabilityRepository {
    List<WeeklySlot> getClassroomAvailabilityByClassroomId(int classroomId);
    void updateClassroomAvailabilityByClassroomId(int classroomId, List<WeeklySlot> slots);
}
