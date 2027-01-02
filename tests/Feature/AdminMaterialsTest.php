<?php

namespace Tests\Feature;

use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use App\Services\EditVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMaterialsTest extends TestCase
{
    use RefreshDatabase;

    private array $data = ['title' => 'Seed guide', 'category' => 'Rice', 'locale' => 'fil', 'body' => "<script>alert(1)</script>\nCare"];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]));
    }

    private function upload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n%%EOF");
    }

    private function draft(): InfoMaterial
    {
        $response = $this->post('/admin/materials', $this->data + ['attachment' => $this->upload()])->assertSessionHasNoErrors();
        $item = InfoMaterial::sole();
        $response->assertRedirect(route('admin.materials.edit', $item));
        Storage::disk('local')->assertExists($item->file_path);

        return $item;
    }

    public function test_library_filters_pagination_and_shortcut(): void
    {
        $this->get('/admin')->assertSee(route('admin.materials.create'));
        $this->get('/admin/materials')->assertSee(__('admin.no_material'));
        InfoMaterial::factory()->count(13)->create(['title' => 'Seed %_!', 'locale' => 'fil', 'status' => 'published']);
        InfoMaterial::factory()->create(['title' => 'Seed %_!', 'locale' => 'fil']);
        InfoMaterial::factory()->create(['title' => 'Other', 'body' => 'Seed', 'locale' => 'fil', 'status' => 'published']);
        $this->get('/admin/materials/create')->assertOk()->assertSee('Rice')->assertSee(__('admin.pdf_hint'))->assertDontSee(__('admin.publish_saved'));
        $this->get('/admin/materials?q=%25_%21&locale=fil&category=Rice&status=published')
            ->assertOk()->assertViewHas('materials', fn ($rows) => $rows->total() === 13 && str_contains($rows->nextPageUrl(), 'status=published'));
        $this->get('/admin/materials?status=unknown')->assertRedirect('/admin/materials')->assertSessionHasErrors('status');
    }

    public function test_download_access_and_missing_file(): void
    {
        $item = $this->draft();
        $url = "/admin/materials/$item->id/download";
        $this->get($url)->assertDownload("palai-material-$item->id.pdf")->assertHeader('Cache-Control', 'no-store, private');
        Storage::disk('local')->delete($item->file_path);
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->get("/farmer/materials/$item->id/download")->assertForbidden();
        $this->get("/admin/materials/$item->id/edit")->assertForbidden();
    }

    public function test_publish_archive_and_reopen(): void
    {
        $item = $this->draft();
        $url = "/admin/materials/$item->id";
        $this->get("$url/edit")->assertOk()->assertSee(__('admin.publish_saved'))->assertSee('name="version"', false);
        foreach (['published', 'archived'] as $status) {
            $this->post("$url/$status", ['body' => 'unsaved'])->assertRedirect("$url/edit");
            $this->get("$url/edit")->assertOk()->assertSee($this->data['body'])->assertDontSee('<script>alert(1)</script>', false)
                ->assertDontSee('name="attachment"', false)->assertSee(route('admin.materials.download', $item));
            $this->post($url, $this->data + ['attachment' => $this->upload()])->assertForbidden();
            $this->assertSame([$item->file_path], Storage::disk('local')->allFiles('materials'));
        }
        $this->post("$url/draft")->assertSessionHasNoErrors();
        $this->get("$url/edit")->assertSee('name="attachment"', false);
    }

    public function test_replacement_wins_and_removal_waits_for_commit(): void
    {
        $item = $this->draft();
        $disk = Storage::disk('local');
        $url = "/admin/materials/$item->id";
        $data = $this->data + ['remove_attachment' => '1'];
        DB::beginTransaction();
        $this->post($url, $data + ['attachment' => $this->upload()])->assertSessionHasNoErrors();
        $new = $item->fresh()->file_path;
        $this->assertNotSame($item->file_path, $new);
        $disk->assertExists([$item->file_path, $new]);
        DB::commit();
        $disk->assertMissing($item->file_path);
        DB::beginTransaction();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $disk->assertExists($new);
        DB::commit();
        $disk->assertMissing($new);
        $this->assertNull($item->fresh()->file_path);
    }

    public function test_stale_upload_keeps_old_file_and_text(): void
    {
        $item = $this->draft();
        $v = EditVersion::of($item, EditVersion::MATERIAL);
        $url = "/admin/materials/$item->id";
        $this->post($url, $this->data + ['attachment' => $this->upload()])->assertSessionHasNoErrors();
        $saved = $item->fresh();
        $this->from("$url/edit")->post($url, ['title' => 'Typed', 'version' => $v, 'attachment' => $this->upload()] + $this->data)->assertSessionHasErrors('version');
        $this->get("$url/edit")->assertSee('Typed')->assertSee(EditVersion::of($saved, EditVersion::MATERIAL))->assertDontSee($saved->file_path);
        $this->assertSame([$saved->file_path], Storage::disk('local')->allFiles('materials'));
        $this->assertSame($saved->file_path, $item->fresh()->file_path);
    }

    public function test_file_validation(): void
    {
        foreach ([UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'), UploadedFile::fake()->create('notes.txt', 1, 'text/plain')] as $file) {
            $this->post('/admin/materials', $this->data + ['attachment' => $file])->assertSessionHasErrors('attachment');
        }
        $this->assertDatabaseCount('info_materials', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
