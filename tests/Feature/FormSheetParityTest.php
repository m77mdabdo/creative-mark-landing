<?php

namespace Tests\Feature;

use App\Models\Lead;
use Tests\TestCase;

/**
 * Every question on the booking form has its own column in the Excel export / Raw Log and in the Google Sheet
 * "Sales Tracker", and each answer lands under its own question.
 */
class FormSheetParityTest extends TestCase
{
    /** form field id => the column it fills (the sheet keeps its existing titles) */
    private const COLUMNS = [
        'nm' => 'الاسم الكامل',
        'ph' => 'رقم الجوال (واتساب)',
        'hasCo' => 'هل لديك شركة مسجلة حالياً؟',
        'sub' => 'هل لديك شركة ثانية مستحوذ عليها أو شركة تابعة؟',
        'start' => 'ناوي تبدأ إمتى؟',
        'act' => 'النشاط',
    ];

    private function formFields(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<form[^>]*id="bk".*?<\/form>/s', $html, $form);
        $this->assertNotEmpty($form, 'booking form not found');
        preg_match_all('/<label for="(\w+)"/', $form[0], $labels);
        preg_match_all('/<fieldset class="f" id="(\w+)"/', $form[0], $sets);

        return array_values(array_diff(array_merge($labels[1], $sets[1]), ['site']));   // site: the hidden bot trap
    }

    public function test_form_has_the_six_questions(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::COLUMNS), $this->formFields());
    }

    public function test_every_question_is_a_column_in_the_excel_export_raw_log_and_sales_tracker(): void
    {
        $gs = file_get_contents(base_path('google-apps-script/Code.gs'));
        preg_match('/const FORM_QUESTIONS = \{(.*?)\};/s', $gs, $m);
        $this->assertNotEmpty($m, 'FORM_QUESTIONS missing in Code.gs');
        foreach ($this->formFields() as $field) {
            $this->assertContains(self::COLUMNS[$field], Lead::SHEET_HEADERS, "missing column for $field");
            $this->assertStringContainsString("'".self::COLUMNS[$field]."'", $m[1], "missing Sales Tracker column for $field");
        }
    }

    public function test_each_answer_lands_under_its_question(): void
    {
        $lead = new Lead();
        $lead->forceFill([
            'name' => 'سارة أحمد', 'phone' => '+966551112233', 'has_company' => 'yes', 'has_subsidiary' => 'no',
            'start_when' => 'month', 'activity' => 'food', 'show_in_feed' => true,
            'code' => 'CM-TEST', 'lang' => 'ar', 'source' => 'direct', 'status' => 'new', 'is_duplicate' => false,
        ]);
        $lead->created_at = now();
        $row = array_combine(Lead::SHEET_HEADERS, $lead->toSheetRow());

        $this->assertSame('سارة أحمد', $row[self::COLUMNS['nm']]);
        $this->assertSame('+966551112233', $row[self::COLUMNS['ph']]);
        $this->assertSame('نعم', $row[self::COLUMNS['hasCo']]);
        $this->assertSame('لا', $row[self::COLUMNS['sub']]);
        $this->assertSame('خلال شهر', $row[self::COLUMNS['start']]);
        $this->assertSame('مطاعم وأغذية', $row[self::COLUMNS['act']]);
    }
}
