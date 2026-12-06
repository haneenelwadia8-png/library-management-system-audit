<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BorrowRequestCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_get_request_cannot_cancel_a_borrow_request(): void
    {
        $borrow = $this->createBorrow();

        $response = $this->get('/cancel_req/'.$borrow->id);

        $this->assertDatabaseHas('borrows', ['id' => $borrow->id]);
        $response->assertStatus(405);
    }

    public function test_guest_cannot_delete_a_borrow_request(): void
    {
        $borrow = $this->createBorrow();

        $response = $this->delete('/cancel_req/'.$borrow->id);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('borrows', ['id' => $borrow->id]);
    }

    public function test_owner_can_delete_their_applied_request(): void
    {
        $owner = User::factory()->create();
        $borrow = $this->createBorrow($owner);

        $response = $this->actingAs($owner)
            ->from('/book_history')
            ->delete('/cancel_req/'.$borrow->id);

        $response->assertRedirect('/book_history');
        $this->assertDatabaseMissing('borrows', ['id' => $borrow->id]);
    }

    public function test_user_cannot_delete_another_users_applied_request(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $borrow = $this->createBorrow($owner);

        $response = $this->actingAs($otherUser)
            ->delete('/cancel_req/'.$borrow->id);

        $response->assertStatus(404);
        $this->assertDatabaseHas('borrows', ['id' => $borrow->id]);
    }

    public function test_owner_cannot_delete_a_request_that_is_not_applied(): void
    {
        $owner = User::factory()->create();

        foreach (['Approved', 'Returned', 'Rejected'] as $status) {
            $borrow = $this->createBorrow($owner, $status);

            $response = $this->actingAs($owner)
                ->delete('/cancel_req/'.$borrow->id);

            $response->assertStatus(404);
            $this->assertDatabaseHas('borrows', ['id' => $borrow->id]);
        }
    }

    public function test_owner_cannot_delete_a_nonexistent_request(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->delete('/cancel_req/999999')
            ->assertStatus(404);
    }

    public function test_history_page_uses_a_csrf_protected_delete_form(): void
    {
        $owner = User::factory()->create();
        $borrow = $this->createBorrow($owner);

        $response = $this->actingAs($owner)->get('/book_history');

        $response->assertStatus(200)
            ->assertSee('action="'.url('/cancel_req/'.$borrow->id).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false);
    }

    private function createBorrow(?User $owner = null, string $status = 'Applied'): Borrow
    {
        $owner = $owner ?? User::factory()->create();
        $category = Category::create(['cat_title' => 'Test category']);

        $book = new Book();
        $book->title = 'Test book';
        $book->auther_name = 'Test author';
        $book->price = '0';
        $book->quantity = '3';
        $book->book_code = 'TEST-'.Str::uuid();
        $book->category_id = $category->id;
        $book->save();

        $borrow = new Borrow();
        $borrow->book_id = $book->id;
        $borrow->user_id = $owner->id;
        $borrow->status = $status;
        $borrow->save();

        return $borrow;
    }
}
