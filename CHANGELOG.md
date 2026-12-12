# Change Log

## 1.0.0

- Job log (`JobMonitor`), scheduler (`Scheduler`, `yii schedule/run`) and admin screens (`Module`).
- Pause and resume a scheduled job (`Scheduler::pause()`, `resume()`, `'paused' => true` in the configuration).
- `jobs\CommandJob` runs a console command in the queue worker.
