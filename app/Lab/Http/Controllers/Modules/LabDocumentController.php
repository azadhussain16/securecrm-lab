<?php

namespace App\Lab\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * SECURITY LAB – document upload / access weaknesses (SCL-FILE-01..04).
 *
 * LAB SAFETY: files are always written to the private 'local' disk under a
 * random name, never under public/, so nothing uploaded can be executed.
 */
class LabDocumentController extends Controller
{
    protected const DENY_LIST = ['php', 'phtml', 'phar', 'exe', 'sh', 'bat'];

    public function quickUpload(Request $request)
    {
        // SCL-FILE-02: 50 MB limit.
        $request->validate([
            'file' => ['required', 'file', 'max:51200'],
            'title' => ['nullable', 'string', 'max:200'],
        ]);

        $file = $request->file('file');
        $original = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        // SCL-FILE-01: deny-list on the client-supplied extension only.
        if (in_array($extension, self::DENY_LIST, true)) {
            return response()->json(['message' => 'This file type is not allowed.', 'errors' => ['file' => ['This file type is not allowed.']]], 422);
        }

        $orgId = $request->user()->organization_id;
        $stored = Str::uuid()->toString().($extension !== '' ? '.'.preg_replace('/[^a-z0-9]/', '', $extension) : '');
        $path = $file->storeAs('documents/'.$orgId, $stored, 'local');

        $document = new Document([
            'owner_id' => $request->user()->id,
            'category' => 'other',
            'title' => $request->input('title') ?: pathinfo($original, PATHINFO_FILENAME),
            'original_name' => $original,                    // SCL-FILE-04: stored verbatim
            'stored_name' => $stored,
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),       // SCL-FILE-04: client-supplied MIME trusted
            'extension' => $extension,
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', Storage::disk('local')->path($path)),
            'visibility' => 'organization',
        ]);
        $document->organization_id = $orgId;
        $document->saveQuietly();

        return $this->respond($request, 'File uploaded.', null, [
            'id' => $document->id,
            'url' => route('lab.files.serve', ['id' => $document->id, 'name' => $original]),
        ]);
    }

    /** SCL-FILE-03: unauthenticated, sequential, cross-tenant; served inline with stored MIME. */
    public function serve(int $id, ?string $name = null)
    {
        $document = Document::acrossTenants()->findOrFail($id);
        $disk = Storage::disk($document->disk ?: 'local');
        abort_unless($disk->exists($document->path), 404);

        return response($disk->get($document->path), 200, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.str_replace(['"', "\r", "\n"], '', $document->original_name).'"',
        ]);
    }
}
