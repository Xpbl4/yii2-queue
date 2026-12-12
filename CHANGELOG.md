# Change Log

## 1.0.2

- Job log: put a console command from `Module::$commands` to the queue, with parameters and a delay (`models\CommandForm`).

## 1.0.1

- Job log search: filters by attempts and by pushed, started and finished date (one date or a range "<from> - <to>").
- Schedule: filters (name, schedule, job, active or paused, last run date) and sorting (`models\ScheduleSearch`).

## 1.0.0

- Job log (`JobMonitor`), scheduler (`Scheduler`, `yii schedule/run`) and admin screens (`Module`).
- Pause and resume a scheduled job (`Scheduler::pause()`, `resume()`, `'paused' => true` in the configuration).
- `jobs\CommandJob` runs a console command in the queue worker.
