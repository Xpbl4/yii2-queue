<?php

namespace xpbl4\queue\models;

use yii\db\ActiveRecord;

/**
 * A scheduled job paused or resumed in the admin, against its configuration.
 *
 * @property string $name
 * @property bool $paused
 * @property int $updated_at
 */
class QueueSchedule extends ActiveRecord
{
	/**
	 * {@inheritdoc}
	 */
	public static function tableName()
	{
		return '{{%queue_schedule}}';
	}

	/**
	 * @return bool whether the table exists; without it a job is paused only by its configuration
	 */
	public static function isAvailable()
	{
		return static::getDb()->getTableSchema(static::tableName()) !== null;
	}
}
