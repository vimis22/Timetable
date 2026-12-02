package dk.sdu.timetable.availability.domain;

import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.event.TeacherAbsenceRegistered;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.availability.data.ClassroomAvailabilityRepository;
import dk.sdu.timetable.availability.data.ClassroomClosureRepository;
import dk.sdu.timetable.availability.data.TeacherAbsenceRepository;
import dk.sdu.timetable.availability.data.TeacherAvailabilityRepository;
import java.time.LocalDateTime;
import java.util.List;

/**
 * Availability and absence rules.
 */
public final class DefaultAvailabilityService implements AvailabilityService {

    private final TeacherAvailabilityRepository teacherWeeks;
    private final ClassroomAvailabilityRepository classroomWeeks;
    private final TeacherAbsenceRepository absences;
    private final ClassroomClosureRepository closures;
    private final EventBus events;

    public DefaultAvailabilityService(TeacherAvailabilityRepository teacherWeeks, ClassroomAvailabilityRepository classroomWeeks,
                                      TeacherAbsenceRepository absences, ClassroomClosureRepository closures, EventBus events) {
        this.teacherWeeks = teacherWeeks;
        this.classroomWeeks = classroomWeeks;
        this.absences = absences;
        this.closures = closures;
        this.events = events;
    }

    @Override
    public TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info) {
        validatePeriod(info.startAt(), info.endAt());
        TeacherAbsence absence = absences.createTeacherAbsence(info);
        events.publish(new TeacherAbsenceRegistered(absence.id(), absence.teacherId(), LocalDateTime.now()));
        return absence;
    }

    @Override
    public ClassroomClosure createClassroomClosure(ClassroomClosureInfo info) {
        validatePeriod(info.startAt(), info.endAt());
        return closures.createClassroomClosure(info);
    }

    @Override
    public void updateTeacherAvailabilityByTeacherId(int teacherId, List<WeeklySlot> slots) {
        validateWeek(slots);
        teacherWeeks.updateTeacherAvailabilityByTeacherId(teacherId, slots);
    }

    @Override
    public void updateClassroomAvailabilityByClassroomId(int classroomId, List<WeeklySlot> slots) {
        validateWeek(slots);
        classroomWeeks.updateClassroomAvailabilityByClassroomId(classroomId, slots);
    }

    @Override
    public void deleteTeacherAbsenceById(int teacherAbsenceId) {
        absences.deleteTeacherAbsenceById(teacherAbsenceId);
    }

    @Override
    public void deleteClassroomClosureById(int classroomClosureId) {
        closures.deleteClassroomClosureById(classroomClosureId);
    }

    private static void validatePeriod(LocalDateTime start, LocalDateTime end) {
        if (start == null || end == null || !end.isAfter(start)) throw HttpException.badRequest("The end must be after the start.");
    }

    private static void validateWeek(List<WeeklySlot> slots) {
        for (WeeklySlot slot : slots) {
            if (slot.weekday() < 1 || slot.weekday() > 7) throw HttpException.badRequest("Weekday must be 1 (Monday) to 7 (Sunday).");
            if (slot.startTime() == null || slot.endTime() == null || !slot.endTime().isAfter(slot.startTime())) {
                throw HttpException.badRequest("Every time slot must end after it starts.");
            }
        }
    }
}
