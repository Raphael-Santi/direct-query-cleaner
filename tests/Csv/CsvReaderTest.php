<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Csv;

use DirectQueryCleaner\Csv\CsvReader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(CsvReader::class)]
final class CsvReaderTest extends TestCase
{
    /** @var list<string> созданные временные файлы для удаления после теста */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function tempFileWith(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dqc');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }

    public function testReadsSemicolonSeparatedAndStripsBom(): void
    {
        // \xEF\xBB\xBF — BOM, который Excel добавляет в начало CSV.
        $path = $this->tempFileWith("\xEF\xBB\xBFЗапрос;Клики\nремонт;5\n");

        $rows = (new CsvReader())->read($path);

        // BOM не должен приклеиться к первому заголовку.
        self::assertSame([['Запрос', 'Клики'], ['ремонт', '5']], $rows);
    }

    public function testDetectsTabDelimiter(): void
    {
        $path = $this->tempFileWith("Запрос\tКлики\nремонт\t5\n");

        $rows = (new CsvReader())->read($path);

        self::assertSame([['Запрос', 'Клики'], ['ремонт', '5']], $rows);
    }

    public function testExplicitDelimiterOverridesAutodetection(): void
    {
        $path = $this->tempFileWith("Запрос|Клики\nремонт|5\n");

        $rows = (new CsvReader(delimiter: '|'))->read($path);

        self::assertSame([['Запрос', 'Клики'], ['ремонт', '5']], $rows);
    }

    public function testConvertsWindows1251ToUtf8(): void
    {
        // Директ умеет выгружать в Windows-1251; кириллица должна читаться корректно.
        $content = mb_convert_encoding("Запрос;Клики\nремонт;5\n", 'Windows-1251', 'UTF-8');
        $path = $this->tempFileWith($content);

        $rows = (new CsvReader())->read($path);

        self::assertSame('Запрос', $rows[0][0]);
        self::assertSame('ремонт', $rows[1][0]);
    }

    public function testThrowsWhenFileDoesNotExist(): void
    {
        $this->expectException(RuntimeException::class);

        (new CsvReader())->read(sys_get_temp_dir() . '/no-such-file-' . uniqid() . '.csv');
    }
}
