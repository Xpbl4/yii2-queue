<?php

namespace xpbl4\queue\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * A job pushed to the queue, as logged by [[\xpbl4\queue\JobMonitor]].
 *
 * @property int $id
 * @property string $message_id id of the message in the queue
 * @property string $job_class
 * @property string|null $title readable title, see JobMonitor::title()
 * @property string $job the serialized job
 * @property string|null $schedule name of the scheduled job that pushed it
 * @property int $status
 * @property int $attempt
 * @property int|null $ttr
 * @property int|null $delay
 * @property string|null $error
 * @property int $pushed_at
 * @property int|null $started_at
 * @property int|null $finished_at
 */
class QueueJob extends ActiveRecord
{
	const STATUS_WAITING = 1;
	const STATUS_RUNNING = 2;
	const STATUS_DONE = 3;
	const STATUS_FAILED = 4;
	const STATUS_CANCELLED = 5;

	/**
	 * {@inheritdoc}
	 */
	public static function tableName()
	{
		return '{{%queue_job}}';
	}

	/**
	 * @return bool whether the log table exists; without it the queue works without the log
	 */
	public static function isAvailable()
	{
		return static::getDb()->getTableSchema(static::tableName()) !== null;
	}

	/**
	 * @return array [status => label]
	 */
	public static function statusLabels()
	{
		return [
			self::STATUS_WAITING => Yii::t('xpbl4/queue', 'Waiting'),
			self::STATUS_RUNNING => Yii::t('xpbl4/queue', 'Running'),
			self::STATUS_DONE => Yii::t('xpbl4/queue', 'Done'),
			self::STATUS_FAILED => Yii::t('xpbl4/queue', 'Failed'),
			self::STATUS_CANCELLED => Yii::t('xpbl4/queue', 'Cancelled'),
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'id' => Yii::t('xpbl4/queue', 'ID'),
			'message_id' => Yii::t('xpbl4/queue', 'Message'),
			'job_class' => Yii::t('xpbl4/queue', 'Job class'),
			'title' => Yii::t('xpbl4/queue', 'Job'),
			'schedule' => Yii::t('xpbl4/queue', 'Schedule'),
			'status' => Yii::t('xpbl4/queue', 'Status'),
			'attempt' => Yii::t('xpbl4/queue', 'Attempts'),
			'ttr' => Yii::t('xpbl4/queue', 'Time to Run'),
			'delay' => Yii::t('xpbl4/queue', 'Delay'),
			'error' => Yii::t('xpbl4/queue', 'Error'),
			'pushed_at' => Yii::t('xpbl4/queue', 'Pushed'),
			'started_at' => Yii::t('xpbl4/queue', 'Started'),
			'finished_at' => Yii::t('xpbl4/queue', 'Finished'),
		];
	}

	/**
	 * @return string
	 */
	public function getStatusLabel()
	{
		return static::statusLabels()[$this->status] ?? (string)$this->status;
	}

	/**
	 * @return bool whether the job can be pushed again
	 */
	public function canRetry()
	{
		return in_array($this->status, [self::STATUS_FAILED, self::STATUS_CANCELLED]);
	}

	/**
	 * @return bool whether the job can be removed from the queue
	 */
	public function canCancel()
	{
		return $this->status == self::STATUS_WAITING;
	}

	/**
	 * @return array [message, trace] of the error: what went wrong, and where in the code (for a developer)
	 */
	public function getErrorParts()
	{
		$parts = preg_split('/\R\s*Stack trace:\R/', (string)$this->error, 2);

		return [trim($parts[0]), isset($parts[1]) ? trim($parts[1]) : null];
	}
}
