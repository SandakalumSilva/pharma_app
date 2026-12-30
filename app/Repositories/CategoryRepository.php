<?php

namespace App\Repositories;

use App\Interfaces\CategoryInterface;
use App\Models\Category;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CategoryRepository implements CategoryInterface
{
    use RecordsActivity;

    public function getCategoryQuery(): Builder
    {
        return Category::query()
            ->select('id', 'name', 'description', 'is_active', 'created_at');
    }

    public function getAllCategories(): Collection
    {
        return Category::query()->orderBy('id', 'desc')->get();
    }

    public function getCategoryById(int $id): ?Category
    {
        return Category::query()->find($id);
    }

    public function createCategory(array $data): ?Category
    {
        DB::beginTransaction();

        try {
            $category = Category::create($this->normalizeCategoryData($data));

            $this->recordActivity(
                Auth::user(),
                'categories',
                'created',
                "Created category {$category->name}.",
                [
                    'category_id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'is_active' => $category->is_active,
                ],
                $category
            );

            DB::commit();

            return $category;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to create category: '.$exception->getMessage(), [
                'exception' => $exception,
            ]);

            return null;
        }
    }

    public function updateCategory(Category $category, array $data): bool
    {
        DB::beginTransaction();

        try {
            $oldAttributes = $category->only(['name', 'description', 'is_active']);
            $updated = $category->update($this->normalizeCategoryData($data));

            if ($updated) {
                $category->refresh();
                $newAttributes = $category->only(['name', 'description', 'is_active']);
                $changes = [];

                foreach ($newAttributes as $key => $value) {
                    if (($oldAttributes[$key] ?? null) !== $value) {
                        $changes[$key] = $value;
                    }
                }

                if ($changes !== []) {
                    $event = array_keys($changes) === ['is_active'] ? 'status changed' : 'updated';

                    $this->recordActivity(
                        Auth::user(),
                        'categories',
                        $event,
                        ucfirst($event)." category {$category->name}.",
                        [
                            'category_id' => $category->id,
                            'old' => array_intersect_key($oldAttributes, $changes),
                            'attributes' => $changes,
                        ],
                        $category
                    );
                }
            }

            DB::commit();

            return $updated;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to update category: '.$exception->getMessage(), [
                'exception' => $exception,
                'category_id' => $category->id,
            ]);

            return false;
        }
    }

    public function deleteCategory(Category $category): array
    {
        if ($category->products()->exists()) {
            return [
                'status' => false,
                'message' => 'This category is used by one or more products and cannot be deleted.',
                'code' => 409,
            ];
        }

        DB::beginTransaction();

        try {
            $details = [
                'category_id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
            ];

            $deleted = $category->delete();

            if ($deleted) {
                $this->recordActivity(
                    Auth::user(),
                    'categories',
                    'deleted',
                    "Deleted category {$details['name']}.",
                    $details
                );
            }

            DB::commit();

            return [
                'status' => (bool) $deleted,
                'message' => $deleted ? 'Category deleted successfully!' : 'Failed to delete category.',
                'code' => $deleted ? 200 : 500,
            ];
        } catch (QueryException $exception) {
            DB::rollBack();
            Log::warning('Category deletion blocked by database constraint.', [
                'exception' => $exception,
                'category_id' => $category->id,
            ]);

            return [
                'status' => false,
                'message' => 'This category is used by existing records and cannot be deleted.',
                'code' => 409,
            ];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Failed to delete category: '.$exception->getMessage(), [
                'exception' => $exception,
                'category_id' => $category->id,
            ]);

            return [
                'status' => false,
                'message' => 'Failed to delete category. Please try again.',
                'code' => 500,
            ];
        }
    }

    public function getActiveCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeCategoryData(array $data): array
    {
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $data['description'] = $description === '' ? null : $description;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
