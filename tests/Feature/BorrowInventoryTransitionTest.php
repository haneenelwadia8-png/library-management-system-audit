<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BorrowInventoryTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_applied_request_can_be_approved_and_stock_is_decremented_once(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(2);
        $borrow = $this->createBorrow($book);

        $this->actingAs($admin)->patch('/approved_book/'.$borrow->id)->assertRedirect();
        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Approved']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '1']);

        $this->actingAs($admin)->patch('/approved_book/'.$borrow->id);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Approved']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '1']);
    }

    public function test_request_cannot_be_approved_when_stock_is_unavailable(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(0);
        $borrow = $this->createBorrow($book);

        $this->actingAs($admin)
            ->patch('/approved_book/'.$borrow->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Applied']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '0']);
    }

    public function test_only_one_applied_request_can_consume_the_last_copy(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(1);
        $first = $this->createBorrow($book);
        $second = $this->createBorrow($book);

        $this->actingAs($admin)->patch('/approved_book/'.$first->id)->assertRedirect();
        $this->actingAs($admin)->patch('/approved_book/'.$second->id)->assertStatus(409);

        $this->assertDatabaseHas('borrows', ['id' => $first->id, 'status' => 'Approved']);
        $this->assertDatabaseHas('borrows', ['id' => $second->id, 'status' => 'Applied']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '0']);
    }

    public function test_only_applied_requests_can_be_approved(): void
    {
        $admin = $this->createAdmin();

        foreach (['Returned', 'Rejected'] as $status) {
            $book = $this->createBook(2);
            $borrow = $this->createBorrow($book, $status);

            $this->actingAs($admin)
                ->patch('/approved_book/'.$borrow->id)
                ->assertStatus(409);

            $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => $status]);
            $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '2']);
        }
    }

    public function test_applied_request_can_be_rejected_without_changing_stock(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(2);
        $borrow = $this->createBorrow($book);

        $this->actingAs($admin)->patch('/rejected_book/'.$borrow->id)->assertRedirect();

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Rejected']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '2']);
    }

    public function test_only_applied_requests_can_be_rejected(): void
    {
        $admin = $this->createAdmin();

        foreach (['Approved', 'Returned', 'Rejected'] as $status) {
            $book = $this->createBook(2);
            $borrow = $this->createBorrow($book, $status);

            $this->actingAs($admin)
                ->patch('/rejected_book/'.$borrow->id)
                ->assertStatus(409);

            $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => $status]);
            $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '2']);
        }
    }

    public function test_only_approved_requests_can_be_returned(): void
    {
        $admin = $this->createAdmin();

        foreach (['Applied', 'Rejected', 'Returned'] as $status) {
            $book = $this->createBook(1);
            $borrow = $this->createBorrow($book, $status);

            $this->actingAs($admin)
                ->patch('/returned_book/'.$borrow->id)
                ->assertStatus(409);

            $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => $status]);
            $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '1']);
        }
    }

    public function test_approved_request_can_be_returned_and_stock_is_incremented_once(): void
    {
        $admin = $this->createAdmin();
        $book = $this->createBook(0);
        $borrow = $this->createBorrow($book, 'Approved');

        $this->actingAs($admin)->patch('/returned_book/'.$borrow->id)->assertRedirect();
        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Returned']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '1']);

        $this->actingAs($admin)->patch('/returned_book/'.$borrow->id);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Returned']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '1']);
    }

    public function test_missing_borrow_records_return_not_found_for_each_transition(): void
    {
        $admin = $this->createAdmin();

        foreach (['approved_book', 'rejected_book', 'returned_book'] as $action) {
            $this->actingAs($admin)
                ->patch('/'.$action.'/999999')
                ->assertStatus(404);
        }
    }

    public function test_canceled_request_cannot_be_approved(): void
    {
        $owner = User::factory()->create();
        $admin = $this->createAdmin();
        $book = $this->createBook(1);
        $borrow = $this->createBorrow($book, 'Applied', $owner);

        $this->actingAs($owner)->delete('/cancel_req/'.$borrow->id)->assertRedirect();
        $this->actingAs($admin)->patch('/approved_book/'.$borrow->id)->assertStatus(404);

        $this->assertDatabaseMissing('borrows', ['id' => $borrow->id]);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '1']);
    }

    public function test_approved_request_cannot_be_canceled_or_return_stock_twice(): void
    {
        $owner = User::factory()->create();
        $admin = $this->createAdmin();
        $book = $this->createBook(1);
        $borrow = $this->createBorrow($book, 'Applied', $owner);

        $this->actingAs($admin)->patch('/approved_book/'.$borrow->id)->assertRedirect();
        $this->actingAs($owner)->delete('/cancel_req/'.$borrow->id)->assertStatus(404);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id, 'status' => 'Approved']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => '0']);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->usertype = 'admin';
        $admin->save();

        return $admin;
    }

    private function createBook(int $quantity): Book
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

    private function createBorrow(Book $book, string $status = 'Applied', ?User $owner = null): Borrow
    {
        $owner = $owner ?? User::factory()->create();

        $borrow = new Borrow();
        $borrow->book_id = $book->id;
        $borrow->user_id = $owner->id;
        $borrow->status = $status;
        $borrow->save();

        return $borrow;
    }
}
