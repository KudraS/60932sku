<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class CategoryApiController extends Controller
{
    public function index(Request $request)
    {
        $page = max((int) $request->query('page', 0), 0);
        $perpage = min(max((int) $request->query('perpage', 5), 1), 100);
        $search = trim((string) $request->query('search', ''));

        return response()->json(
            Category::query()
                ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orderBy('id')
                ->offset($page * $perpage)
                ->limit($perpage)
                ->get()
        );
    }

    public function total(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        return response()->json(
            Category::query()
                ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->count()
        );
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->is_admin, 403, 'Добавлять категории может только администратор.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'unique:categories,name'],
            'picture' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], $this->validationMessages());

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
        return response()->json(Category::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        abort_unless($request->user()?->is_admin, 403, 'Редактировать категории может только администратор.');

        $category = Category::findOrFail($id);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'picture' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], $this->validationMessages());

        $oldPictureUrl = $category->picture_url;

        try {
            $attributes = ['name' => $validated['name']];

            if ($request->hasFile('picture')) {
                $path = Storage::disk('s3')->putFile('categories', $validated['picture'], 'public');
                $attributes['picture_url'] = Storage::disk('s3')->url($path);
            }

            $category->update($attributes);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Не удалось сохранить категорию или загрузить изображение.',
            ], 503);
        }

        if (isset($attributes['picture_url'])) {
            $this->deletePicture($oldPictureUrl);
        }

        return response()->json([
            'message' => 'Категория успешно обновлена.',
            'category' => $category->fresh(),
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        abort_unless($request->user()?->is_admin, 403, 'Удалять категории может только администратор.');

        $category = Category::findOrFail($id);

        if ($category->dishes()->exists()) {
            return response()->json([
                'message' => 'Категорию нельзя удалить, пока с ней связаны блюда.',
            ], 409);
        }

        $pictureUrl = $category->picture_url;
        $category->delete();
        $this->deletePicture($pictureUrl);

        return response()->json([
            'message' => 'Категория успешно удалена.',
        ]);
    }

    private function validationMessages(): array
    {
        return [
            'name.required' => 'Введите название категории.',
            'name.min' => 'Название должно содержать не менее 2 символов.',
            'name.unique' => 'Категория с таким названием уже существует.',
            'picture.required' => 'Выберите изображение.',
            'picture.image' => 'Выбранный файл должен быть изображением.',
            'picture.mimes' => 'Допустимы изображения JPG, PNG и WebP.',
            'picture.max' => 'Размер изображения не должен превышать 2 МБ.',
        ];
    }

    private function deletePicture(?string $url): void
    {
        if (! $url) {
            return;
        }

        try {
            $path = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
            $bucket = trim((string) config('filesystems.disks.s3.bucket'), '/');

            if ($bucket !== '' && str_starts_with($path, $bucket.'/')) {
                $path = substr($path, strlen($bucket) + 1);
            }

            $categoriesPosition = strpos($path, 'categories/');
            if ($categoriesPosition !== false) {
                $path = substr($path, $categoriesPosition);
            }

            if ($path !== '') {
                Storage::disk('s3')->delete($path);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
