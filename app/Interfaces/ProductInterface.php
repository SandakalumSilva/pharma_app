<?php

namespace App\Interfaces;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface ProductInterface
{
    /**
     * @return Builder<Product>
     */
    public function getProductQuery(): Builder;

    /**
     * @return Collection<int, Product>
     */
    public function getAllProducts(): Collection;

    public function getProductById(int $id): ?Product;

    public function getProductBySku(string $sku): ?Product;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProduct(array $data): ?Product;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(Product $product, array $data): bool;

    /**
     * @return array{status: bool, message: string, code: int}
     */
    public function deleteProduct(Product $product): array;

    /**
     * @return Collection<int, Product>
     */
    public function getActiveProducts(): Collection;

    /**
     * @return Collection<int, Category>
     */
    public function getActiveCategories(): Collection;

    /**
     * @return Collection<int, Unit>
     */
    public function getActiveUnits(): Collection;
}
