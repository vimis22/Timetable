package dk.sdu.timetable.availability.domain;

import dk.sdu.timetable.api.model.ClassroomClosureRef;
import dk.sdu.timetable.api.model.TeacherAbsenceRef;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.api.query.AvailabilityQuery;
import dk.sdu.timetable.availability.data.ClassroomAvailabilityRepository;
import dk.sdu.timetable.availability.data.ClassroomClosureRepository;
import dk.sdu.timetable.availability.data.TeacherAbsenceRepository;
import dk.sdu.timetable.availability.data.TeacherAvailabilityRepository;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;

/**
 * Read access to availability for other modules.
 * Without a weekly pattern a teacher/classroom counts as always available (only absences block).
 */
public final class AvailabilityQueryService implements AvailabilityQuery {

    private final TeacherAvailabilityRepository teacherWeeks;
    private final ClassroomAvailabilityRepository classroomWeeks;
    private final TeacherAbsenceRepository absences;
    private final ClassroomClosureRepository closures;

    public AvailabilityQueryService(TeacherAvailabilityRepository teacherWeeks, ClassroomAvailabilityRepository classroomWeeks,
                                    TeacherAbsenceRepository absences, ClassroomClosureRepository closures) {
        this.teacherWeeks = teacherWeeks;
        this.classroomWeeks = classroomWeeks;
        this.absences = absences;
        this.closures = closures;
    }

    @Override
    public boolean isTeacherAvailableByTeacherIdAndPeriod(int teacherId, LocalDateTime from, LocalDateTime to) {
        boolean absent = getTeacherAbsenceByTeacherIdAndPeriod(teacherId, from.toLocalDate(), to.toLocalDate()).stream()
                .anyMatch(a -> a.startAt().isBefore(to) && a.endAt().isAfter(from));
        return !absent && fitsWeek(getTeacherAvailabilityByTeacherId(teacherId), from, to);
    }

    @Override
    public boolean isClassroomAvailableByClassroomIdAndPeriod(int classroomId, LocalDateTime from, LocalDateTime to) {
        boolean closed = getClassroomClosureByClassroomIdAndPeriod(classroomId, from.toLocalDate(), to.toLocalDate()).stream()
                .anyMatch(c -> c.startAt().isBefore(to) && c.endAt().isAfter(from));
        return !closed && fitsWeek(getClassroomAvailabilityByClassroomId(classroomId), from, to);
    }

    @Override
    public List<WeeklySlot> getTeacherAvailabilityByTeacherId(int teacherId) {
        return teacherWeeks.getTeacherAvailabilityByTeacherId(teacherId);
    }

    @Override
    public List<WeeklySlot> getClassroomAvailabilityByClassroomId(int classroomId) {
        return classroomWeeks.getClassroomAvailabilityByClassroomId(classroomId);
    }

    @Override
    public List<TeacherAbsenceRef> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to) {
        return absences.getTeacherAbsenceByTeacherIdAndPeriod(teacherId, from, to).stream()
                .map(a -> new TeacherAbsenceRef(a.id(), a.teacherId(), a.startAt(), a.endAt(), a.reason())).toList();
    }

    @Override
    public List<ClassroomClosureRef> getClassroomClosureByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to) {
        return closures.getClassroomClosureByClassroomIdAndPeriod(classroomId, from, to).stream()
                .map(c -> new ClassroomClosureRef(c.id(), c.classroomId(), c.startAt(), c.endAt(), c.reason())).toList();
    }

    /** True when there is no weekly pattern, or one slot on that weekday covers the whole period. */
    static boolean fitsWeek(List<WeeklySlot> week, LocalDateTime from, LocalDateTime to) {
        if (week.isEmpty()) return true;
        if (!from.toLocalDate().equals(to.toLocalDate())) return false;
        int weekday = from.getDayOfWeek().getValue();
        return week.stream().anyMatch(slot -> slot.weekday() == weekday
                && !slot.startTime().isAfter(from.toLocalTime()) && !slot.endTime().isBefore(to.toLocalTime()));
    }
}
