package dk.sdu.timetable.course.domain;

import dk.sdu.timetable.api.http.HttpException;
import dk.sdu.timetable.course.data.CourseRepository;
import java.util.Set;
import java.util.regex.Pattern;

/**
 * Course catalog rules (same rules as admin-add-courses.php).
 */
public final class DefaultCourseService implements CourseService {

    private static final Pattern CODE = Pattern.compile("^[A-Z0-9][A-Z0-9_-]{1,19}$");

    private final CourseRepository courses;
    private final OfferingCheck offerings;

    /** Tells whether a course is offered in any semester (deleting it is then blocked). */
    public interface OfferingCheck {
        boolean isOffered(int courseId);
    }

    public DefaultCourseService(CourseRepository courses, OfferingCheck offerings) {
        this.courses = courses;
        this.offerings = offerings;
    }

    @Override
    public Course createCourse(CourseInfo info) {
        CourseInfo clean = validate(info);
        if (courses.getCourseByCode(clean.code()).isPresent()) {
            throw HttpException.conflict("The course code " + clean.code() + " already exists.");
        }
        return courses.createCourse(clean);
    }

    @Override
    public void updateCourseById(int courseId, CourseInfo info) {
        find(courseId);
        courses.updateCourseById(courseId, validate(info));
    }

    @Override
    public void updateHasTypeByCourseId(int courseId, Set<Integer> courseTypeIds) {
        find(courseId);
        courses.updateHasTypeByCourseId(courseId, courseTypeIds);
    }

    @Override
    public void deleteCourseById(int courseId) {
        Course course = find(courseId);
        if (offerings.isOffered(courseId)) {
            throw HttpException.conflict(course.code() + " cannot be deleted because it is offered in a semester. Mute it instead.");
        }
        courses.deleteCourseById(courseId);
    }

    private Course find(int courseId) {
        return courses.getCourseById(courseId).orElseThrow(() -> HttpException.notFound("Course not found."));
    }

    private static CourseInfo validate(CourseInfo info) {
        String code = info.code() == null ? "" : info.code().trim().toUpperCase();
        String name = info.name() == null ? "" : info.name().trim();
        String department = info.department() == null ? "" : info.department().trim();
        if (code.isEmpty() || name.isEmpty() || department.isEmpty() || info.ects() == null) {
            throw HttpException.badRequest("Please fill in all fields and choose a valid term and year.");
        }
        if (!CODE.matcher(code).matches()) {
            throw HttpException.badRequest("Course code must be 2-20 characters and may contain letters, numbers, hyphens, or underscores.");
        }
        if (info.ects() < 1 || info.ects() > 60) {
            throw HttpException.badRequest("Credits must be a number between 1 and 60.");
        }
        return new CourseInfo(code, name, department, info.ects());
    }
}
