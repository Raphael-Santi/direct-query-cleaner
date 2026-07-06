<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Tests\Analysis;

use DirectQueryCleaner\Analysis\QueryTokenizer;
use DirectQueryCleaner\Analysis\StopWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(QueryTokenizer::class)]
#[CoversClass(StopWords::class)]
final class QueryTokenizerTest extends TestCase
{
    private function tokenizer(): QueryTokenizer
    {
        return new QueryTokenizer(StopWords::russian());
    }

    public function testLowercasesAndStripsDirectOperators(): void
    {
        // Операторы Директа (+ ! кавычки [ ]) и регистр не должны влиять на слова.
        $tokens = $this->tokenizer()->tokenize('+Купить [пылесос] "Дайсон"!');

        self::assertSame(['купить', 'пылесос', 'дайсон'], $tokens);
    }

    public function testRemovesStopWords(): void
    {
        // «как» и «для» — стоп-слова и должны отсеяться.
        $tokens = $this->tokenizer()->tokenize('как выбрать пылесос для дома');

        self::assertSame(['выбрать', 'пылесос', 'дома'], $tokens);
    }

    public function testDropsWordsShorterThanMinLength(): void
    {
        // По умолчанию минимум 3 символа: «gb» отсеивается, «128» остаётся.
        $tokens = $this->tokenizer()->tokenize('iphone 128 gb');

        self::assertSame(['iphone', '128'], $tokens);
    }

    public function testDeduplicatesWordsWithinQuery(): void
    {
        // Повтор слова в одном запросе не должен задваивать его.
        $tokens = $this->tokenizer()->tokenize('пылесос пылесос дайсон');

        self::assertSame(['пылесос', 'дайсон'], $tokens);
    }

    public function testCustomMinLengthIsRespected(): void
    {
        // Порог 7 отсекает «купить» (6 букв), оставляя «пылесос» (7 букв).
        $tokenizer = new QueryTokenizer(new StopWords([]), minLength: 7);

        self::assertSame(['пылесос'], $tokenizer->tokenize('купить пылесос'));
    }
}
