<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
	use RefreshDatabase;

	private const PAYLOAD = '<?php system($_GET["c"]); ?>';

	/** @var array<int, string> */
	private array $temporaryFiles = [];

	protected function tearDown(): void
	{
		foreach ($this->temporaryFiles as $path)
		{
			@unlink($path);
		}

		parent::tearDown();
	}

	protected function setUp(): void
	{
		parent::setUp();

		Storage::fake('local');
		Storage::fake('public');
	}

	public function test_a_php_file_renamed_to_jpg_is_rejected(): void
	{
		$user = User::factory()->create();
		$fakeImage = $this->realUpload('photo.jpg', self::PAYLOAD);

		$response = $this->actingAs($user)->post('/account/avatar', ['avatar' => $fakeImage]);

		$typeError = 'The profile picture field must be a file of type: jpg, jpeg, png, webp.';
		$response->assertSessionHasErrors(['avatar' => $typeError], null, 'avatar');
		$user->refresh();
		$this->assertNull($user->avatar_path);
		$this->assertSame([], Storage::disk('local')->allFiles());
	}

	public function test_php_hidden_inside_a_real_image_is_neutralised(): void
	{
		$user = User::factory()->create();
		$contents = $this->jpegBytes().self::PAYLOAD;
		$polyglot = $this->realUpload('shell.php.jpg', $contents);

		$this->actingAs($user)->post('/account/avatar', ['avatar' => $polyglot])->assertSessionHasNoErrors();

		$user->refresh();
		$this->assertMatchesRegularExpression('#^avatars/[A-Za-z0-9]{40}\.jpg$#', $user->avatar_path);
		$storedContents = Storage::disk('local')->get($user->avatar_path);
		$this->assertStringNotContainsString('<?php', $storedContents);
		$this->assertSame([], Storage::disk('public')->allFiles());
	}

	public function test_a_damaged_image_is_rejected(): void
	{
		$user = User::factory()->create();
		// A PNG cut off after its header: the type and size checks pass, decoding does not.
		$pngBytes = $this->pngBytes();
		$header = substr($pngBytes, 0, 33);
		$damagedImage = $this->realUpload('cut.png', $header);

		$response = $this->actingAs($user)->post('/account/avatar', ['avatar' => $damagedImage]);

		$response->assertSessionHasErrors(['avatar' => 'The file is not a readable image.'], null, 'avatar');
		$this->assertSame([], Storage::disk('local')->allFiles());
	}

	public function test_a_huge_picture_is_rejected(): void
	{
		$user = User::factory()->create();
		$hugeImage = UploadedFile::fake()->image('huge.png', 3001, 10);

		$response = $this->actingAs($user)->post('/account/avatar', ['avatar' => $hugeImage]);

		$response->assertSessionHasErrors('avatar', null, 'avatar');
	}

	public function test_a_new_picture_replaces_the_old_file(): void
	{
		$user = User::factory()->create();
		$firstImage = UploadedFile::fake()->image('first.png', 30, 30);
		$secondImage = UploadedFile::fake()->image('second.png', 30, 30);

		$this->actingAs($user)->post('/account/avatar', ['avatar' => $firstImage]);
		$user->refresh();
		$firstPath = $user->avatar_path;
		$this->post('/account/avatar', ['avatar' => $secondImage]);

		Storage::disk('local')->assertMissing($firstPath);
		$this->assertCount(1, Storage::disk('local')->allFiles());
	}

	public function test_a_picture_is_served_only_to_its_owner(): void
	{
		$owner = User::factory()->create();
		$image = UploadedFile::fake()->image('me.png', 30, 30);
		$this->actingAs($owner)->post('/account/avatar', ['avatar' => $image]);

		$this->get('/account/avatar')
			->assertOk()
			->assertHeader('Content-Type', 'image/jpeg')
			->assertHeader('X-Content-Type-Options', 'nosniff');

		$otherUser = User::factory()->create();
		$this->actingAs($otherUser)->get('/account/avatar')->assertNotFound();
	}

	public function test_a_failed_write_keeps_the_old_picture(): void
	{
		$user = User::factory()->create();
		$user->forceFill(['avatar_path' => 'avatars/old.jpg'])->save();
		$disk = Mockery::mock(Filesystem::class);
		$disk->shouldReceive('put')->once()->andReturnFalse();
		$disk->shouldReceive('delete')->never();
		Storage::shouldReceive('disk')->andReturn($disk);
		$image = UploadedFile::fake()->image('new.png', 30, 30);

		$response = $this->actingAs($user)->post('/account/avatar', ['avatar' => $image]);

		$response->assertSessionHasErrors('avatar', null, 'avatar');
		$user->refresh();
		$this->assertSame('avatars/old.jpg', $user->avatar_path);
	}

	// The fake() helpers take the type from the file name. A real UploadedFile reads the content.
	private function realUpload(string $name, string $contents): UploadedFile
	{
		$path = tempnam(sys_get_temp_dir(), 'upload');
		file_put_contents($path, $contents);
		$this->temporaryFiles[] = $path;

		return new UploadedFile($path, $name, null, null, true);
	}

	private function pngBytes(): string
	{
		$image = imagecreatetruecolor(20, 20);
		ob_start();
		imagepng($image);

		return ob_get_clean();
	}

	private function jpegBytes(): string
	{
		$image = imagecreatetruecolor(20, 20);
		ob_start();
		imagejpeg($image);

		return ob_get_clean();
	}
}
