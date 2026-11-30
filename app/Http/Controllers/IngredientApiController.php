<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;

class IngredientApiController extends Controller
{
    public function index(Request $request)
    {
        $page = max((int) $request->query('page', 0), 0);
        $perpage = min(max((int) $request->query('perpage', 5), 1), 100);

        return response()->json(
            Ingredient::query()
                ->orderBy('id')
                ->offset($page * $perpage)
                ->limit($perpage)
                ->get()
        );
    }

    public function total()
    {
        return response()->json(Ingredient::count());
    }

    public function store(Request $request)
    {
        //
    }

    public function show(string $id)
    {
        return response()->json(Ingredient::find($id));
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
