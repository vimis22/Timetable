# Interfaces i SDU Timetable

Oversigt over alle interfaces i backend, modul for modul.
Bygger på `docs/er-diagram.puml` og `database/schema.sql`.

## Navngivning: `operation` + `Entity` + `By` + `Attribute`

Alle domæne-metoder følger samme struktur, så man kan se ud fra navnet,
hvilken entitet i ER-diagrammet metoden arbejder på, og hvordan rækken findes.

```
get      Course        By  Id                       →  getCourseById(courseId)
get      Session       By  TeacherId And Period     →  getSessionByTeacherIdAndPeriod(teacherId, from, to)
update   Classroom     By  Id                       →  updateClassroomById(classroomId, info)
delete   Teaches       By  TeacherId And CourseOfferingId
create   User                                       →  createUser(userInfo)
```

| Del | Regel |
|---|---|
| **operation** | `create`, `get`, `update`, `delete`. Desuden `exists`, `count` og domænehandlinger (`approve`, `reject`, `move`, `cancel`, `publish` …) |
| **Entity** | Navnet fra ER-diagrammet i CamelCase: `User`, `Course`, `CourseOffering`, `SessionSeries`, `ChangeRequest`. Relationer bruger relationsnavnet: `Teaches`, `Contains`, `ClassroomType`, `SuitableRoom` |
| **By + Attribute** | Det, der finder rækken/rækkerne: `ById`, `ByCode`, `ByTeacherId`. Flere attributter samles med `And`: `ByTeacherIdAndSemesterId` |
| **create** | Har normalt intet `By`, fordi rækken ikke findes endnu: `createCourse(CourseInfo)`. Undtagelse: relationer mellem to eksisterende rækker: `createTeachesByTeacherIdAndCourseOfferingId(...)` |
| **Alle rækker** | `getAll<Entity>s()`, fx `getAllBuildings()` |
| **Period** | Kort for to parametre `from` og `to` |

Returtyper:

| Situation | Returnerer |
|---|---|
| `get…ById`, `get…ByCode`, `get…ByUsername` (højst én) | `Optional<T>` |
| Andre `get…By…` og `getAll…` (mange) | `List<T>` (kan være tom) |
| `create…` | Det oprettede objekt |
| `update…`, `delete…` | `void` |
| `exists…` | `boolean` |
| `count…` | `long` |

Fejl ("findes ikke", "findes allerede", "deadline overskredet") kastes som exceptions, ikke returkoder.

Typer: `int` = id, `LocalTime` = `TIME`, `LocalDate` = `DATE`, `LocalDateTime` = `TIMESTAMP`.
`<Entity>Info` = input til `create` og `update`. `<Entity>Ref` = data, der deles mellem moduler.

Markering: ✅ findes allerede i skelettet · 🆕 nyt i forhold til skelettet.

## Tre lag

| Lag | Indeholder | Synligt for andre moduler? |
|---|---|---|
| **API** (i modulet `api`) | Det, andre moduler må bruge. Mest `get`. | Ja – `exports` i `module-info.java` |
| **Service** (i modulet) | Use cases med regler – kaldes fra modulets egne handlers | Nej |
| **Repository** (i modulet) | CRUD på modulets egne tabeller | Nej |

---

## Oversigt

| Modul | API (delt) | Services | Repositories |
|---|---|---|---|
| api | 12 basis-interfaces | – | – |
| user | `AuthService`, `UserDirectory` | `UserService` | `UserRepository` |
| course | `CourseQuery` | `CourseService`, `SemesterService`, `TeachingService` | `CourseRepository`, `CourseTypeRepository`, `SemesterRepository`, `CourseOfferingRepository`, `TeachesRepository` |
| allocation | `RoomQuery` | `ClassroomService`, `EquipmentService` | `BuildingRepository`, `ClassroomRepository`, `RoomTypeRepository`, `EquipmentRepository` |
| availability | `AvailabilityQuery` | `AvailabilityService` | `TeacherAvailabilityRepository`, `ClassroomAvailabilityRepository`, `TeacherAbsenceRepository`, `ClassroomClosureRepository` |
| requests | `RequirementQuery` | `RequirementService`, `ChangeRequestService` | `RequirementRepository`, `PreferredTimeRepository`, `NeedsEquipmentRepository`, `ChangeRequestRepository`, `RequestedTimeRepository` |
| scheduling | `ScheduleQuery` | `ScheduleService`, `SessionGenerator` | `SessionSeriesRepository`, `SessionRepository` |
| conflicts | `ConflictQuery` 🆕 | `ConflictRule` | – (beregner, gemmer intet) |
| notifications | – (lytter på events) | `NotificationService` | `NotificationRepository` |
| systemlog | `SystemLog` | – (lytter på events) | `LogEntryRepository` |
| language | `Translator` | – | – |
| page | – | `DashboardService` | – |
| datamanager | implementerer `Database` | – | – |
| main, web | – (ingen domæne-interfaces) | – | – |

---

## 1. `api` – fælles kontrakter

Interfacene her er teknisk infrastruktur (web, database, events), ikke entiteter fra ER-diagrammet.
Derfor følger de **ikke** `operationEntityByAttribute`. `Router.get/post/put/delete` er fx HTTP-metoder.

### module
```java
public interface Feature {                                   // ✅ every plug-in module implements this
    String id();
    Migrations migrations();
    void register(FeatureContext ctx);                       // phase 1: publish own services
    void start(FeatureContext ctx);                          // phase 2: routes, events, look up others
    void stop();
}

public interface FeatureContext {                            // ✅ what main hands to each feature
    Database db();
    SystemLog log();
    EventBus events();
    Router router();
    Optional<String> config(String key);
    <T> void publish(Class<T> type, T implementation);
    <T> Optional<T> find(Class<T> type);
}
```

### http
```java
public interface Router {                                    // ✅
    void get(String path, Access access, Handler handler);
    void post(String path, Access access, Handler handler);
    void put(String path, Access access, Handler handler);
    void delete(String path, Access access, Handler handler);
}

public interface Handler {                                   // ✅
    Object handle(Request request) throws Exception;
}

public interface Request {                                   // ✅
    String pathParam(String name);
    Optional<String> query(String name);
    <T> T body(Class<T> type);
    CurrentUser user();
    Optional<CurrentUser> userIfPresent();
}
```

### data
```java
public interface Database {                                  // ✅ implemented by datamanager
    <T> T inTransaction(TxWork<T> work);
    <T> T read(TxWork<T> work);
}

public interface Tx {                                        // ✅
    <T> List<T> list(String sql, RowMapper<T> mapper, Object... params);
    <T> Optional<T> one(String sql, RowMapper<T> mapper, Object... params);
    int update(String sql, Object... params);
    int insert(String sql, Object... params);                // returns the new id
}

public interface TxWork<T> { T run(Tx tx) throws Exception; }                 // ✅
public interface RowMapper<T> { T map(ResultSet row) throws SQLException; }   // ✅
```

### log
```java
public interface SystemLog {                                 // ✅ implemented by systemlog
    void info(String source, String message);
    void warn(String source, String message);
    void error(String source, String message, Throwable error);
    void audit(CurrentUser actor, String action, String entityType, int entityId, String details);
}
```

### event
```java
public interface DomainEvent { LocalDateTime occurredAt(); }                  // ✅

public interface EventBus {                                  // ✅ implemented by main
    void publish(DomainEvent event);
    <E extends DomainEvent> void subscribe(Class<E> type, Consumer<E> listener);
}
```

Events (records):

| Event | Sendes af | Lyttes på af |
|---|---|---|
| `CourseOfferingCreated` ✅ | course | systemlog |
| `TeacherAssigned` (✅ hedder `LecturerAssigned` i skelettet) | course | notifications, systemlog |
| `RequirementsSubmitted` ✅ | requests | notifications, systemlog |
| `ChangeRequestSubmitted` ✅ | requests | notifications (til planners), systemlog |
| `ChangeRequestDecided` ✅ | requests | notifications (til underviser), systemlog |
| `TeacherAbsenceRegistered` 🆕 | availability | conflicts, notifications |
| `SessionMoved` 🆕 | scheduling | notifications, systemlog |
| `SessionCancelled` 🆕 | scheduling | notifications, systemlog |
| `SchedulePublished` (✅ hedder `ScheduleGenerated` i skelettet) | scheduling | notifications, systemlog |
| `ConflictDetected` ✅ | conflicts | page |

### security og i18n
Står under det modul, der implementerer dem: `AuthService` under **user** (afsnit 2), `Translator` under **language** (afsnit 11).

---

## 2. `user` – brugere og login

**Tabeller:** `app_user`, `admin`, `planner`, `teacher`

### API
```java
public interface AuthService {                               // ✅ used by main (login, sessions)
    Optional<CurrentUser> authenticateUserByUsernameAndPassword(String username, String password);
    Optional<CurrentUser> getActiveUserById(int userId);
}

public interface UserDirectory {                             // ✅ used by course, requests, page
    Optional<UserRef> getUserById(int userId);
    List<UserRef> getUserByRole(Role role);                  // e.g. all teachers for "Assign Lecturer"
}
```

### Service
```java
interface UserService {                                      // called by: Admin
    UserRef createUser(UserInfo info, Role role);
    void updateUserById(int userId, UserInfo info);          // name, email, work phone
    void updateUserRoleById(int userId, Role role);
    void deactivateUserById(int userId);                     // users are deactivated, not deleted
    void activateUserById(int userId);
    void resetUserPasswordById(int userId, String newPassword);   // replaces reset_admin_password.php
}
```

### Repository
```java
interface UserRepository {
    User createUser(UserInfo info, String passwordHash);
    Optional<User> getUserById(int userId);
    Optional<User> getUserByUsername(String username);
    List<User> getUserByRole(Role role);
    void updateUserById(int userId, UserInfo info);
    void updateUserPasswordHashById(int userId, String passwordHash);
    void updateUserIsActiveById(int userId, boolean isActive);
    void updateUserRoleById(int userId, Role role);          // moves the user between admin/planner/teacher
}
```

---

## 3. `course` – kurser, semestre og udbud

**Tabeller:** `course`, `course_type`, `course_has_type`, `semester`, `course_offering`, `teaches`

### API
```java
public interface CourseQuery {                               // ✅ used by requests, scheduling, page
    Optional<CourseRef> getCourseById(int courseId);
    Optional<CourseOfferingRef> getCourseOfferingById(int courseOfferingId);
    Optional<SemesterRef> getSemesterByCode(SemesterCode code);
    List<CourseOfferingRef> getCourseOfferingBySemesterCode(SemesterCode code);    // not muted
    List<CourseOfferingRef> getCourseOfferingByTeacherIdAndSemesterCode(int teacherId, SemesterCode code);
    List<Integer> getTeachesByCourseOfferingId(int courseOfferingId);              // teacher ids
    boolean existsTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
}
```

### Services
```java
interface CourseService {                                    // called by: Admin
    Course createCourse(CourseInfo info);
    void updateCourseById(int courseId, CourseInfo info);
    void updateHasTypeByCourseId(int courseId, Set<Integer> courseTypeIds);   // lecture, exercise, ...
    void deleteCourseById(int courseId);                     // blocked if the course has offerings
}

interface SemesterService {                                  // called by: Admin
    Semester createSemester(SemesterInfo info);              // term, year, dates, deadline
    CourseOffering createCourseOfferingByCourseIdAndSemesterId(int courseId, int semesterId);   // "Add Course"
    void createCourseOfferingBySemesterIdAndCourseIds(int semesterId, Set<Integer> courseIds);   // "Add All Courses"
    void updateSemesterById(int semesterId, SemesterInfo info);
    void updateCourseOfferingById(int courseOfferingId, CourseOfferingInfo info);   // student count
    void muteCourseOfferingById(int courseOfferingId);
    void unmuteCourseOfferingById(int courseOfferingId);
}

interface TeachingService {                                  // called by: Admin
    void createTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    void deleteTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
}
```

### Repositories
```java
interface CourseRepository {
    Course createCourse(CourseInfo info);
    Optional<Course> getCourseById(int courseId);
    Optional<Course> getCourseByCode(String code);
    List<Course> getAllCourses();
    void updateCourseById(int courseId, CourseInfo info);
    void updateHasTypeByCourseId(int courseId, Set<Integer> courseTypeIds);
    void deleteCourseById(int courseId);
}

interface CourseTypeRepository {
    CourseType createCourseType(CourseTypeInfo info);
    List<CourseType> getAllCourseTypes();
    void deleteCourseTypeById(int courseTypeId);
}

interface SemesterRepository {
    Semester createSemester(SemesterInfo info);
    Optional<Semester> getSemesterById(int semesterId);
    Optional<Semester> getSemesterByCode(SemesterCode code);
    List<Semester> getAllSemesters();
    void updateSemesterById(int semesterId, SemesterInfo info);
    void updateSemesterScheduleStatusById(int semesterId, ScheduleStatus status);   // DRAFT / PUBLISHED
}

interface CourseOfferingRepository {
    CourseOffering createCourseOffering(CourseOfferingInfo info);
    Optional<CourseOffering> getCourseOfferingById(int courseOfferingId);
    Optional<CourseOffering> getCourseOfferingByCourseIdAndSemesterId(int courseId, int semesterId);
    List<CourseOffering> getCourseOfferingBySemesterIdAndIsMuted(int semesterId, boolean isMuted);
    void updateCourseOfferingById(int courseOfferingId, CourseOfferingInfo info);
    void updateCourseOfferingIsMutedById(int courseOfferingId, boolean isMuted);
}

interface TeachesRepository {                                // relationship Teaches (M:N)
    void createTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    boolean existsTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<Teaches> getTeachesByCourseOfferingId(int courseOfferingId);
    List<Teaches> getTeachesByTeacherIdAndSemesterId(int teacherId, int semesterId);
    void deleteTeachesByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
}
```

---

## 4. `allocation` – bygninger, lokaler og udstyr

**Tabeller:** `building`, `classroom`, `room_type`, `classroom_room_type`, `suitable_room`, `equipment_type`, `equipment`, `classroom_equipment`

### API
```java
public interface RoomQuery {                                 // ✅ used by requests, scheduling, conflicts
    Optional<ClassroomRef> getClassroomById(int classroomId);
    List<ClassroomRef> getAllClassrooms();
    List<ClassroomRef> getClassroomByTeacherId(int teacherId);      // "My Classroom" (from the schedule)
    List<BuildingRef> getAllBuildings();
    List<RoomTypeRef> getAllRoomTypes();
    List<EquipmentRef> getAllEquipment();
    boolean existsSuitableRoomByClassroomIdAndCourseTypeId(int classroomId, int courseTypeId);   // experiment → laboratory
}
```

### Services
```java
interface ClassroomService {                                 // called by: Admin, Planner
    Building createBuilding(BuildingInfo info);
    Classroom createClassroom(ClassroomInfo info);
    void updateClassroomById(int classroomId, ClassroomInfo info);
    void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds);              // Classroom_Type
    void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId); // Contains
    void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds);              // Suitable_Room
    void deleteClassroomById(int classroomId);               // blocked if sessions use it
}

interface EquipmentService {                                 // called by: Admin
    EquipmentType createEquipmentType(EquipmentTypeInfo info);
    Equipment createEquipment(EquipmentInfo info);
    void deleteEquipmentById(int equipmentId);
}
```

### Repositories
```java
interface BuildingRepository {
    Building createBuilding(BuildingInfo info);
    Optional<Building> getBuildingById(int buildingId);
    List<Building> getAllBuildings();
    void updateBuildingById(int buildingId, BuildingInfo info);
    void deleteBuildingById(int buildingId);
}

interface ClassroomRepository {
    Classroom createClassroom(ClassroomInfo info);
    Optional<Classroom> getClassroomById(int classroomId);
    List<Classroom> getAllClassrooms();
    List<Classroom> getClassroomByBuildingId(int buildingId);
    void updateClassroomById(int classroomId, ClassroomInfo info);
    void updateClassroomTypeByClassroomId(int classroomId, Set<Integer> roomTypeIds);
    void updateContainsByClassroomId(int classroomId, Map<Integer, Integer> quantityByEquipmentId);
    void deleteClassroomById(int classroomId);
}

interface RoomTypeRepository {
    RoomType createRoomType(RoomTypeInfo info);
    List<RoomType> getAllRoomTypes();
    boolean existsSuitableRoomByRoomTypeIdAndCourseTypeId(int roomTypeId, int courseTypeId);
    void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds);
    void deleteRoomTypeById(int roomTypeId);
}

interface EquipmentRepository {
    Equipment createEquipment(EquipmentInfo info);
    EquipmentType createEquipmentType(EquipmentTypeInfo info);
    List<Equipment> getAllEquipment();
    List<EquipmentType> getAllEquipmentTypes();
    void deleteEquipmentById(int equipmentId);
}
```

---

## 5. `availability` – tilgængelighed og fravær

**Tabeller:** `teacher_availability`, `classroom_availability`, `teacher_absence`, `classroom_closure`

### API
```java
public interface AvailabilityQuery {                         // ✅ used by conflicts, scheduling
    boolean isTeacherAvailableByTeacherIdAndPeriod(int teacherId, LocalDateTime from, LocalDateTime to);
    boolean isClassroomAvailableByClassroomIdAndPeriod(int classroomId, LocalDateTime from, LocalDateTime to);
    List<WeeklySlot> getTeacherAvailabilityByTeacherId(int teacherId);
    List<WeeklySlot> getClassroomAvailabilityByClassroomId(int classroomId);
    List<TeacherAbsenceRef> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    List<ClassroomClosureRef> getClassroomClosureByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
}
```

### Service
```java
interface AvailabilityService {
    // called by: Teacher (own) and Planner
    TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info);                       // sends TeacherAbsenceRegistered
    void updateTeacherAvailabilityByTeacherId(int teacherId, List<WeeklySlot> slots);   // replaces the whole week
    void deleteTeacherAbsenceById(int teacherAbsenceId);

    // called by: Admin, Planner
    ClassroomClosure createClassroomClosure(ClassroomClosureInfo info);
    void updateClassroomAvailabilityByClassroomId(int classroomId, List<WeeklySlot> slots);
    void deleteClassroomClosureById(int classroomClosureId);
}
```

### Repositories
```java
interface TeacherAvailabilityRepository {
    List<WeeklySlot> getTeacherAvailabilityByTeacherId(int teacherId);
    void updateTeacherAvailabilityByTeacherId(int teacherId, List<WeeklySlot> slots);
}

interface ClassroomAvailabilityRepository {
    List<WeeklySlot> getClassroomAvailabilityByClassroomId(int classroomId);
    void updateClassroomAvailabilityByClassroomId(int classroomId, List<WeeklySlot> slots);
}

interface TeacherAbsenceRepository {
    TeacherAbsence createTeacherAbsence(TeacherAbsenceInfo info);
    List<TeacherAbsence> getTeacherAbsenceByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    void deleteTeacherAbsenceById(int teacherAbsenceId);
}

interface ClassroomClosureRepository {
    ClassroomClosure createClassroomClosure(ClassroomClosureInfo info);
    List<ClassroomClosure> getClassroomClosureByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
    void deleteClassroomClosureById(int classroomClosureId);
}
```

---

## 6. `requests` – krav og ændringsanmodninger

**Tabeller:** `requirement`, `preferred_time`, `requirement_equipment`, `change_request`, `requested_time`

### API
```java
public interface RequirementQuery {                          // ✅ used by scheduling, page
    List<RequirementRef> getRequirementBySemesterCode(SemesterCode code);
    List<RequirementRef> getRequirementByCourseOfferingId(int courseOfferingId);
    long countChangeRequestByStatus(RequestStatus status);   // dashboard: pending requests
}
```

### Services
```java
interface RequirementService {                               // called by: Teacher
    // One requirement per teacher, course offering and course type. Locked once created.
    Requirement createRequirement(RequirementInfo info);     // also creates its Preferred_Time and Needs_Equipment rows
    Optional<Requirement> getRequirementById(int requirementId);
    List<Requirement> getRequirementByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<Requirement> getRequirementByTeacherIdAndSemesterCode(int teacherId, SemesterCode code);
}

interface ChangeRequestService {
    // called by: Teacher
    ChangeRequest createChangeRequest(ChangeRequestInfo info);   // also creates its Requested_Time rows
    List<ChangeRequest> getChangeRequestByTeacherId(int teacherId);

    // called by: Planner
    List<ChangeRequest> getChangeRequestByStatus(RequestStatus status);
    void approveChangeRequestById(int changeRequestId, int plannerId, String response);
    void rejectChangeRequestById(int changeRequestId, int plannerId, String response);
}
```

### Repositories
```java
interface RequirementRepository {
    Requirement createRequirement(RequirementInfo info);
    Optional<Requirement> getRequirementById(int requirementId);
    Optional<Requirement> getRequirementByTeacherIdAndCourseOfferingIdAndCourseTypeId(int teacherId, int courseOfferingId, int courseTypeId);
    List<Requirement> getRequirementByTeacherIdAndCourseOfferingId(int teacherId, int courseOfferingId);
    List<Requirement> getRequirementByTeacherIdAndSemesterId(int teacherId, int semesterId);
    List<Requirement> getRequirementByCourseOfferingId(int courseOfferingId);
    List<Requirement> getRequirementBySemesterId(int semesterId);
    void updateRequirementById(int requirementId, RequirementInfo info);   // only when a change request is approved
}

interface PreferredTimeRepository {                          // relationship Preferred_Time_List (1:N)
    PreferredTime createPreferredTime(PreferredTimeInfo info);
    List<PreferredTime> getPreferredTimeByRequirementId(int requirementId);
    void deletePreferredTimeByRequirementId(int requirementId);
}

interface NeedsEquipmentRepository {                         // relationship Needs_Equipment (M:N)
    void createNeedsEquipmentByRequirementIdAndEquipmentId(int requirementId, int equipmentId, int quantity);
    List<NeedsEquipment> getNeedsEquipmentByRequirementId(int requirementId);
    void deleteNeedsEquipmentByRequirementId(int requirementId);
}

interface ChangeRequestRepository {
    ChangeRequest createChangeRequest(ChangeRequestInfo info);
    Optional<ChangeRequest> getChangeRequestById(int changeRequestId);
    List<ChangeRequest> getChangeRequestByTeacherId(int teacherId);
    List<ChangeRequest> getChangeRequestByStatus(RequestStatus status);
    boolean existsChangeRequestByRequirementIdAndRequestTypeAndStatus(int requirementId, ChangeRequestType type, RequestStatus status);
    long countChangeRequestByStatus(RequestStatus status);
    void updateChangeRequestStatusById(int changeRequestId, RequestStatus status, int plannerId, String response);
}

interface RequestedTimeRepository {                          // relationship Requested_Time_List (1:N)
    RequestedTime createRequestedTime(RequestedTimeInfo info);
    List<RequestedTime> getRequestedTimeByChangeRequestId(int changeRequestId);
}
```

---

## 7. `scheduling` – skemaet

**Tabeller:** `session_series`, `session`

### API
```java
public interface ScheduleQuery {                             // ✅ used by conflicts, page, allocation
    List<SessionRef> getSessionBySemesterCode(SemesterCode code);
    List<SessionRef> getSessionByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    List<SessionRef> getSessionByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
}
```

### Services
```java
interface ScheduleService {                                  // called by: Planner
    // Weekly pattern for the whole semester; generates one Session per week.
    SessionSeries createSessionSeries(SessionSeriesInfo info);
    // "All future sessions": changes the pattern from a date; sessions changed one by one are kept.
    void updateSessionSeriesByIdAndFromDate(int sessionSeriesId, SessionSeriesInfo info, LocalDate fromDate);
    void deleteSessionSeriesById(int sessionSeriesId);

    // "Only this time" (also used by drag and drop). Returns the conflicts after the move.
    List<Conflict> moveSessionById(int sessionId, SessionMoveInfo move);
    void cancelSessionById(int sessionId, String reason);
    void restoreSessionById(int sessionId);

    // Only possible when the semester has no conflicts.
    void publishScheduleBySemesterCode(SemesterCode code);
    void unpublishScheduleBySemesterCode(SemesterCode code);
}

// Pure calculation, no database: easy to unit test.
interface SessionGenerator {
    List<SessionInfo> generateSessionBySessionSeriesAndPeriod(SessionSeries series, LocalDate from, LocalDate to);
}
```

### Repositories
```java
interface SessionSeriesRepository {
    SessionSeries createSessionSeries(SessionSeriesInfo info);
    Optional<SessionSeries> getSessionSeriesById(int sessionSeriesId);
    List<SessionSeries> getSessionSeriesBySemesterId(int semesterId);
    void updateSessionSeriesById(int sessionSeriesId, SessionSeriesInfo info);
    void deleteSessionSeriesById(int sessionSeriesId);
}

interface SessionRepository {
    void createSessions(List<SessionInfo> sessions);
    Optional<Session> getSessionById(int sessionId);
    List<Session> getSessionBySessionSeriesId(int sessionSeriesId);
    List<Session> getSessionBySemesterId(int semesterId);
    List<Session> getSessionByTeacherIdAndPeriod(int teacherId, LocalDate from, LocalDate to);
    List<Session> getSessionByClassroomIdAndPeriod(int classroomId, LocalDate from, LocalDate to);
    void updateSessionById(int sessionId, SessionMoveInfo move);                  // sets is_modified = true
    void updateSessionStatusById(int sessionId, SessionStatus status, String reason);
    // Before regenerating "all future": removes only sessions that were NOT changed one by one.
    void deleteSessionBySessionSeriesIdAndFromDate(int sessionSeriesId, LocalDate fromDate);
}
```

---

## 8. `conflicts` – konflikttjek

**Tabeller:** ingen. Konflikter beregnes ud fra sessioner, tilgængelighed og lokaler.

### API
```java
public interface ConflictQuery {                             // 🆕 used by scheduling (drag and drop), page
    List<Conflict> getConflictBySemesterCode(SemesterCode code);
    // Check a move BEFORE it is saved, so the UI can show red/green while dragging.
    List<Conflict> getConflictBySessionCandidate(SessionCandidate candidate);
}
```

### Regler (strategy pattern)
```java
// One class per rule. A new rule = a new class; nothing else changes.
interface ConflictRule {
    List<Conflict> getConflictBySessionCandidate(SessionCandidate candidate, ScheduleSnapshot schedule);
}
```

| Regel | Konflikt når … |
|---|---|
| `RoomDoubleBookedRule` | samme lokale, overlappende tid |
| `TeacherDoubleBookedRule` | samme underviser, overlappende tid |
| `TeacherUnavailableRule` | uden for underviserens ugentlige tilgængelighed |
| `TeacherAbsentRule` | underviseren har registreret fravær |
| `ClassroomClosedRule` | lokalet er lukket eller uden for åbningstid |
| `RoomTooSmallRule` | `capacity` < `student_count` |
| `RoomUnsuitableRule` | lokaletypen passer ikke til undervisningstypen (`suitable_room`) |

---

## 9. `notifications` – beskeder

**Tabeller:** `notification`

Andre moduler kalder ikke notifications direkte. De sender events, og notifications lytter.

### Service
```java
interface NotificationService {                              // called by: all roles (own notifications)
    List<Notification> getNotificationByUserId(int userId);
    List<Notification> getNotificationByUserIdAndIsRead(int userId, boolean isRead);
    long countNotificationByUserIdAndIsRead(int userId, boolean isRead);
    void updateNotificationIsReadById(int notificationId);   // mark one as read
    void updateNotificationIsReadByUserId(int userId);       // mark all as read
}
```

### Repository
```java
interface NotificationRepository {
    Notification createNotification(NotificationInfo info);
    List<Notification> getNotificationByUserId(int userId);
    List<Notification> getNotificationByUserIdAndIsRead(int userId, boolean isRead);
    long countNotificationByUserIdAndIsRead(int userId, boolean isRead);
    void updateNotificationIsReadById(int notificationId);
    void updateNotificationIsReadByUserId(int userId);
}
```

---

## 10. `systemlog` – log og historik

**Tabeller:** `log_entry`

`SystemLog` (se `api`) er det delte interface. Modulet lytter også på events og gemmer dem som historik.

### Repository
```java
interface LogEntryRepository {
    LogEntry createLogEntry(LogEntryInfo info);
    List<LogEntry> getAllLogEntries(int limit);                                     // newest first
    List<LogEntry> getLogEntryByEntityTypeAndEntityId(String entityType, int entityId);   // "who moved session 42?"
    List<LogEntry> getLogEntryByUserId(int userId);
}
```

---

## 11. `language`, `page`, `datamanager`, `main`, `web`

**language** – ingen tabeller; tekster ligger i filer.
```java
public interface Translator {                                // ✅ used by all modules that show text
    String getTranslationByKeyAndLocale(String key, Locale locale, Object... args);
}
```

**page** – samler data til dashboards via de delte API-interfaces. Ingen egne tabeller.
```java
interface DashboardService {
    AdminDashboard getAdminDashboard();                                              // courses, semesters, users
    PlannerDashboard getPlannerDashboardBySemesterCode(SemesterCode code);           // conflicts, pending requests
    TeacherDashboard getTeacherDashboardByTeacherIdAndSemesterCode(int teacherId, SemesterCode code);
}
```

**datamanager** – implementerer `Database`. Kører modulernes SQL-migrationer ved opstart.

**main** – starter serveren, finder modulerne og implementerer `EventBus`, `FeatureContext` og `Router`. Ingen domæne-interfaces.

**web** – serverer React-frontenden. Ingen interfaces.

---

## Hvor ligger filerne?

Alle interfaces ovenfor findes nu som Java-filer (kun signaturer, ingen implementering):

| Lag | Placering | Eksempel |
|---|---|---|
| API | `backend/api/src/main/java/dk/sdu/timetable/api/<område>/` | `api/query/CourseQuery.java` |
| Service | `backend/<modul>/src/main/java/dk/sdu/timetable/<modul>/domain/` | `course/domain/SemesterService.java` |
| Repository | `backend/<modul>/src/main/java/dk/sdu/timetable/<modul>/data/` | `course/data/TeachesRepository.java` |
| Entiteter og `Info`-typer | samme `domain/`-pakke, som tomme records | `course/domain/CourseInfo.java` |
| Delte typer | `backend/api/src/main/java/dk/sdu/timetable/api/model/` | `api/model/CourseOfferingRef.java` |

De klasser, der senere skal implementere interfacene, findes allerede som **tomme, abstrakte klasser**:

| Implementerer | Klasse |
|---|---|
| `Feature` | `<Modul>Feature` i hvert modul, fx `CourseFeature` |
| `AuthService`, `UserDirectory` | `user.domain.SessionAuthService`, `user.domain.UserDirectoryService` |
| `CourseQuery`, `RoomQuery`, `AvailabilityQuery`, `RequirementQuery`, `ScheduleQuery` | `<Navn>QueryService` i modulets `domain/` |
| `ConflictQuery`, `ConflictRule` | `conflicts.domain.ConflictDetector` og de 7 regler i `conflicts.rules` |
| `Database`, `Tx` | `datamanager.PostgresDatabase`, `datamanager.JdbcTx` |
| `SystemLog` | `systemlog.DatabaseSystemLog` |
| `Translator` | `language.domain.BundleTranslator` |
| `FeatureContext`, `Router`, `EventBus` | `main.bootstrap.DefaultFeatureContext`, `main.http.JavalinRouter`, `main.event.SimpleEventBus` |

Java accepterer kun konkrete klasser i `provides … with …`. Derfor er de linjer **udkommenteret** i
`module-info.java`, indtil klassen er implementeret. Når en klasse implementeres: fjern `abstract`
og fjern `//` foran dens `provides`-linje.

## Ændringer i forhold til skelettet

Er gennemført i koden. Tabellen viser, hvad der blev ændret:

| Skelet | Ændring | Grund |
|---|---|---|
| `LecturerAssigned` | Omdøb til `TeacherAssigned` | Rollen hedder Teacher i ER-diagrammet |
| `ScheduleGenerated` | Omdøb til `SchedulePublished` | Skemaet publiceres; det genereres ikke |
| – | Tilføj `ConflictQuery` | Bruges af scheduling til træk og slip |
| – | Tilføj events `SessionMoved`, `SessionCancelled`, `TeacherAbsenceRegistered` | Ændringer midt i semestret |
| `RoomRef` | Omdøb til `ClassroomRef` | Entiteten hedder Classroom i ER-diagrammet |
| – | Tilføj `SemesterRef`, `CourseOfferingRef`, `SessionRef`, `RequirementRef`, `BuildingRef`, `RoomTypeRef`, `EquipmentRef`, `TeacherAbsenceRef`, `ClassroomClosureRef`, `Conflict`, `SessionCandidate`, `RequestStatus` | Data, der deles mellem modulerne |
| `TimeSlot` (fast formiddag/eftermiddag) | Erstat med `WeeklySlot(weekday, start, end)` | Fleksible tider på minuttet |
| `OfferingRepository`-klassen i course | Omdøb til `CourseOfferingRepository` | Entiteten hedder Course_Offering i ER-diagrammet |

## Tilføjet under implementeringen

Implementeringen viste, at disse metoder manglede. De følger samme navngivning og CRUD-rækkefølge:

| Interface | Tilføjet | Hvorfor |
|---|---|---|
| `Database` | `void migrate(List<Migrations> migrations)` | main samler alle modulers SQL-scripts; datamanager kører dem |
| `CourseQuery` | `getAllCourseTypes()`, `getHasTypeByCourseId(int courseId)` | requests skal vide kursets undervisningstyper (krav gælder pr. type) |
| `CourseTypeRepository` | `getCourseTypeByCourseId(int courseId)` | bruges af `CourseQuery.getHasTypeByCourseId` |
| `ClassroomRepository` | `getClassroomTypeByClassroomId(int)`, `getContainsByClassroomId(int)` | et lokales typer og udstyr skal kunne læses |
| `RoomTypeRepository` | `getSuitableRoomByCourseTypeId(int)` | uden regler for en undervisningstype passer alle lokaler |
| `TeacherAbsenceRepository` | `getTeacherAbsenceById(int)` | en underviser må kun slette sit eget fravær |
| Events | `ScheduleUnpublished` | scheduling sender events; course (som ejer semester-tabellen) opdaterer status |
| Delte typer | `CourseTypeRef` | undervisningstype delt mellem modulerne |

Login, logout og "hvem er jeg" (`/api/user/login`, `/logout`, `/me`) ligger i **main**, fordi sessioner er
infrastruktur. Selve kontrollen af brugernavn og kodeord sker i user-modulet gennem `AuthService`.
