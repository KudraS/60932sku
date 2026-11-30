<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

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
        //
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
