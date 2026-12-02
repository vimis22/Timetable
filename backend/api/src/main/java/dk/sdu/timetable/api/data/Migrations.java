package dk.sdu.timetable.api.data;

import java.io.IOException;
import java.io.InputStream;
import java.io.UncheckedIOException;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;

/**
 * The SQL scripts a module needs. Scripts live in the module jar under
 * META-INF/migrations/ and are named V<version>__<description>.sql,
 * e.g. V200__course.sql. They run once, in version order across all modules.
 */
public record Migrations(List<Script> scripts) {

    public record Script(String name, String sql) {
    }

    public static Migrations none() {
        return new Migrations(List.of());
    }

    /** Loads scripts from META-INF/migrations/ in the given module. */
    public static Migrations load(Module module, String... fileNames) {
        List<Script> scripts = new ArrayList<>();
        for (String fileName : fileNames) {
            try (InputStream in = module.getResourceAsStream("META-INF/migrations/" + fileName)) {
                if (in == null) throw new IllegalStateException("Missing migration " + fileName + " in " + module.getName());
                scripts.add(new Script(fileName, new String(in.readAllBytes(), StandardCharsets.UTF_8)));
            } catch (IOException e) {
                throw new UncheckedIOException(e);
            }
        }
        return new Migrations(List.copyOf(scripts));
    }
}
