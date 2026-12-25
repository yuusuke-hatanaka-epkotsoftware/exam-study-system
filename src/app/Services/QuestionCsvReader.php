<?php

namespace App\Services;

use App\Models\Genre;
use RuntimeException;

class QuestionCsvReader
{
    public const COLUMNS = [
        'ジャンル名',
        '問題文',
        '選択肢1',
        '選択肢2',
        '選択肢3',
        '選択肢4',
        '正解番号',
        '解説',
    ];

    public function read(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('CSVファイルを読み込めませんでした。');
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '');

            if ($header === false) {
                throw new RuntimeException('CSVにヘッダー行がありません。');
            }

            $header[0] = ltrim((string) $header[0], "\xEF\xBB\xBF");
            $header = array_map(fn ($value) => trim((string) $value), $header);

            if ($header !== self::COLUMNS) {
                throw new RuntimeException(
                    'CSVのヘッダーまたは列の順番がひな形と異なります。'
                );
            }

            $genreIdsByName = Genre::pluck('id', 'name')->all();
            $previewRows = [];
            $errors = [];
            $lineNumber = 1;
            $dataRowCount = 0;

            while (($columns = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $lineNumber++;

                if (
                    count($columns) === 1
                    && ($columns[0] === null || trim((string) $columns[0]) === '')
                ) {
                    continue;
                }

                $dataRowCount++;

                if ($dataRowCount > 500) {
                    $errors[] = '一度に取り込める問題は500問までです。';
                    break;
                }

                if (count($columns) !== 8) {
                    $errors[] = "{$lineNumber}行目：列数が8列ではありません。";
                    continue;
                }

                $values = array_map(
                    fn ($value) => trim((string) ($value ?? '')),
                    $columns
                );

                $genreName = $values[0];
                $questionText = $values[1];
                $choices = array_slice($values, 2, 4);
                $correctChoiceNo = filter_var($values[6], FILTER_VALIDATE_INT);
                $explanation = $values[7];

                $rowErrors = [];

                if ($genreName === '') {
                    $rowErrors[] = 'ジャンル名が空です。';
                } elseif (!isset($genreIdsByName[$genreName])) {
                    $rowErrors[] = "ジャンル「{$genreName}」が登録されていません。";
                }

                if ($questionText === '') {
                    $rowErrors[] = '問題文が空です。';
                }

                foreach ($choices as $index => $choiceText) {
                    if ($choiceText === '') {
                        $rowErrors[] = '選択肢' . ($index + 1) . 'が空です。';
                    }
                }

                if (!in_array($correctChoiceNo, [1, 2, 3, 4], true)) {
                    $rowErrors[] = '正解番号は1〜4の整数で指定してください。';
                }

                if ($rowErrors !== []) {
                    foreach ($rowErrors as $rowError) {
                        $errors[] = "{$lineNumber}行目：{$rowError}";
                    }

                    continue;
                }

                $previewRows[] = [
                    'genre_id' => $genreIdsByName[$genreName],
                    'genre_name' => $genreName,
                    'question_text' => $questionText,
                    'choices' => $choices,
                    'correct_choice_no' => $correctChoiceNo,
                    'explanation' => $explanation,
                ];
            }

            if ($dataRowCount === 0) {
                $errors[] = 'CSVに問題データがありません。';
            }

            return [$previewRows, $errors];
        } finally {
            fclose($handle);
        }
    }
}