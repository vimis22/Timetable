package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.conflicts.domain.ConflictRule;
import dk.sdu.timetable.conflicts.domain.ScheduleSnapshot;
import java.util.List;

/**
 * Conflict: two sessions in the same classroom at overlapping times.
 */
public final class RoomDoubleBookedRule implements ConflictRule {

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate c, ScheduleSnapshot schedule) {

        return schedule.sessions().stream()
                .filter(s -> s.status().equals("SCHEDULED") && (c.sessionId() == null || s.id() != c.sessionId()))
                .filter(s -> s.classroomId() == c.classroomId())
                .filter(s -> ScheduleSnapshot.overlaps(c.startAt(), c.endAt(), s.startAt(), s.endAt()))
                .map(s -> new Conflict("ROOM_DOUBLE_BOOKED", "The classroom is already booked at this time.", c.sessionId(), s.id()))
                .toList();
    }
}
