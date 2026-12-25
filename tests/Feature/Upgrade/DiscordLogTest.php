<?php

namespace Tests\Feature\Upgrade;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class DiscordLogTest extends TestCase
{
  /** @test */
  public function the_discord_channel_formats_a_record(): void
  {
    $requests = [];
    $stack = HandlerStack::create(new MockHandler([new Response(204), new Response(204)]));
    $stack->push(Middleware::history($requests));
    $this->app->instance(Client::class, new Client(['handler' => $stack]));
    config(['logging.channels.discord.url' => 'https://discord.invalid/webhook']);

    Log::channel('discord')->error('Something broke', ['user' => 7, 'exception' => new \RuntimeException('boom')]);

    $this->assertNotEmpty($requests);
    $payload = json_decode((string) $requests[0]['request']->getBody(), true);
    $this->assertStringContainsString('.ERROR', $payload['embeds'][0]['title']);
    $this->assertStringContainsString('Something broke', $payload['embeds'][0]['description']);
    $this->assertSame(0xf44336, $payload['embeds'][0]['color']);
    $this->assertStringContainsString('"user": 7', $payload['embeds'][1]['description']);
  }
}
