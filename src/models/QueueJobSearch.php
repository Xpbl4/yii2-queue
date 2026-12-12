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
			[['id', 'status'], 'integer'],
			[['message_id', 'job_class', 'schedule'], 'safe'],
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

		$query->andFilterWhere(['id' => $this->id, 'status' => $this->status, 'message_id' => $this->message_id, 'schedule' => $this->schedule])
			->andFilterWhere(['like', 'job_class', $this->job_class]);

		return $dataProvider;
	}
}
