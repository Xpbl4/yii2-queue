<?php

use yii\db\Migration;

/**
 * A readable title of the job for the job log, e.g. the console command of a CommandJob.
 */
class m261212_200000_queue_job_title extends Migration
{
	public function safeUp()
	{
		$this->addColumn('{{%queue_job}}', 'title', $this->string(255)->after('job_class'));
	}

	public function safeDown()
	{
		$this->dropColumn('{{%queue_job}}', 'title');
	}
}
