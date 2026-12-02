package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;
import dk.sdu.timetable.conflicts.domain.ConflictRule;
import dk.sdu.timetable.conflicts.domain.ScheduleSnapshot;
import java.util.List;

/**
 * Conflict: the teacher has registered an absence at this time.
 */
public final class TeacherAbsentRule implements ConflictRule {

    @Override
    public List<Conflict> getConflictBySessionCandidate(SessionCandidate c, ScheduleSnapshot schedule) {

        if (schedule.availability() == null) return List.of();
        return schedule.availability()
                .getTeacherAbsenceByTeacherIdAndPeriod(c.teacherId(), c.startAt().toLocalDate(), c.endAt().toLocalDate()).stream()
                .filter(a -> ScheduleSnapshot.overlaps(c.startAt(), c.endAt(), a.startAt(), a.endAt()))
                .map(a -> new Conflict("TEACHER_ABSENT", "The teacher is absent: " + a.reason(), c.sessionId(), null))
                .toList();
    }
}
