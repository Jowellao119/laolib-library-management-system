<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    private function book(array $attrs = []): Book
    {
        return Book::factory()->create($attrs + ['category_id' => null, 'total_copies' => 2, 'available_copies' => 2]);
    }

    // ---------- Access control ----------

    public function test_guests_cannot_reach_any_app_page(): void
    {
        foreach (['dashboard', 'books.index', 'books.create', 'borrowings.index', 'categories.index', 'members.index', 'activity.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->post(route('books.store'), [])->assertRedirect(route('login'));
    }

    public function test_staff_cannot_use_admin_pages(): void
    {
        $staff = $this->staff();
        $book = $this->book();

        foreach (['categories.index', 'members.index', 'activity.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertForbidden();
        }
        $this->actingAs($staff)->delete(route('books.destroy', $book))->assertForbidden();
        $this->actingAs($staff)->patch(route('members.update', $staff), ['role' => 'admin'])->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_every_page_renders_for_an_admin(): void
    {
        $admin = $this->admin();
        $book = $this->book(['category_id' => Category::factory()->create()->id]);
        $member = $this->staff();
        $this->actingAs($admin)->post(route('borrowings.store'), [
            'user_id' => $member->id, 'book_id' => $book->id,
            'borrowed_at' => today()->toDateString(), 'due_at' => today()->addDays(7)->toDateString(),
        ])->assertRedirect(route('borrowings.index'));

        foreach ([
            route('dashboard'), route('books.index'), route('books.create'), route('books.show', $book), route('books.edit', $book),
            route('borrowings.index'), route('borrowings.create'), route('categories.index'),
            route('categories.edit', $book->category), route('members.index'), route('members.show', $member), route('activity.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    // ---------- Books ----------

    public function test_book_crud_with_cover_upload_and_isbn_rules(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('The PHP GD extension is required to fake image uploads.');
        }

        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('books.store'), [
            'title' => 'Dekada 70', 'author' => 'Lualhati Bautista', 'isbn' => '978-971-0000-01-9',
            'year' => 1983, 'total_copies' => 3, 'cover' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertSessionHasNoErrors();

        $book = Book::firstWhere('title', 'Dekada 70');
        $this->assertSame('9789710000019', $book->isbn);
        $this->assertSame(3, $book->available_copies);
        Storage::disk('public')->assertExists($book->cover);

        // Duplicate ISBN and bad data are rejected.
        $this->actingAs($admin)->post(route('books.store'), ['title' => 'Copy', 'author' => 'X', 'isbn' => '9789710000019', 'total_copies' => 1])
            ->assertSessionHasErrors('isbn');
        $this->actingAs($admin)->post(route('books.store'), ['title' => 'Future', 'author' => 'X', 'year' => 3000, 'total_copies' => 0])
            ->assertSessionHasErrors(['year', 'total_copies']);
        $this->actingAs($admin)->post(route('books.store'), ['title' => 'Bad', 'author' => 'X', 'isbn' => 'abc', 'total_copies' => 1])
            ->assertSessionHasErrors('isbn');

        // Editing keeps its own ISBN valid.
        $oldCover = $book->cover;
        $this->actingAs($admin)->put(route('books.update', $book), [
            'title' => 'Dekada 70 (2nd ed.)', 'author' => 'Lualhati Bautista', 'isbn' => '9789710000019',
            'total_copies' => 5, 'cover' => UploadedFile::fake()->image('new.png'),
        ])->assertSessionHasNoErrors();
        $book->refresh();
        $this->assertSame(5, $book->available_copies);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($book->cover);

        $this->actingAs($admin)->delete(route('books.destroy', $book))->assertRedirect(route('books.index'));
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_search_and_filters_work_together(): void
    {
        $admin = $this->admin();
        $fiction = Category::factory()->create(['name' => 'Fiction']);
        $ref = Category::factory()->create(['name' => 'Reference']);

        $this->book(['title' => 'Noli Me Tangere', 'author' => 'Jose Rizal', 'year' => 1887, 'category_id' => $fiction->id]);
        $this->book(['title' => 'El Filibusterismo', 'author' => 'Jose Rizal', 'year' => 1891, 'category_id' => $fiction->id, 'available_copies' => 0]);
        $this->book(['title' => 'Atlas of Rizal', 'author' => 'Someone', 'year' => 1891, 'category_id' => $ref->id, 'isbn' => '9780140449136']);

        $get = fn (array $q) => $this->actingAs($admin)->get(route('books.index', $q));

        $get(['q' => 'rizal'])->assertSee('Noli Me Tangere')->assertSee('El Filibusterismo')->assertSee('Atlas of Rizal');
        // The key regression: search + category must AND together (no OR leak).
        $get(['q' => 'rizal', 'category' => $fiction->id])->assertSee('Noli Me Tangere')->assertDontSee('Atlas of Rizal');
        $get(['category' => $fiction->id, 'year' => 1891])->assertSee('El Filibusterismo')->assertDontSee('Noli Me Tangere');
        $get(['availability' => 'unavailable'])->assertSee('El Filibusterismo')->assertDontSee('Noli Me Tangere');
        $get(['availability' => 'available', 'q' => 'rizal'])->assertDontSee('El Filibusterismo');
        $get(['q' => '9780140449136'])->assertSee('Atlas of Rizal')->assertDontSee('Noli Me Tangere');
        $get(['q' => 'nothing-matches'])->assertSee('No books match these filters');

        $titles = $this->actingAs($admin)->get(route('books.index', ['sort' => 'title']))->viewData('books')->pluck('title')->all();
        $this->assertSame(['Atlas of Rizal', 'El Filibusterismo', 'Noli Me Tangere'], $titles);
    }

    public function test_cannot_delete_a_book_that_is_on_loan_or_lower_copies_below_loans(): void
    {
        $admin = $this->admin();
        $book = $this->book();
        $this->actingAs($admin)->post(route('borrowings.store'), [
            'user_id' => $this->staff()->id, 'book_id' => $book->id,
            'borrowed_at' => today()->toDateString(), 'due_at' => today()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($admin)->delete(route('books.destroy', $book))->assertSessionHas('error');
        $this->assertDatabaseHas('books', ['id' => $book->id]);

        $this->actingAs($admin)->put(route('books.update', $book), ['title' => $book->title, 'author' => $book->author, 'total_copies' => 0])
            ->assertSessionHasErrors('total_copies');
    }

    // ---------- Categories ----------

    public function test_category_crud_and_safe_delete(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Fiction'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Fiction'])->assertSessionHasErrors('name');
        $fiction = Category::firstWhere('name', 'Fiction');
        $other = Category::create(['name' => 'Reference']);

        $this->actingAs($admin)->put(route('categories.update', $fiction), ['name' => 'Fiction & Novels'])->assertSessionHasNoErrors();
        $this->assertSame('Fiction & Novels', $fiction->fresh()->name);

        $book = $this->book(['category_id' => $fiction->id]);

        // Blocked without a reassignment target.
        $this->actingAs($admin)->delete(route('categories.destroy', $fiction))->assertSessionHasErrors('reassign_to');
        $this->assertDatabaseHas('categories', ['id' => $fiction->id]);
        // Cannot reassign to itself.
        $this->actingAs($admin)->delete(route('categories.destroy', $fiction), ['reassign_to' => $fiction->id])->assertSessionHasErrors('reassign_to');

        // Safe reassignment works.
        $this->actingAs($admin)->delete(route('categories.destroy', $fiction), ['reassign_to' => $other->id])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('categories', ['id' => $fiction->id]);
        $this->assertSame($other->id, $book->fresh()->category_id);

        // Empty categories delete directly; "none" leaves books uncategorised.
        $book->update(['category_id' => $other->id]);
        $this->actingAs($admin)->delete(route('categories.destroy', $other), ['reassign_to' => 'none'])->assertSessionHasNoErrors();
        $this->assertNull($book->fresh()->category_id);
    }

    // ---------- Borrowing & returns ----------

    private function lend(User $by, Book $book, User $member, ?string $borrowed = null, ?string $due = null)
    {
        return $this->actingAs($by)->post(route('borrowings.store'), [
            'user_id' => $member->id, 'book_id' => $book->id,
            'borrowed_at' => $borrowed ?? today()->toDateString(), 'due_at' => $due ?? today()->addDays(14)->toDateString(),
        ]);
    }

    public function test_borrow_decrements_and_return_increments_exactly_once(): void
    {
        $staff = $this->staff();
        $member = User::factory()->create();
        $book = $this->book();

        $this->lend($staff, $book, $member)->assertSessionHasNoErrors();
        $this->assertSame(1, $book->fresh()->available_copies);

        $borrowing = Borrowing::firstOrFail();
        $this->actingAs($staff)->post(route('borrowings.return', $borrowing))->assertSessionHas('success');
        $this->assertSame(2, $book->fresh()->available_copies);
        $this->assertNotNull($borrowing->fresh()->returned_at);

        // A second return of the same transaction is refused and does not inflate stock.
        $this->actingAs($staff)->post(route('borrowings.return', $borrowing))->assertSessionHas('error');
        $this->assertSame(2, $book->fresh()->available_copies);
    }

    public function test_cannot_borrow_without_copies_or_twice_by_same_member(): void
    {
        $staff = $this->staff();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $book = $this->book(['total_copies' => 1, 'available_copies' => 1]);

        $this->lend($staff, $book, $a)->assertSessionHasNoErrors();
        $this->lend($staff, $book, $b)->assertSessionHasErrors('book_id');
        $this->assertSame(0, $book->fresh()->available_copies);
        $this->assertSame(1, Borrowing::count());

        $twoCopies = $this->book();
        $this->lend($staff, $twoCopies, $a)->assertSessionHasNoErrors();
        $this->lend($staff, $twoCopies, $a)->assertSessionHasErrors('book_id');
        $this->assertSame(1, $twoCopies->fresh()->available_copies);
    }

    public function test_borrow_date_validation(): void
    {
        $staff = $this->staff();
        $m = User::factory()->create();
        $book = $this->book();

        $this->lend($staff, $book, $m, today()->addDay()->toDateString(), today()->addDays(10)->toDateString())->assertSessionHasErrors('borrowed_at');
        $this->lend($staff, $book, $m, today()->toDateString(), today()->subDay()->toDateString())->assertSessionHasErrors('due_at');
        $this->assertSame(2, $book->fresh()->available_copies);
    }

    public function test_overdue_detection_and_days_calculation(): void
    {
        $staff = $this->staff();
        $m = User::factory()->create();
        $book = $this->book();

        $this->lend($staff, $book, $m, today()->subDays(20)->toDateString(), today()->subDays(6)->toDateString())->assertSessionHasNoErrors();
        $borrowing = Borrowing::firstOrFail();

        $this->assertSame('overdue', $borrowing->status);
        $this->assertSame(6, $borrowing->daysOverdue());
        $this->assertSame(1, Borrowing::overdue()->count());
        $this->actingAs($staff)->get(route('dashboard'))->assertSee('1 loan overdue');
        $this->actingAs($staff)->get(route('borrowings.index', ['status' => 'overdue']))->assertSee($book->title);

        $this->actingAs($staff)->post(route('borrowings.return', $borrowing))->assertSessionHas('success');
        $borrowing->refresh();
        $this->assertSame('returned', $borrowing->status);
        $this->assertSame(6, $borrowing->daysOverdue());
        $this->assertSame(0, Borrowing::overdue()->count());
    }

    public function test_borrowing_filters(): void
    {
        $staff = $this->staff();
        $alice = User::factory()->create(['name' => 'Alice Reyes']);
        $bob = User::factory()->create(['name' => 'Bob Cruz']);
        $b1 = $this->book(['title' => 'Alpha Book']);
        $b2 = $this->book(['title' => 'Beta Book']);

        $this->lend($staff, $b1, $alice);
        $this->lend($staff, $b2, $bob);
        $this->actingAs($staff)->post(route('borrowings.return', Borrowing::where('book_id', $b2->id)->first()));

        $titles = fn (array $q) => $this->flushSession()->actingAs($staff)
            ->get(route('borrowings.index', $q))->viewData('borrowings')->map(fn ($b) => $b->book->title)->sort()->values()->all();

        $this->assertSame(['Alpha Book'], $titles(['q' => 'Alice']));
        $this->assertSame(['Beta Book'], $titles(['status' => 'returned']));
        $this->assertSame(['Alpha Book'], $titles(['status' => 'borrowed']));
        $this->assertSame([], $titles(['q' => 'Bob', 'status' => 'borrowed']));
        $this->assertSame(['Alpha Book', 'Beta Book'], $titles([]));
        $this->assertSame(['Alpha Book', 'Beta Book'], $titles(['from' => today()->toDateString(), 'to' => today()->toDateString()]));
        $this->assertSame([], $titles(['from' => today()->addDay()->toDateString()]));
    }

    // ---------- Dashboard, members, logs ----------

    public function test_dashboard_numbers_come_from_the_database(): void
    {
        $admin = $this->admin();
        Category::factory()->count(2)->create();
        $b = $this->book(['total_copies' => 3, 'available_copies' => 3]);
        $this->book(['total_copies' => 2, 'available_copies' => 2]);
        $this->lend($admin, $b, User::factory()->create());

        $r = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->assertSame(2, $r->viewData('totalBooks'));
        $this->assertSame(5, $r->viewData('totalCopies'));
        $this->assertSame(4, $r->viewData('availableCopies'));
        $this->assertSame(1, $r->viewData('borrowedCount'));
        $this->assertSame(0, $r->viewData('overdueCount'));
        $this->assertSame(2, $r->viewData('totalCategories'));
        $this->assertSame(2, $r->viewData('totalMembers'));
        $this->assertSame(1, $r->viewData('popularBooks')->first()->borrowings_count);
        $this->assertSame(1, $r->viewData('monthly')->last()['count']);
    }

    public function test_member_role_change_rules(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();

        $this->actingAs($admin)->patch(route('members.update', $staff), ['role' => 'admin'])->assertSessionHas('success');
        $this->assertTrue($staff->fresh()->isAdmin());
        $this->actingAs($admin)->patch(route('members.update', $admin), ['role' => 'staff'])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->actingAs($admin)->patch(route('members.update', $staff), ['role' => 'superuser'])->assertSessionHasErrors('role');

        $this->actingAs($admin)->get(route('members.index', ['q' => $staff->email]))->assertSee($staff->email);
    }

    public function test_actions_are_written_to_the_searchable_activity_log(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Filipiniana']);
        $this->actingAs($admin)->post(route('books.store'), ['title' => 'Ibong Adarna', 'author' => 'Unknown', 'total_copies' => 1]);

        $this->assertSame(2, ActivityLog::count());
        $this->actingAs($admin)->get(route('activity.index', ['q' => 'Ibong']))->assertSee('Ibong Adarna')->assertDontSee('Filipiniana');
        $this->actingAs($admin)->get(route('activity.index', ['type' => 'category']))->assertSee('Filipiniana')->assertDontSee('Ibong Adarna');
    }
}
