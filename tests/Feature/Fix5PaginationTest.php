<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Fix5PaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $historyOwner;
    private array $categories = [];
    private array $books = [];
    private array $capturedQueries = [];
    private array $hydratedModels = [];
    private array $measurements = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRepresentativeData();
        $this->registerMeasurementListeners();
    }

    public function test_dashboard_uses_database_counts_without_hydrating_all_models(): void
    {
        $this->actingAs($this->admin);
        $response = $this->measure('dashboard', fn () => $this->get('/home'));

        $response->assertOk()
            ->assertSee('class="number dashtext-1">22</div>', false)
            ->assertSee('class="number dashtext-2">21</div>', false);

        $this->assertSame(0, $this->measurements['dashboard']['hydrated']['users']);
        $this->assertSame(0, $this->measurements['dashboard']['hydrated']['books']);
        $this->assertTrue($this->hasCountQueryFor('dashboard', 'users'));
        $this->assertTrue($this->hasCountQueryFor('dashboard', 'books'));
    }

    public function test_admin_listing_pages_limit_records_and_retain_user_search(): void
    {
        $this->actingAs($this->admin);
        $categories = $this->measure('admin_categories', fn () => $this->get('/category_page'));
        $books = $this->measure('admin_books', fn () => $this->get('/show_book'));
        $borrows = $this->measure('admin_borrows', fn () => $this->get('/borrow_request'));
        $users = $this->measure('users_page_1', fn () => $this->get('/show_user?search=Pagination'));
        $usersPageTwo = $this->measure(
            'users_page_2',
            fn () => $this->get('/show_user?search=Pagination&users_page=2')
        );

        $categories->assertOk()
            ->assertSee('Category 0')
            ->assertDontSee('Category 19')
            ->assertSee('categories_page=2', false);
        $books->assertOk()
            ->assertSee('Searchable Book 0')
            ->assertDontSee('Searchable Book 12')
            ->assertSee('books_page=2', false);
        $borrows->assertOk()
            ->assertSee('Searchable Book 0')
            ->assertDontSee('Searchable Book 19')
            ->assertSee('borrow_requests_page=2', false);
        $users->assertOk()
            ->assertSee('Pagination User 00')
            ->assertDontSee('Pagination User 19')
            ->assertSee('value="Pagination"', false)
            ->assertSee('users_page=2', false);
        $usersPageTwo->assertOk()
            ->assertSee('Pagination User 15')
            ->assertSee('Pagination User 19')
            ->assertDontSee('Pagination User 00')
            ->assertSee('search=Pagination', false);

        $this->assertSame(15, $this->measurements['admin_categories']['hydrated']['categories']);
        $this->assertSame(12, $this->measurements['admin_books']['hydrated']['books']);
        $this->assertSame(1, $this->measurements['admin_books']['hydrated']['categories']);
        $this->assertSame(15, $this->measurements['admin_borrows']['hydrated']['borrows']);
        $this->assertSame(1, $this->measurements['admin_borrows']['hydrated']['users']);
        $this->assertSame(15, $this->measurements['admin_borrows']['hydrated']['books']);
        $this->assertSame(15, $this->measurements['users_page_1']['hydrated']['users']);
        $this->assertSame(5, $this->measurements['users_page_2']['hydrated']['users']);
    }

    public function test_home_book_lists_and_filters_are_paginated(): void
    {
        $home = $this->measure('home_index', fn () => $this->get('/'));
        $explore = $this->measure(
            'explore_page_2',
            fn () => $this->get('/explore?books_page=2&categories_page=2')
        );
        $search = $this->measure(
            'search_page_2',
            fn () => $this->get('/search?search=Needle&books_page=2')
        );
        $categorySearch = $this->measure(
            'category_search_page_2',
            fn () => $this->get('/cat_search/'.$this->categories[0]->id.'?books_page=2')
        );

        $home->assertOk()
            ->assertSee('Searchable Book 0')
            ->assertDontSee('Searchable Book 12')
            ->assertSee('books_page=2', false)
            ->assertSee('categories_page=2', false);
        $explore->assertOk()
            ->assertSee('Searchable Book 12')
            ->assertSee('Category 12')
            ->assertDontSee('Searchable Book 0')
            ->assertSee('books_page=2', false)
            ->assertSee('categories_page=2', false);
        $search->assertOk()
            ->assertSee('Searchable Book 12')
            ->assertSee('Searchable Book 19')
            ->assertDontSee('Searchable Book 0')
            ->assertSee('value="Needle"', false)
            ->assertSee('search=Needle', false);
        $categorySearch->assertOk()
            ->assertSee('Searchable Book 12')
            ->assertSee('Searchable Book 19')
            ->assertDontSee('Searchable Book 0')
            ->assertDontSee('Other Category Book');

        $this->assertSame(12, $this->measurements['home_index']['hydrated']['books']);
        $this->assertSame(12, $this->measurements['home_index']['hydrated']['categories']);
        $this->assertSame(9, $this->measurements['explore_page_2']['hydrated']['books']);
        $this->assertSame(8, $this->measurements['explore_page_2']['hydrated']['categories']);
        $this->assertSame(8, $this->measurements['search_page_2']['hydrated']['books']);
        $this->assertSame(8, $this->measurements['category_search_page_2']['hydrated']['books']);
    }

    public function test_borrow_history_is_paginated_and_keeps_eager_loading(): void
    {
        $this->actingAs($this->historyOwner);
        $historyPageOne = $this->measure('history_page_1', fn () => $this->get('/book_history'));
        $historyPageTwo = $this->measure(
            'history_page_2',
            fn () => $this->get('/book_history?history_page=2')
        );

        $historyPageOne->assertOk()
            ->assertSee('Searchable Book 0')
            ->assertDontSee('Searchable Book 10')
            ->assertSee('history_page=2', false);
        $historyPageTwo->assertOk()
            ->assertSee('Searchable Book 10')
            ->assertSee('Searchable Book 19')
            ->assertDontSee('Searchable Book 0');

        $this->assertSame(10, $this->measurements['history_page_1']['hydrated']['borrows']);
        $this->assertSame(10, $this->measurements['history_page_1']['hydrated']['books']);
        $this->assertSame(10, $this->measurements['history_page_2']['hydrated']['borrows']);
        $this->assertSame(10, $this->measurements['history_page_2']['hydrated']['books']);
    }

    public function test_category_dropdowns_and_full_qr_export_keep_complete_collections(): void
    {
        $this->actingAs($this->admin);
        $addBook = $this->measure('add_book_dropdown', fn () => $this->get('/add_book'));
        $editBook = $this->measure(
            'edit_book_dropdown',
            fn () => $this->get('/edit_book/'.$this->books[0]->id)
        );
        $qrExport = $this->measure('qr_export', fn () => $this->get('/generate-all-qr-pdf'));

        $addBook->assertOk()->assertSee('Category 19');
        $editBook->assertOk()->assertSee('Category 19');
        $qrExport->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->assertSame(21, $this->measurements['qr_export']['hydrated']['books']);
    }

    private function seedRepresentativeData(): void
    {
        $this->admin = User::factory()->create(['name' => 'Fix 5 Admin']);
        $this->admin->usertype = 'admin';
        $this->admin->save();
        $this->historyOwner = User::factory()->create(['name' => 'Borrow History Owner']);

        for ($index = 0; $index < 20; $index++) {
            $this->categories[] = Category::create(['cat_title' => 'Category '.$index]);
            User::factory()->create([
                'name' => sprintf('Pagination User %02d', $index),
                'email' => 'pagination-user-'.$index.'@example.test',
            ]);
        }

        for ($index = 0; $index < 20; $index++) {
            $book = new Book();
            $book->title = 'Searchable Book '.$index;
            $book->auther_name = 'Needle Author '.$index;
            $book->price = '0';
            $book->quantity = '3';
            $book->book_code = 'FIX5-'.Str::uuid();
            $book->category_id = $this->categories[0]->id;
            $book->save();
            $this->books[] = $book;

            $borrow = new Borrow();
            $borrow->book_id = $book->id;
            $borrow->user_id = $this->historyOwner->id;
            $borrow->status = 'Applied';
            $borrow->save();
        }

        $otherBook = new Book();
        $otherBook->title = 'Other Category Book';
        $otherBook->auther_name = 'Other Author';
        $otherBook->price = '0';
        $otherBook->quantity = '3';
        $otherBook->book_code = 'FIX5-'.Str::uuid();
        $otherBook->category_id = $this->categories[1]->id;
        $otherBook->save();
        $this->books[] = $otherBook;
    }

    private function registerMeasurementListeners(): void
    {
        DB::listen(function (QueryExecuted $query): void {
            $this->capturedQueries[] = $query;
        });

        foreach ([
            User::class => 'users',
            Book::class => 'books',
            Category::class => 'categories',
            Borrow::class => 'borrows',
        ] as $model => $table) {
            Event::listen('eloquent.retrieved: '.$model, function () use ($table): void {
                $this->hydratedModels[$table] = ($this->hydratedModels[$table] ?? 0) + 1;
            });
        }
    }

    private function measure(string $name, callable $request): TestResponse
    {
        $this->capturedQueries = [];
        $this->hydratedModels = array_fill_keys(['users', 'books', 'categories', 'borrows'], 0);

        if (function_exists('memory_reset_peak_usage')) {
            memory_reset_peak_usage();
        }

        $memoryBefore = memory_get_usage(false);
        $startedAt = hrtime(true);
        $response = $request();
        $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;
        $peakMemoryIncrease = max(0, memory_get_peak_usage(false) - $memoryBefore);
        $selectCount = count(array_filter(
            $this->capturedQueries,
            fn (QueryExecuted $query): bool => preg_match('/^\s*select\b/i', $query->sql) === 1
        ));

        $measurement = [
            'queries' => count($this->capturedQueries),
            'selects' => $selectCount,
            'sql_time_ms' => array_sum(array_map(
                fn (QueryExecuted $query): float => (float) $query->time,
                $this->capturedQueries
            )),
            'hydrated' => $this->hydratedModels,
            'response_ms' => round($elapsedMilliseconds, 3),
            'peak_memory_increase_bytes' => $peakMemoryIncrease,
            'sql' => array_map(fn (QueryExecuted $query): string => $query->sql, $this->capturedQueries),
        ];
        $this->measurements[$name] = $measurement;

        if (getenv('FIX5_REPORT_METRICS') === '1') {
            $output = $measurement;
            unset($output['sql']);
            fwrite(STDERR, 'FIX5_METRIC '.json_encode(['page' => $name] + $output).PHP_EOL);
        }

        return $response;
    }

    private function hasCountQueryFor(string $measurementName, string $table): bool
    {
        foreach ($this->measurements[$measurementName]['sql'] as $sql) {
            $normalized = strtolower(str_replace(['`', '"', '[', ']'], '', $sql));

            if (preg_match('/\bselect\s+count\s*\(/', $normalized)
                && preg_match('/\bfrom\s+'.preg_quote($table, '/').'\b/', $normalized)) {
                return true;
            }
        }

        return false;
    }
}
