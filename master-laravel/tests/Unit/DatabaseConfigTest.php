<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseConfigTest extends TestCase
{
    #[DataProvider('connections')]
    public function test_connection_uses_innodb_and_utc(string $connection): void
    {
        $this->assertSame('InnoDB', config("database.connections.{$connection}.engine"));
        $this->assertSame('+00:00', config("database.connections.{$connection}.timezone"));
        $this->assertSame('UTC', config('app.timezone'));
    }

    public static function connections(): array
    {
        return [['mysql'], ['mariadb']];
    }
}
