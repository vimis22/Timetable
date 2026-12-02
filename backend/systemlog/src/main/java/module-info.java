/**
 * Application, error and audit logging.
 */
module dk.sdu.timetable.systemlog {
    requires dk.sdu.timetable.api;

    uses dk.sdu.timetable.api.data.Database;

    opens dk.sdu.timetable.systemlog.domain to com.fasterxml.jackson.databind;

    provides dk.sdu.timetable.api.log.SystemLog with dk.sdu.timetable.systemlog.DatabaseSystemLog;
    provides dk.sdu.timetable.api.module.Feature with dk.sdu.timetable.systemlog.SystemLogFeature;
}
