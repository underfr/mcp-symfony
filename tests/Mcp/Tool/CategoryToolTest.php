<?php

namespace App\Tests\Mcp\Tool;

use App\Entity\Category;
use App\Mcp\Tool\CategoryTool;
use App\Repository\CategoryRepository;
use PHPUnit\Framework\TestCase;

final class CategoryToolTest extends TestCase
{
    public function testListCategoriesProjectsCategoriesInRepositoryOrder(): void
    {
        // Arrange
        $electronique = (new Category())->setName('Électronique');
        $jardin = (new Category())->setName('Jardin');

        $repository = $this->createMock(CategoryRepository::class);
        $repository
            ->expects($this->once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([$electronique, $jardin]);

        $tool = new CategoryTool($repository);

        // Act
        $result = $tool->listCategories();

        // Assert
        $this->assertSame(
            [
                ['id' => null, 'name' => 'Électronique'],
                ['id' => null, 'name' => 'Jardin'],
            ],
            $result,
        );
    }

    public function testListCategoriesReturnsEmptyArrayWhenNoCategory(): void
    {
        // Arrange
        $repository = $this->createStub(CategoryRepository::class);
        $repository
            ->method('findAllCategoryOrderAlphabetical')
            ->willReturn([]);

        $tool = new CategoryTool($repository);

        // Act
        $result = $tool->listCategories();

        // Assert
        $this->assertSame([], $result);
    }
}
