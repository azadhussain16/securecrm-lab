<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsCrmWorld;
use Tests\TestCase;

/**
 * Secure baseline document upload / download controls.
 */
class DocumentSecurityTest extends TestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildWorld();
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    /** A real temp file so MIME detection is content-based (finfo), as in production. */
    protected function upload(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'scl');
        file_put_contents($path, $contents);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }

    protected function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    }

    public function test_valid_pdf_upload_is_stored_privately_with_random_name(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->post('/documents', [
            // The UI form always submits "title" (possibly empty), mirrored here.
            'file' => $this->upload('Contract 2026.pdf', $this->pdf()), 'title' => '', 'category' => 'contract', 'visibility' => 'private',
        ], ['Accept' => 'application/json'])->assertOk();

        $doc = Document::acrossTenants()->latest('id')->firstOrFail();
        $this->assertSame('application/pdf', $doc->mime_type);
        $this->assertSame($this->acme->id, $doc->organization_id);
        $this->assertStringStartsWith("documents/{$this->acme->id}/", $doc->path);
        $this->assertStringNotContainsString('Contract', $doc->stored_name);
        $this->assertSame(64, strlen($doc->checksum));
        Storage::disk('local')->assertExists($doc->path);
    }

    public function test_php_files_are_rejected(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->post('/documents', [
            'file' => $this->upload('shell.php', '<?php echo "x";'), 'category' => 'other', 'visibility' => 'private',
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->assertSame(0, Document::acrossTenants()->count());
    }

    public function test_double_extension_is_rejected(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->post('/documents', [
            'file' => $this->upload('invoice.php.pdf', $this->pdf()), 'category' => 'invoice', 'visibility' => 'private',
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_content_that_does_not_match_extension_is_rejected(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->post('/documents', [
            'file' => $this->upload('report.pdf', "<html><script>alert(1)</script></html>"), 'category' => 'report', 'visibility' => 'private',
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_html_and_svg_are_not_allowed(): void
    {
        foreach (['page.html' => '<html></html>', 'image.svg' => '<svg xmlns="http://www.w3.org/2000/svg"></svg>'] as $name => $body) {
            $this->actingAs($this->u('sales@acme.test'))->post('/documents', [
                'file' => $this->upload($name, $body), 'category' => 'other', 'visibility' => 'private',
            ], ['Accept' => 'application/json'])->assertStatus(422);
        }
    }

    public function test_auditor_cannot_upload(): void
    {
        $this->actingAs($this->u('auditor@acme.test'))->post('/documents', [
            'file' => $this->upload('a.pdf', $this->pdf()), 'category' => 'other', 'visibility' => 'private',
        ], ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_download_requires_visibility_and_is_served_as_attachment(): void
    {
        Storage::disk('local')->put('documents/test/private.txt', 'secret text');
        $doc = $this->makeDocument($this->u('sales2@acme.test'), 'private', 'documents/test/private.txt');

        $this->actingAs($this->u('sales@acme.test'))->get("/documents/{$doc->id}/download")->assertForbidden();
        $this->actingAs($this->u('admin@globex.test'))->get("/documents/{$doc->id}/download")->assertNotFound();

        $response = $this->actingAs($this->u('sales2@acme.test'))->get("/documents/{$doc->id}/download")->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame(1, $doc->fresh()->download_count);
    }

    public function test_organization_visible_documents_are_shared_within_tenant_only(): void
    {
        Storage::disk('local')->put('documents/test/shared.txt', 'shared text');
        $doc = $this->makeDocument($this->u('sales2@acme.test'), 'organization', 'documents/test/shared.txt');

        $this->actingAs($this->u('sales@acme.test'))->get("/documents/{$doc->id}/download")->assertOk();
        $this->actingAs($this->u('sales@globex.test'))->get("/documents/{$doc->id}/download")->assertNotFound();
    }

    public function test_guests_cannot_download(): void
    {
        Storage::disk('local')->put('documents/test/x.txt', 'x');
        $doc = $this->makeDocument($this->u('sales@acme.test'), 'organization', 'documents/test/x.txt');

        $this->get("/documents/{$doc->id}/download")->assertRedirect(route('login'));
    }
}
