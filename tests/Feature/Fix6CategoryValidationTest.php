<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Fix6CategoryValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_category_with_a_255_character_name(): void
    {
        $admin = $this->createAdmin();
        $name = str_repeat('a', 255);

        $this->actingAs($admin)
            ->post('/add_category', ['category' => $name])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['cat_title' => $name]);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_admin_can_update_category_with_a_valid_name(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['cat_title' => 'Original category']);
        $name = str_repeat('b', 255);

        $this->actingAs($admin)
            ->post('/update_category/'.$category->id, ['cat_name' => $name])
            ->assertRedirect('/category_page');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'cat_title' => $name,
        ]);
        $this->assertDatabaseCount('categories', 1);
    }

    #[DataProvider('invalidCategoryInputs')]
    public function test_invalid_category_creation_is_rejected_without_persistence(array $input): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->from('/category_page')
            ->post('/add_category', $input);

        $response->assertRedirect('/category_page')
            ->assertSessionHasErrors('category');
        $this->assertDatabaseCount('categories', 0);
    }

    #[DataProvider('invalidCategoryInputs')]
    public function test_invalid_category_update_is_rejected_without_changing_the_record(array $input): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['cat_title' => 'Original category']);
        $updateInput = array_key_exists('category', $input)
            ? ['cat_name' => $input['category']]
            : [];

        $response = $this->actingAs($admin)
            ->from('/edit_category/'.$category->id)
            ->post('/update_category/'.$category->id, $updateInput);

        $response->assertRedirect('/edit_category/'.$category->id)
            ->assertSessionHasErrors('cat_name');
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'cat_title' => 'Original category',
        ]);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_category_creation_view_displays_validation_errors(): void
    {
        $this->actingAs($this->createAdmin())
            ->withViewErrors(['category' => 'The category field is required.'])
            ->view('admin.category', [
                'data' => new LengthAwarePaginator(collect(), 0, 15),
                'title' => 'All Category',
            ])
            ->assertSee('The category field is required.')
            ->assertSee('invalid-feedback d-block', false);
    }

    public function test_category_update_view_displays_validation_errors(): void
    {
        $category = Category::create(['cat_title' => 'Original category']);

        $this->actingAs($this->createAdmin())
            ->withViewErrors(['cat_name' => 'The category name field is required.'])
            ->view('admin.edit_category', [
                'data' => $category,
                'title' => 'Edit Category',
            ])
            ->assertSee('The category name field is required.')
            ->assertSee('invalid-feedback d-block', false);
    }

    public static function invalidCategoryInputs(): array
    {
        return [
            'empty value' => [['category' => '']],
            'missing value' => [[]],
            'non-string value' => [['category' => ['not', 'a', 'string']]],
            'oversized value' => [['category' => str_repeat('x', 256)]],
        ];
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->usertype = 'admin';
        $admin->save();

        return $admin;
    }
}
