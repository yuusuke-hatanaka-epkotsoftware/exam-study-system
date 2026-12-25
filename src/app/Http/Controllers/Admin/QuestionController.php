<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Question;
use App\Models\Genre;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Admin\QuestionRequest;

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
            'image_filter' => ['nullable', 'in:with,without'],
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

        if (($validated['image_filter'] ?? '') === 'with') {
            $query->whereNotNull('image_path')
                ->where('image_path', '!=', '');
        } elseif (($validated['image_filter'] ?? '') === 'without') {
            $query->where(function ($query) {
                $query->whereNull('image_path')
                    ->orWhere('image_path', '');
            });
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
    public function store(QuestionRequest $request)
    {
        $validated = $request->validated();

        $imagePath = $request->file('image')?->store('questions', 'public');

        try {
            DB::transaction(function () use ($validated, $imagePath) {
                $question = Question::create([
                    'genre_id' => $validated['genre_id'],
                    'question_text' => $validated['question_text'],
                    'image_path' => $imagePath,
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
        } catch (\Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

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
    public function update(QuestionRequest $request, Question $question)
    {
        $validated = $request->validated();

        $oldImagePath = $question->image_path;
        $oldStoragePath = $this->publicStoragePath($oldImagePath);

        $hasNewImage = $request->hasFile('image');
        $removeImage = $request->boolean('remove_image') && !$hasNewImage;

        $newImagePath = $hasNewImage
            ? $request->file('image')->store('questions', 'public')
            : null;

        $imagePathToSave = $newImagePath
            ?? ($removeImage ? null : $oldImagePath);

        try {
            DB::transaction(function () use ($question, $validated, $imagePathToSave) {
                $question->update([
                    'genre_id' => $validated['genre_id'],
                    'question_text' => $validated['question_text'],
                    'image_path' => $imagePathToSave,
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
        } catch (\Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if (($hasNewImage || $removeImage) && $oldStoragePath) {
            Storage::disk('public')->delete($oldStoragePath);
        }

        return redirect()
            ->route('admin.questions.index')
            ->with('status', '問題を更新しました。');
    }

    public function destroy(Question $question)
    {
        $imagePath = $this->publicStoragePath($question->image_path);

        $question->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()
            ->route('admin.questions.index')
            ->with('status', '問題を削除しました。');
    }
    private function publicStoragePath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            return substr($path, strlen('storage/'));
        }

        return $path;
    }
}
