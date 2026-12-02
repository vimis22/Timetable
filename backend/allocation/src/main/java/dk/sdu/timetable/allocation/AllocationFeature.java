package dk.sdu.timetable.allocation;

import dk.sdu.timetable.allocation.data.BuildingRepository;
import dk.sdu.timetable.allocation.data.ClassroomRepository;
import dk.sdu.timetable.allocation.data.EquipmentRepository;
import dk.sdu.timetable.allocation.data.JdbcBuildingRepository;
import dk.sdu.timetable.allocation.data.JdbcClassroomRepository;
import dk.sdu.timetable.allocation.data.JdbcEquipmentRepository;
import dk.sdu.timetable.allocation.data.JdbcRoomTypeRepository;
import dk.sdu.timetable.allocation.data.RoomTypeRepository;
import dk.sdu.timetable.allocation.domain.DefaultClassroomService;
import dk.sdu.timetable.allocation.domain.DefaultEquipmentService;
import dk.sdu.timetable.allocation.domain.RoomQueryService;
import dk.sdu.timetable.allocation.web.RoomHandlers;
import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.ScheduleQuery;
import java.time.LocalDate;

/**
 * Entry point of the allocation module.
 */
public final class AllocationFeature implements Feature {

    private BuildingRepository buildings;
    private ClassroomRepository classrooms;
    private RoomTypeRepository roomTypes;
    private EquipmentRepository equipment;
    private RoomQueryService query;

    @Override
    public String id() {
        return "allocation";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V300__allocation.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        buildings = new JdbcBuildingRepository(ctx.db());
        classrooms = new JdbcClassroomRepository(ctx.db());
        roomTypes = new JdbcRoomTypeRepository(ctx.db());
        equipment = new JdbcEquipmentRepository(ctx.db());
        query = new RoomQueryService(buildings, classrooms, roomTypes, equipment, () -> ctx.find(ScheduleQuery.class));
        ctx.publish(RoomQuery.class, query);
    }

    @Override
    public void start(FeatureContext ctx) {
        LocalDate today = LocalDate.now();
        var classroomService = new DefaultClassroomService(buildings, classrooms, roomTypes, classroomId ->
                ctx.find(ScheduleQuery.class)
                        .map(s -> !s.getSessionByClassroomIdAndPeriod(classroomId, today.minusYears(5), today.plusYears(5)).isEmpty())
                        .orElse(false));
        new RoomHandlers(classroomService, new DefaultEquipmentService(equipment), query).register(ctx.router());
    }

    @Override
    public void stop() {
    }
}
