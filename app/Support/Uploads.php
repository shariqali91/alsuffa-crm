<?php

namespace App\Support;

use App\Models\Upload;
use Illuminate\Http\UploadedFile;

/** Small files (CVs, receipts, logo) are stored in the database, so backups include them and no extra storage is needed. */
class Uploads
{
    public const MAX = 4 * 1024 * 1024;
    private const DOCS = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    private const ALLOWED = [
        'cv' => self::DOCS,
        'receipt' => ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'],
        'logo' => ['image/png', 'image/jpeg'], // SVG is refused: it can carry scripts
        // Qirat samples. Browsers record WebM/Ogg/MP4; a WebM with only sound is often detected as video/webm.
        'audio' => ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/aac', 'audio/ogg', 'audio/webm', 'audio/wav', 'audio/x-wav', 'audio/wave', 'video/webm', 'video/mp4', 'application/ogg'],
    ];
    /** Audio may be larger than a document; still well under the 8 MB upload limit on cPanel. */
    private const MAX_BY = ['audio' => 6 * 1024 * 1024];
    private const HINT = ['cv' => 'Use a PDF or Word document.', 'receipt' => 'Use a photo (PNG, JPG) or a PDF.', 'logo' => 'Use a PNG or JPG image.', 'audio' => 'Use an MP3, M4A, WAV, OGG or WebM recording.'];

    public static function present(?UploadedFile $f): bool { return $f && $f->isValid() && $f->getSize() > 0; }

    /** Checks a file without saving it, so a bad file is rejected before anything else is written. */
    public static function validate(?UploadedFile $f, string $purpose): void
    {
        $max = self::MAX_BY[$purpose] ?? self::MAX;
        $mb = intdiv($max, 1024 * 1024);
        if ($f && !$f->isValid()) throw new UserError("The file could not be uploaded. It may be larger than $mb MB.");
        if (!self::present($f)) return;
        if ($f->getSize() > $max) throw new UserError("File is larger than $mb MB. Please choose a smaller file.");
        // Detect the real type from the file contents, not the name.
        $mime = $f->getMimeType();
        if (!in_array($mime, self::ALLOWED[$purpose], true)) throw new UserError("That file type isn't accepted. " . self::HINT[$purpose]);
    }

    public static function save(?UploadedFile $f, string $purpose, ?string $ownerId = null): ?string
    {
        if (!self::present($f)) return null;
        self::validate($f, $purpose);
        $u = Upload::create([
            'filename' => mb_substr($f->getClientOriginalName(), 0, 200),
            'mime_type' => $f->getMimeType(),
            'size' => $f->getSize(),
            'data' => file_get_contents($f->getRealPath()),
            'purpose' => $purpose,
            'owner_id' => $ownerId,
        ]);
        return $u->id;
    }
}
