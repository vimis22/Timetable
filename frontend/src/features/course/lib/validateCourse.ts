/** Same rules as admin-add-courses.php. Returns an error message, or null when valid. */
export interface CourseFormValues {
  code: string;
  name: string;
  department: string;
  credits: string;
}

const CODE_PATTERN = /^[A-Z0-9][A-Z0-9_-]{1,19}$/;

export function validateCourse(values: CourseFormValues): string | null {
  const { code, name, department, credits } = values;
  if (!code || !name.trim() || !department.trim() || !credits) {
    return 'Please fill in all fields and choose a valid term and year.';
  }
  if (!CODE_PATTERN.test(code)) {
    return 'Course code must be 2–20 characters and may contain letters, numbers, hyphens, or underscores.';
  }
  if (name.length > 200 || department.length > 150) {
    return 'Course name or department is too long.';
  }
  const creditsNumber = Number(credits);
  if (!Number.isInteger(creditsNumber) || creditsNumber < 1 || creditsNumber > 60) {
    return 'Credits must be a whole number between 1 and 60.';
  }
  return null;
}
