<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Question;
use App\Models\Genre;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
        ]);

        $query = Question::with('genre', 'choices');

        if (($validated['keyword'] ?? '') !== '') {
            $keyword = $validated['keyword'];

            $query->where(function ($query) use ($keyword) {
                $query->where('question_text', 'like', '%' . $keyword . '%')
                    ->orWhereHas('choices', function ($choiceQuery) use ($keyword) {
                        $choiceQuery->where(
                            'choice_text',
                            'like',
                            '%' . $keyword . '%'
                        );
                    });
            });
        }

        if (!empty($validated['genre_id'])) {
            $query->where('genre_id', $validated['genre_id']);
        }

        $questions = $query
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $genres = Genre::orderBy('name')->get();

        return view('admin.questions.index', compact('questions', 'genres'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $genres = Genre::orderBy('name')->get();

        return view('admin.questions.create', compact('genres'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'question_text' => ['required', 'string'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'correct_choice_no' => ['required', 'integer', 'between:1,4'],
            'explanation' => ['nullable', 'string'],
            'is_hidden' => ['required', 'boolean'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($validated) {
            $question = Question::create([
                'genre_id' => $validated['genre_id'],
                'question_text' => $validated['question_text'],
                'image_path' => $validated['image_path'] ?? null,
                'correct_choice_no' => $validated['correct_choice_no'],
                'explanation' => $validated['explanation'] ?? null,
                'is_hidden' => $validated['is_hidden'],
            ]);

            foreach ($validated['choices'] as $choiceNo => $choiceText) {
                $question->choices()->create([
                    'choice_no' => $choiceNo,
                    'choice_text' => $choiceText,
                ]);
            }
        });

        return redirect()
            ->route('admin.questions.index')
            ->with('status', '問題を登録しました。');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Question $question)
    {
        $question->load('choices');
        $genres = Genre::orderBy('name')->get();

        return view('admin.questions.edit', compact('question', 'genres'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Question $question)
    {
        $validated = $request->validate([
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'question_text' => ['required', 'string'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'correct_choice_no' => ['required', 'integer', 'between:1,4'],
            'explanation' => ['nullable', 'string'],
            'is_hidden' => ['required', 'boolean'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($question, $validated) {
            $question->update([
                'genre_id' => $validated['genre_id'],
                'question_text' => $validated['question_text'],
                'image_path' => $validated['image_path'] ?? null,
                'correct_choice_no' => $validated['correct_choice_no'],
                'explanation' => $validated['explanation'] ?? null,
                'is_hidden' => $validated['is_hidden'],
            ]);

            foreach ($validated['choices'] as $choiceNo => $choiceText) {
                $question->choices()->updateOrCreate(
                    ['choice_no' => $choiceNo],
                    ['choice_text' => $choiceText]
                );
            }
        });

        return redirect()
            ->route('admin.questions.index')
            ->with('status', '問題を更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Question $question)
    {
        $question->delete();

        return redirect()
            ->route('admin.questions.index')
            ->with('status', '問題を削除しました。');
    }
}
