<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_can_upload_an_image(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.images.store'), ['image' => UploadedFile::fake()->image('pingu.png', 400, 300)])
            ->assertCreated();

        $path = str($response->json('url'))->after('/storage/')->toString();
        Storage::disk('public')->assertExists($path);
        $this->assertStringNotContainsString('pingu', $path, 'El nombre del archivo debe ser aleatorio');
    }

    public function test_php_file_disguised_as_image_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('shell.php.png', '<?php echo "no soy una imagen"; ?>');

        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.images.store'), ['image' => $file])
            ->assertUnprocessable();
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_svg_is_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');

        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.images.store'), ['image' => $svg])
            ->assertUnprocessable();
    }

    public function test_oversized_image_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.images.store'), ['image' => UploadedFile::fake()->image('big.jpg')->size(5000)])
            ->assertUnprocessable();
    }

    public function test_guests_and_regular_users_cannot_upload(): void
    {
        $image = UploadedFile::fake()->image('a.png');

        $this->postJson(route('admin.images.store'), ['image' => $image])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson(route('admin.images.store'), ['image' => $image])->assertForbidden();
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
