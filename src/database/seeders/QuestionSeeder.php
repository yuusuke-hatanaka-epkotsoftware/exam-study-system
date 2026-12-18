<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $questions = [
            [
                'genre' => 'マネジメント系',
                'question_text' => 'PDCAサイクルの「C」が表すものはどれか。',
                'image_path' => null,
                'correct_choice_no' => 3,
                'explanation' => 'PDCAサイクルとは、Plan（計画）、Do（実行）、Check（測定・評価）、Action（対策・改善）という一連のプロセスを循環させ、業務や品質を高めるための手法である。',
                'choices' => [
                    1 => '計画',
                    2 => '実行',
                    3 => '評価',
                    4 => '改善',
                ],
            ],
            // 2問目から5問目も、上と同じ形で追加
            [
                'genre' => 'ストラテジ系',
                'question_text' => 'SWOT分析で、企業の外部環境に分類されるものはどれか。',
                'image_path' => null,
                'correct_choice_no' => 2,
                'explanation' => 'SWOT（スウォット）分析とは、自社の強み (Strengths)と弱み (Weaknesses)、機会 (Opportunities)と脅威 (Threats) の4要素を分析して戦略を検討する手法である。S・Wは主に内部環境、O・Tは主に外部環境を表す。',
                'choices' => [
                    1 => '強みと弱み',
                    2 => '機会と脅威',
                    3 => '強みと機会',
                    4 => '弱みと脅威',
                ],
            ],
            [
                'genre' => 'テクノロジ系',
                'question_text' => '電子メールの送信に用いられるプロトコルはどれか。',
                'image_path' => null,
                'correct_choice_no' => 1,
                'explanation' => '主な送信プロトコルとしてSMTPが挙げられる。IMAP、POP3は受信用プロトコル。',
                'choices' => [
                    1 => 'SMTP',
                    2 => 'IMAP',
                    3 => 'DNS',
                    4 => 'FTP',
                ],
            ],
            [
                'genre' => 'テクノロジ系',
                'question_text' => 'データベースの表で、各行を一意に識別するために設定するものはどれか。',
                'image_path' => null,
                'correct_choice_no' => 4,
                'explanation' => '主キーは各行を一意に（重複せずに）識別するためのキーである。外部キーは別の表の主キーを参照したもの、ビューは一つ以上の表から抽出した仮想的な表、トランザクションは複数のデータベース操作を、ひとまとまりの処理として扱う単位。',
                'choices' => [
                    1 => '外部キー',
                    2 => 'ビュー',
                    3 => 'トランザクション',
                    4 => '主キー',
                ],
            ],
            [
                'genre' => 'テクノロジ系',
                'question_text' => '情報セキュリティの「可用性」を表すものはどれか。',
                'image_path' => null,
                'correct_choice_no' => 3,
                'explanation' => '可用性(Availability)は、使いたいときに、使うべき者が情報やシステムを利用できる状態を保つことである。',
                'choices' => [
                    1 => '情報へのアクセスを許可された人だけに制限すること',
                    2 => '情報が正確で改ざんされていないこと',
                    3 => '許可された利用者が必要なときに情報を利用できること',
                    4 => '情報の作成者を確認できること',
                ],
            ],
        ];

        foreach ($questions as $data) {
            $genre = Genre::firstOrCreate([
                'name' => $data['genre'],
            ]);

            $question = Question::updateOrCreate(
                [
                    'genre_id' => $genre->id,
                    'question_text' => $data['question_text'],
                ],
                [
                    'image_path' => $data['image_path'],
                    'correct_choice_no' => $data['correct_choice_no'],
                    'explanation' => $data['explanation'],
                ]
            );

            foreach ($data['choices'] as $choiceNo => $choiceText) {
                $question->choices()->updateOrCreate(
                    ['choice_no' => $choiceNo],
                    ['choice_text' => $choiceText]
                );
            }
        }
    }
}