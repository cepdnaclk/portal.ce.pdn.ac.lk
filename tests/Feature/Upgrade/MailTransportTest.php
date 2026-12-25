<?php

namespace Tests\Feature\Upgrade;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

/**
 * Builds the SMTP transport from config/mail.php. Nothing connects or sends.
 */
class MailTransportTest extends TestCase
{
  private array $server;

  public function setUp(): void
  {
    $this->server = $_SERVER;
    parent::setUp();
  }

  public function tearDown(): void
  {
    parent::tearDown();
    $_SERVER = $this->server;
  }

  /**
   * @test
   *
   * @dataProvider settings
   */
  public function smtp_settings_build_a_transport(string $encryption, int $port, bool $implicitTls, bool $requiresTls): void
  {
    $_SERVER['MAIL_HOST'] = 'smtp.example.test';
    $_SERVER['MAIL_PORT'] = (string) $port;
    $_SERVER['MAIL_ENCRYPTION'] = $encryption;
    $_SERVER['MAIL_USERNAME'] = 'portal';
    $_SERVER['MAIL_PASSWORD'] = 'secret';

    config(['mail' => require config_path('mail.php')]);
    Mail::purge('smtp');
    $transport = Mail::mailer('smtp')->getSymfonyTransport();

    $this->assertInstanceOf(EsmtpTransport::class, $transport);
    $this->assertSame('smtp.example.test', $transport->getStream()->getHost());
    $this->assertSame($port, $transport->getStream()->getPort());
    $this->assertSame($implicitTls, $transport->getStream()->isTLS());
    $this->assertSame($requiresTls, $transport->isTlsRequired());
    $this->assertSame('portal', $transport->getUsername());
  }

  public static function settings(): array
  {
    return [
      'STARTTLS' => ['tls', 587, false, true],
      'tls on 465' => ['tls', 465, true, true],
      'ssl on 465' => ['ssl', 465, true, false],
      'ssl on another port' => ['ssl', 2465, true, false],
      'none' => ['null', 25, false, false],
    ];
  }
}