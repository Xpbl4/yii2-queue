<?php

namespace xpbl4\queue\controllers;

use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * @property \xpbl4\queue\Module $module
 */
abstract class Controller extends \yii\web\Controller
{
	/** @var array actions that change the queue */
	protected $postActions = [];

	/**
	 * {@inheritdoc}
	 */
	public function behaviors()
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [['allow' => true, 'roles' => $this->module->roles]],
			],
			'verbs' => [
				'class' => VerbFilter::class,
				'actions' => array_fill_keys($this->postActions, ['POST']),
			],
		];
	}
}
