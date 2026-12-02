package dk.sdu.timetable.language.domain;

import dk.sdu.timetable.api.i18n.Translator;
import java.text.MessageFormat;
import java.util.LinkedHashMap;
import java.util.Locale;
import java.util.Map;
import java.util.MissingResourceException;
import java.util.ResourceBundle;

/**
 * Translator backed by messages.properties (English) and messages_da.properties (Danish).
 * An unknown key is returned as it is, so a missing translation is easy to spot.
 */
public final class BundleTranslator implements Translator {

    private static final String BUNDLE = "dk.sdu.timetable.language.messages";

    @Override
    public String getTranslationByKeyAndLocale(String key, Locale locale, Object... args) {
        try {
            return MessageFormat.format(bundle(locale).getString(key), args);
        } catch (MissingResourceException e) {
            return key;
        }
    }

    /** All texts of one language, e.g. for the frontend. */
    public Map<String, String> getAllTranslationsByLocale(Locale locale) {
        ResourceBundle bundle = bundle(locale);
        Map<String, String> texts = new LinkedHashMap<>();
        bundle.keySet().stream().sorted().forEach(key -> texts.put(key, bundle.getString(key)));
        return texts;
    }

    private ResourceBundle bundle(Locale locale) {
        return ResourceBundle.getBundle(BUNDLE, locale, getClass().getModule());
    }
}
