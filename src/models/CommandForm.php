<?php

namespace xpbl4\queue\models;

use xpbl4\queue\jobs\CommandJob;
use Yii;
use yii\base\Model;

/**
 * Puts a console command from [[\xpbl4\queue\Module::$commands]] to the queue.
 */
class CommandForm extends Model
{
	/** @var string route of the console command */
	public $route;

	/** @var string arguments and options of the command, as on the command line: `arg1 "arg 2" --option=value` */
	public $params;

	/** @var int minutes to wait before the job runs */
	public $delay;

	/** @var array [route => label] the commands that may be queued */
	public $commands = [];

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['route'], 'required'],
			[['route'], 'in', 'range' => array_keys($this->commands)],
			[['params'], 'string', 'max' => 1024],
			[['delay'], 'integer', 'min' => 0],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'route' => Yii::t('xpbl4/queue', 'Command'),
			'params' => Yii::t('xpbl4/queue', 'Parameters'),
			'delay' => Yii::t('xpbl4/queue', 'Delay (minutes)'),
		];
	}

	/**
	 * @return CommandJob
	 */
	public function getJob()
	{
		$params = [];
		foreach (str_getcsv(trim((string)$this->params), ' ') as $token) {
			if ($token === '') continue;
			if (strncmp($token, '--', 2) === 0) {
				$option = explode('=', substr($token, 2), 2);
				$params[$option[0]] = isset($option[1]) ? $option[1] : true;
			} else {
				$params[] = $token;
			}
		}

		return new CommandJob(['route' => $this->route, 'params' => $params]);
	}
}
