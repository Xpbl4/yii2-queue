<?php

namespace xpbl4\queue\console;

use xpbl4\queue\Scheduler;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\di\Instance;

/**
 * Pushes scheduled jobs to the queue. Add to the console controllerMap:
 *
 * ```php
 * 'schedule' => \xpbl4\queue\console\ScheduleController::class,
 * ```
 *
 * and run `yii schedule/run` every minute from cron.
 */
class ScheduleController extends Controller
{
	/** @var Scheduler|array|string */
	public $scheduler = 'scheduler';

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		$this->scheduler = Instance::ensure($this->scheduler, Scheduler::class);
	}

	/**
	 * Pushes the jobs that are due now.
	 * @return int
	 */
	public function actionRun()
	{
		foreach ($this->scheduler->run() as $name => $id) $this->stdout("$name: $id\n");

		return ExitCode::OK;
	}

	/**
	 * Pushes a scheduled job now.
	 * @param string $name
	 * @return int
	 */
	public function actionPush($name)
	{
		$this->stdout($this->scheduler->push($name)."\n");

		return ExitCode::OK;
	}
}
