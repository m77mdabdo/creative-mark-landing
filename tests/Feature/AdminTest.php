<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Rep;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use ZipArchive;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('secret-pass-123'), 'is_admin' => true]);
    }

    private function lead(array $o = []): Lead
    {
        return app(LeadService::class)->store(array_merge([
            'name' => 'Test', 'company' => 'Co', 'email' => 't@example.com', 'phone' => '+966551234567',
            'hasCo' => 'no', 'sub' => 'yes', 'city' => 'jeddah', 'act' => 'trade', 'source' => 'snap',
        ], $o))['lead'];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/leads')->assertRedirect('/admin/login');
        $this->get('/admin/leads/export')->assertRedirect('/admin/login');
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $u = User::forceCreate(['name' => 'U', 'email' => 'u@example.com', 'password' => Hash::make('x'), 'is_admin' => false]);
        $this->actingAs($u)->get('/admin/leads')->assertForbidden();
    }

    public function test_login_works_and_wrong_password_fails(): void
    {
        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'secret-pass-123'])->assertRedirect('/admin/leads');
        $this->assertAuthenticated();
    }

    public function test_login_is_throttled(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'bad']);
        }
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'secret-pass-123'])->assertStatus(429);
    }

    public function test_dashboard_lists_and_filters_leads_escaping_html(): void
    {
        $this->lead(['name' => '<script>alert(1)</script>']);
        $this->lead(['name' => 'Other', 'phone' => '+966559999999', 'city' => 'riyadh']);
        $this->actingAs($this->admin())->get('/admin/leads')->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/admin/leads?city=riyadh')->assertSee('Other')->assertDontSee('alert(1)');
        $this->get('/admin/leads?q=0559999999')->assertSee('Other');
    }

    public function test_update_status_rep_notes_only(): void
    {
        $lead = $this->lead();
        $rep = Rep::create(['name' => 'R']);
        $this->actingAs($this->admin())->patch("/admin/leads/{$lead->id}", [
            'status' => 'interested', 'rep_id' => $rep->id, 'notes' => 'call at 5', 'phone' => '+10000000000', 'is_duplicate' => 1,
        ])->assertRedirect();
        $lead->refresh();
        $this->assertSame('interested', $lead->status);
        $this->assertSame($rep->id, $lead->rep_id);
        $this->assertSame('call at 5', $lead->notes);
        $this->assertSame('+966551234567', $lead->phone); // not mass-assignable
        $this->patch("/admin/leads/{$lead->id}", ['status' => 'hacked'])->assertSessionHasErrors('status');
    }

    public function test_excel_export_is_a_valid_xlsx_with_text_phone(): void
    {
        $this->lead(['name' => '=HYPERLINK("http://x","x")']);
        $res = $this->actingAs($this->admin())->get('/admin/leads/export')->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('<t xml:space="preserve">+966551234567</t>', $sheet);
        $this->assertStringContainsString('t="inlineStr"', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertStringContainsString('جدة', $sheet);
        $this->assertNotFalse(simplexml_load_string($sheet));
    }

    public function test_reps_add_and_toggle(): void
    {
        $this->actingAs($this->admin())->post('/admin/reps', ['name' => 'مندوب جديد'])->assertRedirect();
        $rep = Rep::where('name', 'مندوب جديد')->sole();
        $this->patch("/admin/reps/{$rep->id}", ['active' => 0])->assertRedirect();
        $this->assertFalse($rep->fresh()->active);
        $this->post('/admin/reps', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_admin_command_creates_admin(): void
    {
        $this->artisan('landing:admin', ['--email' => 'boss@example.com', '--password' => 'long-enough-pass'])->assertSuccessful();
        $this->assertTrue(User::where('email', 'boss@example.com')->sole()->is_admin);
        $this->artisan('landing:admin', ['--email' => 'x@example.com', '--password' => 'short'])->assertFailed();
    }

    public function test_bad_filter_values_never_crash_the_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/leads?from=2026-13-45&to=yesterday&status=won%27%20OR%201=1')->assertOk();
        $this->actingAs($admin)->get('/admin/leads?from[]=x&status[]=won&q[]=a')->assertOk();
        $this->actingAs($admin)->get('/admin/leads?from=2026-02-30')->assertOk();
    }
}
