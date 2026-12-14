<?php

namespace App\Repository;

/**
 * Key/value system settings (system_settings).
 */
class SettingsRepository extends Repository
{
    public const REQUIREMENTS_DEADLINE = 'requirements_deadline';

    /**
     * @return string|false The setting value, or false when it is not set.
     */
    public function get(string $key)
    {
        return $this->fetchValue(
            "SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1",
            [$key]
        );
    }

    /**
     * Insert or update a setting (inside a transaction).
     */
    public function set(string $key, string $value): void
    {
        $this->pdo->beginTransaction();

        try {
            if ($this->fetchValue("SELECT 1 FROM system_settings WHERE setting_key = ? LIMIT 1", [$key])) {
                $this->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
            } else {
                $this->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)", [$key, $value]);
            }

            $this->pdo->commit();
        } catch (\Throwable $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $ex;
        }
    }

    public function delete(string $key): void
    {
        $this->execute("DELETE FROM system_settings WHERE setting_key = ?", [$key]);
    }
}
