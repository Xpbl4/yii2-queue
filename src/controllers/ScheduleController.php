<?php

namespace xpbl4\queue\controllers;

use xpbl4\queue\models\QueueJob;
use xpbl4\queue\models\QueueSchedule;
use xpbl4\queue\models\ScheduleSearch;
use xpbl4\queue\Scheduler;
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
		$searchModel = new ScheduleSearch();

		return $this->render('index', [
			'canPause' => QueueSchedule::isAvailable(),
			'searchModel' => $searchModel,
			'dataProvider' => $searchModel->search($this->getScheduler(), \Yii::$app->request->queryParams),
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
