package dk.sdu.timetable.requests;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.CourseQuery;
import dk.sdu.timetable.api.query.RequirementQuery;
import dk.sdu.timetable.api.query.RoomQuery;
import dk.sdu.timetable.api.query.UserDirectory;
import dk.sdu.timetable.requests.data.ChangeRequestRepository;
import dk.sdu.timetable.requests.data.JdbcChangeRequestRepository;
import dk.sdu.timetable.requests.data.JdbcNeedsEquipmentRepository;
import dk.sdu.timetable.requests.data.JdbcPreferredTimeRepository;
import dk.sdu.timetable.requests.data.JdbcRequestedTimeRepository;
import dk.sdu.timetable.requests.data.JdbcRequirementRepository;
import dk.sdu.timetable.requests.data.PreferredTimeRepository;
import dk.sdu.timetable.requests.data.RequirementRepository;
import dk.sdu.timetable.requests.domain.DefaultChangeRequestService;
import dk.sdu.timetable.requests.domain.DefaultRequirementService;
import dk.sdu.timetable.requests.domain.RequirementQueryService;
import dk.sdu.timetable.requests.web.RequestHandlers;
import java.util.function.Supplier;

/**
 * Entry point of the requests module. Needs the course and allocation modules (CourseQuery, RoomQuery).
 */
public final class RequestsFeature implements Feature {

    private DefaultRequirementService requirementService;
    private DefaultChangeRequestService changeRequestService;

    @Override
    public String id() {
        return "requests";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V500__requests.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        Supplier<CourseQuery> courses = () -> required(ctx, CourseQuery.class);
        RequirementRepository requirements = new JdbcRequirementRepository(ctx.db());
        PreferredTimeRepository preferredTimes = new JdbcPreferredTimeRepository(ctx.db());
        ChangeRequestRepository changeRequests = new JdbcChangeRequestRepository(ctx.db());

        requirementService = new DefaultRequirementService(requirements, preferredTimes,
                new JdbcNeedsEquipmentRepository(ctx.db()), courses, ctx.events());
        changeRequestService = new DefaultChangeRequestService(changeRequests, new JdbcRequestedTimeRepository(ctx.db()),
                requirements, preferredTimes, ctx.events());
        ctx.publish(RequirementQuery.class, new RequirementQueryService(requirements, changeRequests, requirementService, courses));
    }

    @Override
    public void start(FeatureContext ctx) {
        new RequestHandlers(requirementService, changeRequestService, () -> required(ctx, CourseQuery.class),
                () -> required(ctx, RoomQuery.class), () -> ctx.find(UserDirectory.class)).register(ctx.router());
    }

    @Override
    public void stop() {
    }

    private static <T> T required(FeatureContext ctx, Class<T> type) {
        return ctx.find(type).orElseThrow(() -> new IllegalStateException("The requests module needs " + type.getSimpleName()));
    }
}
