<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Concerns\BelongsToBranch;
use App\Models\User;
use App\Support\CurrentBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\ModuleTestCase;

/** The branch of the top bar, and the filter that every branch's records get from it. */
class CurrentBranchTest extends ModuleTestCase
{
    private Branch $lahore;

    private Branch $multan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lahore = Branch::create(['name' => 'Lahore Campus', 'code' => 'LHR', 'city' => 'Lahore']);
        $this->multan = Branch::create(['name' => 'Multan Campus', 'code' => 'MUX', 'city' => 'Multan']);

        // Stands for any module whose records belong to a branch.
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->string('text');
            $table->timestamps();
        });
        Note::create(['branch_id' => $this->lahore->id, 'text' => 'Lahore note']);
        Note::create(['branch_id' => $this->multan->id, 'text' => 'Multan note']);

        Route::middleware(['web', 'auth'])->prefix('api/notes')->group(function () {
            Route::get('/', fn () => Note::pluck('text'));
            Route::get('{note}', fn (Note $note) => $note->text);
            Route::post('/', fn (Request $request) => Note::create($request->only('text', 'branch_id')));
            Route::put('{note}', fn (Request $request, Note $note) => tap($note)->update($request->only('branch_id')));
        });
    }

    private function userIn(Branch ...$branches): User
    {
        $user = $this->userWith([$this->administrator()]);
        $user->branches()->attach(collect($branches)->pluck('id'));

        return $user->fresh();
    }

    private function in(?Branch $branch): static
    {
        return $this->withHeader(CurrentBranch::HEADER, (string) $branch?->id);
    }

    /** @return array<int, string> */
    private function notes(): array
    {
        return $this->getJson('/api/notes')->assertOk()->json();
    }

    public function test_people_see_only_the_records_of_their_branches(): void
    {
        $theirs = Note::firstWhere('text', 'Multan note');

        $this->actingAs($this->userIn($this->lahore));
        $this->assertSame(['Lahore note'], $this->notes());
        $this->getJson("/api/notes/{$theirs->id}")->assertNotFound();
        $this->putJson("/api/notes/{$theirs->id}", [])->assertNotFound();

        $this->actingAs($this->userIn($this->lahore, $this->multan));
        $this->assertSame(['Lahore note', 'Multan note'], $this->notes());

        $this->actingAs($this->userIn());
        $this->assertSame([], $this->notes());
    }

    public function test_the_chosen_branch_narrows_the_records(): void
    {
        foreach ([$this->userIn($this->lahore, $this->multan), $this->superAdmin()] as $user) {
            $this->actingAs($user);

            $this->assertSame(['Multan note'], $this->in($this->multan)->notes());
            $this->assertSame(['Lahore note', 'Multan note'], $this->in(null)->notes());
        }
    }

    public function test_nobody_chooses_a_branch_they_are_not_in(): void
    {
        $this->actingAs($this->userIn($this->lahore));

        $this->in($this->multan)->getJson('/api/notes')->assertForbidden();
        $this->withHeader(CurrentBranch::HEADER, '1 or 1=1')->getJson('/api/notes')->assertForbidden();
        // The app still starts, so the top bar can choose again.
        $this->in($this->multan)->getJson('/api/user')->assertOk()->assertJsonPath('branches.*.name', ['Lahore Campus']);
    }

    public function test_a_new_record_goes_into_the_chosen_branch(): void
    {
        $add = fn (array $values = []) => $this->postJson('/api/notes', $values + ['text' => 'New']);

        $this->actingAs($this->superAdmin());
        $this->in($this->multan);
        $add()->assertCreated()->assertJsonPath('branch_id', $this->multan->id);
        $this->in(null);
        $add()->assertJsonValidationErrorFor('branch_id');

        // Someone with a single branch has nothing to choose.
        $this->actingAs($this->userIn($this->lahore));
        $add()->assertCreated()->assertJsonPath('branch_id', $this->lahore->id);
        $add(['branch_id' => $this->multan->id])->assertJsonValidationErrorFor('branch_id');

        $mine = Note::firstWhere('text', 'Lahore note');
        $this->putJson("/api/notes/{$mine->id}", ['branch_id' => $this->multan->id])->assertJsonValidationErrorFor('branch_id');
    }

    public function test_commands_see_every_branch(): void
    {
        $this->assertSame(2, Note::count());
    }

    public function test_the_users_list_follows_the_top_bar(): void
    {
        $lahore = $this->userIn($this->lahore);
        $this->userIn($this->multan);
        $this->actingAs($this->superAdmin());

        $this->in($this->lahore)->getJson('/api/users')->assertOk()->assertJsonPath('data.*.id', [$lahore->id]);
        $this->in(null)->getJson('/api/users')->assertJsonCount(3, 'data');
    }

    public function test_the_top_bar_gets_the_users_branches(): void
    {
        $this->actingAs($this->superAdmin())->getJson('/api/user')
            ->assertJsonPath('branches.*.name', ['Lahore Campus', 'Multan Campus']);
    }
}

class Note extends Model
{
    use BelongsToBranch;

    protected $fillable = ['branch_id', 'text'];
}
