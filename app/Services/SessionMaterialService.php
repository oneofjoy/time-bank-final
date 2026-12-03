<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\LearningSession;
use App\Models\SessionMaterial;
use App\Models\User;
use App\Rules\SessionMaterialContent;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SessionMaterialService
{
    public function save(User $member, Booking $booking, UploadedFile $file, ?string $materialId = null): void
    {
        Gate::forUser($member)->authorize('manageMaterials', $booking);
        $session = $booking->learningSession()->firstOrFail();
        if ($materialId !== null) {
            $session->materials()->findOrFail($materialId);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $filename = bin2hex(random_bytes(20)).'.'.$extension;
        $directory = 'learning-materials/'.$session->id;
        $pending = new SessionMaterial;
        $pending->forceFill([
            'learning_session_id' => $session->id,
            'uploaded_by' => $member->id,
            'original_name' => $this->displayName($file->getClientOriginalName(), $extension),
            'storage_path' => $directory.'/'.$filename,
            'mime_type' => SessionMaterialContent::mimeType($extension),
            'extension' => $extension,
            'size_bytes' => $file->getSize(),
        ]);

        try {
            if (! Storage::disk('local')->putFileAs($directory, $file, $filename)) {
                throw new \RuntimeException('Material write failed.');
            }

            $previous = $this->write($member, $booking, 'manageMaterials', function (LearningSession $locked) use ($materialId, $pending): ?SessionMaterial {
                if ($materialId === null) {
                    if (! $locked->materials()->save($pending->replicate())) {
                        throw new \RuntimeException('Material metadata was not saved.');
                    }

                    return null;
                }

                $material = $locked->materials()->lockForUpdate()->findOrFail($materialId);
                $previous = clone $material;
                if (! $material->forceFill($pending->only(['original_name', 'storage_path', 'mime_type', 'extension', 'size_bytes']))->save()) {
                    throw new \RuntimeException('Material metadata was not updated.');
                }

                return $previous;
            });
        } catch (Throwable $exception) {
            $this->cleanup($pending);
            if ($exception instanceof AuthorizationException || $exception instanceof ModelNotFoundException) {
                throw $exception;
            }

            Log::warning('Learning material could not be saved.', ['booking_id' => $booking->id]);

            throw $this->error('The file could not be saved. Try uploading it again.');
        }

        if ($previous) {
            $this->cleanup($previous);
        }
    }

    public function delete(User $member, Booking $booking, string $materialId): void
    {
        try {
            $removed = $this->write($member, $booking, 'deleteMaterials', function (LearningSession $session) use ($materialId): SessionMaterial {
                $material = $session->materials()->lockForUpdate()->findOrFail($materialId);
                if (! $material->delete()) {
                    throw new \RuntimeException('Material metadata was not deleted.');
                }

                return $material;
            });
        } catch (AuthorizationException|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            Log::warning('Learning material metadata could not be deleted.', ['material_id' => $materialId]);

            throw $this->error('The material could not be removed. Try again.');
        }

        $this->cleanup($removed);
    }

    public function download(User $member, Booking $booking, string $materialId): StreamedResponse
    {
        $stream = null;
        try {
            [$material, $size] = DB::transaction(function () use ($member, $booking, $materialId, &$stream): array {
                $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
                Gate::forUser($member)->authorize('viewMaterials', $locked);
                $session = $locked->learningSession()->lockForUpdate()->firstOrFail();
                $material = $session->materials()->lockForUpdate()->findOrFail($materialId);
                if ($this->isManaged($material)) {
                    $stream = Storage::disk('local')->readStream($material->storage_path);
                }

                $stat = is_resource($stream) ? fstat($stream) : false;
                abort_unless($stat && $stat['size'] === $material->size_bytes, 404, 'This learning material is unavailable.');

                return [$material, $stat['size']];
            });
        } catch (Throwable $exception) {
            if (is_resource($stream)) {
                fclose($stream);
            }

            if ($exception instanceof FilesystemException) {
                abort(404, 'This learning material is unavailable.');
            }

            throw $exception;
        }

        return response()->streamDownload(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $this->displayName($material->original_name, $material->extension), [
            'Content-Type' => SessionMaterialContent::mimeType($material->extension),
            'Content-Length' => (string) $size,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exists(SessionMaterial $material): bool
    {
        try {
            return $this->isManaged($material) && Storage::disk('local')->fileExists($material->storage_path);
        } catch (FilesystemException) {
            return false;
        }
    }

    private function write(User $member, Booking $booking, string $ability, Closure $change): mixed
    {
        return DB::transaction(function () use ($member, $booking, $ability, $change): mixed {
            // Follow the booking workflow's participant, booking, and session lock order.
            $participants = [$booking->learner_id, $booking->tutor_id];
            sort($participants, SORT_NUMERIC);
            foreach ($participants as $participantId) {
                User::query()->lockForUpdate()->findOrFail($participantId);
            }

            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            Gate::forUser($member)->authorize($ability, $locked);

            return $change($locked->learningSession()->lockForUpdate()->firstOrFail());
        }, 3);
    }

    private function isManaged(SessionMaterial $material): bool
    {
        return SessionMaterialContent::mimeType($material->extension) === $material->mime_type
            && preg_match('~\Alearning-materials/'.$material->learning_session_id.'/[a-f0-9]{40}\.'.preg_quote($material->extension, '~').'\z~', $material->storage_path) === 1;
    }

    private function cleanup(SessionMaterial $material): void
    {
        if (! $this->isManaged($material)) {
            return;
        }

        try {
            $disk = Storage::disk('local');
            if ($disk->delete($material->storage_path) || ! $disk->fileExists($material->storage_path)) {
                return;
            }
        } catch (FilesystemException) {
            // The committed record remains authoritative even if an obsolete file could not be removed.
        }

        Log::warning('Obsolete learning material file could not be removed.', ['session_id' => $material->learning_session_id]);
    }

    private function displayName(string $name, string $extension): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $stem = pathinfo($name, PATHINFO_FILENAME);
        $stem = trim(preg_replace('/[\p{Cc}\p{Cf}<>:"\/\\\\|?*]/u', '_', $stem) ?? '', " .\t\n\r\0\x0B");

        return mb_substr($stem !== '' ? $stem : 'learning-material', 0, 240).'.'.$extension;
    }

    private function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['material_file' => $message])->errorBag('materials');
    }
}
