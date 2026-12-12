<?php

namespace xpbl4\queue\models;

use xpbl4\queue\Scheduler;
use Yii;
use yii\base\Model;
use yii\data\ArrayDataProvider;

/**
 * Search in the scheduled jobs of a [[Scheduler]].
 */
class ScheduleSearch extends Model
{
	const STATE_ACTIVE = 1;
	const STATE_PAUSED = 2;

	public $name;
	public $schedule;
	public $job;
	public $state;
	public $last;

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['name', 'schedule', 'job'], 'string'],
			[['state'], 'in', 'range' => array_keys(static::stateLabels())],
			[['last'], 'validateDate'],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'name' => Yii::t('xpbl4/queue', 'Name'),
			'schedule' => Yii::t('xpbl4/queue', 'Schedule'),
			'job' => Yii::t('xpbl4/queue', 'Job'),
			'state' => Yii::t('xpbl4/queue', 'Next Run'),
			'last' => Yii::t('xpbl4/queue', 'Last Run'),
		];
	}

	/**
	 * @return array [state => label]
	 */
	public static function stateLabels()
	{
		return [
			self::STATE_ACTIVE => Yii::t('xpbl4/queue', 'Active'),
			self::STATE_PAUSED => Yii::t('xpbl4/queue', 'Paused'),
		];
	}

	/**
	 * @param Scheduler $scheduler
	 * @param array $params
	 * @return ArrayDataProvider
	 */
	public function search(Scheduler $scheduler, $params)
	{
		$paused = $scheduler->getPaused();
		$models = [];
		foreach ($scheduler->jobs as $name => $config) {
			$job = $config['job'];
			$models[] = [
				'name' => $name,
				'schedule' => $config['schedule'],
				'job' => is_array($job) ? ($job['class'] ?? '').(isset($job['route']) ? ' '.$job['route'] : '') : (is_string($job) ? $job : get_class($job)),
				'next' => $scheduler->getNextRun($name),
				'last' => $scheduler->getLastJob($name),
				'paused' => $paused[$name] ?? null,
			];
		}

		if ($this->load($params) && $this->validate()) {
			$range = QueueJobSearch::dateRange($this->last);
			$models = array_values(array_filter($models, function ($model) use ($range) {
				foreach (['name', 'schedule', 'job'] as $attribute) {
					if ((string)$this->$attribute !== '' && stripos($model[$attribute], $this->$attribute) === false) return false;
				}
				if ($this->state == self::STATE_ACTIVE && $model['paused'] !== null) return false;
				if ($this->state == self::STATE_PAUSED && $model['paused'] === null) return false;
				if ($range) {
					if ($model['last'] === null || $model['last']->pushed_at < $range[0] || $model['last']->pushed_at > $range[1]) return false;
				}

				return true;
			}));
		}

		return new ArrayDataProvider([
			'allModels' => $models,
			'key' => 'name',
			'pagination' => false,
			'sort' => ['attributes' => ['name', 'schedule', 'job', 'next']],
		]);
	}

	/**
	 * A date filter is one date or a range "<from> - <to>".
	 * @param string $attribute
	 */
	public function validateDate($attribute)
	{
		if (QueueJobSearch::dateRange($this->$attribute) === false) {
			$this->addError($attribute, Yii::t('yii', 'The format of {attribute} is invalid.', ['attribute' => $this->getAttributeLabel($attribute)]));
		}
	}
}
