<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\QuestionCsvReader;
use App\Services\QuestionCsvImporter;

class QuestionImportController extends Controller
{
    public function downloadImportTemplate()
    {
        $columns = QuestionCsvReader::COLUMNS;

        return response()->streamDownload(function () use ($columns) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns, ',', '"', '', "\r\n");

            fclose($output);
        }, 'questions_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function previewImport(Request $request, QuestionCsvReader $reader)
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

        $path = $file->getRealPath();

        if ($path === false) {
            return back()->withErrors([
                'csv_file' => 'CSVファイルを読み込めませんでした。',
            ]);
        }

        try {
            [$previewRows, $errors] = $reader->read($path);
        } catch (\RuntimeException $exception) {
            return back()->withErrors([
                'csv_file' => $exception->getMessage(),
            ]);
        }

        $request->session()->put('question_import.preview_rows', $previewRows);
        $request->session()->put('question_import.preview_errors', $errors);

        return view('admin.questions.import-preview', [
            'previewRows' => $previewRows,
            'importErrors' => $errors,
        ]);
    }

    public function storeImport(Request $request, QuestionCsvImporter $importer)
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

        $importedCount = $importer->import($previewRows);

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
}
