<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeedToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['landing.activity_since' => now('Asia/Riyadh')->subDay()->format('Y-m-d')]);
    }

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('secret-pass-123'), 'is_admin' => true]);
    }

    private function lead(string $name): Lead
    {
        return app(LeadService::class)->store([
            'name' => $name, 'phone' => '+96655'.random_int(1000000, 9999999), 'hasCo' => 'no', 'sub' => 'no',
            'start' => 'now', 'act' => 'trade', 'source' => 'direct', 'showName' => true,
        ])['lead'];
    }

    private function names(): array
    {
        return array_column($this->getJson('/activity')->assertOk()->json('items'), 'n');
    }

    public function test_hiding_a_booking_removes_it_from_the_notifications_at_once(): void
    {
        $test = $this->lead('تجربة Claude');
        $this->lead('Hazem Ali');
        $this->assertEqualsCanonicalizing(['تجربة', 'Hazem'], $this->names());   // feed is now cached

        $this->actingAs($this->admin())->from('/admin/leads')
            ->patch("/admin/leads/{$test->id}", ['show_in_feed' => '0'])
            ->assertRedirect('/admin/leads')->assertSessionHas('ok')
            ->assertHeader('X-LiteSpeed-Purge', '/activity');

        $this->assertFalse($test->fresh()->show_in_feed);
        $this->assertSame(['Hazem'], $this->names());   // not the cached list: the change shows straight away
    }

    public function test_a_hidden_booking_can_be_shown_again(): void
    {
        $l = $this->lead('Sara Omar');
        $l->forceFill(['show_in_feed' => false])->save();
        $this->assertSame([], $this->names());

        $this->actingAs($this->admin())->patch("/admin/leads/{$l->id}", ['show_in_feed' => '1'])->assertRedirect();
        $this->assertSame(['Sara'], $this->names());
    }

    public function test_the_toggle_leaves_status_rep_and_notes_alone(): void
    {
        $l = $this->lead('Omar Test');
        $l->forceFill(['status' => 'contacted', 'notes' => 'call back'])->save();

        $this->actingAs($this->admin())->patch("/admin/leads/{$l->id}", ['show_in_feed' => '0'])->assertRedirect();
        $l->refresh();
        $this->assertSame(['contacted', 'call back', false], [$l->status, $l->notes, $l->show_in_feed]);
    }

    public function test_only_admins_can_change_it(): void
    {
        $l = $this->lead('Ali Test');
        $this->patch("/admin/leads/{$l->id}", ['show_in_feed' => '0'])->assertRedirect('/admin/login');
        $user = User::forceCreate(['name' => 'U', 'email' => 'u@example.com', 'password' => Hash::make('x'), 'is_admin' => false]);
        $this->actingAs($user)->patch("/admin/leads/{$l->id}", ['show_in_feed' => '0'])->assertForbidden();
        $this->assertTrue($l->fresh()->show_in_feed);
    }

    public function test_a_bad_value_is_refused(): void
    {
        $l = $this->lead('Ali Test');
        $this->actingAs($this->admin())->patch("/admin/leads/{$l->id}", ['show_in_feed' => 'maybe'])->assertSessionHasErrors('show_in_feed');
        $this->actingAs($this->admin())->patch("/admin/leads/{$l->id}", ['show_in_feed' => ['x']])->assertSessionHasErrors('show_in_feed');
        $this->assertTrue($l->fresh()->show_in_feed);
    }

    public function test_the_dashboard_shows_the_state_and_the_button(): void
    {
        $l = $this->lead('Nour Test');
        $this->actingAs($this->admin())->get('/admin/leads')->assertOk()
            ->assertSee('ظاهر في الإشعارات')->assertSee('إخفاء');
        $l->forceFill(['show_in_feed' => false])->save();
        $this->actingAs($this->admin())->get('/admin/leads')->assertOk()
            ->assertSee('مش ظاهر في الإشعارات')->assertSee('إظهار');
    }
}
