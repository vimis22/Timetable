package dk.sdu.timetable.requests.web;

import dk.sdu.timetable.api.model.WeeklySlot;
import java.time.DayOfWeek;
import java.time.LocalTime;
import java.util.List;
import java.util.Locale;

/**
 * Translates between the frontend's time choices ("Monday" + "morning") and WeeklySlot.
 * The current requirements form offers two fixed sessions: 08:00-12:00 and 12:00-16:00.
 */
final class TimeMapper {

    record TimeView(String day, String slot) {
    }

    private static final LocalTime MORNING = LocalTime.of(8, 0);
    private static final LocalTime NOON = LocalTime.of(12, 0);
    private static final LocalTime AFTERNOON_END = LocalTime.of(16, 0);

    private TimeMapper() {
    }

    static List<WeeklySlot> toSlots(List<TimeView> times) {
        return times == null ? List.of() : times.stream().map(TimeMapper::toSlot).toList();
    }

    static List<TimeView> toViews(List<WeeklySlot> slots) {
        return slots.stream().map(TimeMapper::toView).toList();
    }

    private static WeeklySlot toSlot(TimeView time) {
        int weekday = DayOfWeek.valueOf(time.day().toUpperCase(Locale.ROOT)).getValue();
        return "afternoon".equals(time.slot())
                ? new WeeklySlot(weekday, NOON, AFTERNOON_END)
                : new WeeklySlot(weekday, MORNING, NOON);
    }

    private static TimeView toView(WeeklySlot slot) {
        String day = DayOfWeek.of(slot.weekday()).name();
        String name = day.charAt(0) + day.substring(1).toLowerCase(Locale.ROOT);
        return new TimeView(name, slot.startTime().isBefore(NOON) ? "morning" : "afternoon");
    }
}
