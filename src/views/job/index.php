<?php

use xpbl4\queue\models\QueueJob;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel xpbl4\queue\models\QueueJobSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('xpbl4/queue', 'Jobs');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="panel panel-default queue-job-index">
	<?php if (!empty($this->context->module->commands)): ?>
		<div class="panel-body"><?= Html::a(Yii::t('xpbl4/queue', 'Create'), ['create'], ['class' => 'btn btn-success']) ?></div>
	<?php endif; ?>
	<?= GridView::widget([
		'dataProvider' => $dataProvider,
		'filterModel' => $searchModel,
		'options' => ['class' => 'grid-view table-responsive'],
		'tableOptions' => ['class' => 'table table-striped table-hover'],
		'columns' => [
			['class' => ActionColumn::class, 'template' => '{view}'],
			'id',
			'job_class',
			'schedule',
			['attribute' => 'status', 'value' => 'statusLabel', 'filter' => QueueJob::statusLabels()],
			'attempt',
			'pushed_at:datetime',
			'started_at:datetime',
			'finished_at:datetime',
		],
	]) ?>
</div>
