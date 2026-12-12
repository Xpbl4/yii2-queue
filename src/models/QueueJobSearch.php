<?php

namespace xpbl4\queue\models;

use yii\data\ActiveDataProvider;

/**
 * Search in the job log.
 */
class QueueJobSearch extends QueueJob
{
	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['id', 'status', 'attempt'], 'integer'],
			[['message_id', 'job_class', 'schedule'], 'safe'],
			[['pushed_at', 'started_at', 'finished_at'], 'validateDate'],
		];
	}

	/**
	 * @param array $params
	 * @return ActiveDataProvider
	 */
	public function search($params)
	{
		$query = QueueJob::find()->select(['id', 'message_id', 'job_class', 'schedule', 'status', 'attempt', 'pushed_at', 'started_at', 'finished_at']);
		$dataProvider = new ActiveDataProvider([
			'query' => $query,
			'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
		]);

		if (!($this->load($params) && $this->validate())) return $dataProvider;

		$query->andFilterWhere(['id' => $this->id, 'status' => $this->status, 'attempt' => $this->attempt, 'message_id' => $this->message_id, 'schedule' => $this->schedule])
			->andFilterWhere(['like', 'job_class', $this->job_class]);
		foreach (['pushed_at', 'started_at', 'finished_at'] as $attribute) {
			if (($range = static::dateRange($this->$attribute)) !== null) $query->andWhere(['between', $attribute, $range[0], $range[1]]);
		}

		return $dataProvider;
	}

	/**
	 * A date filter is one date or a range "<from> - <to>".
	 * @param string $attribute
	 */
	public function validateDate($attribute)
	{
		if (static::dateRange($this->$attribute) === false) {
			$this->addError($attribute, \Yii::t('yii', 'The format of {attribute} is invalid.', ['attribute' => $this->getAttributeLabel($attribute)]));
		}
	}

	/**
	 * @param string|null $value one date or a range "<from> - <to>"
	 * @return array|false|null [from, to] timestamps of whole days, false for an invalid value, null for no filter
	 */
	public static function dateRange($value)
	{
		if ($value === null || trim($value) === '') return null;

		$dates = array_map('trim', explode(' - ', $value, 2));
		$from = strtotime($dates[0]);
		$to = strtotime(isset($dates[1]) ? $dates[1] : $dates[0]);
		if ($from === false || $to === false) return false;

		return [strtotime('today', $from), strtotime('tomorrow', $to) - 1];
	}
}
