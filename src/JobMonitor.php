<?php

namespace xpbl4\queue;

use yii\helpers\StringHelper;
use xpbl4\queue\models\QueueJob;
use yii\base\Behavior;
use yii\queue\ExecEvent;
use yii\queue\PushEvent;
use yii\queue\Queue;

/**
 * Logs the jobs of a queue to the table `queue_job`: status, attempts, errors.
 * Attach it to the queue component:
 *
 * ```php
 * 'queue' => [
 *     'class' => \yii\queue\db\Queue::class,
 *     'as monitor' => \xpbl4\queue\JobMonitor::class,
 * ],
 * ```
 *
 * Without the table (migration `@xpbl4/queue/migrations`) the queue works and nothing is logged.
 *
 * @property Queue $owner
 */
class JobMonitor extends Behavior
{
	/** @var bool|null */
	private $_available;

	/**
	 * {@inheritdoc}
	 */
	public function events()
	{
		return [
			Queue::EVENT_AFTER_PUSH => 'afterPush',
			Queue::EVENT_BEFORE_EXEC => 'beforeExec',
			Queue::EVENT_AFTER_EXEC => 'afterExec',
			Queue::EVENT_AFTER_ERROR => 'afterError',
		];
	}

	/**
	 * A readable title of a job: its `getTitle()` when it has one, otherwise the short name of its class.
	 * @param object $job
	 * @return string
	 */
	public static function title($job)
	{
		$title = method_exists($job, 'getTitle') ? (string)$job->getTitle() : '';

		return mb_substr($title !== '' ? $title : StringHelper::basename(get_class($job)), 0, 255);
	}

	/**
	 * @param PushEvent $event
	 */
	public function afterPush($event)
	{
		if (!$this->isAvailable() || $event->id === null) return;

		$model = new QueueJob([
			'message_id' => (string)$event->id,
			'job_class' => get_class($event->job),
			'title' => static::title($event->job),
			'job' => $this->owner->serializer->serialize($event->job),
			'status' => QueueJob::STATUS_WAITING,
			'ttr' => $event->ttr,
			'delay' => $event->delay,
			'pushed_at' => time(),
		]);
		$model->save(false);
	}

	/**
	 * @param ExecEvent $event
	 */
	public function beforeExec($event)
	{
		if (($model = $this->findJob($event)) === null) return;

		$model->setAttributes(['status' => QueueJob::STATUS_RUNNING, 'attempt' => $event->attempt, 'started_at' => time(), 'finished_at' => null], false);
		$model->save(false);
	}

	/**
	 * @param ExecEvent $event
	 */
	public function afterExec($event)
	{
		if (($model = $this->findJob($event)) === null) return;

		$model->setAttributes(['status' => QueueJob::STATUS_DONE, 'finished_at' => time()], false);
		$model->save(false);
	}

	/**
	 * @param ExecEvent $event
	 */
	public function afterError($event)
	{
		if (($model = $this->findJob($event)) === null) return;

		$model->setAttributes([
			'status' => $event->retry ? QueueJob::STATUS_WAITING : QueueJob::STATUS_FAILED,
			'attempt' => $event->attempt,
			'error' => (string)$event->error,
			'finished_at' => time(),
		], false);
		$model->save(false);
	}

	/**
	 * The log row of the executed message; a message pushed before the log existed gets one.
	 * @param ExecEvent $event
	 * @return QueueJob|null
	 */
	protected function findJob($event)
	{
		if (!$this->isAvailable()) return null;

		$model = QueueJob::find()->where(['message_id' => (string)$event->id])->orderBy(['id' => SORT_DESC])->one();
		if ($model === null && $event->job !== null) {
			$model = new QueueJob([
				'message_id' => (string)$event->id,
				'job_class' => get_class($event->job),
				'title' => static::title($event->job),
				'job' => $this->owner->serializer->serialize($event->job),
				'status' => QueueJob::STATUS_WAITING,
				'ttr' => $event->ttr,
				'pushed_at' => time(),
			]);
		}

		return $model;
	}

	/**
	 * @return bool
	 */
	protected function isAvailable()
	{
		if ($this->_available === null) $this->_available = QueueJob::isAvailable();

		return $this->_available;
	}
}
