<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Cli;

use DirectQueryCleaner\Cli\Application;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Интеграционный тест: прогоняет всю цепочку (чтение → разбор → анализ → вывод)
 * на реальном временном файле и проверяет коды возврата процесса.
 */
#[CoversClass(Application::class)]
final class ApplicationTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function sampleReport(): string
    {
        return "Поисковый запрос;Показы;Клики;Расход (руб.);Конверсии\n"
            . "купить пылесос;1 200;48;3 600,00;6\n"
            . "ремонт пылесоса своими руками;2 300;120;2 100,00;0\n"
            . "пылесос отзывы;1 500;62;1 240,00;0\n";
    }

    private function tempFileWith(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dqc');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }

    public function testAnalyzesFileAndReturnsSuccess(): void
    {
        $path = $this->tempFileWith($this->sampleReport());

        ob_start();
        $code = (new Application())->run(['bin', $path]);
        $output = (string) ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('Кандидатов найдено', $output);
        self::assertStringContainsString('ремонт', $output);
    }

    public function testWritesNegativesToOutputFile(): void
    {
        $input = $this->tempFileWith($this->sampleReport());
        $output = tempnam(sys_get_temp_dir(), 'dqcout');
        $this->tempFiles[] = $output;

        ob_start();
        $code = (new Application())->run(['bin', $input, "--output={$output}"]);
        ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('ремонт', (string) file_get_contents($output));
    }

    public function testReturnsDataErrorCodeForMissingFile(): void
    {
        $code = (new Application())->run(['bin', sys_get_temp_dir() . '/missing-' . uniqid() . '.csv']);

        self::assertSame(1, $code);
    }

    public function testReturnsUsageErrorCodeWhenNoArguments(): void
    {
        $code = (new Application())->run(['bin']);

        self::assertSame(2, $code);
    }

    public function testHelpFlagPrintsUsageAndSucceeds(): void
    {
        ob_start();
        $code = (new Application())->run(['bin', '--help']);
        $output = (string) ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('Использование', $output);
    }
}
