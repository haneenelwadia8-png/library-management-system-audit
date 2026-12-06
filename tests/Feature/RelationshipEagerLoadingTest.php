<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RelationshipEagerLoadingTest extends TestCase
{
    use RefreshDatabase;

    private array $capturedQueries = [];

    public function test_admin_book_list_loads_categories_without_n_plus_one_queries(): void
    {
        $admin = $this->createAdmin();
        $books = $this->createBooks(3);
        $this->actingAs($admin);
        $this->captureQueries();

        $response = $this->get('/show_book')->assertOk();

        foreach ($books as $index => $book) {
            $response->assertSee($book->title)
                ->assertSee('Category '.$index);
        }

        $this->assertSame(
            3,
            $this->countSelectsForTables(['books', 'categories']),
            'The paginated admin book list should issue one count query and one query per related table.'
        );
    }

    public function test_admin_borrow_requests_eager_load_users_and_books(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $books = $this->createBooks(3);

        foreach ($books as $book) {
            $this->createBorrow($book, $owner);
        }

        $this->actingAs($admin);
        $this->captureQueries();

        $response = $this->get('/borrow_request')->assertOk();

        $response->assertSee($owner->name);
        foreach ($books as $book) {
            $response->assertSee($book->title);
        }

        $this->assertSame(
            4,
            $this->countSelectsForTables(['borrows', 'users', 'books']),
            'The paginated borrow request list should issue one count query and load both relationships in batches.'
        );
    }

    public function test_user_borrow_history_eager_loads_books(): void
    {
        $owner = User::factory()->create();
        $books = $this->createBooks(3);

        foreach ($books as $book) {
            $this->createBorrow($book, $owner);
        }

        $this->actingAs($owner);
        $this->captureQueries();

        $response = $this->get('/book_history')->assertOk();

        foreach ($books as $book) {
            $response->assertSee($book->title);
        }

        $this->assertSame(
            3,
            $this->countSelectsForTables(['borrows', 'books']),
            'Paginated borrow history should issue one count query and batch-load its books.'
        );
    }

    private function captureQueries(): void
    {
        $this->capturedQueries = [];
        DB::listen(function (QueryExecuted $query): void {
            $this->capturedQueries[] = $query->sql;
        });
    }

    private function countSelectsForTables(array $tables): int
    {
        return count(array_filter($this->capturedQueries, function (string $sql) use ($tables): bool {
            $sql = strtolower(str_replace(['`', '"', '[', ']'], '', $sql));

            if (!preg_match('/^\s*select\b/', $sql)) {
                return false;
            }

            foreach ($tables as $table) {
                if (preg_match('/\b(?:from|join)\s+(?:\w+\.)?'.preg_quote($table, '/').'\b/', $sql)) {
                    return true;
                }
            }

            return false;
        }));
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->usertype = 'admin';
        $admin->save();

        return $admin;
    }

    private function createBooks(int $count): array
    {
        $books = [];

        for ($index = 0; $index < $count; $index++) {
            $category = Category::create(['cat_title' => 'Category '.$index]);

            $book = new Book();
            $book->title = 'Measured Book '.$index;
            $book->auther_name = 'Measured Author';
            $book->price = '0';
            $book->quantity = '3';
            $book->book_code = 'MEASURED-'.Str::uuid();
            $book->category_id = $category->id;
            $book->save();

            $books[] = $book;
        }

        return $books;
    }

    private function createBorrow(Book $book, User $owner): Borrow
    {
        $borrow = new Borrow();
        $borrow->book_id = $book->id;
        $borrow->user_id = $owner->id;
        $borrow->status = 'Applied';
        $borrow->save();

        return $borrow;
    }
}
