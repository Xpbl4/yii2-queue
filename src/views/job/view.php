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
			'id',
			'message_id',
			'job_class',
			'schedule',
			['attribute' => 'status', 'value' => $model->statusLabel],
			'attempt',
			'ttr',
			'delay',
			'pushed_at:datetime',
			'started_at:datetime',
			'finished_at:datetime',
			['attribute' => 'error', 'format' => 'raw', 'value' => $model->error === null ? null : Html::tag('pre', Html::encode($model->error))],
		],
	]) ?>
</div>
