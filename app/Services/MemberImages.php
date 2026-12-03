<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MemberImages
{
    public static function rules(): array
    {
        return [
            'nullable',
            File::image()->max('2mb')
                ->dimensions(Rule::dimensions()->minWidth(1)->minHeight(1)->maxWidth(4096)->maxHeight(4096)),
            'mimes:jpg,jpeg,png,webp',
            'extensions:jpg,jpeg,png,webp',
        ];
    }

    /**
     * Persist a new image reference under a database lock and return the previous reference.
     */
    public function change(string $directory, ?UploadedFile $upload, string $field, Closure $persist): void
    {
        $path = $upload?->store($directory, 'local');
        if ($path === false) {
            throw ValidationException::withMessages([$field => 'The image could not be saved. Try again.']);
        }

        try {
            $previous = DB::transaction(fn () => $persist($path), 3);
        } catch (Throwable $exception) {
            $this->forget($directory, $path);

            throw $exception;
        }

        $this->forget($directory, $previous);
    }

    public function response(string $directory, ?string $path): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($this->isManaged($directory, $path) && $disk->exists($path), 404);

        $type = match (pathinfo($path, PATHINFO_EXTENSION)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };

        return $disk->response($path, null, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function forget(string $directory, ?string $path): void
    {
        if ($this->isManaged($directory, $path) && ! Storage::disk('local')->delete($path)) {
            report(new \RuntimeException('A previous member image could not be removed.'));
        }
    }

    private function isManaged(string $directory, ?string $path): bool
    {
        return $path !== null && preg_match('~\A'.preg_quote($directory, '~').'/[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)\z~', $path) === 1;
    }
}
