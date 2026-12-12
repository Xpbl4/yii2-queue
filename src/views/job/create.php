<?php

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model xpbl4\queue\models\CommandForm */

$this->title = Yii::t('xpbl4/queue', 'Create');
$this->params['breadcrumbs'][] = ['label' => Yii::t('xpbl4/queue', 'Jobs'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="panel panel-default queue-job-create">
	<div class="panel-body">
		<?php $form = ActiveForm::begin(); ?>
		<?= $form->field($model, 'route')->dropDownList($model->commands, ['prompt' => '']) ?>
		<?= $form->field($model, 'params')->textInput(['maxlength' => true]) ?>
		<?= $form->field($model, 'delay')->input('number', ['min' => 0]) ?>
		<?= Html::submitButton(Yii::t('xpbl4/queue', 'Create'), ['class' => 'btn btn-success']) ?>
		<?php ActiveForm::end(); ?>
	</div>
</div>
