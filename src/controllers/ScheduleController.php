<?php

namespace xpbl4\queue\controllers;

use xpbl4\queue\models\QueueJob;
use xpbl4\queue\models\QueueSchedule;
use xpbl4\queue\Scheduler;
use yii\data\ArrayDataProvider;
use yii\di\Instance;
use yii\web\NotFoundHttpException;

/**
 * The list of scheduled jobs.
 */
class ScheduleController extends Controller
{
	protected $postActions = ['run', 'pause', 'resume'];

	/**
	 * @return string
	 */
	public function actionIndex()
	{
		$scheduler = $this->getScheduler();
		$models = [];
		$paused = $scheduler->getPaused();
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

		return $this->render('index', [
			'canPause' => QueueSchedule::isAvailable(),
			'dataProvider' => new ArrayDataProvider(['allModels' => $models, 'key' => 'name', 'pagination' => false, 'sort' => false]),
		]);
	}

	/**
	 * Pushes a scheduled job now.
	 * @param string $name
	 * @return \yii\web\Response
	 */
	public function actionRun($name)
	{
		$scheduler = $this->getScheduler();
		if (!isset($scheduler->jobs[$name])) throw new NotFoundHttpException(\Yii::t('yii', 'Page not found.'));

		$id = $scheduler->push($name);
		$job = QueueJob::isAvailable() ? QueueJob::find()->select('id')->where(['message_id' => (string)$id])->orderBy(['id' => SORT_DESC])->scalar() : null;

		return $job ? $this->redirect(['job/view', 'id' => $job]) : $this->redirect(['index']);
	}

	/**
	 * Stops pushing a scheduled job until it is resumed.
	 * @param string $name
	 * @return \yii\web\Response
	 */
	public function actionPause($name)
	{
		$scheduler = $this->getScheduler();
		if (!isset($scheduler->jobs[$name])) throw new NotFoundHttpException(\Yii::t('yii', 'Page not found.'));
		$scheduler->pause($name);

		return $this->redirect(['index']);
	}

	/**
	 * @param string $name
	 * @return \yii\web\Response
	 */
	public function actionResume($name)
	{
		$scheduler = $this->getScheduler();
		if (!isset($scheduler->jobs[$name])) throw new NotFoundHttpException(\Yii::t('yii', 'Page not found.'));
		$scheduler->resume($name);

		return $this->redirect(['index']);
	}

	/**
	 * @return Scheduler
	 */
	protected function getScheduler()
	{
		return Instance::ensure($this->module->scheduler, Scheduler::class);
	}
}
