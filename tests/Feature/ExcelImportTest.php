<?php

namespace Tests\Feature;

use App\Enums\ContentPillar;
use App\Enums\ContentType;
use App\Exports\ContentLogTemplateExport;
use App\Imports\ContentLogImport;
use App\Models\ContentLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $role = Role::where('name', 'super_admin')->firstOrFail();
        $this->adminUser = User::factory()->create(['role_id' => $role->id]);
    }

    public function test_authorized_user_can_download_excel_template(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('import.template'));

        $response->assertStatus(200);
        $response->assertHeader(
            'content-disposition',
            'attachment; filename=Template_Import_Konten_Dharma_Group.xlsx'
        );
    }

    public function test_generated_template_can_be_imported_and_is_idempotent(): void
    {
        $binaryContent = Excel::raw(new ContentLogTemplateExport, \Maatwebsite\Excel\Excel::XLSX);
        $tempFile = tempnam(sys_get_temp_dir(), 'tpl_');
        $xlsxPath = $tempFile.'.xlsx';
        rename($tempFile, $xlsxPath);
        file_put_contents($xlsxPath, $binaryContent);

        try {
            $upload = new UploadedFile(
                $xlsxPath,
                'template.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->actingAs($this->adminUser)->post(route('import.upload'), [
                'excel_file' => $upload,
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('success');
            $this->assertEquals(1, ContentLog::count());

            $log = ContentLog::first();
            $this->assertNotNull($log);
            $this->assertEquals('Contoh: Behind the Scene Dharma Group', $log->title);
            $this->assertEquals(ContentType::Reels, $log->content_type);
            $this->assertEquals(ContentPillar::EmployerBranding, $log->pillar);
            $this->assertEquals(1000, $log->views_h30);
            $this->assertEquals(163, $log->total_interactions);

            // Re-import file yang sama harus memperbarui (idempotent) bukan menduplikasi
            $import = new ContentLogImport;
            Excel::import($import, $xlsxPath);
            $summary = $import->getSummary();

            $this->assertEquals(0, $summary['imported']);
            $this->assertEquals(1, $summary['updated']);
            $this->assertEmpty($summary['errors']);
            $this->assertEquals(1, ContentLog::count());
        } finally {
            @unlink($xlsxPath);
        }
    }
}
