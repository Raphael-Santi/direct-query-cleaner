<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Analysis;

use DirectQueryCleaner\Analysis\SuggestionCriteria;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SuggestionCriteria::class)]
final class SuggestionCriteriaTest extends TestCase
{
    public function testDefaultsMatchTheDocumentedRule(): void
    {
        $criteria = new SuggestionCriteria();

        self::assertSame(1, $criteria->minClicks);
        self::assertSame(0, $criteria->maxConversions);
        self::assertSame(0.0, $criteria->minCost);
    }

    public function testRejectsNegativeThresholds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SuggestionCriteria(minClicks: -1);
    }
}
