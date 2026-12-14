<?php

namespace App\Core;

use PDO;
use Throwable;

/**
 * Runs a unit of work inside a database transaction.
 */
final class Transaction
{
    /**
     * Commit when $work returns, roll back and re-throw when it throws.
     *
     * @return mixed Whatever $work returns.
     */
    public static function run(PDO $pdo, callable $work)
    {
        $pdo->beginTransaction();

        try {
            $result = $work();
            $pdo->commit();

            return $result;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}
