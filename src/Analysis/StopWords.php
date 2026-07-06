<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Analysis;

/**
 * Набор стоп-слов — служебных слов языка (предлоги, союзы, частицы,
 * местоимения), которые не несут смысла для минус-фраз и только «зашумляют»
 * частотный анализ, если их не отбросить.
 */
final class StopWords
{
    /**
     * Русские стоп-слова длиной от 3 символов (более короткие всё равно
     * отсекаются минимальной длиной слова в токенайзере).
     */
    private const array RUSSIAN = [
        'для', 'как', 'что', 'это', 'или', 'так', 'его', 'все', 'она', 'они',
        'при', 'над', 'под', 'без', 'про', 'чем', 'кто', 'том', 'тем',
        'был', 'быть', 'вот', 'где', 'даже', 'если', 'ещё', 'еще', 'уже', 'нет',
        'мой', 'моя', 'мои', 'наш', 'ваш', 'чтобы', 'этот', 'эта', 'эти',
        'также', 'тоже', 'либо', 'ниже', 'выше', 'очень', 'может', 'можно',
    ];

    /** @var array<string, true> */
    private array $words;

    /**
     * @param iterable<string> $words
     */
    public function __construct(iterable $words)
    {
        foreach ($words as $word) {
            $this->words[mb_strtolower($word, 'UTF-8')] = true;
        }
    }

    public static function russian(): self
    {
        return new self(self::RUSSIAN);
    }

    public function contains(string $word): bool
    {
        return isset($this->words[$word]);
    }
}
