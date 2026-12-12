<?php

use yii\db\Migration;

/**
 * Scheduled jobs paused or resumed in the admin (xpbl4\queue\Scheduler):
 * a row only for a job whose state differs from its configuration.
 */
class m261212_170000_queue_schedule extends Migration
{
	public function safeUp()
	{
		$this->createTable('{{%queue_schedule}}', [
			'name' => $this->string(64)->notNull(),
			'paused' => $this->boolean()->notNull(),
			'updated_at' => $this->integer()->notNull(),
		]);
		$this->addPrimaryKey('pk-queue_schedule', '{{%queue_schedule}}', 'name');
	}

	public function safeDown()
	{
		$this->dropTable('{{%queue_schedule}}');
	}
}
