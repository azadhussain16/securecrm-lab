<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\CrmNotification;
use App\Support\Tenant;
use Illuminate\Console\Command;

class SendTaskReminders extends Command
{
    protected $signature = 'tasks:remind {--hours=24 : Remind about tasks due within this many hours}';

    protected $description = 'Send in-app reminders for open tasks that are due soon';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $sent = 0;

        Tenant::bypass(function () use ($hours, &$sent) {
            Task::with('assignee')
                ->whereIn('status', ['pending', 'in_progress'])
                ->whereNull('reminder_sent_at')
                ->whereNotNull('assigned_to')
                ->whereBetween('due_date', [now(), now()->addHours($hours)])
                ->chunkById(100, function ($tasks) use (&$sent) {
                    foreach ($tasks as $task) {
                        if (! $task->assignee || ! $task->assignee->is_active) {
                            continue;
                        }

                        $task->assignee->notify(new CrmNotification(
                            'Task due soon',
                            "\"{$task->title}\" is due {$task->due_date->diffForHumans()}.",
                            route('tasks.show', $task),
                            'bi-alarm',
                            'reminder',
                        ));

                        $task->forceFill(['reminder_sent_at' => now()])->saveQuietly();
                        $sent++;
                    }
                });
        });

        $this->info("Sent {$sent} task reminder(s).");

        return self::SUCCESS;
    }
}
