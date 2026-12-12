# Change Log

## 1.0.3

- Job log: a readable title of the job (`title` column, migration `m261212_200000_queue_job_title`): `getTitle()` of the job, e.g. the console command of `CommandJob`, otherwise the short class name. The list and the filter use it instead of the class.
- Job view: no queue message id, TTR or delay; empty fields are hidden; the error message is shown and the stack trace is folded.
- Schedule: the job column shows the job title.

## 1.0.2

- Job log: put a console command from `Module::$commands` to the queue, with parameters and a delay (`models\CommandForm`).

## 1.0.1

- Job log search: filters by attempts and by pushed, started and finished date (one date or a range "<from> - <to>").
- Schedule: filters (name, schedule, job, active or paused, last run date) and sorting (`models\ScheduleSearch`).

## 1.0.0

- Job log (`JobMonitor`), scheduler (`Scheduler`, `yii schedule/run`) and admin screens (`Module`).
- Pause and resume a scheduled job (`Scheduler::pause()`, `resume()`, `'paused' => true` in the configuration).
- `jobs\CommandJob` runs a console command in the queue worker.
