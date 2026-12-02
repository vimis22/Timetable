package dk.sdu.timetable.requests.domain;

import dk.sdu.timetable.api.event.EventBus;
import dk.sdu.timetable.api.event.RequirementsSubmitted;
import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.api.model.CourseOfferingRef;
import dk.sdu.timetable.api.model.SemesterCode;
import dk.sdu.timetable.api.model.WeeklySlot;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.requests.data.NeedsEquipmentRepository;
import dk.sdu.timetable.requests.data.PreferredTimeRepository;
import dk.sdu.timetable.requests.data.RequirementRepository;
import java.time.LocalDateTime;
import java.util.HashSet;
import java.util.List;
import java.util.Optional;
import java.util.function.Supplier;

/**
 * Requirement rules (same rules as course-requirements.php).
 */
public final class DefaultRequirementService implements RequirementService {

    static final int REQUIRED_TIMES = 3;

    private final RequirementRepository requirements;
    private final PreferredTimeRepository preferredTimes;
    private final NeedsEquipmentRepository needsEquipment;
    private final Supplier<CourseQuery> courses;
    private final EventBus events;

    public DefaultRequirementService(RequirementRepository requirements, PreferredTimeRepository preferredTimes,
                                     NeedsEquipmentRepository needsEquipment, Supplier<CourseQuery> courses, EventBus events) {
        this.requirements = requirements;
        this.preferredTimes = preferredTimes;
        this.needsEquipment = needsEquipment;
        this.courses = courses;
        this.events = events;
    }

    @Override
    public Requirement createRequirement(RequirementInfo info) {
        CourseOfferingRef offering = courses.get().getCourseOfferingById(info.courseOfferingId())
                .orElseThrow(() -> HttpException.notFound("Course offering not found."));
        if (!courses.get().existsTeachesByTeacherIdAndCourseOfferingId(info.teacherId(), offering.id())) {
            throw HttpException.forbidden("You are not assigned to this course.");
        }
        courses.get().getSemesterByCode(SemesterCode.of(offering.semesterCode()))
                .map(semester -> semester.requirementsDeadline())
                .filter(deadline -> deadline != null && deadline.isBefore(LocalDateTime.now()))
                .ifPresent(deadline -> { throw HttpException.badRequest("The deadline for submitting requirements has passed."); });
        if (requirements.getRequirementByTeacherIdAndCourseOfferingIdAndCourseTypeId(
                info.teacherId(), offering.id(), info.courseTypeId()).isPresent()) {
            throw HttpException.conflict("Requirements were already submitted. You cannot save them again. Please use Request Changes.");
        }
        if (info.buildingId() == null) throw HttpException.badRequest("Please select a valid preferred building.");
        validateTimes(info.preferredTimes(), "Please add exactly three preferred teaching times.");
        if (info.equipment().values().stream().anyMatch(q -> q == null || q < 1 || q > 100)) {
            throw HttpException.badRequest("Every equipment quantity must be between 1 and 100.");
        }

        Requirement requirement = requirements.createRequirement(info);
        for (int i = 0; i < info.preferredTimes().size(); i++) {
            preferredTimes.createPreferredTime(new PreferredTimeInfo(requirement.id(), i + 1, info.preferredTimes().get(i)));
        }
        info.equipment().forEach((equipmentId, quantity) ->
                needsEquipment.createNeedsEquipmentByRequirementIdAndEquipmentId(requirement.id(), equipmentId, quantity));
        events.publish(new RequirementsSubmitted(requirement.id(), info.teacherId(), offering.id(), LocalDateTime.now()));
        return withDetails(requirement);
    }

    @Override
    public Optional<Requirement> getRequirementById(int requirementId) {
        return requirements.getRequirementById(requirementId).map(this::withDetails);
    }

    @Override
    public List<Requirement> getRequirementByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId) {
        return requirements.getRequirementByTeacherIdAndCourseOfferingId(teacherId, courseOfferingId).stream()
                .map(this::withDetails).toList();
    }

    @Override
    public List<Requirement> getRequirementByTeacherIdAndSemesterCode(int teacherId, SemesterCode code) {
        return courses.get().getSemesterByCode(code)
                .map(semester -> requirements.getRequirementByTeacherIdAndSemesterId(teacherId, semester.id()))
                .orElse(List.of()).stream().map(this::withDetails).toList();
    }

    Requirement withDetails(Requirement requirement) {
        return requirement.withDetails(preferredTimes.getPreferredTimeByRequirementId(requirement.id()),
                needsEquipment.getNeedsEquipmentByRequirementId(requirement.id()));
    }

    /** Exactly three different times, each ending after it starts. */
    static void validateTimes(List<WeeklySlot> times, String message) {
        if (times == null || times.size() != REQUIRED_TIMES || new HashSet<>(times).size() != REQUIRED_TIMES) {
            throw HttpException.badRequest(message);
        }
        for (WeeklySlot slot : times) {
            if (slot.weekday() < 1 || slot.weekday() > 7 || slot.startTime() == null || slot.endTime() == null
                    || !slot.endTime().isAfter(slot.startTime())) {
                throw HttpException.badRequest("Every preferred time must end after it starts.");
            }
        }
    }
}
