<?php

namespace xpbl4\queue;

use Cron\CronExpression;
use xpbl4\queue\models\QueueJob;
use xpbl4\queue\models\QueueSchedule;
use Yii;
use yii\base\Component;
use yii\base\InvalidArgumentException;
use yii\di\Instance;
use yii\queue\Queue;

/**
 * Pushes recurring jobs to the queue on a cron schedule.
 * Run `yii schedule/run` every minute (cron) to push the jobs that are due.
 * A paused job is skipped until it is resumed. A job can start paused (`'paused' => true`);
 * pause and resume from the admin are stored in the table `queue_schedule` (migration `@xpbl4/queue/migrations`).
 *
 * ```php
 * 'scheduler' => [
 *     'class' => \xpbl4\queue\Scheduler::class,
 *     'jobs' => [
 *         'runtime-clean' => ['schedule' => '30 4 * * *', 'job' => ['class' => \app\jobs\RuntimeCleanJob::class]],
 *     ],
 * ],
 * ```
 */
class Scheduler extends Component
{
	/** @var Queue|array|string the queue the jobs are pushed to */
	public $queue = 'queue';

	/** @var array [name => ['schedule' => cron expression, 'job' => job configuration, 'paused' => false]] */
	public $jobs = [];

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		$this->queue = Instance::ensure($this->queue, Queue::class);
	}

	/**
	 * Pushes the jobs that are due at the given time; paused jobs are skipped.
	 * @param int|null $time timestamp, the current time by default
	 * @return array [name => message id]
	 */
	public function run($time = null)
	{
		$time = $time === null ? time() : $time;
		$pushed = [];
		$paused = $this->getPaused();
		foreach ($this->jobs as $name => $config) {
			if (isset($paused[$name])) continue;
			if ($this->getExpression($name)->isDue(date('Y-m-d H:i', $time))) $pushed[$name] = $this->push($name);
		}

		return $pushed;
	}

	/**
	 * Pushes a scheduled job now.
	 * @param string $name
	 * @return string|null message id
	 */
	public function push($name)
	{
		$config = $this->getConfig($name);
		$id = $this->queue->push(Yii::createObject($config['job']));
		if ($id !== null && QueueJob::isAvailable()) {
			QueueJob::updateAll(['schedule' => $name], ['message_id' => (string)$id, 'schedule' => null]);
		}

		return $id;
	}

	/**
	 * @return array [name => timestamp of the pause, or true when the job is paused by its configuration] the paused jobs
	 */
	public function getPaused()
	{
		$changes = QueueSchedule::isAvailable() ? QueueSchedule::find()->indexBy('name')->all() : [];
		$paused = [];
		foreach ($this->jobs as $name => $config) {
			if (isset($changes[$name])) {
				if ($changes[$name]->paused) $paused[$name] = $changes[$name]->updated_at;
			} elseif (!empty($config['paused'])) {
				$paused[$name] = true;
			}
		}

		return $paused;
	}

	/**
	 * Stops pushing a scheduled job until it is resumed.
	 * @param string $name
	 * @return bool
	 */
	public function pause($name)
	{
		return $this->setPaused($name, true);
	}

	/**
	 * @param string $name
	 * @return bool
	 */
	public function resume($name)
	{
		return $this->setPaused($name, false);
	}

	/**
	 * Stores the state only when it differs from the configuration of the job.
	 * @param string $name
	 * @param bool $paused
	 * @return bool
	 */
	protected function setPaused($name, $paused)
	{
		$config = $this->getConfig($name);
		if (!QueueSchedule::isAvailable()) return false;

		QueueSchedule::deleteAll(['name' => $name]);
		if ($paused == !empty($config['paused'])) return true;

		return (new QueueSchedule(['name' => $name, 'paused' => $paused, 'updated_at' => time()]))->save(false);
	}

	/**
	 * @param string $name
	 * @return int timestamp of the next run
	 */
	public function getNextRun($name)
	{
		return $this->getExpression($name)->getNextRunDate()->getTimestamp();
	}

	/**
	 * @param string $name
	 * @return QueueJob|null the last job pushed by the schedule
	 */
	public function getLastJob($name)
	{
		if (!QueueJob::isAvailable()) return null;

		return QueueJob::find()->select(['id', 'status', 'pushed_at', 'finished_at'])->where(['schedule' => $name])->orderBy(['id' => SORT_DESC])->one();
	}

	/**
	 * @param string $name
	 * @return CronExpression
	 */
	protected function getExpression($name)
	{
		return new CronExpression($this->getConfig($name)['schedule']);
	}

	/**
	 * @param string $name
	 * @return array
	 */
	protected function getConfig($name)
	{
		if (!isset($this->jobs[$name]['schedule'], $this->jobs[$name]['job'])) {
			throw new InvalidArgumentException("Unknown scheduled job \"$name\".");
		}

		return $this->jobs[$name];
	}
}
