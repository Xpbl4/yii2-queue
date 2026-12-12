# Yii2 queue: job log, scheduler and admin screens

Additions to [yiisoft/yii2-queue](https://github.com/yiisoft/yii2-queue):

- `JobMonitor` – a queue behavior that logs every job: status, attempts, errors.
- `Scheduler` – pushes recurring jobs on cron expressions; `yii schedule/run` runs from cron every minute.
  A job can start paused (`'paused' => true`) and be paused or resumed from the admin.
- `jobs\CommandJob` – runs a console command in the queue worker, to move a cron command to the schedule.
- `Module` – admin screens: the job log (view, put a console command from `Module::$commands` to the queue with a delay, retry a failed job, cancel a waiting job) and the schedule (next and last run, run now, pause and resume).

## Installation

```
composer require xpbl4/yii2-queue
```

Apply the migrations of the job log and of paused scheduled jobs (without them the queue works, nothing is logged and scheduled jobs cannot be paused):

```php
'controllerMap' => [
    'migrate' => [
        'class' => \yii\console\controllers\MigrateController::class,
        'migrationPath' => ['@app/migrations', '@xpbl4/queue/migrations'],
    ],
],
```

## Configuration

```php
'components' => [
    'queue' => [
        'class' => \yii\queue\db\Queue::class,
        'mutex' => \yii\mutex\MysqlMutex::class,
        'as monitor' => \xpbl4\queue\JobMonitor::class,
    ],
    'scheduler' => [
        'class' => \xpbl4\queue\Scheduler::class,
        'jobs' => [
            'cleanup' => ['schedule' => '30 4 * * *', 'job' => ['class' => \app\jobs\CleanupJob::class]],
            'runtime-clean' => ['schedule' => '30 4 * * *', 'job' => ['class' => \xpbl4\queue\jobs\CommandJob::class, 'route' => 'app/runtime-clean']],
            'cloud-storage' => ['schedule' => '0 1 * * *', 'job' => ['class' => \xpbl4\queue\jobs\CommandJob::class, 'route' => 'app/cloud-storage'], 'paused' => true],
        ],
    ],
],
```

Console application:

```php
'controllerMap' => [
    'schedule' => \xpbl4\queue\console\ScheduleController::class,
],
```

Cron:

```
* * * * * /app/yii queue/run
* * * * * /app/yii schedule/run
```

Web application (the admin screens):

```php
'modules' => [
    'queue' => [
        'class' => \xpbl4\queue\Module::class,
        'roles' => ['admin'],
        // console commands that may be put to the queue from the job log (none by default)
        'commands' => ['app/runtime-clean' => 'Clean runtime'],
    ],
],
```

Routes: `queue/job` (the job log), `queue/schedule` (the schedule).
