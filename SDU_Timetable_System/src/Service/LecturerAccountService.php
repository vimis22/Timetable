<?php

namespace App\Service;

use App\Repository\LecturerRepository;
use Throwable;

/**
 * Creating and deleting lecturer accounts (administrator only).
 */
class LecturerAccountService
{
    /** Departments offered by the classic "Add Lecturer" page. */
    public const DEFAULT_DEPARTMENTS = ['CSE', 'Department of Mathematics and Computer Science'];

    /** @var LecturerRepository */
    private $lecturers;

    public function __construct(LecturerRepository $lecturers)
    {
        $this->lecturers = $lecturers;
    }

    /**
     * Validate the form and create a lecturer account.
     *
     * Options:
     *  - 'allowed_departments' (string[]|null): restrict the department; null = free text.
     *  - 'separate_duplicate_messages' (bool): report username and email clashes separately.
     *
     * @param array $input Raw form input ($_POST).
     */
    public function create(array $input, array $options = []): ActionResult
    {
        $allowedDepartments = $options['allowed_departments'] ?? null;
        $separateDuplicateMessages = $options['separate_duplicate_messages'] ?? false;

        $fullName = trim($input['full_name'] ?? '');
        $username = trim($input['username'] ?? '');
        $email = trim($input['email'] ?? '');
        $department = trim($input['department'] ?? '');
        $password = $input['password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';

        if ($fullName === '' || $username === '' || $email === '' || $department === '' || $password === '') {
            return ActionResult::error('Please fill in all fields.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ActionResult::error('Please enter a valid email address.');
        }
        if ($allowedDepartments !== null && !in_array($department, $allowedDepartments, true)) {
            return ActionResult::error('Please select a valid department.');
        }
        if (strlen($password) < 8) {
            return ActionResult::error('Password must be at least 8 characters long.');
        }
        if ($password !== $confirmPassword) {
            return ActionResult::error('The password and confirmation do not match.');
        }

        try {
            $passwordColumn = $this->passwordColumn();

            if ($separateDuplicateMessages) {
                $usernameTaken = $this->lecturers->usernameExists($username);
                $emailTaken = $this->lecturers->emailExists($email);
                if ($usernameTaken) {
                    return ActionResult::error('This username is already taken. Please choose a different username.');
                }
                if ($emailTaken) {
                    return ActionResult::error('This email address is already registered. Please use another email.');
                }
            } elseif ($this->lecturers->usernameExists($username) || $this->lecturers->emailExists($email)) {
                return ActionResult::error('That username or email is already registered. Please choose another.');
            }

            $this->lecturers->create(
                $passwordColumn,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $fullName,
                $email,
                $department
            );
        } catch (Throwable $ex) {
            return ActionResult::error('Could not create the lecturer account. Please check the users table structure and try again.');
        }

        return ActionResult::success('Lecturer account created successfully.');
    }

    /**
     * Delete a lecturer and all lecturer-owned records.
     */
    public function delete($lecturerId): ActionResult
    {
        $lecturerId = filter_var($lecturerId, FILTER_VALIDATE_INT);

        try {
            if (!$lecturerId) {
                throw new \RuntimeException('Invalid lecturer selected.');
            }
            $this->lecturers->deleteWithOwnedRecords($lecturerId);
        } catch (Throwable $ex) {
            return ActionResult::error('Could not delete this lecturer because related database records may still be linked. No changes were committed. Please check the database constraints.');
        }

        return ActionResult::success('Lecturer account and lecturer-owned records were deleted successfully.');
    }

    /**
     * Detect the password column of this project's users table.
     *
     * @throws \RuntimeException When the table lacks the expected columns.
     */
    private function passwordColumn(): string
    {
        $columns = $this->lecturers->userTableColumns();

        $passwordColumn = in_array('password_hash', $columns, true)
            ? 'password_hash'
            : (in_array('password', $columns, true) ? 'password' : null);

        $missing = array_diff(['username', 'full_name', 'email', 'role_id', 'department'], $columns);

        if (!$passwordColumn || !empty($missing)) {
            throw new \RuntimeException('The users table does not have the expected lecturer account columns.');
        }

        return $passwordColumn;
    }
}
