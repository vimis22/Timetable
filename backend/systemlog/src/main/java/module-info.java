/**
 * Application, error and audit logging.
 */
module dk.sdu.timetable.systemlog {
    requires dk.sdu.timetable.api;

    provides dk.sdu.timetable.api.log.SystemLog with dk.sdu.timetable.systemlog.DatabaseSystemLog;
}
