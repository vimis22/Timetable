<?php

namespace App\Service;

use App\Repository\SettingsRepository;
use DateTime;
use Throwable;

/**
 * The course-requirements submission deadline set by the administrator and
 * shared by all lecturers.
 */
class DeadlineService
{
    /** @var SettingsRepository */
    private $settings;

    public function __construct(SettingsRepository $settings)
    {
        $this->settings = $settings;
    }

    /**
     * @return int|null Unix timestamp of the deadline, or null when none is set.
     */
    public function timestamp(): ?int
    {
        $value = $this->settings->get(SettingsRepository::REQUIREMENTS_DEADLINE);
        $timestamp = $value ? strtotime((string)$value) : false;

        return $timestamp === false ? null : $timestamp;
    }

    public function hasPassed(?int $timestamp): bool
    {
        return $timestamp !== null && time() > $timestamp;
    }

    /**
     * Save a deadline given as an HTML datetime-local value (Y-m-d\TH:i).
     */
    public function save(string $rawDeadline): ActionResult
    {
        $rawDeadline = trim($rawDeadline);
        if ($rawDeadline === '') {
            return ActionResult::error('Please choose a deadline date and time.');
        }

        $deadlineDate = DateTime::createFromFormat('Y-m-d\TH:i', $rawDeadline);
        $dateErrors = DateTime::getLastErrors();
        if (
            !$deadlineDate ||
            ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        ) {
            return ActionResult::error('The deadline date or time is invalid.');
        }

        try {
            $this->settings->set(SettingsRepository::REQUIREMENTS_DEADLINE, $deadlineDate->format('Y-m-d H:i:s'));
        } catch (Throwable $ex) {
            return self::storageError();
        }

        return ActionResult::success('Course requirements deadline saved.');
    }

    public function clear(): ActionResult
    {
        try {
            $this->settings->delete(SettingsRepository::REQUIREMENTS_DEADLINE);
        } catch (Throwable $ex) {
            return self::storageError();
        }

        return ActionResult::success('Course requirements deadline cleared. Lecturers can submit until a new deadline is set.');
    }

    private static function storageError(): ActionResult
    {
        return ActionResult::error('Could not save the deadline. Please check that the system_settings table exists.');
    }
}
