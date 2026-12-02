package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.conflicts.domain.ConflictRule;
import dk.sdu.timetable.conflicts.domain.ScheduleSnapshot;
import java.util.List;

/**
 * Conflict: the classroom has fewer seats than the course has students.
 */
public final class RoomTooSmallRule implements ConflictRule {

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate c, ScheduleSnapshot schedule) {

        if (schedule.rooms() == null || schedule.courses() == null) return List.of();
        Integer capacity = schedule.rooms().getClassroomById(c.classroomId()).map(room -> room.capacity()).orElse(null);
        Integer students = schedule.courses().getCourseOfferingById(c.courseOfferingId()).map(o -> o.studentCount()).orElse(null);
        return capacity != null && students != null && capacity < students
                ? List.of(new Conflict("ROOM_TOO_SMALL", "The classroom has " + capacity + " seats but the course has " + students + " students.", c.sessionId(), null))
                : List.of();
    }
}
