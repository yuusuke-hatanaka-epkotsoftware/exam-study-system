<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    private const QUESTION_LIMIT = 20;

    public function index()
    {
        $availableCount = Question::where('is_hidden', false)->count();
        $questionCount = min(self::QUESTION_LIMIT, $availableCount);

        return view('quiz.index', compact('questionCount'));
    }

    public function start(Request $request)
    {
        $questionIds = Question::where('is_hidden', false)
            ->inRandomOrder()
            ->limit(self::QUESTION_LIMIT)
            ->pluck('id')
            ->all();

        if (empty($questionIds)) {
            return redirect()
                ->route('quiz.home')
                ->with('status', '出題できる問題がありません。');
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

        return view('quiz.result', compact(
            'results',
            'correctCount',
            'totalQuestions'
        ));
    }
}