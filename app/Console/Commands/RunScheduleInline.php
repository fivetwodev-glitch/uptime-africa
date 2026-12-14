<?php

namespace App\Console\Commands;

use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Planificateur « dans le même processus », pour les hébergements mutualisés
 * (Hostinger) où proc_open est désactivé : « schedule:run » y échoue car il lance
 * chaque tâche dans un sous-processus. Ici, chaque tâche due est exécutée avec
 * Artisan::call, en respectant les filtres, le mode maintenance et withoutOverlapping.
 *
 * Cron : * * * * * cd <chemin> && php artisan uptime:cron >> /dev/null 2>&1
 */
class RunScheduleInline extends Command
{
    protected $signature = 'uptime:cron';

    protected $description = 'Exécute les tâches planifiées dues sans sous-processus (hébergement sans proc_open)';

    public function handle(Schedule $schedule): int
    {
        $events = collect($schedule->dueEvents($this->laravel))
            // La file d'envoi peut occuper jusqu'à QUEUE_MAX_TIME secondes : on la lance en dernier.
            ->sortBy(fn (Event $event) => str_contains((string) $event->command, 'queue:work') ? 1 : 0)
            ->values();

        $ran = 0;
        $failed = 0;

        foreach ($events as $event) {
            if ($this->laravel->isDownForMaintenance() && ! $event->runsInMaintenanceMode()) {
                continue;
            }

            if (! $event->filtersPass($this->laravel)) {
                continue;
            }

            if ($event instanceof CallbackEvent) {
                $this->runCallbackEvent($event) ? $ran++ : $failed++;

                continue;
            }

            $command = $this->artisanCommand($event);

            if ($command === null) {
                Log::channel('monitoring')->warning('Tâche planifiée ignorée : ce n\'est pas une commande artisan.', [
                    'command' => $event->command,
                ]);

                continue;
            }

            if ($event->shouldSkipDueToOverlapping()) {
                continue;
            }

            $exitCode = 1;

            try {
                $event->callBeforeCallbacks($this->laravel);
                $exitCode = Artisan::call($command);
                $ran++;
            } catch (Throwable $e) {
                $failed++;
                report($e);
            } finally {
                $event->finish($this->laravel, $exitCode);
            }
        }

        $this->components->info("Tâches exécutées : {$ran}, en échec : {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Retire le préfixe « php artisan » ajouté par Schedule::command().
     */
    private function artisanCommand(Event $event): ?string
    {
        $prefix = rtrim(ConsoleApplication::formatCommandString(''));
        $command = (string) $event->command;

        if (! str_starts_with($command, $prefix)) {
            return null;
        }

        $command = trim(substr($command, strlen($prefix)));

        return $command === '' ? null : $command;
    }

    private function runCallbackEvent(CallbackEvent $event): bool
    {
        try {
            $event->run($this->laravel);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
