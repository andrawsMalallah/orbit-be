<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class StoredFilesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_replacing_a_picture_deletes_the_old_one(): void
    {
        $project = $this->projectWithThumbnail();
        $oldPath = $project->thumbnail_path;

        // Sent the way the dashboard does it: PHP can't read files from a real PUT request.
        $this->post("/api/admin/projects/{$project->id}", [
            '_method' => 'PUT',
            'thumbnail' => UploadedFile::fake()->image('new.jpg'),
        ])->assertOk();

        $newPath = $project->fresh()->thumbnail_path;
        $this->assertNotSame($oldPath, $newPath);
        $this->assertSame([$newPath], Storage::disk('public')->allFiles());
    }

    public function test_removing_a_picture_deletes_it(): void
    {
        $project = $this->projectWithThumbnail();

        $this->putJson("/api/admin/projects/{$project->id}", ['remove_thumbnail' => true])
            ->assertOk()
            ->assertJsonPath('data.thumbnail_url', null);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_picture_stays_when_only_other_fields_change(): void
    {
        $project = $this->projectWithThumbnail();

        $this->putJson("/api/admin/projects/{$project->id}", [
            'name' => 'New name',
            'thumbnail' => '',
            'remove_thumbnail' => false,
        ])->assertOk();

        $this->assertSame($project->thumbnail_path, $project->fresh()->thumbnail_path);
        Storage::disk('public')->assertExists($project->thumbnail_path);
    }

    public function test_the_stored_path_cannot_be_set_directly(): void
    {
        $project = $this->projectWithThumbnail();

        $this->putJson("/api/admin/projects/{$project->id}", ['thumbnail_path' => 'cv/file.pdf'])->assertOk();

        $this->assertSame($project->thumbnail_path, $project->fresh()->thumbnail_path);
    }

    public function test_deleting_a_project_deletes_its_pictures(): void
    {
        $project = $this->projectWithThumbnail();

        $this->deleteJson("/api/admin/projects/{$project->id}")->assertOk();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_picture_is_kept_when_the_database_change_is_undone(): void
    {
        $project = $this->projectWithThumbnail();
        $path = $project->thumbnail_path;

        try {
            DB::transaction(function () use ($project): void {
                $project->update(['thumbnail_path' => null]);

                throw new RuntimeException('Undo the change.');
            });
        } catch (RuntimeException) {
            // Expected: it undoes the change above.
        }

        Storage::disk('public')->assertExists($path);
    }

    public function test_a_new_cv_replaces_the_old_one(): void
    {
        $this->postJson('/api/admin/cv', ['cv' => $this->pdf()])->assertCreated()->assertJsonStructure(['url']);
        $this->postJson('/api/admin/cv', ['cv' => $this->pdf()])->assertCreated();

        $storedPath = SiteSetting::query()->firstWhere('key', SiteSetting::CV_PATH)->value;

        $this->assertSame([$storedPath], Storage::disk('public')->files('cv'));
        $this->assertStringEndsWith('.pdf', $storedPath);
    }

    public function test_the_cv_can_be_removed(): void
    {
        $this->postJson('/api/admin/cv', ['cv' => $this->pdf()])->assertCreated();

        $this->deleteJson('/api/admin/cv')->assertOk();
        $this->deleteJson('/api/admin/cv')->assertOk();

        $this->assertSame([], Storage::disk('public')->files('cv'));
        $this->assertDatabaseMissing('site_settings', ['key' => SiteSetting::CV_PATH]);
    }

    public function test_visitors_get_the_cv_address_only_while_its_button_is_shown(): void
    {
        $this->seed();
        $this->getJson('/api/site-settings')->assertJsonPath('data.cv_url', null);

        $url = $this->postJson('/api/admin/cv', ['cv' => $this->pdf()])->json('url');
        $this->getJson('/api/site-settings')->assertJsonPath('data.cv_url', $url);

        $aboutPage = Page::query()->where('slug', 'about')->sole();
        $this->putJson("/api/admin/pages/{$aboutPage->id}", ['content' => ['show_cv_button' => false]])->assertOk();

        $this->getJson('/api/site-settings')->assertJsonPath('data.cv_url', null);
        $this->getJson('/api/admin/site-settings')->assertJsonPath('data.cv_url', $url);
    }

    public function test_the_cv_must_be_a_pdf_of_at_most_five_megabytes(): void
    {
        // A real file, because Laravel's fake ones take their type from the name instead of the contents.
        $renamedText = new UploadedFile(base_path('artisan'), 'cv.pdf', 'application/pdf', test: true);

        $this->postJson('/api/admin/cv', ['cv' => $renamedText])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cv.0', 'Choose a PDF file.');

        $this->postJson('/api/admin/cv', ['cv' => $this->pdf()->size(5121)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cv.0', 'The CV can be up to 5 MB.');
    }

    public function test_the_cv_file_is_not_an_editable_setting(): void
    {
        $this->postJson('/api/admin/cv', ['cv' => $this->pdf()])->assertCreated();
        $storedPath = SiteSetting::query()->firstWhere('key', SiteSetting::CV_PATH)->value;

        $this->putJson('/api/admin/site-settings', ['cv_path' => 'other'])->assertOk()->assertJsonMissingPath('data.cv_path');
        $this->getJson('/api/site-settings')->assertOk()->assertJsonMissingPath('data.cv_path');
        $this->assertDatabaseHas('site_settings', ['key' => SiteSetting::CV_PATH, 'value' => $storedPath]);
    }

    private function projectWithThumbnail(): Project
    {
        $path = UploadedFile::fake()->image('old.jpg')->store('uploads', 'public');

        return $this->createVisibleProject(['thumbnail_path' => $path]);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF\n");
    }
}
