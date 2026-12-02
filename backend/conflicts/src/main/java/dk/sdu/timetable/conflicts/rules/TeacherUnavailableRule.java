package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.conflicts.domain.ConflictRule;
import dk.sdu.timetable.conflicts.domain.ScheduleSnapshot;
import dk.sdu.timetable.api.model.WeeklySlot;
import java.util.List;

/**
 * Conflict: outside the teacher's weekly availability (only when the teacher has a weekly pattern).
 */
public final class TeacherUnavailableRule implements ConflictRule {

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate c, ScheduleSnapshot schedule) {

        if (schedule.availability() == null) return List.of();
        List<WeeklySlot> week = schedule.availability().getTeacherAvailabilityByTeacherId(c.teacherId());
        return WeekCheck.fits(week, c.startAt(), c.endAt()) ? List.of()
                : List.of(new Conflict("TEACHER_UNAVAILABLE", "The teacher is not available at this time.", c.sessionId(), null));
    }
}
