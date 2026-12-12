<?php

namespace xpbl4\queue\jobs;

use Yii;
use yii\base\BaseObject;
use yii\base\InvalidConfigException;
use yii\queue\JobInterface;

/**
 * Runs a console command in the queue worker, for example a command that was run by cron:
 *
 * ```php
 * 'runtime-clean' => ['schedule' => '30 4 * * *', 'job' => ['class' => CommandJob::class, 'route' => 'app/runtime-clean']],
 * ```
 */
class CommandJob extends BaseObject implements JobInterface
{
	/** @var string route of the console command */
	public $route;

	/** @var array parameters of the command */
	public $params = [];

	/**
	 * @return string the command as it is typed in the console: `app/runtime-clean arg --option=value`
	 */
	public function getTitle()
	{
		$parts = [$this->route];
		foreach ((array)$this->params as $key => $value) {
			$value = $value === true ? '' : (string)$value;
			if (preg_match('/\s/', $value)) $value = '"'.$value.'"';
			$parts[] = is_int($key) ? $value : '--'.$key.($value === '' ? '' : '='.$value);
		}

		return implode(' ', $parts);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute($queue)
	{
		if (!Yii::$app instanceof \yii\console\Application) {
			throw new InvalidConfigException('CommandJob runs only in a console queue worker.');
		}

		return Yii::$app->runAction($this->route, $this->params);
	}
}
