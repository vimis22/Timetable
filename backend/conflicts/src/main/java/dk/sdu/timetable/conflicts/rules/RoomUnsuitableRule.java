package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.conflicts.domain.ConflictRule;
import dk.sdu.timetable.conflicts.domain.ScheduleSnapshot;
import java.util.List;

/**
 * Conflict: the room type does not suit the kind of teaching (see suitable_room).
 */
public final class RoomUnsuitableRule implements ConflictRule {

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate c, ScheduleSnapshot schedule) {

        if (schedule.rooms() == null) return List.of();
        return schedule.rooms().existsSuitableRoomByClassroomIdAndCourseTypeId(c.classroomId(), c.courseTypeId())
                ? List.of()
                : List.of(new Conflict("ROOM_UNSUITABLE", "The classroom type does not suit this kind of teaching.", c.sessionId(), null));
    }
}
