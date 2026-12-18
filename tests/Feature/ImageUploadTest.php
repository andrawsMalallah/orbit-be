<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_a_project_is_saved_with_both_pictures(): void
    {
        $this->createProject([
            'thumbnail' => UploadedFile::fake()->image('small.jpg')->size(5120),
            'cover_image' => UploadedFile::fake()->image('large.png')->size(5120),
        ])->assertCreated();

        $project = Project::query()->sole();

        $this->assertNotSame($project->thumbnail_path, $project->cover_image_path);
        Storage::disk('public')->assertExists([$project->thumbnail_path, $project->cover_image_path]);
    }

    public function test_a_larger_picture_is_refused(): void
    {
        $this->createProject(['thumbnail' => UploadedFile::fake()->image('cover.jpg')->size(5121)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.thumbnail.0', 'Pictures can be up to 5 MB.');
    }

    public function test_files_that_are_not_pictures_are_refused(): void
    {
        $this->createProject(['cover_image' => UploadedFile::fake()->create('script.php', 10, 'application/x-php')])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cover_image.0', 'Choose a JPG, PNG, GIF or WebP picture.');
    }

    public function test_a_picture_is_never_stored_with_the_senders_extension(): void
    {
        $picture = UploadedFile::fake()->image('cover.jpg');
        $renamedPicture = new UploadedFile($picture->getPathname(), 'cover.php', 'image/jpeg', test: true);

        $this->createProject(['thumbnail' => $renamedPicture]);

        $path = Project::query()->first()?->thumbnail_path;
        $this->assertTrue($path === null || str_ends_with($path, '.jpg'));
    }

    public function test_nothing_is_stored_when_another_field_is_wrong(): void
    {
        $this->createVisibleProject(['slug' => 'taken']);

        $this->createProject(['slug' => 'taken', 'thumbnail' => UploadedFile::fake()->image('cover.jpg')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_new_pictures_are_deleted_when_the_project_cannot_be_saved(): void
    {
        Project::saving(fn () => throw new \RuntimeException('The database is down.'));

        $this->createProject(['thumbnail' => UploadedFile::fake()->image('cover.jpg')])->assertServerError();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_storage_problem_gives_a_clear_error(): void
    {
        Storage::shouldReceive('disk->putFileAs')->andReturnFalse();

        $this->createProject(['thumbnail' => UploadedFile::fake()->image('cover.jpg')])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'The file could not be saved. Please try again.');

        $this->assertDatabaseCount('projects', 0);
    }

    /** @param array<string, mixed> $values */
    private function createProject(array $values): TestResponse
    {
        return $this->postJson('/api/admin/projects', [
            'name' => 'Test ship',
            'slug' => 'test-ship',
            'status' => 'live',
            ...$values,
        ]);
    }
}
