<?php

namespace App\Interfaces;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface CategoryInterface
{
    public function getCategoryQuery(): Builder;

    /**
     * @return Collection<int, Category>
     */
    public function getAllCategories(): Collection;

    public function getCategoryById(int $id): ?Category;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): ?Category;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(Category $category, array $data): bool;

    /**
     * @return array{status: bool, message: string, code: int}
     */
    public function deleteCategory(Category $category): array;

    /**
     * @return Collection<int, Category>
     */
    public function getActiveCategories(): Collection;
}
