<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::latest()->paginate(10);

        // use to return single recored
        return CategoryResource::collection($categories);
    }

    public function store(CategoryRequest $request)
    {
        $category = Category::create(
            $request->validated()
        );

        // return multiple record
        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    // Model Binding
    // use Category $category instead of
    // $category = Category::findOrFail($id);
    // return new CategoryResource($category);

    public function show(Category $category)
    {
        return new CategoryResource($category);
    }

    public function update(
        CategoryRequest $request,
        Category $category
    ) {
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category)
    {
        // to prevent if category has events , not deleted
        if ($category->events()->exists()) {
            return response()->json([
                'message' => 'Category has related events',
            ], 409);
        }

        $category->delete();

        // return 201
        return response()->noContent();
    }
}
