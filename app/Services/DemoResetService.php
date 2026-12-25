<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Wipes and repopulates the isolated lab database. Used by the demo:reset
 * Artisan command and the super administrator "Demo Data Reset" action.
 */
class DemoResetService
{
    public function guard(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Demo reset is disabled in production environments.');
        }
    }

    /** @return string Combined Artisan output. */
    public function reset(): string
    {
        $this->guard();

        // Uploaded / seeded documents live under storage/app/private/documents.
        Storage::disk('local')->deleteDirectory('documents');

        $output = '';
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $output .= Artisan::output();

        Artisan::call('optimize:clear');
        $output .= Artisan::output();

        return $output;
    }
}
