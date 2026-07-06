<?php

declare(strict_types=1);

namespace DirectQueryCleaner\Analysis;

/**
 * Разбивает поисковый запрос на значимые слова (токены).
 *
 * Нормализует регистр, отбрасывает операторы Директа (+ ! " [ ] |) и знаки
 * препинания, слишком короткие слова и стоп-слова. Внутри одного запроса
 * слова уникализируются: если слово встретилось дважды, запрос всё равно
 * считается за одно вхождение — иначе метрики задвоятся.
 */
final class QueryTokenizer
{
    public function __construct(
        private readonly StopWords $stopWords,
        private readonly int $minLength = 3,
    ) {
    }

    /**
     * @return list<string> уникальные значимые слова запроса
     */
    public function tokenize(string $query): array
    {
        $query = mb_strtolower($query, 'UTF-8');

        // Берём только последовательности букв и цифр — операторы Директа и
        // пунктуация оказываются разделителями и в результат не попадают.
        preg_match_all('/[\p{L}\p{Nd}]+/u', $query, $matches);

        $words = [];
        foreach ($matches[0] as $word) {
            if (mb_strlen($word, 'UTF-8') < $this->minLength) {
                continue;
            }
            if ($this->stopWords->contains($word)) {
                continue;
            }
            // Ключ массива обеспечивает уникальность слова в пределах запроса.
            $words[$word] = true;
        }

        // Числовое слово (например «128») PHP превращает в целочисленный ключ
        // массива, поэтому приводим ключи обратно к строкам — тип результата
        // должен оставаться list<string>, иначе строгая типизация упадёт ниже.
        return array_map(strval(...), array_keys($words));
    }
}
