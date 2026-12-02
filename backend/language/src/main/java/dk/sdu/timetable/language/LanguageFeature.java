package dk.sdu.timetable.language;

import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.http.Access;
import dk.sdu.timetable.api.i18n.Translator;
import dk.sdu.timetable.api.module.Feature;
import dk.sdu.timetable.api.module.FeatureContext;
import dk.sdu.timetable.language.domain.BundleTranslator;
import java.util.Locale;

/**
 * Entry point of the language module.
 */
public final class LanguageFeature implements Feature {

    private final BundleTranslator translator = new BundleTranslator();

    @Override
    public String id() {
        return "language";
    }

    @Override
    public Migrations migrations() {
        return Migrations.none();
    }

    @Override
    public void register(FeatureContext ctx) {
        ctx.publish(Translator.class, translator);
    }

    @Override
    public void start(FeatureContext ctx) {
        ctx.router().get("/messages", Access.PUBLIC, request ->
                translator.getAllTranslationsByLocale(Locale.forLanguageTag(request.query("locale").orElse("en"))));
    }

    @Override
    public void stop() {
    }
}
