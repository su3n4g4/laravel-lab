<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * ログを出した時点の段階を付ける。起動処理中のログと、起動後のログを見分けるためのもの。
 *
 * boot:    全Service Providerのbootが終わる前
 * http:    起動後のHTTPリクエスト処理
 * console: 起動後のArtisan Command(Queue WorkerとSchedulerを含む)
 */
class ExecutionPhaseProcessor implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        $record->extra['phase'] = match (true) {
            ! app()->isBooted() => 'boot',
            app()->runningInConsole() => 'console',
            default => 'http',
        };

        return $record;
    }
}
