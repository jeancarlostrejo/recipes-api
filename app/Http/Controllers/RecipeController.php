<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecipeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResource
    {
        $query = Recipe::with(['ingredients', 'user']);

        if ($request->query('cuisine')) {
            $query->withCuisine($request->query('cuisine'));
        }

        if ($request->query('max_time')) {
            $query->maxTotalTime($request->query('max_time'));
        }

        if ($dietary = $request->query('dietary')) {

            $query->dietary($dietary);
        }

        if ($ingredient = $request->query('ingredient')) {
            $query->withIngredient($ingredient);
        }

        if ($term = $request->query('search')) {
            $query->searchTerm($term);
        }

        return RecipeResource::collection($query->paginate());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Recipe $recipe)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Recipe $recipe)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Recipe $recipe)
    {
        //
    }
}
