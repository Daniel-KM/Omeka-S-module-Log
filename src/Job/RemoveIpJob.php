<?php declare(strict_types=1);

namespace Log\Job;

use Omeka\Job\AbstractJob;

/**
 * Remove the ip address from the context of the logs older than x days.
 */
class RemoveIpJob extends AbstractJob
{
    const BATCH_SIZE = 10000;

    public function perform(): void
    {
        $days = (int) $this->getArg('days', 0);
        if ($days <= 0) {
            return;
        }

        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = $this->getServiceLocator()->get('Omeka\Connection');
        $logger = $this->getServiceLocator()->get('Omeka\Logger');

        $date = date('Y-m-d H:i:s', time() - $days * 86400);

        // Small batches to avoid to lock the table for a long time.
        $total = 0;
        do {
            $updated = (int) $connection->executeStatement(
                <<<'SQL'
                    UPDATE `log`
                    SET `context` = JSON_REMOVE(`context`, '$.ip')
                    WHERE `created` < :date
                        AND `context` LIKE '%"ip":%'
                        AND JSON_VALID(`context`)
                    LIMIT :limit
                    SQL,
                ['date' => $date, 'limit' => self::BATCH_SIZE],
                ['date' => \Doctrine\DBAL\ParameterType::STRING, 'limit' => \Doctrine\DBAL\ParameterType::INTEGER]
            );
            $total += $updated;
        } while ($updated === self::BATCH_SIZE && !$this->shouldStop());

        $logger->info(
            'The ip address was removed from {count} logs older than {date}.', // @translate
            ['count' => $total, 'date' => $date]
        );
    }
}
