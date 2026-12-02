package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.conflicts.domain.ConflictRule;
import dk.sdu.timetable.conflicts.domain.ScheduleSnapshot;
import java.util.List;

/**
 * Conflict: the classroom is closed, or the session is outside its opening hours.
 */
public final class ClassroomClosedRule implements ConflictRule {

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate c, ScheduleSnapshot schedule) {

        if (schedule.availability() == null) return List.of();
        var availability = schedule.availability();
        boolean closed = availability
                .getClassroomClosureByClassroomIdAndPeriod(c.classroomId(), c.startAt().toLocalDate(), c.endAt().toLocalDate()).stream()
                .anyMatch(closure -> ScheduleSnapshot.overlaps(c.startAt(), c.endAt(), closure.startAt(), closure.endAt()));
        boolean open = WeekCheck.fits(availability.getClassroomAvailabilityByClassroomId(c.classroomId()), c.startAt(), c.endAt());
        return closed || !open
                ? List.of(new Conflict("CLASSROOM_CLOSED", "The classroom is not open at this time.", c.sessionId(), null))
                : List.of();
    }
}
