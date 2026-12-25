<?php

namespace Bow\Tests\Mail;

use Bow\Mail\Envelop;
use PHPUnit\Framework\TestCase;

class EnvelopMimeTest extends TestCase
{
    /**
     * Split a compiled message into its unfolded headers and its body
     */
    private function parse(string $message): array
    {
        [$head, $body] = explode("\r\n\r\n", $message, 2);

        $head = preg_replace("/\r\n[ \t]+/", ' ', $head);
        $headers = [];

        foreach (explode("\r\n", $head) as $line) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower($name)][] = trim($value);
        }

        return [$headers, $body];
    }

    private function envelop(): Envelop
    {
        return (new Envelop())
            ->from('noreply@example.com', 'Bow App')
            ->to('John Doe <john@example.com>')
            ->subject('Hello');
    }

    public function test_compile_writes_from_to_message_id_and_date_once()
    {
        $envelop = $this->envelop()->html('<p>Hi</p>');

        [$headers] = $this->parse($envelop->compile());

        foreach (['date', 'message-id', 'from', 'to', 'subject', 'mime-version', 'content-type'] as $name) {
            $this->assertCount(1, $headers[$name] ?? [], "$name must be sent exactly once");
        }

        $this->assertSame('Bow App <noreply@example.com>', $headers['from'][0]);
        $this->assertSame('John Doe <john@example.com>', $headers['to'][0]);
        $this->assertMatchesRegularExpression('/^<[a-f0-9]{32}@example\.com>$/', $headers['message-id'][0]);
    }

    public function test_compiling_twice_does_not_duplicate_headers_and_keeps_the_message_id()
    {
        $envelop = $this->envelop()->html('<p>Hi</p>')->withHeader('X-Custom', 'value');

        [$first] = $this->parse($envelop->compile());
        $envelop->setDefaultHeader();
        [$second] = $this->parse($envelop->compile());

        $this->assertCount(1, $second['x-custom']);
        $this->assertCount(1, $second['mime-version']);
        $this->assertSame($first['message-id'], $second['message-id']);
    }

    public function test_non_ascii_subject_and_names_are_encoded()
    {
        $envelop = (new Envelop())
            ->from('noreply@example.com', 'Équipe Bow')
            ->to('test@example.com')
            ->subject('Votre commande est confirmée ✅ — merci pour votre confiance, à très bientôt !')
            ->html('<p>Hi</p>');

        $message = $envelop->compile();

        foreach (explode("\r\n", $message) as $line) {
            $this->assertLessThanOrEqual(78, strlen($line), "Line too long: $line");
        }

        [$head] = explode("\r\n\r\n", $message, 2);
        $this->assertDoesNotMatchRegularExpression('/[^\x00-\x7F]/', $head, 'Headers must be ASCII');

        [$headers] = $this->parse($message);
        $subject = iconv_mime_decode($headers['subject'][0], 0, 'UTF-8');
        $from = iconv_mime_decode($headers['from'][0], 0, 'UTF-8');

        $this->assertSame('Votre commande est confirmée ✅ — merci pour votre confiance, à très bientôt !', $subject);
        $this->assertSame('Équipe Bow <noreply@example.com>', $from);
    }

    public function test_html_message_gets_a_plain_text_version()
    {
        $envelop = $this->envelop()->html(
            '<html><head><style>p{color:red}</style></head><body>'
            . '<h1>Bienvenue</h1><p>Cliquez <a href="https://example.com/a?x=1&amp;y=2">ici</a>.</p>'
            . '<ul><li>Un</li><li>Deux</li></ul></body></html>'
        );

        [$headers, $body] = $this->parse($envelop->compile());

        $this->assertStringStartsWith('multipart/alternative; boundary=', $headers['content-type'][0]);
        $this->assertStringContainsString("Content-Type: text/plain; charset=utf-8", $body);
        $this->assertStringContainsString("Content-Type: text/html; charset=utf-8", $body);
        $this->assertLessThan(
            strpos($body, 'text/html'),
            strpos($body, 'text/plain'),
            'The plain text part must come first'
        );

        $text = $envelop->getText();
        $this->assertStringContainsString('Bienvenue', $text);
        $this->assertStringContainsString('ici (https://example.com/a?x=1&y=2)', $text);
        $this->assertStringContainsString('- Un', $text);
        $this->assertStringNotContainsString('color:red', $text);
        $this->assertStringNotContainsString('<', $text);
    }

    public function test_explicit_text_version_is_kept_whatever_the_order()
    {
        $first = $this->envelop()->html('<p>Hi</p>')->text('Plain hi');
        $second = $this->envelop()->text('Plain hi')->html('<p>Hi</p>');

        foreach ([$first, $second] as $envelop) {
            $this->assertSame('text/html', $envelop->getType());
            $this->assertSame('<p>Hi</p>', $envelop->getMessage());
            $this->assertSame('Plain hi', $envelop->getText());
        }
    }

    public function test_plain_text_message_is_a_single_quoted_printable_part()
    {
        $envelop = $this->envelop()->text("Ligne é\n.point\n" . str_repeat('a', 200));

        [$headers, $body] = $this->parse($envelop->compile());

        $this->assertSame('text/plain; charset=utf-8', $headers['content-type'][0]);
        $this->assertSame('quoted-printable', $headers['content-transfer-encoding'][0]);
        $this->assertSame("Ligne é\r\n.point\r\n" . str_repeat('a', 200), quoted_printable_decode($body));
    }

    public function test_cc_and_reply_to_are_one_header_each_and_bcc_is_hidden()
    {
        $envelop = $this->envelop()
            ->html('<p>Hi</p>')
            ->addCc('a@example.com')
            ->addCc('b@example.com', 'bee')
            ->addBcc('secret@example.com')
            ->addReplyTo('support@example.com')
            ->addReplyTo('sales@example.com');

        [$headers] = $this->parse($envelop->compile());

        $this->assertSame(['a@example.com, Bee <b@example.com>'], $headers['cc']);
        $this->assertSame(['support@example.com, sales@example.com'], $headers['reply-to']);
        $this->assertArrayNotHasKey('bcc', $headers);
        $this->assertArrayNotHasKey('replay-to', $headers);
        $this->assertStringNotContainsString('secret@example.com', $envelop->compile());

        // A mail() transport needs Bcc in the headers, sendmail removes it
        $this->assertStringContainsString('Bcc: secret@example.com', $envelop->compileHeaders());
        $this->assertSame([[null, 'secret@example.com']], $envelop->getBcc());
    }

    public function test_address_headers_given_with_with_header_are_not_duplicated()
    {
        $envelop = (new Envelop())
            ->to('test@example.com')
            ->withHeader('From', 'Shop <shop@example.com>')
            ->withHeader('Subject', 'Promo')
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('Date', 'Mon, 01 Jan 2024 00:00:00 +0000')
            ->message('Hello', 'text/plain');

        [$headers] = $this->parse($envelop->compile());

        $this->assertSame(['Shop <shop@example.com>'], $headers['from']);
        $this->assertSame(['Promo'], $headers['subject']);
        $this->assertSame(['Mon, 01 Jan 2024 00:00:00 +0000'], $headers['date']);
        $this->assertCount(1, $headers['content-type']);
        $this->assertTrue($envelop->fromIsDefined());
    }

    public function test_envelop_queued_by_an_older_version_does_not_leak_bcc_or_duplicate_headers()
    {
        $envelop = $this->envelop()->html('<p>Hi</p>');

        // Headers as the previous Envelop stored them before being serialized in a queue
        $property = new \ReflectionProperty(Envelop::class, 'headers');
        $property->setValue($envelop, [
            'Mime-Version: 1.0',
            'Date: Mon, 01 Jan 2024 00:00:00 +0000',
            'X-Mailer: PHP/8.1',
            'Bcc: secret@example.com',
        ]);

        $envelop = unserialize(serialize($envelop));
        [$headers] = $this->parse($envelop->compile());

        $this->assertArrayNotHasKey('bcc', $headers);
        $this->assertCount(1, $headers['mime-version']);
        $this->assertCount(1, $headers['date']);
        $this->assertCount(1, $headers['x-mailer']);
    }

    public function test_attachments_are_sent_in_a_multipart_mixed_body()
    {
        $file = tempnam(sys_get_temp_dir(), 'bow') . '.txt';
        file_put_contents($file, 'attachment content');

        $envelop = $this->envelop()->html('<p>Hi</p>')->addFile($file);

        [$headers, $body] = $this->parse($envelop->compile());

        $this->assertStringStartsWith('multipart/mixed; boundary=', $headers['content-type'][0]);
        $this->assertStringContainsString('multipart/alternative', $body);
        $this->assertStringContainsString('Content-Disposition: attachment; filename="' . basename($file) . '"', $body);
        $this->assertStringContainsString(base64_encode('attachment content'), $body);

        preg_match('/boundary="([^"]+)"/', $headers['content-type'][0], $matches);
        $this->assertStringEndsWith('--' . $matches[1] . "--\r\n", $body);

        @unlink($file);
    }
}
