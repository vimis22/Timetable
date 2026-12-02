package dk.sdu.timetable.api.model;

import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Semester in canonical form, e.g. "Autumn-F26" or "Winter-E27".
 */
public record SemesterCode(String value) {

    private static final Pattern FORMAT = Pattern.compile("^(Autumn-F|Winter-E)(\\d{2})$");

    public SemesterCode {
        if (value == null || !FORMAT.matcher(value).matches()) {
            throw new IllegalArgumentException("Invalid semester code: " + value);
        }
    }

    public static SemesterCode of(String value) {
        return new SemesterCode(value == null ? null : value.trim());
    }

    /** "Autumn" + 2026 gives "Autumn-F26". */
    public static SemesterCode of(String term, int year) {
        String letter = "Winter".equals(term) ? "E" : "F";
        return new SemesterCode("%s-%s%02d".formatted(term, letter, year % 100));
    }

    public String term() {
        return value.startsWith("Winter") ? "Winter" : "Autumn";
    }

    public int year() {
        Matcher m = FORMAT.matcher(value);
        m.matches();
        return 2000 + Integer.parseInt(m.group(2));
    }

    /** Sortable number: Winter comes before Autumn within a year. */
    public int ordinal() {
        return year() * 2 + ("Winter".equals(term()) ? 0 : 1);
    }

    @Override
    public String toString() {
        return value;
    }
}
