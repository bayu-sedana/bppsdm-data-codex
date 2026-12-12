<?php

namespace Tests\Feature;

use App\Console\Commands\ServeCommand;
use Illuminate\Support\Facades\Artisan;
use ReflectionMethod;
use Symfony\Component\Console\Input\ArrayInput;
use Tests\TestCase;

class DevelopmentServeCommandTest extends TestCase
{
    public function test_artisan_serve_passes_upload_limits_to_the_web_process(): void
    {
        $command = Artisan::all()['serve'];
        $this->assertInstanceOf(ServeCommand::class, $command);
        $command->setInput(new ArrayInput([], $command->getDefinition()));
        $arguments = (new ReflectionMethod($command, 'serverCommand'))->invoke($command);

        $this->assertSame(['-d', 'upload_max_filesize=64M', '-d', 'post_max_size=80M', '-S'], array_slice($arguments, 1, 5));
        $this->assertSame('127.0.0.1:8000', $arguments[6]);
        $this->assertFileExists($arguments[7]);
    }
}
