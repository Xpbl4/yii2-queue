<?php

namespace xpbl4\queue\controllers;

use xpbl4\queue\models\CommandForm;
use xpbl4\queue\models\QueueJob;
use xpbl4\queue\models\QueueJobSearch;
use Yii;
use yii\di\Instance;
use yii\queue\Queue;
use yii\web\NotFoundHttpException;

/**
 * The job log.
 */
class JobController extends Controller
{
	protected $postActions = ['retry', 'cancel'];

	/**
	 * @return string
	 */
	public function actionIndex()
	{
		$searchModel = new QueueJobSearch();

		return $this->render('index', [
			'searchModel' => $searchModel,
			'dataProvider' => $searchModel->search(Yii::$app->request->queryParams),
		]);
	}

	/**
	 * Puts a console command from [[\xpbl4\queue\Module::$commands]] to the queue.
	 * @return string|\yii\web\Response
	 * @throws NotFoundHttpException when no command is configured
	 */
	public function actionCreate()
	{
		if (empty($this->module->commands)) throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));

		$model = new CommandForm(['commands' => $this->module->commands]);
		if ($model->load(Yii::$app->request->post()) && $model->validate()) {
			$id = $this->getQueue()->delay((int)$model->delay * 60)->push($model->getJob());
			$job = QueueJob::isAvailable() ? QueueJob::find()->select('id')->where(['message_id' => (string)$id])->orderBy(['id' => SORT_DESC])->scalar() : null;

			return $job ? $this->redirect(['view', 'id' => $job]) : $this->redirect(['index']);
		}

		return $this->render('create', ['model' => $model]);
	}

	/**
	 * @param int $id
	 * @return string
	 */
	public function actionView($id)
	{
		return $this->render('view', ['model' => $this->findModel($id)]);
	}

	/**
	 * Pushes a failed or cancelled job again; the new job gets its own log row.
	 * @param int $id
	 * @return \yii\web\Response
	 */
	public function actionRetry($id)
	{
		$model = $this->findModel($id);
		if (!$model->canRetry()) return $this->redirect(['view', 'id' => $model->id]);

		$queue = $this->getQueue();
		$newId = $queue->push($queue->serializer->unserialize($model->job));
		if ($newId !== null && $model->schedule !== null) {
			QueueJob::updateAll(['schedule' => $model->schedule], ['message_id' => (string)$newId, 'schedule' => null]);
		}
		$retry = QueueJob::find()->select('id')->where(['message_id' => (string)$newId])->orderBy(['id' => SORT_DESC])->scalar();

		return $this->redirect(['view', 'id' => $retry ?: $model->id]);
	}

	/**
	 * Removes a waiting job from the queue.
	 * @param int $id
	 * @return \yii\web\Response
	 */
	public function actionCancel($id)
	{
		$model = $this->findModel($id);
		$queue = $this->getQueue();
		if ($model->canCancel() && method_exists($queue, 'remove') && $queue->remove($model->message_id)) {
			$model->status = QueueJob::STATUS_CANCELLED;
			$model->finished_at = time();
			$model->save(false);
		}

		return $this->redirect(['view', 'id' => $model->id]);
	}

	/**
	 * @return Queue
	 */
	protected function getQueue()
	{
		return Instance::ensure($this->module->queue, Queue::class);
	}

	/**
	 * @param int $id
	 * @return QueueJob
	 * @throws NotFoundHttpException
	 */
	protected function findModel($id)
	{
		if (($model = QueueJob::findOne($id)) !== null) return $model;

		throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
	}
}
