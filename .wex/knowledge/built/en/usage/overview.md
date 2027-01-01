## Installation

Register `Wexample\SymfonySchedule\WexampleSymfonyScheduleBundle` in `config/bundles.php`, then generate and run the migration: the bundle maps one table, `schedule_run`.

## What it records

src/EventSubscriber/ScheduledRunSubscriber.php listens to the Messenger worker. A message carrying the Scheduler's `ScheduledStamp` is a run: it opens as the worker takes it (`running`) and closes when it is handled (`succeeded`) or fails (`failed`, with the exception the handler threw). Messages the Scheduler did not send are left alone. A task that answers a text — `12 reports, 36 values` — says by it what it did: the run keeps it as its outcome. A run is written through the connection (src/Service/ScheduledRunService.php), never through the entity manager the handler uses.

A task is known by its schedule's name and the id the Scheduler gives its recurring message, which stays the same as long as its trigger and its message do.

## Reading the tasks

```php
$registry->getTasks(); // array<string, ScheduledTask>, keyed "<schedule>:<task id>"
```

src/Service/ScheduleRegistry.php reads every schedule provider the way `debug:scheduler` does — the application's own and the `default` one gathering the bundles' periodic tasks — and gives each task its label, its trigger, its next run and its last run. src/Repository/ScheduledRunRepository.php gives the latest runs, of all tasks or of one.

## Writing a task

The way this suite writes one: a class of its own under `App\Task`, invokable, saying its cadence on itself — no message, no handler, no provider to edit.

```php
#[AsPeriodicTask(frequency: '5 minutes')]
final readonly class RecordPortfolioTask
{
    public function __construct(private PortfolioRecorder $portfolioRecorder)
    {
    }

    public function __invoke(): void
    {
        $this->portfolioRecorder->record();
    }
}
```

The Scheduler gathers it into the `default` schedule; its runs are kept under `@App\Task\RecordPortfolioTask`, the method left out for an invokable task. A task at a time of day takes a daily period from that time — `#[AsPeriodicTask(frequency: '1 day', from: '2026-01-01 01:30:00 UTC')]` —: `#[AsCronTask]` asks for `dragonmantank/cron-expression` besides. An application wanting the `default` schedule stateful — a run missed while the worker was down made once on its return — declares it once, in an `#[AsSchedule]` provider holding the settings and no task.

## How long the runs are kept

For good, unless the application has `symfony-retention`: the runs are then one of its policies, `schedule_runs`, and expire a month after they started — one still running is left alone, since a run begun long ago and never ended is news.

```yaml
wexample_symfony_retention:
  policies:
    schedule_runs: P90D     # or `forever`
```
