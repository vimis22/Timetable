package dk.sdu.timetable.conflicts;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.ConflictQuery;
import dk.sdu.timetable.conflicts.domain.ConflictDetector;
import dk.sdu.timetable.conflicts.rules.ClassroomClosedRule;
import dk.sdu.timetable.conflicts.rules.RoomDoubleBookedRule;
import dk.sdu.timetable.conflicts.rules.RoomTooSmallRule;
import dk.sdu.timetable.conflicts.rules.RoomUnsuitableRule;
import dk.sdu.timetable.conflicts.rules.TeacherAbsentRule;
import dk.sdu.timetable.conflicts.rules.TeacherDoubleBookedRule;
import dk.sdu.timetable.conflicts.rules.TeacherUnavailableRule;
import dk.sdu.timetable.conflicts.web.ConflictHandlers;
import java.util.List;

/**
 * Entry point of the conflicts module. A new rule = a new class added to the list below.
 */
public final class ConflictsFeature implements Feature {

    private ConflictDetector detector;

    @Override
    public String id() {
        return "conflicts";
    }

    @Override
    public Migrations migrations() {
        return Migrations.none();
    }

    @Override
    public void register(FeatureContext ctx) {
        detector = new ConflictDetector(List.of(
                new RoomDoubleBookedRule(), new TeacherDoubleBookedRule(), new TeacherUnavailableRule(),
                new TeacherAbsentRule(), new ClassroomClosedRule(), new RoomTooSmallRule(), new RoomUnsuitableRule()), ctx);
        ctx.publish(ConflictQuery.class, detector);
    }

    @Override
    public void start(FeatureContext ctx) {
        new ConflictHandlers(detector).register(ctx.router());
    }

    @Override
    public void stop() {
    }
}
