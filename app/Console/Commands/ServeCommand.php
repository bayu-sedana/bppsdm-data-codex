<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as LaravelServeCommand;

class ServeCommand extends LaravelServeCommand
{
    protected function serverCommand(): array
    {
        $command = parent::serverCommand();
        array_splice($command, 1, 0, [
            '-d', 'upload_max_filesize=64M',
            '-d', 'post_max_size=80M',
        ]);

        return $command;
    }
}
