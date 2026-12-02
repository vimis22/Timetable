package dk.sdu.timetable.requests.data;

import java.util.List;
import dk.sdu.timetable.requests.domain.PreferredTime;
import dk.sdu.timetable.requests.domain.PreferredTimeInfo;

/**
 * SQL for preferred_time (relationship Preferred_Time_List, 1:N).
 */
public interface PreferredTimeRepository {
    PreferredTime createPreferredTime(PreferredTimeInfo info);
    List<PreferredTime> getPreferredTimeByRequirementId(int requirementId);
    void deletePreferredTimeByRequirementId(int requirementId);
}
