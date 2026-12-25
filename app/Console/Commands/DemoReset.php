<?php

namespace App\Console\Commands;

use App\Services\DemoAccounts;
use App\Services\DemoResetService;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class DemoReset extends Command
{
    protected $signature = 'demo:reset {--force : Skip the confirmation prompt}';

    protected $description = 'Drop all data (including tester-created records) and repopulate the SecureCRM lab with demo data';

    public function handle(DemoResetService $service): int
    {
        if ($this->laravel->environment('production')) {
            $this->error('Refusing to reset: APP_ENV=production. Demo reset is only available in an isolated lab environment.');

            return self::FAILURE;
        }

        $this->warn('This will DELETE ALL DATA in database "'.config('database.connections.'.config('database.default').'.database').'",');
        $this->warn('including tester-created records and uploaded documents, then reseed the demo environment.');

        if (! $this->option('force') && ! $this->confirm('Do you want to continue?', false)) {
            $this->info('Reset cancelled.');

            return self::SUCCESS;
        }

        $this->info('Resetting demo environment…');
        Storage::disk('local')->deleteDirectory('documents');

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->call('optimize:clear');

        $this->newLine();
        $this->info('Demo environment reset complete. Demo accounts (password: '.DemoAccounts::password().'):');
        $this->table(['Email', 'Role', 'Organization'], array_map(
            fn ($a) => [$a['email'], Roles::label($a['role']), $a['organization'] ?? 'System'],
            DemoAccounts::all()
        ));
        $this->line('Additional accounts: admin@, manager@, sales@, support@ northwind.test and admin@, sales@, support@, auditor@ contoso.test; sales2@acme.test.');

        return self::SUCCESS;
    }
}
