<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

class ProcCommandRunner implements CommandRunner
{
    public function __construct(private int $timeout = 120)
    {
    }

    public function run(array $command): CommandResult
    {
        $process = @proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

        if (! is_resource($process)) {
            return new CommandResult(127, '', 'Could not start ' . $command[0]);
        }

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $start = time();
        // Before PHP 8.3, proc_close() returns -1 once proc_get_status() has seen the process end :
        // the real exit code is only available from that first status call.
        $exitCode = -1;

        while (true) {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);

            $status = proc_get_status($process);

            if (! $status['running']) {
                $exitCode = $status['exitcode'];

                break;
            }

            if (time() - $start > $this->timeout) {
                proc_terminate($process);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);

                return new CommandResult(124, $stdout, 'Timeout after ' . $this->timeout . 's');
            }

            usleep(50000);
        }

        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $closeCode = proc_close($process);

        return new CommandResult($exitCode !== -1 ? $exitCode : $closeCode, $stdout, $stderr);
    }
}
