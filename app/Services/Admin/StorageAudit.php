<?php

namespace App\Services\Admin;

use App\Models\SessionMaterial;
use App\Models\SkillOffering;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use UnexpectedValueException;

class StorageAudit
{
    private const SCAN_LIMIT = 5000;

    public function run(): array
    {
        $disk = Storage::disk('local');
        $groups = [
            'Profile avatars' => ['avatars', UserProfile::query()->whereNotNull('avatar_path'), 'avatar_path'],
            'Skill covers' => ['skill-covers', SkillOffering::query()->whereNotNull('cover_image_path'), 'cover_image_path'],
            'Learning materials' => ['learning-materials', SessionMaterial::query(), 'storage_path'],
        ];
        $report = [];
        foreach ($groups as $label => [$directory, $query, $column]) {
            $files = $this->scan($disk->path($directory));
            $matches = [];
            $missing = 0;
            $invalid = 0;
            $different = 0;
            $metadata = 0;
            $truncated = $files['partial'];
            foreach ($query->lazyById(250) as $index => $row) {
                if ($index >= self::SCAN_LIMIT) {
                    $truncated = true;
                    break;
                }
                $key = $row->{$column};
                if ($row instanceof SessionMaterial) {
                    $metadata += $row->size_bytes;
                }
                $relative = substr($key, strlen($directory) + 1);
                $pattern = match ($directory) {
                    'learning-materials' => '~\A'.$row->learning_session_id.'/[a-f0-9]{40}\.(?:pdf|docx|pptx|jpe?g|png)\z~',
                    default => '~\A[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)\z~',
                };

                if (! str_starts_with($key, $directory.'/') || ! preg_match($pattern, $relative)) {
                    $invalid++;
                } elseif (! isset($files['paths'][$relative])) {
                    if (! $files['partial']) {
                        $missing++;
                    }
                } else {
                    $matches[$relative] = true;
                    if ($row instanceof SessionMaterial && $files['paths'][$relative] !== $row->size_bytes) {
                        $different++;
                    }
                }
            }
            $report[$label] = [
                'files' => count($files['paths']),
                'bytes' => array_sum($files['paths']),
                'metadata' => $directory === 'learning-materials' ? $metadata : null,
                'missing' => $missing, 'invalid' => $invalid, 'different' => $different,
                'orphaned' => $truncated ? null : count(array_diff_key($files['paths'], $matches)),
                'partial' => $truncated,
            ];
        }

        return $report;
    }

    private function scan(string $directory): array
    {
        $paths = [];
        if (is_link($directory)) {
            return ['paths' => [], 'partial' => true];
        }
        if (! is_dir($directory)) {
            return ['paths' => [], 'partial' => false];
        }

        try {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isLink() || ! $file->isFile()) {
                    continue;
                }
                if (count($paths) >= self::SCAN_LIMIT) {
                    return ['paths' => $paths, 'partial' => true];
                }
                $path = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));
                $paths[$path] = $file->getSize();
            }
        } catch (UnexpectedValueException|RuntimeException) {
            return ['paths' => $paths, 'partial' => true];
        }

        return ['paths' => $paths, 'partial' => false];
    }
}
