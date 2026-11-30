<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CategoryApiController extends Controller
{
    public function index(Request $request)
    {
        $page = max((int) $request->query('page', 0), 0);
        $perpage = min(max((int) $request->query('perpage', 5), 1), 100);

        return response()->json(
            Category::query()
                ->orderBy('id')
                ->offset($page * $perpage)
                ->limit($perpage)
                ->get()
        );
    }

    public function total()
    {
        return response()->json(Category::count());
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->is_admin, 403, 'Добавлять категории может только администратор.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'unique:categories,name'],
            'picture' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        try {
            $path = Storage::disk('s3')->putFile('categories', $validated['picture'], 'public');

            $category = Category::create([
                'name' => $validated['name'],
                'picture_url' => Storage::disk('s3')->url($path),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Не удалось загрузить изображение в хранилище.',
            ], 503);
        }

        return response()->json([
            'message' => 'Категория успешно добавлена.',
            'category' => $category,
        ], 201);
    }

    public function show(string $id)
    {
        return response()->json(Category::find($id));
    }

    public function update(Request $request, string $id)
    {
        //
    }

    public function destroy(string $id)
    {
        //
    }
}
