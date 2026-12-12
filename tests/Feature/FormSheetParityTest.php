<?php

namespace Tests\Feature;

use App\Models\Lead;
use Tests\TestCase;

/**
 * Every question on the landing form must have its own column, word for word,
 * in the Excel export / Raw Log and in the Google Sheet "Sales Tracker".
 */
class FormSheetParityTest extends TestCase
{
    private function formQuestions(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<form[^>]*id="bf".*?<\/form>/s', $html, $form);
        $this->assertNotEmpty($form, 'lead form not found');
        preg_match_all('/<label for="(\w+)"[^>]*>([^<]+)<\/label>/u', $form[0], $m, PREG_SET_ORDER);

        $questions = [];
        foreach ($m as [, $for, $text]) {
            if ($for !== 'site') { // honeypot, invisible to people
                $questions[$for] = html_entity_decode(trim($text), ENT_QUOTES);
            }
        }

        return $questions;
    }

    public function test_form_has_the_eight_questions(): void
    {
        $this->assertSame(['nm', 'co', 'em', 'ph', 'hasCo', 'sub', 'city', 'act'], array_keys($this->formQuestions()));
    }

    public function test_every_form_question_is_a_column_in_the_excel_export_and_raw_log(): void
    {
        foreach ($this->formQuestions() as $q) {
            $this->assertContains($q, Lead::SHEET_HEADERS, "missing column: $q");
        }
    }

    public function test_every_form_question_is_a_column_in_the_google_sales_tracker(): void
    {
        $gs = file_get_contents(base_path('google-apps-script/Code.gs'));
        preg_match('/const FORM_QUESTIONS = \{(.*?)\};/s', $gs, $m);
        $this->assertNotEmpty($m, 'FORM_QUESTIONS missing in Code.gs');
        foreach ($this->formQuestions() as $q) {
            $this->assertStringContainsString("'$q'", $m[1], "missing Sales Tracker column: $q");
        }
    }

    public function test_each_answer_lands_under_its_question(): void
    {
        $lead = new Lead();
        $lead->forceFill([
            'name' => 'سارة أحمد', 'company' => 'شركة تجربة', 'email' => 's@example.com', 'phone' => '+966551112233',
            'has_company' => 'yes', 'has_subsidiary' => 'no', 'city' => 'jeddah', 'activity' => 'food',
            'code' => 'CM-TEST', 'lang' => 'ar', 'source' => 'direct', 'status' => 'new', 'is_duplicate' => false,
        ]);
        $lead->created_at = now();
        $row = array_combine(Lead::SHEET_HEADERS, $lead->toSheetRow());
        $q = $this->formQuestions();

        $this->assertSame('سارة أحمد', $row[$q['nm']]);
        $this->assertSame('شركة تجربة', $row[$q['co']]);
        $this->assertSame('s@example.com', $row[$q['em']]);
        $this->assertSame('+966551112233', $row[$q['ph']]);
        $this->assertSame('نعم', $row[$q['hasCo']]);
        $this->assertSame('لا', $row[$q['sub']]);
        $this->assertSame('جدة', $row[$q['city']]);
        $this->assertSame('مطاعم وأغذية', $row[$q['act']]);
    }
}
