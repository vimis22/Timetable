package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDateTime;

/**
 * One concrete session (date + time), generated from a series.
 */
public record Session(int id, int sessionSeriesId, int classroomId, int teacherId, LocalDateTime startAt, LocalDateTime endAt,
                      SessionStatus status, boolean modified, String changeReason) {
}
