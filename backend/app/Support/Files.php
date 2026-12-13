<?php

namespace App\Support;

use App\Enums\VerificationStatus;
use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

/** Uploads are kept outside the web root and only served through a permission check. */
final class Files
{
    public const RULES = ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];

    public static function store(UploadedFile $file, string $typeCode, int $userId, array $owner = []): Document
    {
        $scanned = self::scan($file);

        return Document::create($owner + [
            'scan_result' => $scanned,
            'document_type_id' => Document::typeId($typeCode),
            'storage_key' => $file->store('documents', 'local'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'verification_status_id' => VerificationStatus::Pending->value,
            'uploaded_by_user_id' => $userId,
        ]);
    }

    /** "clean", or null when no scanner is set up. An infected or unscannable file is refused. */
    private static function scan(UploadedFile $file): ?string
    {
        if (! $command = config('files.scanner')) {
            return null;
        }

        $result = Process::timeout(60)->run([...explode(' ', $command), $file->getRealPath()]);

        if (! $result->successful()) {
            throw ValidationException::withMessages(['file' => $result->exitCode() === 1
                ? 'This file failed the virus check and was not saved.'
                : 'The file could not be checked. Please try again.']);
        }

        return 'clean';
    }
}
