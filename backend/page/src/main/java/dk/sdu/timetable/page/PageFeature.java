package dk.sdu.timetable.page;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.page.domain.DefaultDashboardService;
import dk.sdu.timetable.page.web.DashboardHandlers;

/**
 * Entry point of the page module. Has no tables of its own.
 */
public final class PageFeature implements Feature {

    @Override
    public String id() {
        return "page";
    }

    @Override
    public Migrations migrations() {
        return Migrations.none();
    }

    @Override
    public void register(FeatureContext ctx) {
    }

    @Override
    public void start(FeatureContext ctx) {
        new DashboardHandlers(new DefaultDashboardService(ctx)).register(ctx.router());
    }

    @Override
    public void stop() {
    }
}
