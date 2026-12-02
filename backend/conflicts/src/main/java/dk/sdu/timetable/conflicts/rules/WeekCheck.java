package dk.sdu.timetable.conflicts.rules;

import dk.sdu.timetable.api.model.WeeklySlot;
import java.time.LocalDateTime;
import java.util.List;

/**
 * Shared check: does a period fit inside a weekly pattern? No pattern means "always available".
 */
final class WeekCheck {

    private WeekCheck() {
    }

    static boolean fits(List<WeeklySlot> week, LocalDateTime from, LocalDateTime to) {
        if (week.isEmpty()) return true;
        if (!from.toLocalDate().equals(to.toLocalDate())) return false;
        int weekday = from.getDayOfWeek().getValue();
        return week.stream().anyMatch(slot -> slot.weekday() == weekday
                && !slot.startTime().isAfter(from.toLocalTime()) && !slot.endTime().isBefore(to.toLocalTime()));
    }
}
