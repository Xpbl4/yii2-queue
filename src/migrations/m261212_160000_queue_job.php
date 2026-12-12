<?php

use yii\db\Migration;

/**
 * The job log of xpbl4\queue\JobMonitor.
 */
class m261212_160000_queue_job extends Migration
{
	public function safeUp()
	{
		$this->createTable('{{%queue_job}}', [
			'id' => $this->primaryKey(),
			'message_id' => $this->string(64)->notNull(),
			'job_class' => $this->string(255)->notNull(),
			'job' => $this->db->driverName === 'mysql' ? 'LONGBLOB NOT NULL' : $this->binary()->notNull(),
			'schedule' => $this->string(64),
			'status' => $this->smallInteger()->notNull(),
			'attempt' => $this->integer()->notNull()->defaultValue(0),
			'ttr' => $this->integer(),
			'delay' => $this->integer(),
			'error' => $this->text(),
			'pushed_at' => $this->integer()->notNull(),
			'started_at' => $this->integer(),
			'finished_at' => $this->integer(),
		]);
		$this->createIndex('idx-queue_job-message_id', '{{%queue_job}}', 'message_id');
		$this->createIndex('idx-queue_job-status', '{{%queue_job}}', 'status');
		$this->createIndex('idx-queue_job-schedule', '{{%queue_job}}', ['schedule', 'id']);
	}

	public function safeDown()
	{
		$this->dropTable('{{%queue_job}}');
	}
}
