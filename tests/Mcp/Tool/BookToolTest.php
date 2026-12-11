<?php

namespace App\Tests\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Entity\Category;
use App\Mcp\Tool\BookTool;
use App\Repository\BookRepository;
use PHPUnit\Framework\TestCase;

final class BookToolTest extends TestCase
{
    public function testSearchBooksPassesCriteriaBuiltFromArguments(): void
    {
        $repository = $this->createMock(BookRepository::class);
        $repository
            ->expects($this->once())
            ->method('searchWithCategories')
            ->with(new BookSearchCriteria(author: 'Stephen King', category: 'Polar', yearFrom: 2011, limit: 3))
            ->willReturn([]);

        $tool = new BookTool($repository);
        $tool->searchBooks(author: '  Stephen King  ', category: 'Polar', yearFrom: 2011, limit: 3);
    }

    public function testSearchBooksProjectsOnlyAllowedFields(): void
    {
        // Arrange
        $holly = (new Book())
            ->setTitle('Holly')
            ->setAuthor('Stephen King')
            ->setResume('Résumé qui ne doit pas être exposé.')
            ->setCover('holly.jpg')
            ->setPublishAt(new \DateTimeImmutable('2023-09-05'))
            ->addCategory((new Category())->setName('Thriller'))
            ->addCategory((new Category())->setName('Polar'))
            ->addCategory((new Category())->setName('Polar'));

        $undated = (new Book())
            ->setTitle('Livre sans date')
            ->setAuthor('Auteur inconnu');

        $repository = $this->createStub(BookRepository::class);
        $repository->method('searchWithCategories')->willReturn([$holly, $undated]);

        $tool = new BookTool($repository);

        // Act
        $result = $tool->searchBooks();

        // Assert
        $this->assertSame(
            [
                [
                    'id' => null,
                    'title' => 'Holly',
                    'author' => 'Stephen King',
                    'year' => 2023,
                    'categories' => ['Polar', 'Thriller'],
                ],
                [
                    'id' => null,
                    'title' => 'Livre sans date',
                    'author' => 'Auteur inconnu',
                    'year' => null,
                    'categories' => [],
                ],
            ],
            $result,
        );
    }

    public function testSearchBooksReturnsEmptyListWhenNothingMatches(): void
    {
        // Arrange
        $repository = $this->createStub(BookRepository::class);
        $repository->method('searchWithCategories')->willReturn([]);

        $tool = new BookTool($repository);

        // Act
        $result = $tool->searchBooks(author: 'Victor Hugo', yearFrom: 2001);

        // Assert
        $this->assertSame([], $result);
    }
}
