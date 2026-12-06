<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Tests\TestCase;

class StateChangingRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_cannot_delete_a_category(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['cat_title' => 'Test category']);

        $response = $this->actingAs($admin)->get('/cat_delete/'.$category->id);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $response->assertStatus(405);
    }

    public function test_get_cannot_delete_a_book(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook();

        $response = $this->actingAs($admin)->get('/book_delete/'.$book->id);

        $this->assertDatabaseHas('books', ['id' => $book->id]);
        $response->assertStatus(405);
    }

    public function test_get_cannot_delete_a_user(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->get('/delete_user/'.$user->id);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $response->assertStatus(405);
    }

    public function test_get_cannot_approve_a_borrow_request(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(2);
        $borrow = $this->createBorrow($book);

        $response = $this->actingAs($admin)->get('/approved_book/'.$borrow->id);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Applied']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '2']);
        $response->assertStatus(405);
    }

    public function test_get_cannot_return_a_borrow_request(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(0);
        $borrow = $this->createBorrow($book, 'Approved');

        $response = $this->actingAs($admin)->get('/returned_book/'.$borrow->id);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Approved']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '0']);
        $response->assertStatus(405);
    }

    public function test_get_cannot_reject_a_borrow_request(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(2);
        $borrow = $this->createBorrow($book);

        $response = $this->actingAs($admin)->get('/rejected_book/'.$borrow->id);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Applied']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '2']);
        $response->assertStatus(405);
    }

    public function test_get_cannot_create_a_borrow_request(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook();

        $response = $this->actingAs($user)->get('/borrow_books/'.$book->id);

        $this->assertDatabaseMissing('borrows', ['user_id' => $user->id, 'book_id' => $book->id]);
        $response->assertStatus(405);
    }

    public function test_guest_cannot_submit_a_borrow_request(): void
    {
        $book = $this->createBook();

        $response = $this->post('/borrow_books/'.$book->id);

        $this->assertDatabaseMissing('borrows', ['book_id' => $book->id]);
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_submit_a_borrow_request_with_post(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook();

        $response = $this->actingAs($user)->post('/borrow_books/'.$book->id);

        $response->assertRedirect();
        $this->assertDatabaseHas('borrows', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'Applied',
        ]);
    }

    public function test_administrator_can_delete_resources_with_delete_requests(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['cat_title' => 'Delete category']);
        $book = $this->createBook();
        $user = User::factory()->create();

        $this->actingAs($admin)->delete('/cat_delete/'.$category->id)->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        $this->actingAs($admin)->delete('/book_delete/'.$book->id)->assertRedirect();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);

        $this->actingAs($admin)->delete('/delete_user/'.$user->id)->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_non_administrator_cannot_delete_admin_resources(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['cat_title' => 'Protected category']);

        $this->actingAs($user)->delete('/cat_delete/'.$category->id)->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_action_forms_include_csrf_tokens_and_method_overrides(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['cat_title' => 'Test category']);
        $book = $this->createBook();
        $borrow = $this->createBorrow($book);
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->get('/category_page')
            ->assertOk()
            ->assertSee('action="'.url('/cat_delete/'.$category->id).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false);

        $book->qr_base64 = 'test';
        $bookPaginator = new LengthAwarePaginator(collect([$book]), 1, 15, 1, ['path' => url('/show_book')]);
        $bookHtml = view('admin.show_book', ['book' => $bookPaginator, 'title' => 'All Books'])->render();
        $this->assertStringContainsString('action="'.url('/book_delete/'.$book->id).'"', $bookHtml);
        $this->assertStringContainsString('name="_method" value="DELETE"', $bookHtml);
        $this->assertStringContainsString('name="_token"', $bookHtml);

        $this->actingAs($admin)
            ->get('/borrow_request')
            ->assertOk()
            ->assertSee('action="'.url('/approved_book/'.$borrow->id).'"', false)
            ->assertSee('action="'.url('/returned_book/'.$borrow->id).'"', false)
            ->assertSee('action="'.url('/rejected_book/'.$borrow->id).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="_token"', false);

        $this->actingAs($admin)
            ->get('/show_user')
            ->assertOk()
            ->assertSee('action="'.url('/delete_user/'.$user->id).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_borrow_controls_use_csrf_protected_post_forms_on_catalog_pages(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook();
        $action = 'action="'.url('/borrow_books/'.$book->id).'"';

        foreach (['/', '/explore', '/book_details/'.$book->id] as $path) {
            $this->actingAs($user)
                ->get($path)
                ->assertOk()
                ->assertSee($action, false)
                ->assertSee('method="POST"', false)
                ->assertSee('name="_token"', false);
        }
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->usertype = 'admin';
        $admin->save();

        return $admin;
    }

    private function createBook(int $quantity = 2): Book
    {
        $category = Category::create(['cat_title' => 'Test category']);

        $book = new Book();
        $book->title = 'Test book';
        $book->auther_name = 'Test author';
        $book->price = '0';
        $book->quantity = (string) $quantity;
        $book->book_code = 'TEST-'.Str::uuid();
        $book->category_id = $category->id;
        $book->save();

        return $book;
    }

    private function createBorrow(Book $book, string $status = 'Applied'): Borrow
    {
        $borrow = new Borrow();
        $borrow->book_id = $book->id;
        $borrow->user_id = User::factory()->create()->id;
        $borrow->status = $status;
        $borrow->save();

        return $borrow;
    }
}
