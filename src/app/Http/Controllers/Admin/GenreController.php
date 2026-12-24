<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GenreController extends Controller
{
    public function index()
    {
        $genres = Genre::withCount('questions')
            ->orderBy('id')
            ->get();

        return view('admin.genres.index', compact('genres'));
    }

    public function create()
    {
        return view('admin.genres.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('genres', 'name')],
        ]);

        Genre::create($validated);

        return redirect()
            ->route('admin.genres.index')
            ->with('status', 'ジャンルを追加しました。');
    }

    public function edit(Genre $genre)
    {
        return view('admin.genres.edit', compact('genre'));
    }

    public function update(Request $request, Genre $genre)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('genres', 'name')->ignore($genre->id),
            ],
        ]);

        $genre->update($validated);

        return redirect()
            ->route('admin.genres.index')
            ->with('status', 'ジャンル名を変更しました。');
    }

    public function destroy(Genre $genre)
    {
        if (Genre::count() <= 1) {
            return redirect()
                ->route('admin.genres.index')
                ->with('error', '最後のジャンルは削除できません。');
        }

        if ($genre->questions()->exists()) {
            return redirect()
                ->route('admin.genres.index')
                ->with('error', '問題に使用されているジャンルは削除できません。');
        }

        $genre->delete();

        return redirect()
            ->route('admin.genres.index')
            ->with('status', 'ジャンルを削除しました。');
    }
}