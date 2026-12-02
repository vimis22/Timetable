package dk.sdu.timetable.allocation.domain;

import dk.sdu.timetable.allocation.data.BuildingRepository;
import dk.sdu.timetable.allocation.data.ClassroomRepository;
import dk.sdu.timetable.allocation.data.EquipmentRepository;
import dk.sdu.timetable.allocation.data.RoomTypeRepository;
import dk.sdu.timetable.api.model.BuildingRef;
import dk.sdu.timetable.api.model.ClassroomRef;
import dk.sdu.timetable.api.model.EquipmentRef;
import dk.sdu.timetable.api.model.RoomTypeRef;
import dk.sdu.timetable.api.model.SessionRef;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import java.time.LocalDate;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.function.Function;
import java.util.function.Supplier;
import java.util.stream.Collectors;

/**
 * Read access to buildings, classrooms and equipment for other modules.
 */
public final class RoomQueryService implements RoomQuery {

    private final BuildingRepository buildings;
    private final ClassroomRepository classrooms;
    private final RoomTypeRepository roomTypes;
    private final EquipmentRepository equipment;
    private final Supplier<Optional<ScheduleQuery>> schedule;

    public RoomQueryService(BuildingRepository buildings, ClassroomRepository classrooms, RoomTypeRepository roomTypes,
                            EquipmentRepository equipment, Supplier<Optional<ScheduleQuery>> schedule) {
        this.buildings = buildings;
        this.classrooms = classrooms;
        this.roomTypes = roomTypes;
        this.equipment = equipment;
        this.schedule = schedule;
    }

    @Override
    public Optional<ClassroomRef> getClassroomById(int classroomId) {
        return classrooms.getClassroomById(classroomId).map(this::toRef);
    }

    @Override
    public List<ClassroomRef> getAllClassrooms() {
        return classrooms.getAllClassrooms().stream().map(this::toRef).toList();
    }

    /** The classrooms a teacher teaches in this year, taken from the schedule. */
    @Override
    public List<ClassroomRef> getClassroomByTeacherId(int teacherId) {
        LocalDate today = LocalDate.now();
        return schedule.get().map(s -> s.getSessionByTeacherIdAndPeriod(teacherId, today.minusYears(1), today.plusYears(1)))
                .orElse(List.of()).stream()
                .map(SessionRef::classroomId).distinct()
                .flatMap(id -> getClassroomById(id).stream())
                .sorted((a, b) -> a.roomNumber().compareTo(b.roomNumber()))
                .toList();
    }

    @Override
    public List<BuildingRef> getAllBuildings() {
        return buildings.getAllBuildings().stream().map(b -> new BuildingRef(b.id(), b.name(), b.campus())).toList();
    }

    @Override
    public List<RoomTypeRef> getAllRoomTypes() {
        return roomTypes.getAllRoomTypes().stream().map(t -> new RoomTypeRef(t.id(), t.name())).toList();
    }

    @Override
    public List<EquipmentRef> getAllEquipment() {
        Map<Integer, String> typeNames = equipment.getAllEquipmentTypes().stream()
                .collect(Collectors.toMap(EquipmentType::id, EquipmentType::name));
        return equipment.getAllEquipment().stream()
                .map(e -> new EquipmentRef(e.id(), e.name(), typeNames.get(e.equipmentTypeId()))).toList();
    }

    /** True when the classroom has a suitable room type - or when no rule exists for the course type. */
    @Override
    public boolean existsSuitableRoomByClassroomIdAndCourseTypeId(int classroomId, int courseTypeId) {
        if (roomTypes.getSuitableRoomByCourseTypeId(courseTypeId).isEmpty()) return true;
        return classrooms.getClassroomTypeByClassroomId(classroomId).stream()
                .anyMatch(type -> roomTypes.existsSuitableRoomByRoomTypeIdAndCourseTypeId(type.id(), courseTypeId));
    }

    private ClassroomRef toRef(Classroom c) {
        String building = buildings.getBuildingById(c.buildingId()).map(Building::name).orElse("");
        Map<Integer, String> equipmentNames = equipment.getAllEquipment().stream()
                .collect(Collectors.toMap(Equipment::id, Equipment::name));
        Map<String, Integer> contains = new LinkedHashMap<>();
        classrooms.getContainsByClassroomId(c.id()).forEach((id, quantity) -> contains.put(equipmentNames.get(id), quantity));
        List<String> types = classrooms.getClassroomTypeByClassroomId(c.id()).stream().map(RoomType::name).toList();
        return new ClassroomRef(c.id(), c.roomNumber(), c.buildingId(), building, c.floor(), c.capacity(),
                c.seatColumns(), c.description(), types, contains);
    }
}
