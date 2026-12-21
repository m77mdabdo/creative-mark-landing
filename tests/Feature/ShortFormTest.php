<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Support\LeadScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The redesigned form: name, phone, two yes/no questions, "ناوي تبدأ إمتى؟", activity, and the notification choice. */
class ShortFormTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'clientId' => (string) Str::uuid(),
            'name' => 'محمد عبده', 'phone' => '0551234567',
            'hasCo' => 'no', 'sub' => 'no', 'start' => 'now', 'act' => 'tech', 'showName' => true,
            'site' => '', 'fillMs' => 5000, 'lang' => 'ar', 'source' => 'meta', 'device' => 'mobile',
        ], $o);
    }

    public function test_short_form_saves_without_company_email_or_city(): void
    {
        $this->postJson('/leads', $this->payload())->assertOk()->assertJson(['ok' => true]);
        $lead = Lead::sole();
        $this->assertNull($lead->company);
        $this->assertNull($lead->email);
        $this->assertNull($lead->city);
        $this->assertSame('now', $lead->start_when);
        $this->assertTrue($lead->show_in_feed);
        $this->assertSame('+966551234567', $lead->phone);
    }

    public function test_short_form_needs_its_questions(): void
    {
        $this->postJson('/leads', $this->payload(['start' => 'tomorrow', 'hasCo' => '']))
            ->assertStatus(422)->assertJson(['error' => 'invalid'])
            ->assertJsonFragment(['fields' => ['hasCo', 'start']]);
        $this->postJson('/leads', $this->payload(['start' => null]))->assertStatus(422);   // neither form's questions
        $this->assertSame(0, Lead::count());
    }

    public function test_name_in_notifications_only_when_ticked(): void
    {
        $this->postJson('/leads', $this->payload(['showName' => false]))->assertOk();
        $this->assertFalse(Lead::sole()->show_in_feed);
    }

    public function test_name_stays_out_of_notifications_when_the_answer_is_missing(): void
    {
        $this->postJson('/leads', array_diff_key($this->payload(), ['showName' => 1]))->assertOk();
        $this->assertFalse(Lead::sole()->show_in_feed);
    }

    public function test_earlier_form_still_works(): void
    {
        $this->postJson('/leads', $this->payload([
            'start' => null, 'showName' => null, 'company' => 'شركة الاختبار', 'email' => 'M@Example.com', 'city' => 'riyadh',
        ]))->assertOk();
        $lead = Lead::sole();
        $this->assertSame('m@example.com', $lead->email);
        $this->assertSame('riyadh', $lead->city);
        $this->assertNull($lead->start_when);
        $this->assertFalse($lead->show_in_feed);   // the earlier form never asked, so the name stays out
    }

    public function test_sheet_row_and_tracker_carry_the_new_answer(): void
    {
        $this->postJson('/leads', $this->payload(['start' => 'quarter']))->assertOk();
        $lead = Lead::sole();
        $row = array_combine(Lead::SHEET_HEADERS, $lead->toSheetRow());
        $this->assertSame('خلال 3 شهور', $row['ناوي تبدأ إمتى؟']);
        $this->assertSame('نعم', $row['يظهر اسمه في الإشعارات؟']);
        $this->assertSame('', $row['اسم شركتك']);
        $this->assertSame('خلال 3 شهور', $lead->toTrackerRecord()['start']);
        $this->assertSame('', $lead->toTrackerRecord()['city']);
    }

    public function test_score_uses_how_soon_they_start(): void
    {
        $this->postJson('/leads', $this->payload(['start' => 'now', 'phone' => '0551234501']))->assertOk();
        $this->postJson('/leads', $this->payload(['start' => 'exploring', 'phone' => '0551234502']))->assertOk();
        [$now, $later] = Lead::orderBy('id')->get()->all();
        $this->assertSame(12, LeadScore::score($now) - LeadScore::score($later));
    }

    public function test_new_lead_email_renders_for_the_short_form(): void
    {
        $this->postJson('/leads', $this->payload())->assertOk();
        $text = (new \App\Mail\NewLeadMail(Lead::sole()))->render();
        $this->assertStringContainsString('ناوي يبدأ: فوراً', $text);
        $this->assertStringNotContainsString('الشركة:', $text);
    }

    public function test_booking_never_waits_for_google_where_the_server_cannot_answer_first(): void
    {
        // php artisan serve / CLI: no fastcgi_finish_request, so the visitor would wait for the sheet; the minute sync sends it
        $this->assertFalse(\App\Http\Controllers\LeadController::answersBeforeAfterwork());
        config(['landing.sheets.url' => 'https://sheets.example.test/exec', 'landing.sheets.secret' => 's3cret']);
        \Illuminate\Support\Facades\Http::fake();
        $this->postJson('/leads', $this->payload())->assertOk();
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->assertNull(Lead::sole()->sheet_synced_at);   // still pending: leads:sync-sheet picks it up
    }
}
