<?php

namespace Mapo89\LaravelSevdeskApi\Tests\Unit;

use Mapo89\LaravelSevdeskApi\Facades\SevdeskApi;
use Mapo89\LaravelSevdeskApi\Tests\TestCase;
use Mockery;

class ConsoleCommandsTest extends TestCase
{
    public function test_user_command_reads_the_token_from_package_config(): void
    {
        config(['sevdesk-api.api_token' => 'test-token']);
        $api = Mockery::mock();
        $api->shouldReceive('make->user->all')->andReturn(collect());
        SevdeskApi::swap($api);

        $this->artisan('sevdesk:user')
            ->expectsOutput('No user found.')
            ->assertSuccessful();
    }

    public function test_version_command_reads_the_token_from_package_config(): void
    {
        config(['sevdesk-api.api_token' => 'test-token']);
        $api = Mockery::mock();
        $api->shouldReceive('make->tools->version')->andReturn(['version' => '2.0']);
        SevdeskApi::swap($api);

        $this->artisan('sevdesk:version')
            ->expectsOutput('Your sevdesk api version is: 2.0')
            ->assertSuccessful();
    }
}
