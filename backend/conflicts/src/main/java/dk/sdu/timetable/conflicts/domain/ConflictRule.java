package dk.sdu.timetable.conflicts.domain;

import java.util.List;
import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SessionCandidate;

/**
 * One conflict rule (strategy pattern). A new rule = a new class; nothing else changes.
 */
public interface ConflictRule {
    List<Conflict> getConflictBySessionCandidate(SessionCandidate candidate, ScheduleSnapshot schedule);
}
