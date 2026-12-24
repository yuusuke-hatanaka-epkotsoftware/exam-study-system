<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Question;
use App\Models\Genre;
use Illuminate\Support\Facades\Storage;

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

    public function downloadImportTemplate()
    {
        $columns = [
            'ジャンル名',
            '問題文',
            '選択肢1',
            '選択肢2',
            '選択肢3',
            '選択肢4',
            '正解番号',
            '解説',
        ];

        return response()->streamDownload(function () use ($columns) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns, ',', '"', '', "\r\n");

            fclose($output);
        }, 'questions_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function previewImport(Request $request)
    {
        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'max:2048'],
        ], [
            'csv_file.required' => 'CSVファイルを選択してください。',
            'csv_file.file' => 'CSVファイルを選択してください。',
            'csv_file.max' => 'CSVファイルは2MB以内にしてください。',
        ]);

        $file = $validated['csv_file'];

        if (strtolower($file->getClientOriginalExtension()) !== 'csv') {
            return back()->withErrors([
                'csv_file' => '拡張子が.csvのファイルを選択してください。',
            ]);
        }

        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors([
                'csv_file' => 'CSVファイルを読み込めませんでした。',
            ]);
        }

        $expectedColumns = [
            'ジャンル名',
            '問題文',
            '選択肢1',
            '選択肢2',
            '選択肢3',
            '選択肢4',
            '正解番号',
            '解説',
        ];

        $header = fgetcsv($handle, null, ',', '"', '');

        if ($header === false) {
            fclose($handle);

            return back()->withErrors([
                'csv_file' => 'CSVにヘッダー行がありません。',
            ]);
        }

        $header[0] = ltrim((string) $header[0], "\xEF\xBB\xBF");
        $header = array_map(fn($value) => trim((string) $value), $header);

        if ($header !== $expectedColumns) {
            fclose($handle);

            return back()->withErrors([
                'csv_file' => 'CSVのヘッダーまたは列の順番がひな形と異なります。',
            ]);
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
                fn($value) => trim((string) ($value ?? '')),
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

        fclose($handle);

        if ($dataRowCount === 0) {
            $errors[] = 'CSVに問題データがありません。';
        }

        $request->session()->put('question_import.preview_rows', $previewRows);
        $request->session()->put('question_import.preview_errors', $errors);

        return view('admin.questions.import-preview', [
            'previewRows' => $previewRows,
            'importErrors' => $errors,
        ]);
    }
    
    public function storeImport(Request $request)
    {
        $previewRows = $request->session()->get('question_import.preview_rows', []);
        $importErrors = $request->session()->get('question_import.preview_errors', []);

        if (
            !is_array($previewRows)
            || $previewRows === []
            || !is_array($importErrors)
            || $importErrors !== []
        ) {
            return redirect()
                ->route('admin.questions.import')
                ->withErrors(['csv_file' => '有効なプレビュー内容がありません。CSVを選び直してください。']);
        }

        DB::transaction(function () use ($previewRows) {
            foreach ($previewRows as $row) {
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

        $importedCount = count($previewRows);

        $request->session()->forget([
            'question_import.preview_rows',
            'question_import.preview_errors',
        ]);

        return redirect()
            ->route('admin.questions.index')
            ->with('status', "{$importedCount}件の問題を登録しました。");
    }

    public function importForm()
    {
        return view('admin.questions.import');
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'correct_choice_no' => ['required', 'integer', 'between:1,4'],
            'explanation' => ['nullable', 'string'],
            'is_hidden' => ['required', 'boolean'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['required', 'string'],
        ]);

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
    public function update(Request $request, Question $question)
    {
        $validated = $request->validate([
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'question_text' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'correct_choice_no' => ['required', 'integer', 'between:1,4'],
            'explanation' => ['nullable', 'string'],
            'is_hidden' => ['required', 'boolean'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['required', 'string'],
        ]);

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
