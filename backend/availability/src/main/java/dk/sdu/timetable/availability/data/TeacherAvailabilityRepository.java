package dk.sdu.timetable.availability.data;

import java.util.List;
import dk.sdu.timetable.api.model.WeeklySlot;

/**
 * SQL for teacher_availability.
 */
public interface TeacherAvailabilityRepository {
    List<WeeklySlot> getTeacherAvailabilityByTeacherId(int teacherId);
    void updateTeacherAvailabilityByTeacherId(int teacherId, List<WeeklySlot> slots);
}
