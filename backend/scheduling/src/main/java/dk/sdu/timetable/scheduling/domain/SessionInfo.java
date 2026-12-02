package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDateTime;

/**
 * Input for creating a session.
 */
public record SessionInfo(int sessionSeriesId, int classroomId, int teacherId, LocalDateTime startAt, LocalDateTime endAt) {
}
