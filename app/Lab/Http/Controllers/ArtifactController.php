<?php

namespace App\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Storage;

/**
 * SECURITY LAB (SCL-CFG-04, SCL-CFG-05): forgotten backup / test artifacts
 * and a listable uploads directory. All content is synthetic lab data.
 * File names are reduced with basename() so no path traversal is possible.
 */
class ArtifactController extends Controller
{
    protected const UPLOADS_DIR = 'lab-uploads';

    public function backup(string $file)
    {
        $path = dirname(__DIR__, 3).'/Lab/fixtures/backup/'.basename($file);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'application/octet-stream']);
    }

    public function envBackup()
    {
        return response()->file(dirname(__DIR__, 3).'/Lab/fixtures/env.bak', ['Content-Type' => 'text/plain']);
    }

    public function testPage()
    {
        $body = "SecureCRM deployment test page\n"
            ."==============================\n"
            .'Generated: '.now()->toDateTimeString()."\n"
            .'PHP '.PHP_VERSION.' / Laravel '.Application::VERSION."\n"
            .'Database driver: '.config('database.default')."\n"
            .'Document root: '.public_path()."\n"
            .'Storage: '.storage_path()."\n"
            ."Status: OK\n"
            ."TODO: delete this file before go-live (ticket OPS-112)\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }

    public function uploadsIndex()
    {
        $this->ensureUploads();
        $disk = Storage::disk('local');

        $files = collect($disk->files(self::UPLOADS_DIR))->map(fn ($f) => [
            'name' => basename($f),
            'size' => $disk->size($f),
            'modified' => date('Y-m-d H:i', $disk->lastModified($f)),
        ])->sortBy('name')->values();

        return view('lab.uploads-index', ['files' => $files]);
    }

    public function uploadsFile(string $file)
    {
        $this->ensureUploads();
        $path = self::UPLOADS_DIR.'/'.basename($file);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    /** Creates a few synthetic "export" files the first time the listing is used. */
    protected function ensureUploads(): void
    {
        $disk = Storage::disk('local');
        if (count($disk->files(self::UPLOADS_DIR)) > 0) {
            return;
        }

        $clients = Client::acrossTenants()->with('organization')->orderBy('id')->limit(40)->get();
        $csv = "client_code,company_name,organization,email,phone,tax_id,credit_limit\n";
        foreach ($clients as $c) {
            $csv .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', [
                $c->client_code, $c->company_name, $c->organization?->name, $c->email, $c->phone, $c->tax_id, $c->credit_limit,
            ]))."\n";
        }

        $disk->put(self::UPLOADS_DIR.'/client-export-2026-11-28.csv', $csv);
        $disk->put(self::UPLOADS_DIR.'/import-template.csv', "company_name,email,phone,industry,status\nExample Pty Ltd,info@example.test,+61 2 5550 0000,Retail,prospect\n");
        $disk->put(self::UPLOADS_DIR.'/migration-notes.txt', "Data migration notes (internal)\n- Legacy API v0 still enabled for the mobile app, retire after Q1.\n- Admin export available at /admin/users/export.\n- DB backups copied to /backup/ during migration, remove afterwards.\n");
    }
}
