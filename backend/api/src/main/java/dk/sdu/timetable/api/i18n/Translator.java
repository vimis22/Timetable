package dk.sdu.timetable.api.i18n;

import java.util.Locale;

/**
 * Translates text keys (Danish/English). Implemented by language.
 */
public interface Translator {
    String getTranslationByKeyAndLocale(String key, Locale locale, Object... args);
}
