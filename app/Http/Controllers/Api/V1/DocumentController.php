<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\DocumentResource;
use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends ApiController
{
    public const RELATED_TYPES = ['client' => Client::class, 'lead' => Lead::class, 'opportunity' => Opportunity::class];

    #[OA\Get(
        path: '/api/v1/documents',
        summary: 'List documents visible to you',
        security: [['bearerAuth' => []]],
        tags: ['Documents'],
        parameters: [
            new OA\Parameter(name: 'q', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'category', in: 'query', schema: new OA\Schema(type: 'string', enum: ['contract', 'proposal', 'invoice', 'report', 'identity', 'other'])),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated document metadata', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Document')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Document::class);

        $query = Document::visibleTo($this->actor($request))->with('owner');
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('original_name', 'like', "%{$search}%"));
        }
        if (in_array($request->query('category'), Document::CATEGORIES, true)) {
            $query->where('category', $request->query('category'));
        }

        return DocumentResource::collection($query->latest()->paginate($this->perPage($request)));
    }

    #[OA\Get(
        path: '/api/v1/documents/{id}',
        summary: 'Document metadata',
        security: [['bearerAuth' => []]],
        tags: ['Documents'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Document', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Document')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(Document $document)
    {
        $this->authorize('view', $document);

        return new DocumentResource($document->load('owner'));
    }

    #[OA\Get(
        path: '/api/v1/documents/{id}/download',
        summary: 'Download a document (always served as an attachment)',
        security: [['bearerAuth' => []]],
        tags: ['Documents'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'File stream', content: new OA\MediaType(mediaType: 'application/octet-stream')),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function download(Document $document): StreamedResponse
    {
        $this->authorize('download', $document);

        $disk = Storage::disk($document->disk ?: 'local');
        abort_unless($disk->exists($document->path), 404, 'The file is no longer available.');

        $document->increment('download_count');
        AuditLogger::event('document_downloaded', "Downloaded document #{$document->id} via API", null, [
            'organization_id' => $document->organization_id,
            'auditable_type' => $document->getMorphClass(),
            'auditable_id' => $document->id,
        ]);

        return $disk->download($document->path, $this->safeFilename($document->original_name), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    #[OA\Post(
        path: '/api/v1/documents',
        summary: 'Upload a document',
        security: [['bearerAuth' => []]],
        tags: ['Documents'],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(required: ['file', 'title'], properties: [
                new OA\Property(property: 'file', type: 'string', format: 'binary', description: 'pdf, docx, xlsx, csv, txt, png, jpg (max 5 MB)'),
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(property: 'category', type: 'string', enum: ['contract', 'proposal', 'invoice', 'report', 'identity', 'other']),
                new OA\Property(property: 'visibility', type: 'string', enum: ['private', 'team', 'organization']),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(property: 'related_type', type: 'string', enum: ['client', 'lead', 'opportunity']),
                new OA\Property(property: 'related_id', type: 'integer'),
            ]),
        )),
        responses: [
            new OA\Response(response: 201, description: 'Uploaded', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Document')])),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Document::class);
        $actor = $this->actor($request);
        abort_if(! $actor->organization_id, 422, 'Documents must belong to an organization.');

        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB, 'extensions:'.implode(',', array_keys(Document::ALLOWED_TYPES))],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['sometimes', Rule::in(Document::CATEGORIES)],
            'visibility' => ['sometimes', Rule::in(Document::VISIBILITIES)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'related_type' => ['sometimes', 'nullable', Rule::in(array_keys(self::RELATED_TYPES)), 'required_with:related_id'],
            'related_id' => ['sometimes', 'nullable', 'integer', 'required_with:related_type'],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType(); // detected from content, not the client header

        if (! in_array($mime, Document::ALLOWED_TYPES[$extension] ?? [], true)) {
            return response()->json([
                'message' => 'The file content does not match an allowed document type.',
                'errors' => ['file' => ['The file content does not match an allowed document type.']],
            ], 422);
        }

        $related = null;
        if (! empty($data['related_type'])) {
            $related = (self::RELATED_TYPES[$data['related_type']])::find($data['related_id']);
            abort_unless($related && $related->isVisibleTo($actor), 422, 'The related record is invalid.');
        }

        // Random stored name in a non-public directory; the client filename is metadata only.
        $storedName = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs("documents/{$actor->organization_id}", $storedName, 'local');

        $document = new Document([
            'title' => $data['title'],
            'category' => $data['category'] ?? 'other',
            'visibility' => $data['visibility'] ?? 'organization',
            'description' => $data['description'] ?? null,
            'original_name' => $this->safeFilename($file->getClientOriginalName()),
            'stored_name' => $storedName,
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $mime,
            'extension' => $extension,
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
        ]);
        $document->owner_id = $actor->id;
        if ($related) {
            $document->documentable_type = $related->getMorphClass();
            $document->documentable_id = $related->getKey();
        }
        $document->save();

        return (new DocumentResource($document->load('owner')))->response()->setStatusCode(201);
    }

    #[OA\Delete(
        path: '/api/v1/documents/{id}',
        summary: 'Delete a document',
        security: [['bearerAuth' => []]],
        tags: ['Documents'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Deleted'),
            new OA\Response(response: 403, description: 'Forbidden', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function destroy(Document $document): JsonResponse
    {
        $this->authorize('delete', $document);
        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }

    /** Strip paths, control characters and quotes from a user-supplied filename. */
    protected function safeFilename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"\/\\\\]+/u', '', $name) ?? 'document';

        return mb_substr($name !== '' ? $name : 'document', 0, 200);
    }
}
