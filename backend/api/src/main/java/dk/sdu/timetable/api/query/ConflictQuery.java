package dk.sdu.timetable.api.query;

import java.util.List;
import dk.sdu.timetable.api.model.Conflict;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.SessionCandidate;

/**
 * Conflict checks. Implemented by conflicts; used by scheduling (drag and drop) and page.
 */
public interface ConflictQuery {
    List<Conflict> getConflictBySemesterCode(SemesterCode code);
    // Check a move BEFORE it is saved, so the UI can show red/green while dragging.
    List<Conflict> getConflictBySessionCandidate(SessionCandidate candidate);
}
