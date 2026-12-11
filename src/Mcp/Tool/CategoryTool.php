<?php

namespace App\Mcp\Tool;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Mcp\Capability\Attribute\McpTool;

final class CategoryTool
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    ) {
    }

    /**
     * Liste toutes les catégories, triées par nom dans l'ordre alphabétique croissant.
     * Chaque catégorie est renvoyée avec son identifiant et son nom.
     *
     * @return list<array{id: int, name: string}>
     */
    #[McpTool(name: 'list_categories')]
    public function listCategories(): array
    {
        $categories = $this->categoryRepository->findAllCategoryOrderAlphabetical();

        return array_map(
            static fn (Category $category): array => [
                'id' => $category->getId(),
                'name' => $category->getName(),
            ],
            $categories,
        );
    }
}
