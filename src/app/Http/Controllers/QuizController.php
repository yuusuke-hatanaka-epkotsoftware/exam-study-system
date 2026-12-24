<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;
use App\Models\Genre;

class QuizController extends Controller
{
    public function index()
    {
        $availableCount = Question::where('is_hidden', false)->count();

        $genres = Genre::withCount([
            'questions as available_questions_count' => function ($query) {
                $query->where('is_hidden', false);
            },
        ])
            ->whereHas('questions', function ($query) {
                $query->where('is_hidden', false);
            })
            ->orderBy('id')
            ->get();

        return view('quiz.index', compact('availableCount', 'genres'));
    }

    public function start(Request $request)
    {
        $validated = $request->validate([
            'question_count' => ['required', 'integer', 'in:5,10,20,30,50'],
            'genre_ids' => ['required', 'array', 'min:1'],
            'genre_ids.*' => ['required', 'integer', 'exists:genres,id'],
        ], [
            'genre_ids.required' => 'ジャンルを1つ以上選択してください',
            'genre_ids.min' => 'ジャンルを1つ以上選択してください',
        ]);

        $questionIds = Question::where('is_hidden', false)
            ->whereIn('genre_id', $validated['genre_ids'])
            ->inRandomOrder()
            ->limit((int) $validated['question_count'])
            ->pluck('id')
            ->all();

        if (empty($questionIds)) {
            return redirect()
                ->route('quiz.home')
                ->with('status', '選択したジャンルに出題できる問題がありません');
        }

        $request->session()->put('quiz.question_ids', $questionIds);
        $request->session()->put('quiz.answers', []);

        return redirect()->route('quiz.question', ['number' => 1]);
    }

    public function show(Request $request, int $number)
    {
        $questionIds = $request->session()->get('quiz.question_ids');

        if (!is_array($questionIds) || empty($questionIds)) {
            return redirect()->route('quiz.home');
        }

        abort_if($number < 1 || $number > count($questionIds), 404);

        $question = Question::with([
            'choices' => function ($query) {
                $query->orderBy('choice_no');
            },
        ])->findOrFail($questionIds[$number - 1]);

        return view('quiz.question', [
            'question' => $question,
            'questionNumber' => $number,
            'totalQuestions' => count($questionIds),
        ]);
    }

    public function answer(Request $request, int $number)
    {
        $questionIds = $request->session()->get('quiz.question_ids');

        if (!is_array($questionIds) || empty($questionIds)) {
            return redirect()->route('quiz.home');
        }

        abort_if($number < 1 || $number > count($questionIds), 404);

        $validated = $request->validate([
            'choice_no' => ['required', 'integer', 'between:1,4'],
        ]);

        $answers = $request->session()->get('quiz.answers', []);
        $answers[$number] = (int) $validated['choice_no'];
        $request->session()->put('quiz.answers', $answers);

        if ($number < count($questionIds)) {
            return redirect()->route('quiz.question', [
                'number' => $number + 1,
            ]);
        }

        return redirect()->route('quiz.result');
    }

    public function retryWrong(Request $request)
    {
        $questionIds = $request->session()->get('quiz.question_ids');
        $answers = $request->session()->get('quiz.answers', []);

        if (!is_array($questionIds) || empty($questionIds)) {
            return redirect()->route('quiz.home');
        }

        if (count($answers) < count($questionIds)) {
            return redirect()->route('quiz.question', [
                'number' => count($answers) + 1,
            ]);
        }

        $questionsById = Question::whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        $wrongQuestionIds = [];

        foreach ($questionIds as $index => $questionId) {
            $question = $questionsById->get($questionId);
            $number = $index + 1;

            if (
                $question !== null
                && isset($answers[$number])
                && (int) $answers[$number] !== (int) $question->correct_choice_no
            ) {
                $wrongQuestionIds[] = $questionId;
            }
        }

        if (empty($wrongQuestionIds)) {
            return redirect()->route('quiz.result');
        }

        $request->session()->put('quiz.question_ids', $wrongQuestionIds);
        $request->session()->put('quiz.answers', []);

        return redirect()->route('quiz.question', ['number' => 1]);
    }

    public function result(Request $request)
    {
        $questionIds = $request->session()->get('quiz.question_ids');
        $answers = $request->session()->get('quiz.answers', []);

        if (!is_array($questionIds) || empty($questionIds)) {
            return redirect()->route('quiz.home');
        }

        if (count($answers) < count($questionIds)) {
            return redirect()->route('quiz.question', [
                'number' => count($answers) + 1,
            ]);
        }

        $questionsById = Question::with([
            'choices' => function ($query) {
                $query->orderBy('choice_no');
            },
        ])->whereIn('id', $questionIds)->get()->keyBy('id');

        $results = collect($questionIds)
            ->values()
            ->map(function ($questionId, $index) use ($questionsById, $answers) {
                $question = $questionsById->get($questionId);
                abort_if($question === null, 404);

                $number = $index + 1;
                $selectedChoiceNo = $answers[$number];
                $selectedChoice = $question->choices->firstWhere(
                    'choice_no',
                    $selectedChoiceNo
                );
                $correctChoice = $question->choices->firstWhere(
                    'choice_no',
                    $question->correct_choice_no
                );

                return [
                    'number' => $number,
                    'question' => $question,
                    'selected_choice_text' => $selectedChoice?->choice_text ?? '',
                    'correct_choice_text' => $correctChoice?->choice_text ?? '',
                    'selected_choice_no' => $selectedChoiceNo,
                    'correct_choice_no' => (int) $question->correct_choice_no,
                    'explanation' => $question->explanation,
                    'is_correct' => $selectedChoiceNo === (int) $question->correct_choice_no,
                ];
            });

        $correctCount = $results->where('is_correct', true)->count();
        $totalQuestions = count($questionIds);
        $wrongQuestionCount = $results->where('is_correct', false)->count();

        return view('quiz.result', compact(
            'results',
            'correctCount',
            'totalQuestions',
            'wrongQuestionCount'
        ));
    }
}
