<?php

use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ArrayDataProvider */
/* @var $canPause bool */
/* @var $searchModel xpbl4\queue\models\ScheduleSearch */

$this->title = Yii::t('xpbl4/queue', 'Schedule');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="panel panel-default queue-schedule-index">
	<?= GridView::widget([
		'dataProvider' => $dataProvider,
		'filterModel' => $searchModel,
		'options' => ['class' => 'grid-view table-responsive'],
		'tableOptions' => ['class' => 'table table-striped table-hover'],
		'columns' => [
			[
				'class' => ActionColumn::class,
				'template' => '{run} {pause}',
				'visibleButtons' => ['pause' => $canPause],
				'contentOptions' => ['style' => 'white-space: nowrap;'],
				'buttons' => [
					'run' => function ($url, $model) {
						return Html::a(Yii::t('xpbl4/queue', 'Run now'), ['run', 'name' => $model['name']], ['class' => 'btn btn-default btn-xs', 'data-method' => 'post']);
					},
					'pause' => function ($url, $model) {
						return $model['paused'] === null
							? Html::a(Yii::t('xpbl4/queue', 'Pause'), ['pause', 'name' => $model['name']], ['class' => 'btn btn-default btn-xs', 'data-method' => 'post'])
							: Html::a(Yii::t('xpbl4/queue', 'Resume'), ['resume', 'name' => $model['name']], ['class' => 'btn btn-warning btn-xs', 'data-method' => 'post']);
					},
				],
			],
			'name',
			'schedule',
			'job',
			[
				'attribute' => 'next',
				'label' => Yii::t('xpbl4/queue', 'Next Run'),
				'filter' => Html::activeDropDownList($searchModel, 'state', \xpbl4\queue\models\ScheduleSearch::stateLabels(), ['class' => 'form-control', 'prompt' => '']),
				'value' => function ($model) {
					if ($model['paused'] === null) return Yii::$app->formatter->asDatetime($model['next']);

					return $model['paused'] === true ? Yii::t('xpbl4/queue', 'Paused') : Yii::t('xpbl4/queue', 'Paused since {date}', ['date' => Yii::$app->formatter->asDatetime($model['paused'])]);
				},
			],
			[
				'attribute' => 'last',
				'label' => Yii::t('xpbl4/queue', 'Last Run'),
				'format' => 'raw',
				'value' => function ($model) {
					$job = $model['last'];

					return $job === null ? null : Html::a(Yii::$app->formatter->asDatetime($job->pushed_at).' ('.$job->statusLabel.')', ['job/view', 'id' => $job->id]);
				},
			],
		],
	]) ?>
</div>
