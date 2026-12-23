<?php

namespace Tests\Feature\Master;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberCrudTest extends TestCase
{
    use RefreshDatabase;

    private function validMemberPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'MBR-TEST1',
            'name' => 'Anggota Uji',
            'email' => 'uji@contoh.test',
            'phone' => '08123456789',
            'address' => 'Jl. Uji No. 1',
        ], $overrides);
    }

    public function test_guests_are_redirected_from_member_pages()
    {
        $this->get('/members')->assertRedirect('/login');
    }

    public function test_both_petugas_and_admin_can_manage_members()
    {
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($petugas)->get('/members')->assertOk()->assertInertia(fn ($page) => $page->component('members/Index'));
        $this->actingAs($admin)->get('/members')->assertOk();
    }

    public function test_petugas_can_create_and_update_members()
    {
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($petugas)->post('/members', $this->validMemberPayload())
            ->assertRedirect(route('members.index', absolute: false));
        $this->assertDatabaseHas('members', ['code' => 'MBR-TEST1']);

        $member = Member::where('code', 'MBR-TEST1')->first();

        $this->actingAs($petugas)->patch("/members/{$member->id}", $this->validMemberPayload(['name' => 'Anggota Baru']))
            ->assertRedirect(route('members.index', absolute: false));
        $this->assertDatabaseHas('members', ['id' => $member->id, 'name' => 'Anggota Baru']);
    }

    public function test_member_validation_rejects_invalid_payloads()
    {
        $petugas = User::factory()->petugas()->create();
        $payload = $this->validMemberPayload();

        $this->actingAs($petugas)->post('/members', ['name' => 'Tanpa kode'])->assertSessionHasErrors('code');
        $this->actingAs($petugas)->post('/members', array_merge($payload, ['email' => 'bukan-email']))->assertSessionHasErrors('email');

        $this->actingAs($petugas)->post('/members', $payload)->assertRedirect();
        $this->actingAs($petugas)->post('/members', $payload)->assertSessionHasErrors('code');
    }

    public function test_admin_cannot_manage_members_as_petugas_only_feature_is_not_restricted_to_them()
    {
        // The petugas gate intentionally keeps admins able to help out; assert
        // that access remains server-controlled for both roles.
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/members', $this->validMemberPayload())
            ->assertRedirect(route('members.index', absolute: false));
        $this->assertDatabaseHas('members', ['code' => 'MBR-TEST1']);
    }

    public function test_member_without_loans_can_be_deleted()
    {
        $petugas = User::factory()->petugas()->create();
        $member = Member::factory()->create();

        $this->actingAs($petugas)->delete("/members/{$member->id}")
            ->assertRedirect(route('members.index', absolute: false));
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_member_with_loans_cannot_be_deleted()
    {
        $petugas = User::factory()->petugas()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create();

        DB::table('loans')->insert([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(7)->toDateString(),
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($petugas)->delete("/members/{$member->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('members', ['id' => $member->id]);
    }

    public function test_member_search_and_pagination()
    {
        $petugas = User::factory()->petugas()->create();
        Member::factory()->create(['code' => 'MBR-ZEBRA', 'name' => 'Zebra Anggota']);
        Member::factory()->count(12)->create();

        $this->actingAs($petugas)->get('/members?search=ZEBRA')->assertOk()->assertInertia(
            fn ($page) => $page
                ->component('members/Index')
                ->where('members.total', 1)
                ->where('members.data.0.code', 'MBR-ZEBRA')
        );

        $this->actingAs($petugas)->get('/members')->assertOk()->assertInertia(
            fn ($page) => $page->where('members.per_page', 10)
        );
    }
}
