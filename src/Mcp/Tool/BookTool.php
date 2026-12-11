<?php

namespace App\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Entity\Category;
use App\Repository\BookRepository;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class BookTool
{
    public function __construct(
        private readonly BookRepository $bookRepository,
    ) {
    }

    /**
     * Recherche des livres du catalogue en combinant les critères fournis (ET).
     * Un critère absent ou null ne filtre rien. Les résultats sont triés du plus récent
     * au plus ancien (date de publication décroissante), puis par titre alphabétique.
     *
     * @param string|null $title    Titre ou partie du titre
     * @param string|null $author   Auteur ou partie du nom
     * @param string|null $category Nom exact d'une catégorie (voir list_categories)
     * @param int|null    $yearFrom Année minimale inclusive (1000 à 9998)
     * @param int|null    $yearTo   Année maximale inclusive (1000 à 9998)
     * @param int         $limit    Nombre maximal de livres (1 à 50, défaut 10)
     *
     * @return list<array{id: ?int, title: ?string, author: ?string, year: ?int, categories: list<string>}>
     */
    #[McpTool(
        name: 'search_books',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function searchBooks(
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                ['type' => 'null'],
            ],
            'description' => 'Titre ou partie du titre',
        ])]
        ?string $title = null,

        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => 'Auteur ou partie du nom',
        ])]
        ?string $author = null,

        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => "Nom exact d'une catégorie (voir list_categories)",
        ])]
        ?string $category = null,

        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'integer', 'minimum' => BookSearchCriteria::MIN_YEAR, 'maximum' => BookSearchCriteria::MAX_YEAR],
                ['type' => 'null'],
            ],
            'description' => 'Année minimale inclusive (1000 à 9998)',
        ])]
        ?int $yearFrom = null,

        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'integer', 'minimum' => BookSearchCriteria::MIN_YEAR, 'maximum' => BookSearchCriteria::MAX_YEAR],
                ['type' => 'null'],
            ],
            'description' => 'Année maximale inclusive (1000 à 9998)',
        ])]
        ?int $yearTo = null,

        #[Schema(
            type: 'integer',
            minimum: 1,
            maximum: BookSearchCriteria::MAX_LIMIT,
            description: 'Nombre maximal de livres retournés (défaut 10)',
        )]
        int $limit = 10,
    ): array {
        $criteria = new BookSearchCriteria(
            title: $title,
            author: $author,
            category: $category,
            yearFrom: $yearFrom,
            yearTo: $yearTo,
            limit: $limit,
        );

        return array_map(
            $this->projectBook(...),
            $this->bookRepository->searchWithCategories($criteria),
        );
    }

    /**
     * @return array{id: ?int, title: ?string, author: ?string, year: ?int, categories: list<string>}
     */
    private function projectBook(Book $book): array
    {
        $categoryNames = array_unique(array_map(
            static fn (Category $category): ?string => $category->getName(),
            $book->getCategories()->toArray(),
        ));
        sort($categoryNames);

        $publishAt = $book->getPublishAt();

        return [
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'year' => null === $publishAt ? null : (int) $publishAt->format('Y'),
            'categories' => $categoryNames,
        ];
    }
}
