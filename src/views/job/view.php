<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model xpbl4\queue\models\QueueJob */

$this->title = Yii::t('xpbl4/queue', 'Job').' #'.$model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('xpbl4/queue', 'Jobs'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="panel panel-default queue-job-view">
	<div class="panel-body">
		<?php if ($model->canRetry()) echo Html::a(Yii::t('xpbl4/queue', 'Retry'), ['retry', 'id' => $model->id], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
		<?php if ($model->canCancel()) echo Html::a(Yii::t('xpbl4/queue', 'Cancel'), ['cancel', 'id' => $model->id], ['class' => 'btn btn-default', 'data-method' => 'post']) ?>
	</div>
	<?= DetailView::widget([
		'model' => $model,
		'attributes' => [
			'title',
			['attribute' => 'status', 'value' => $model->statusLabel],
			['attribute' => 'error', 'format' => 'raw', 'visible' => $model->error !== null, 'value' => function ($model) {
				list($message, $trace) = $model->errorParts;
				return Html::tag('div', Html::encode($message), ['class' => 'text-danger'])
					.($trace === null ? '' : Html::tag('details', Html::tag('summary', Yii::t('xpbl4/queue', 'Stack trace')).Html::tag('pre', Html::encode($trace))));
			}],
			['attribute' => 'schedule', 'visible' => $model->schedule !== null],
			'pushed_at:datetime',
			['attribute' => 'started_at', 'format' => 'datetime', 'visible' => $model->started_at !== null],
			['attribute' => 'finished_at', 'format' => 'datetime', 'visible' => $model->finished_at !== null],
			['attribute' => 'attempt', 'visible' => $model->attempt > 1],
		],
	]) ?>
</div>
