<?php

namespace Tests\Feature\Jobs;

use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\EmailDeliveryLog;
use App\Domains\Email\Models\PortalApp;
use App\Jobs\SendEmailJob;
use Tests\TestCase;

class SendEmailJobTest extends TestCase
{
  /** @test */
  public function it_sends_with_the_requested_recipients_and_subject()
  {
    $app = PortalApp::create(['name' => 'Mailer', 'status' => PortalApp::STATUS_ACTIVE]);
    [$key] = ApiKey::issue($app);
    $payload = [
      'to' => ['to@example.com'],
      'cc' => ['cc@example.com'],
      'bcc' => ['bcc@example.com'],
      'reply_to' => 'reply@example.com',
      'subject' => 'Hello',
      'body' => 'Body',
    ];
    $log = EmailDeliveryLog::create([
      'portal_app_id' => $app->id,
      'api_key_id' => $key->id,
      'from' => 'from@example.com',
      'to' => $payload['to'],
      'subject' => $payload['subject'],
      'status' => EmailDeliveryLog::STATUS_QUEUED,
    ]);

    (new SendEmailJob($log->id, $payload))->handle();

    // The mail library (Swift here, Symfony from Laravel 9) is touched only below.
    $messages = app('mailer')->getSwiftMailer()->getTransport()->messages();
    $this->assertCount(1, $messages);
    $message = $messages->first();

    $this->assertSame(['to@example.com'], array_keys($message->getTo()));
    $this->assertSame(['cc@example.com'], array_keys($message->getCc()));
    $this->assertSame(['bcc@example.com'], array_keys($message->getBcc()));
    $this->assertSame(['reply@example.com'], array_keys($message->getReplyTo()));
    $this->assertSame('Hello', $message->getSubject());
    $this->assertStringContainsString('Body', $message->getBody());
    $this->assertSame(EmailDeliveryLog::STATUS_SENT, $log->fresh()->status);
  }
}
