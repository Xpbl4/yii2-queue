<?php

namespace xpbl4\queue;

use Yii;

/**
 * Admin screens of the queue: the job log (add a console command, retry, cancel) and the schedule (run now, pause).
 *
 * ```php
 * 'modules' => [
 *     'queue' => [
 *         'class' => \xpbl4\queue\Module::class,
 *         'roles' => ['admin'],
 *         'commands' => ['app/runtime-clean' => 'Clean runtime'],
 *     ],
 * ],
 * ```
 */
class Module extends \yii\base\Module
{
	/** @var string id of the queue component */
	public $queue = 'queue';

	/** @var string id of the scheduler component */
	public $scheduler = 'scheduler';

	/** @var array [route => label] console commands that may be put to the queue from the job log; none by default */
	public $commands = [];

	/** @var array roles allowed to use the screens */
	public $roles = ['@'];

	/** @var string */
	public $defaultRoute = 'job';

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();

		$i18n = Yii::$app->getI18n();
		if (!isset($i18n->translations['xpbl4/queue'])) {
			$i18n->translations['xpbl4/queue'] = [
				'class' => \yii\i18n\PhpMessageSource::class,
				'sourceLanguage' => 'en-US',
				'basePath' => '@xpbl4/queue/messages',
			];
		}
	}
}
