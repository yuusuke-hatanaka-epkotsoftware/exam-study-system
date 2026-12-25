<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\DB;

class QuestionCsvImporter
{
    public function import(array $rows): int
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $question = Question::create([
                    'genre_id' => $row['genre_id'],
                    'question_text' => $row['question_text'],
                    'image_path' => null,
                    'correct_choice_no' => $row['correct_choice_no'],
                    'explanation' => $row['explanation'],
                    'is_hidden' => false,
                ]);

                foreach ($row['choices'] as $index => $choiceText) {
                    $question->choices()->create([
                        'choice_no' => $index + 1,
                        'choice_text' => $choiceText,
                    ]);
                }
            }
        });

        return count($rows);
    }
}