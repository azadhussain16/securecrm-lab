<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Secure baseline document management.
 *
 * Files are stored on the private "local" disk (storage/app/private), never
 * under public/, with a random UUID file name. Downloads are streamed as
 * attachments after an authorization check.
 */
class DocumentController extends Controller
{
    public const RELATED_TYPES = [
        'client' => Client::class,
        'lead' => Lead::class,
        'opportunity' => Opportunity::class,
    ];

    /** File name segments that must never appear, even as an inner extension (x.php.pdf). */
    protected const DANGEROUS_SEGMENTS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'pl', 'py', 'sh',
        'asp', 'aspx', 'jsp', 'jspx', 'exe', 'dll', 'bat', 'cmd', 'com', 'js', 'mjs', 'vbs', 'ps1', 'htaccess',
        'html', 'htm', 'svg', 'xhtml', 'shtml',
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Document::class);
        $user = $request->user();

        $query = Document::visibleTo($user)->with(['owner', 'documentable']);

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('original_name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if (in_array($request->query('category'), Document::CATEGORIES, true)) {
            $query->where('category', $request->query('category'));
        }
        if (in_array($request->query('visibility'), Document::VISIBILITIES, true)) {
            $query->where('visibility', $request->query('visibility'));
        }
        if ($owner = $request->query('owner_id')) {
            $query->where('owner_id', (int) $owner);
        }

        $documents = $this->applySort($query, $request, ['title', 'category', 'size', 'created_at', 'download_count'], 'created_at')
            ->paginate(15)->withPath(route('documents.index'))->withQueryString();

        if ($request->ajax()) {
            return view('documents._table', compact('documents'));
        }

        return view('documents.index', [
            'documents' => $documents,
            'owners' => $user->organization_id
                ? User::inOrganization($user->organization_id)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'relatedOptions' => $this->relatedOptions($user),
        ]);
    }

    public function show(Request $request, Document $document)
    {
        $this->authorize('view', $document);

        $document->load(['owner', 'documentable']);

        return view('documents.show', compact('document'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Document::class);
        $user = $request->user();

        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB],
            'title' => ['nullable', 'string', 'max:200'],
            'category' => ['required', Rule::in(Document::CATEGORIES)],
            'visibility' => ['required', Rule::in(Document::VISIBILITIES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'related_type' => ['nullable', Rule::in(array_keys(self::RELATED_TYPES))],
            'related_id' => ['nullable', 'required_with:related_type', 'integer'],
        ]);

        /** @var UploadedFile $file */
        $file = $data['file'];
        [$extension, $mime] = $this->inspectUpload($file);

        $related = null;
        if (! empty($data['related_type'])) {
            $class = self::RELATED_TYPES[$data['related_type']];
            $related = $class::find($data['related_id']);
            if (! $related || ! $related->isVisibleTo($user)) {
                throw ValidationException::withMessages(['related_id' => 'The selected related record was not found.']);
            }
        }

        $organizationId = $user->organization_id ?? $related?->organization_id;
        if (! $organizationId) {
            throw ValidationException::withMessages(['file' => 'Documents must belong to an organization.']);
        }

        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = 'documents/'.$organizationId;
        $path = $file->storeAs($directory, $storedName, 'local');

        $originalName = $this->sanitizeName($file->getClientOriginalName(), $extension);

        $document = new Document([
            'owner_id' => $user->id,
            'documentable_type' => $related?->getMorphClass(),
            'documentable_id' => $related?->getKey(),
            'category' => $data['category'],
            'title' => ($data['title'] ?? null) ?: pathinfo($originalName, PATHINFO_FILENAME),
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $mime,
            'extension' => $extension,
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'visibility' => $data['visibility'],
            'description' => $data['description'] ?? null,
        ]);
        $document->organization_id = $organizationId;
        $document->save();

        return $this->respond($request, "Document \"{$document->title}\" uploaded.");
    }

    public function update(Request $request, Document $document)
    {
        $this->authorize('update', $document);

        $document->update($request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(Document::CATEGORIES)],
            'visibility' => ['required', Rule::in(Document::VISIBILITIES)],
            'description' => ['nullable', 'string', 'max:2000'],
        ]));

        return $this->respond($request, 'Document updated.');
    }

    public function download(Request $request, Document $document)
    {
        $this->authorize('download', $document);

        $disk = Storage::disk($document->disk ?: 'local');
        abort_unless($disk->exists($document->path), 404, 'The file is no longer available.');

        $document->increment('download_count');
        AuditLogger::event('downloaded', "Downloaded document #{$document->id} ({$document->original_name})", null, [
            'organization_id' => $document->organization_id,
            'auditable_type' => $document->getMorphClass(),
            'auditable_id' => $document->id,
        ]);

        return $disk->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, Document $document)
    {
        $user = $request->user();
        $allowed = $user->can('delete', $document)
            || ($document->owner_id === $user->id && $document->isVisibleTo($user));
        abort_unless($allowed, 403, 'You are not authorised to perform this action.');

        $document->delete();

        return $this->respond($request, 'Document deleted.', route('documents.index'));
    }

    /**
     * Validate extension against the allow-list and the detected (content-based)
     * MIME type against the types allowed for that extension.
     *
     * @return array{0:string,1:string}
     */
    protected function inspectUpload(UploadedFile $file): array
    {
        $name = strtolower($file->getClientOriginalName());
        $segments = explode('.', $name);
        $extension = count($segments) > 1 ? end($segments) : '';

        if (! array_key_exists($extension, Document::ALLOWED_TYPES)) {
            throw ValidationException::withMessages(['file' => 'This file type is not allowed. Allowed types: '.implode(', ', array_keys(Document::ALLOWED_TYPES)).'.']);
        }

        // Reject double extensions that hide executable content (e.g. invoice.php.pdf).
        foreach (array_slice($segments, 1, -1) as $segment) {
            if (in_array($segment, self::DANGEROUS_SEGMENTS, true)) {
                throw ValidationException::withMessages(['file' => 'The file name contains a disallowed extension.']);
            }
        }

        $mime = (string) $file->getMimeType(); // content-based detection (finfo)
        if (! in_array($mime, Document::ALLOWED_TYPES[$extension], true)) {
            throw ValidationException::withMessages(['file' => 'The file content does not match its extension.']);
        }

        return [$extension, $mime];
    }

    /** Strip path components and control / unsafe characters from the client file name. */
    protected function sanitizeName(string $name, string $extension): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = preg_replace('/[^\pL\pN _.\-()]+/u', '_', $base);
        $base = trim(preg_replace('/\.+/', '.', $base), ' .');
        $base = mb_substr($base ?: 'document', 0, 150);

        return $base.'.'.$extension;
    }

    protected function relatedOptions(User $user): array
    {
        return [
            'client' => Client::visibleTo($user)->orderBy('company_name')->limit(200)->get(['id', 'company_name'])->mapWithKeys(fn ($c) => [$c->id => $c->company_name]),
            'lead' => Lead::visibleTo($user)->orderBy('last_name')->limit(200)->get(['id', 'first_name', 'last_name'])->mapWithKeys(fn ($l) => [$l->id => $l->full_name]),
            'opportunity' => Opportunity::visibleTo($user)->orderBy('name')->limit(200)->get(['id', 'name'])->mapWithKeys(fn ($o) => [$o->id => $o->name]),
        ];
    }
}
