package dk.sdu.timetable.availability;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.api.query.AvailabilityQuery;
import dk.sdu.timetable.availability.data.ClassroomAvailabilityRepository;
import dk.sdu.timetable.availability.data.ClassroomClosureRepository;
import dk.sdu.timetable.availability.data.JdbcClassroomAvailabilityRepository;
import dk.sdu.timetable.availability.data.JdbcClassroomClosureRepository;
import dk.sdu.timetable.availability.data.JdbcTeacherAbsenceRepository;
import dk.sdu.timetable.availability.data.JdbcTeacherAvailabilityRepository;
import dk.sdu.timetable.availability.data.TeacherAbsenceRepository;
import dk.sdu.timetable.availability.data.TeacherAvailabilityRepository;
import dk.sdu.timetable.availability.domain.AvailabilityQueryService;
import dk.sdu.timetable.availability.domain.DefaultAvailabilityService;
import dk.sdu.timetable.availability.web.AvailabilityHandlers;

/**
 * Entry point of the availability module.
 */
public final class AvailabilityFeature implements Feature {

    private TeacherAvailabilityRepository teacherWeeks;
    private ClassroomAvailabilityRepository classroomWeeks;
    private TeacherAbsenceRepository absences;
    private ClassroomClosureRepository closures;
    private AvailabilityQueryService query;

    @Override
    public String id() {
        return "availability";
    }

    @Override
    public Migrations migrations() {
        return Migrations.load(getClass().getModule(), "V400__availability.sql");
    }

    @Override
    public void register(FeatureContext ctx) {
        teacherWeeks = new JdbcTeacherAvailabilityRepository(ctx.db());
        classroomWeeks = new JdbcClassroomAvailabilityRepository(ctx.db());
        absences = new JdbcTeacherAbsenceRepository(ctx.db());
        closures = new JdbcClassroomClosureRepository(ctx.db());
        query = new AvailabilityQueryService(teacherWeeks, classroomWeeks, absences, closures);
        ctx.publish(AvailabilityQuery.class, query);
    }

    @Override
    public void start(FeatureContext ctx) {
        var service = new DefaultAvailabilityService(teacherWeeks, classroomWeeks, absences, closures, ctx.events());
        new AvailabilityHandlers(service, query, absences).register(ctx.router());
    }

    @Override
    public void stop() {
    }
}
