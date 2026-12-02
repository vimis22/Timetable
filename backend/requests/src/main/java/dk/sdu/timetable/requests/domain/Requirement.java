package dk.sdu.timetable.requests.domain;

import java.time.LocalDateTime;
import java.util.List;

/**
 * A teacher's requirement for one course offering and course type. Locked once created.
 */
public record Requirement(int id, int teacherId, int courseOfferingId, int courseTypeId, Integer roomTypeId, Integer buildingId,
                          Integer minimumCapacity, Integer seatColumns, String specialRequirements, LocalDateTime submittedAt,
                          List<PreferredTime> preferredTimes, List<NeedsEquipment> equipment) {

    /** The same requirement with its preferred times and equipment filled in. */
    public Requirement withDetails(List<PreferredTime> times, List<NeedsEquipment> needs) {
        return new Requirement(id, teacherId, courseOfferingId, courseTypeId, roomTypeId, buildingId, minimumCapacity,
                seatColumns, specialRequirements, submittedAt, times, needs);
    }
}
