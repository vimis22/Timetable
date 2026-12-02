package dk.sdu.timetable.conflicts.domain;

import dk.sdu.timetable.api.model.SessionRef;
import dk.sdu.timetable.api.query.AvailabilityQuery;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RoomQuery;
import java.time.LocalDateTime;
import java.util.List;

/**
 * What a conflict rule looks at: the sessions of the semester and the modules that know about
 * availability, rooms and courses. A module that is not installed is null, and rules that need it are skipped.
 */
public record ScheduleSnapshot(List<SessionRef> sessions, AvailabilityQuery availability, RoomQuery rooms, CourseQuery courses) {

    public static boolean overlaps(LocalDateTime startA, LocalDateTime endA, LocalDateTime startB, LocalDateTime endB) {
        return startA.isBefore(endB) && startB.isBefore(endA);
    }
}
