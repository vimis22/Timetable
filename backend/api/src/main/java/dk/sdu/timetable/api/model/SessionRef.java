package dk.sdu.timetable.api.model;

import java.time.LocalDateTime;

/**
 * One scheduled session, shared between modules.
 */
public record SessionRef(int id, int sessionSeriesId, int courseOfferingId, int courseTypeId, int classroomId,
                         int teacherId, LocalDateTime startAt, LocalDateTime endAt, String status, boolean modified) {
}
