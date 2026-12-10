# Part 2: code review

## `updatePool`

| Severity | Problem |
|---|---|
| Critical | No ownership check. Any signed-in user can point any miner at their own pool by changing the ID. |
| High | No validation. `pool_url` and `worker` can be empty, missing, an array or any text, and a missing field overwrites the value with null. |
| High | No audit log, so a stolen hashrate cannot be traced. |
| Medium | No rate limit. |
| Medium | `Miner::find()` returns null for an unknown ID, which is a 500 error instead of a 404. |
| Medium | The worker name often decides who is paid, and it changes with no record or protection. |
| Low | `back()` with no message: the user is not told whether anything changed. |
| Low | The route takes a miner ID. If it is the sequential database key, the address shows how many miners exist. A random public ID avoids that. |

I assume the route is behind `auth`, uses PATCH and keeps CSRF protection. None of that is visible here, and each must be checked.

## `avatar`

| Severity | Problem |
|---|---|
| Critical | Remote code execution. The file goes into `public/` under the client's name, so `shell.php` can be requested and run. |
| Critical | No type check at all. `.htaccess` (on Apache), `.phtml`, HTML and SVG are accepted, which allows code execution or stored script on your own domain. |
| High | Two users uploading `avatar.jpg` overwrite each other, and anyone can overwrite another's file on purpose. |
| High | No file in the request means a call on null and a 500 error. |
| Medium | No size or dimension limit and no rate limit, so the disk or memory can be exhausted. |
| Medium | The path is never saved against the user. |
| Medium | Files are public, and photos keep their metadata, including GPS position. |

The name is client-controlled. Symfony strips directory parts, so simple path traversal fails, but every point above still applies.

## Fixed version

Names follow your snippet (`pool_url`, `worker`). It assumes a `PoolChange` audit model and a `users.avatar_path` column. The app in this repo uses the same approach (`app/Actions/UpdateMiner.php`, `app/Services/AvatarService.php`) and covers it with tests; `PoolUrl` is `app/Rules/PoolUrl.php`.

### Routes and rate limits

```php
// routes/web.php
Route::middleware('auth')->group(function () {
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])->middleware('throttle:pool-url');
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:uploads');
    Route::get('/profile/avatar', [ProfileController::class, 'showAvatar'])->name('avatar.show');
});
```

```php
// AppServiceProvider::boot()
RateLimiter::for('pool-url', function (Request $request) {
    $userId = $request->user()->id;

    return Limit::perMinute(5)->by($userId);
});

RateLimiter::for('uploads', function (Request $request) {
    $userId = $request->user()->id;

    return Limit::perMinute(10)->by($userId);
});
```

### Ownership and a random public ID

```php
// The miners table also needs a unique uuid column, public_id. On a table with rows:
// add it as nullable, fill it, then make it required and unique.
class Miner extends Model
{
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    // Fully random. Laravel's default UUIDs start with the creation time.
    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}

class MinerPolicy
{
    public function update(User $user, Miner $miner): Response
    {
        if ($user->id !== $miner->user_id)
        {
            // 404, so another user's miner looks like a missing one.
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
```

### Validation

```php
class UpdatePoolRequest extends FormRequest
{
    public function authorize(): Response
    {
        $miner = $this->route('miner');

        return Gate::inspect('update', $miner);
    }

    public function rules(): array
    {
        $poolUrlRule = new PoolUrl;

        return [
            'pool_url' => ['bail', 'required', 'string', 'max:255', $poolUrlRule],
            'worker' => ['bail', 'required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9._-]+\z/'],
        ];
    }
}

class AvatarRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'avatar' => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
        ];
    }
}
```

### Controller methods

```php
public function updatePool(UpdatePoolRequest $request, Miner $miner): RedirectResponse
{
    $attributes = $request->validated();
    $userId = $request->user()->id;
    $ipAddress = $request->ip();

    $changed = DB::transaction(function () use ($miner, $attributes, $userId, $ipAddress) {
        $lockedMiner = Miner::query()->lockForUpdate()->findOrFail($miner->id);
        $oldPoolUrl = $lockedMiner->pool_url;
        $oldWorker = $lockedMiner->worker;

        $lockedMiner->pool_url = $attributes['pool_url'];
        $lockedMiner->worker = $attributes['worker'];

        if (! $lockedMiner->isDirty())
        {
            return false;
        }

        $lockedMiner->save();

        PoolChange::create([
            'miner_id' => $lockedMiner->id,
            'user_id' => $userId,
            'old_pool_url' => $oldPoolUrl,
            'new_pool_url' => $lockedMiner->pool_url,
            'old_worker' => $oldWorker,
            'new_worker' => $lockedMiner->worker,
            'ip_address' => $ipAddress,
        ]);

        return true;
    });

    $message = $changed ? 'Pool settings saved.' : 'Nothing changed.';

    return back()->with('status', $message);
}

public function avatar(AvatarRequest $request): RedirectResponse
{
    $file = $request->file('avatar');
    $sourcePath = $file->getRealPath();
    $contents = file_get_contents($sourcePath);
    $source = @imagecreatefromstring($contents);

    if ($source === false)
    {
        return back()->withErrors(['avatar' => 'The file is not a readable image.']);
    }

    // Redraw the pixels into a new JPEG: anything hidden in the upload is left behind.
    $width = imagesx($source);
    $height = imagesy($source);
    $canvas = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($canvas, 255, 255, 255);
    imagefill($canvas, 0, 0, $white);
    imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

    ob_start();
    imagejpeg($canvas, null, 85);
    $jpeg = ob_get_clean();

    // Our own name and extension, on a private disk outside the web root.
    $randomName = Str::random(40);
    $path = 'avatars/'.$randomName.'.jpg';

    if (! Storage::disk('local')->put($path, $jpeg))
    {
        return back()->withErrors(['avatar' => 'The picture could not be saved.']);
    }

    $user = $request->user();
    $previousPath = $user->avatar_path;
    $user->forceFill(['avatar_path' => $path])->save();

    if ($previousPath !== null)
    {
        Storage::disk('local')->delete($previousPath);
    }

    return back()->with('status', 'Profile picture updated.');
}

// The file is private, so the app serves it, and only to its owner.
public function showAvatar(Request $request): StreamedResponse
{
    $path = $request->user()->avatar_path;
    abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

    $headers = ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff'];

    return Storage::disk('local')->response($path, 'avatar.jpg', $headers);
}
```
