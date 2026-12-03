<?php

namespace App\Rules;

use Closure;
use DOMDocument;
use DOMElement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class SessionMaterialContent implements ValidationRule
{
    private const MIME_TYPES = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || $value->getSize() < 1) {
            $fail('Choose a file with content that uploaded successfully.');

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());
        if (! in_array($extension, config('timebank.materials.extensions'), true)) {
            $fail('Choose a PDF, DOCX, PPTX, JPEG, or PNG file.');

            return;
        }

        $path = $value->getPathname();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $valid = match ($extension) {
            'pdf' => $mime === self::MIME_TYPES[$extension] && $this->isPdf($path),
            'jpg', 'jpeg', 'png' => $mime === self::MIME_TYPES[$extension] && $this->isImage($path, $mime),
            'docx', 'pptx' => in_array($mime, [self::MIME_TYPES[$extension], 'application/zip', 'application/x-zip-compressed'], true)
                && $this->isOfficeDocument($path, $extension),
            default => false,
        };

        if (! $valid) {
            $fail('The file is damaged or its content does not match its extension.');
        }
    }

    public static function mimeType(string $extension): ?string
    {
        return self::MIME_TYPES[$extension] ?? null;
    }

    private function isPdf(string $path): bool
    {
        $header = file_get_contents($path, length: 12);
        $tail = file_get_contents($path, offset: -min(filesize($path), 4096));

        return is_string($header) && is_string($tail)
            && preg_match('/\A%PDF-(1\.[0-7]|2\.0)[\r\n]/', $header) === 1
            && preg_match('/startxref\s+\d+\s+%%EOF[\x00\t\n\r\f ]*\z/', $tail) === 1;
    }

    private function isImage(string $path, string $mime): bool
    {
        $image = @getimagesize($path);
        $end = $mime === 'image/png' ? "\0\0\0\0IEND\xae\x42\x60\x82" : "\xff\xd9";

        return ($image['mime'] ?? null) === $mime && file_get_contents($path, offset: -strlen($end)) === $end;
    }

    private function isOfficeDocument(string $path, string $extension): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return false;
        }

        try {
            if (! $this->hasSafeEntries($zip)) {
                return false;
            }

            [$part, $tag, $namespace, $mainType] = $extension === 'docx'
                ? ['word/document.xml', 'document', 'wordprocessingml', 'wordprocessingml.document']
                : ['ppt/presentation.xml', 'presentation', 'presentationml', 'presentationml.presentation'];

            $types = $this->xmlPart($zip, '[Content_Types].xml', 1024 * 1024);
            $relationships = $this->xmlPart($zip, '_rels/.rels', 1024 * 1024);
            $document = $this->xmlPart($zip, $part, 16 * 1024 * 1024);

            return $types?->localName === 'Types'
                && $types->namespaceURI === 'http://schemas.openxmlformats.org/package/2006/content-types'
                && $this->hasMainType($types, $part, $mainType)
                && $relationships?->localName === 'Relationships'
                && $relationships->namespaceURI === 'http://schemas.openxmlformats.org/package/2006/relationships'
                && $this->linksToDocument($relationships, $part)
                && $document?->localName === $tag
                && in_array($document->namespaceURI, [
                    "http://schemas.openxmlformats.org/{$namespace}/2006/main",
                    "http://purl.oclc.org/ooxml/{$namespace}/main",
                ], true);
        } finally {
            $zip->close();
        }
    }

    private function hasSafeEntries(ZipArchive $zip): bool
    {
        if ($zip->numFiles > 2048) {
            return false;
        }

        $total = 0;
        $names = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if ($entry === false) {
                return false;
            }

            $name = strtolower($entry['name']);
            $total += $entry['size'];
            if ($total > 100 * 1024 * 1024 || isset($names[$name]) || $entry['encryption_method'] !== ZipArchive::EM_NONE
                || str_starts_with($name, '/') || str_contains($name, '\\') || str_contains($name, ':')
                || in_array('..', explode('/', $name), true) || str_ends_with($name, 'vbaproject.bin')) {
                return false;
            }
            $names[$name] = true;
        }

        return true;
    }

    private function xmlPart(ZipArchive $zip, string $name, int $maxBytes): ?DOMElement
    {
        $entry = $zip->statName($name);
        if ($entry === false || $entry['size'] < 1 || $entry['size'] > $maxBytes) {
            return null;
        }

        $contents = $zip->getFromName($name, $maxBytes);
        if ($contents === false || $contents === '' || stripos($contents, '<!DOCTYPE') !== false) {
            return null;
        }

        $document = new DOMDocument;

        return $document->loadXML($contents, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
            && $document->doctype === null ? $document->documentElement : null;
    }

    private function hasMainType(DOMElement $types, string $part, string $mainType): bool
    {
        foreach ($types->getElementsByTagNameNS($types->namespaceURI, 'Override') as $type) {
            if ($type->getAttribute('PartName') === '/'.$part
                && $type->getAttribute('ContentType') === 'application/vnd.openxmlformats-officedocument.'.$mainType.'.main+xml') {
                return true;
            }
        }

        return false;
    }

    private function linksToDocument(DOMElement $relationships, string $part): bool
    {
        foreach ($relationships->getElementsByTagNameNS($relationships->namespaceURI, 'Relationship') as $link) {
            if (in_array($link->getAttribute('Type'), [
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument',
                'http://purl.oclc.org/ooxml/officeDocument/relationships/officeDocument',
            ], true) && $link->getAttribute('TargetMode') !== 'External' && ltrim($link->getAttribute('Target'), '/') === $part) {
                return true;
            }
        }

        return false;
    }
}
