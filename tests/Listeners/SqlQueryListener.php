<?php

declare(strict_types=1);

namespace Tests\Listeners;

use PHPUnit\Framework\Test;
use PHPUnit\Framework\TestListener;
use PHPUnit\Framework\TestListenerDefaultImplementation;
use PHPUnit\Framework\TestSuite;

final class SqlQueryListener implements TestListener
{
    use TestListenerDefaultImplementation;

    private array $sqlQueries = [];
    private int $queryCount = 0;
    private ?string $currentTest = null;

    public function startTest(Test $test): void
    {
        $this->currentTest = $test->getName();
        $this->sqlQueries[$this->currentTest] = [
            'count' => 0,
            'queries' => [],
        ];
        $this->queryCount = 0;

        if (class_exists(\DB::class)) {
            \DB::listen(function ($query) {
                $this->queryCount++;
                $this->sqlQueries[$this->currentTest]['count'] = $this->queryCount;
                $this->sqlQueries[$this->currentTest]['queries'][] = [
                    'sql' => $query->sql,
                    'bindings' => $query->bindings,
                    'time' => $query->time,
                ];
            });
        }
    }

    public function endTest(Test $test, float $time): void
    {
        // 数据已记录，无需额外操作
    }

    public function getSqlData(): array
    {
        return $this->sqlQueries;
    }

    public static function getInstance(): self
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self();
        }
        return $instance;
    }
}
