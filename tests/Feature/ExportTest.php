<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use Tests\WithWorkPeriod;
use ZipArchive;

class ExportTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    private array $options = ['from' => '2026-12-15', 'to' => '2026-12-16', 'scope' => 'mine'];

    private User $owner;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['name' => '=Niño & Cruz'])->refresh();
        $this->other = User::factory()->create(['name' => 'Sam Reyes']);
        $this->flushSession()->actingAs($this->owner)->put(route('attendance.write', [$this->owner, '2026-12-16']), [
            'am_in' => '07:10', 'am_out' => '12:01', 'pm_status' => 'leave', 'pm_reason' => 'Private <note> & '.str_repeat('word ', 15),
        ])->assertSessionHasNoErrors();
    }

    public function test_previews_use_filtered_records_and_preserve_download_options(): void
    {
        foreach (['docx' => 'Word (.docx)', 'pdf' => 'PDF', 'xlsx' => 'Excel (.xlsx)'] as $format => $label) {
            $this->post(route('logbook.export'), $this->options + ['preview' => $format, 'reasons' => 0])
                ->assertOk()->assertSee($label.' preview')->assertSee('Download '.$label)
                ->assertSee('Niño & Cruz')->assertSee('7:10')->assertSee('4h 51m')
                ->assertDontSee('Sam Reyes')->assertDontSee('Private')
                ->assertSee('name="format" value="'.$format.'"', false)
                ->assertSee('name="reasons" value="0"', false);
        }
    }

    public function test_real_workbook_contains_only_requested_rows_and_numeric_looking_text_is_safe(): void
    {
        $response = $this->post('/logbook/records/export', $this->options + ['format' => 'xlsx', 'reasons' => 1])->assertDownload();
        $book = IOFactory::load($response->getFile()->getPathname());
        $this->assertCount(4, $book->getSheetNames());
        $sheet = $book->getSheet(0);
        $this->assertSame('s', $sheet->getCell('B3')->getDataType());
        $this->assertSame('7:10', $sheet->getCell('C3')->getValue());
        $this->assertSame('–', $sheet->getCell('E3')->getValue());
        $this->assertSame('12/15/2026', $sheet->getCell('A5')->getValue());
        $this->assertSame(5, $sheet->getHighestRow());
        $this->assertSame('Leave', $book->getSheet(1)->getCell('D2')->getValue());
        $this->assertSame('4h 51m', $book->getSheet(2)->getCell('B2')->getValue());
    }

    public function test_word_and_pdf_downloads(): void
    {
        foreach ([false, true] as $reasons) {
            $response = $this->post('/logbook/records/export', ['format' => 'docx', 'scope' => 'all', 'reasons' => (int) $reasons] + $this->options)->assertDownload();
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($response->getFile()->getPathname()));
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertNotFalse(simplexml_load_string($xml));
            $this->assertStringContainsString('w:w="11906" w:h="16838"', $xml);
            foreach (['LOGBOOK', 'Holidays / Non-working days', 'Sam Reyes', 'Niño &amp; Cruz', '4h 51m', '–'] as $text) {
                $this->assertStringContainsString($text, $xml);
            }
            $this->assertSame($reasons, str_contains($xml, 'Private &lt;note&gt;'));
        }
        $pdf = $this->post('/logbook/records/export', $this->options + ['format' => 'pdf', 'reasons' => 1])->assertDownload()->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('/Count 4', $pdf);
    }

    public function test_scope_and_range_validation(): void
    {
        $data = ['format' => 'xlsx', 'scope' => 'selected', 'user_id' => $this->other->id] + $this->options;
        $this->post('/logbook/records/export', $data)->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->flushSession()->actingAs($admin)->post('/logbook/records/export', ['user_id' => $admin->id] + $data)->assertSessionHasErrors('user_id');
        $this->post('/logbook/records/export', ['to' => '2026-12-14'] + $data)->assertSessionHasErrors('to');
        $response = $this->post('/logbook/records/export', $data)->assertDownload();
        $book = IOFactory::load($response->getFile()->getPathname());
        $this->assertCount(4, $book->getSheetNames());
        $this->assertSame('Sam Reyes', $book->getSheet(0)->getCell('B3')->getValue());
        $this->assertSame('0h 00m', $book->getSheetByName('Hours Summary')->getCell('B2')->getValue());
    }
}
