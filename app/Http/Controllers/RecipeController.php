<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
    public function store(StoreRecipeRequest $request): JsonResponse
    {
        $recipeResource = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $recipe = Auth::user()->recipes()->create($data);

            $ingredients = collect($data['ingredients'])->map(
                fn($item) => [
                    'ingredient_id' => (int) $item['id'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? null,
                ]
            )->toArray();

            $recipe->ingredients()->attach($ingredients);

            return new RecipeResource($recipe->load(['ingredients', 'user']));
        });

        return $recipeResource->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Recipe $recipe): JsonResource
    {
        $recipe->load(['ingredients', 'user']);

        return new RecipeResource($recipe);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRecipeRequest $request, Recipe $recipe): JsonResource
    {
        $recipeResource = DB::transaction(function () use ($request, $recipe) {
            $data = $request->validated();
            $recipe->update($data);

            if (isset($data['ingredients'])) {
                $ingredients = collect($data['ingredients'])->map(
                    fn($item) => [
                        'ingredient_id' => (int) $item['id'],
                        'quantity' => $item['quantity'],
                        'unit' => $item['unit'] ?? null,
                    ]
                )->toArray();

                $recipe->ingredients()->sync($ingredients);
            }

            return new RecipeResource($recipe->load(['ingredients', 'user']));
        });

        return $recipeResource;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Recipe $recipe): JsonResponse
    {
        $recipe->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
