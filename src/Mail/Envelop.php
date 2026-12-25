<?php

declare(strict_types=1);

namespace Bow\Mail;

use Bow\Mail\Exception\MailException;
use Bow\Support\Str;
use Bow\View\View;
use InvalidArgumentException;

class Envelop
{
    /**
     * The mail end of line
     *
     * @var string
     */
    public const END = "\r\n";

    /**
     * Headers that withHeader() hands to a dedicated setter
     *
     * @var array
     */
    private const ROUTED_HEADERS = [
        'from', 'to', 'cc', 'bcc', 'reply-to', 'return-path', 'subject',
        'message-id', 'x-priority', 'content-type', 'content-transfer-encoding',
    ];

    /**
     * List of custom headers
     *
     * @var array
     */
    private array $headers = [];

    /**
     * Define the recipient
     *
     * @var array
     */
    private array $to = [];

    /**
     * The carbon copy recipients, as [name, email]
     *
     * @var array
     */
    private array $cc = [];

    /**
     * The blind carbon copy recipients, as [name, email]
     *
     * @var array
     */
    private array $bcc = [];

    /**
     * The Reply-To addresses, as [name, email]
     *
     * @var array
     */
    private array $replyTo = [];

    /**
     * The Return-Path address, as [name, email]
     *
     * @var ?array
     */
    private ?array $returnPath = null;

    /**
     * The X-Priority value
     *
     * @var ?int
     */
    private ?int $priority = null;

    /**
     * Define the recipient
     *
     * @var ?string
     */
    private ?string $subject = null;

    /**
     * The mail attachment list
     *
     * @var array
     */
    private array $attachment = [];

    /**
     * Define the mail sender
     *
     * @var ?string
     */
    private ?string $from = null;

    /**
     * The mail sender, as [name, email]
     *
     * @var ?array
     */
    private ?array $sender = null;

    /**
     * The mail message
     *
     * @var ?string
     */
    private ?string $message = null;

    /**
     * The plain text version sent along an HTML message
     *
     * @var ?string
     */
    private ?string $alternativeText = null;

    /**
     * Define the boundary between the contents.
     *
     * @var ?string
     */
    private ?string $boundary = null;

    /**
     * The Message-ID header value
     *
     * @var ?string
     */
    private ?string $messageId = null;

    /**
     * The mail charset
     *
     * @var string
     */
    private string $charset = "utf-8";

    /**
     * The mail message content-type
     *
     * @var string
     */
    private string $type = "text/html";

    /**
     * The flag allows to enable sender
     *
     * @var bool
     */
    private bool $fromDefined = false;

    /**
     * Envelop Constructor.
     *
     * @param bool $boundary
     */
    public function __construct(bool $boundary = true)
    {
        if ($boundary) {
            $this->setBoundary($this->generateBoundary());
        }
    }

    /**
     * Set the default header
     *
     * The default headers (Date, Message-ID, MIME-Version, X-Mailer) are now
     * built when the message is compiled, so they are never sent twice.
     *
     * @return void
     * @deprecated Kept for backward compatibility, it does nothing.
     */
    public function setDefaultHeader(): void
    {
        //
    }

    /**
     * Change the value of the boundary
     *
     * @param string $boundary
     */
    protected function setBoundary(string $boundary): void
    {
        $this->boundary = $boundary;
    }

    /**
     * Add personal headers
     *
     * Address and subject headers (From, To, Cc, Bcc, Reply-To, Return-Path,
     * Subject) are routed to their dedicated setter, so they are formatted,
     * encoded and sent once. Date, MIME-Version and X-Mailer replace the
     * built ones.
     *
     * @param string $key
     * @param string $value
     * @return Envelop
     */
    public function withHeader(string $key, string $value): Envelop
    {
        $key = (string) preg_replace('/[^\x21-\x39\x3B-\x7E]/', '', $key);
        $value = trim($this->sanitizeHeaderValue($value));

        if ($key === '') {
            throw new InvalidArgumentException("The header name is not valid.");
        }

        switch (strtolower($key)) {
            case 'from':
                $this->sender = $this->parseAddress($value);
                $this->from = $this->displayAddress($this->sender);
                $this->fromDefined = true;
                return $this;
            case 'to':
                return $this->to($this->splitAddressList($value));
            case 'cc':
                foreach ($this->splitAddressList($value) as $address) {
                    $this->cc[] = $this->parseAddress($address);
                }
                return $this;
            case 'bcc':
                foreach ($this->splitAddressList($value) as $address) {
                    $this->bcc[] = $this->parseAddress($address);
                }
                return $this;
            case 'reply-to':
                foreach ($this->splitAddressList($value) as $address) {
                    $this->replyTo[] = $this->parseAddress($address);
                }
                return $this;
            case 'return-path':
                $this->returnPath = $this->parseAddress($value);
                return $this;
            case 'subject':
                return $this->subject($value);
            case 'message-id':
                $this->messageId = $value;
                return $this;
            case 'x-priority':
                return $this->addPriority((int) $value);
            case 'content-type':
                // The MIME structure is built by the envelope: only the text type is kept
                if (preg_match('#^(text/(?:plain|html))#i', $value, $matches)) {
                    $this->type = strtolower($matches[1]);
                }
                return $this;
            case 'content-transfer-encoding':
                return $this;
        }

        $this->headers[] = "$key: $value";

        return $this;
    }

    /**
     * Strip CR/LF/NUL from a header-bound value to prevent header injection
     *
     * @param  string $value
     * @return string
     */
    private function sanitizeHeaderValue(string $value): string
    {
        return str_replace(["\r", "\n", "\0"], '', $value);
    }

    /**
     * Define the receiver
     *
     * @param string|array $to
     *
     * @return Envelop
     */
    public function to(string|array $to): Envelop
    {
        $recipients = (array) $to;

        foreach ($recipients as $item) {
            $this->to[] = $this->formatEmail($item);
        }

        return $this;
    }

    /**
     * Format the email receiver
     *
     * @param  string $email
     * @return array
     */
    private function formatEmail(string $email): array
    {
        $email = trim($this->sanitizeHeaderValue($email));

        /**
         * Organization of the list of senders
         */
        $name = null;
        if (preg_match('/^(.+)\s+<(.*)>\z$/', $email, $matches)) {
            array_shift($matches);
            $name = trim($matches[0], " \"");
            $email = $matches[1];
        }

        if (!Str::isMail($email)) {
            throw new InvalidArgumentException("$email is not valid email.", E_USER_ERROR);
        }

        return [$name, $email];
    }

    /**
     * Add an attachment file
     *
     * @param  string $file
     * @return Envelop
     * @throws MailException
     */
    public function addFile(string $file): Envelop
    {
        if (!is_file($file)) {
            throw new MailException("The $file file was not found.", E_USER_ERROR);
        }

        $this->attachment[] = $file;

        return $this;
    }

    /**
     * Compile the mail headers for a transport that takes the recipients and
     * the subject apart, like the PHP mail() function.
     *
     * The To, Subject and Content-* headers are not included: see
     * compileContentHeaders() and compile().
     *
     * @return string
     */
    public function compileHeaders(): string
    {
        return implode(self::END, $this->buildHeaderLines(false)) . self::END;
    }

    /**
     * Compile the Content-Type and Content-Transfer-Encoding headers that
     * describe the body returned by compileBody().
     *
     * @return string
     */
    public function compileContentHeaders(): string
    {
        [$headers] = $this->buildMimeContent();

        return implode(self::END, $headers) . self::END;
    }

    /**
     * Compile the MIME body: a plain text version for HTML messages and
     * the attachments, if any.
     *
     * @return string
     */
    public function compileBody(): string
    {
        [, $body] = $this->buildMimeContent();

        return $body;
    }

    /**
     * Compile the whole message (headers and body) as it is sent over SMTP.
     *
     * The Bcc recipients are not written in the message, so they stay hidden,
     * and Return-Path is left to the receiving server.
     *
     * @return string
     */
    public function compile(): string
    {
        [$contentHeaders, $body] = $this->buildMimeContent();

        $headers = array_merge($this->buildHeaderLines(true), $contentHeaders);

        return implode(self::END, $headers) . self::END . self::END . $body;
    }

    /**
     * Build the list of message headers, each header once.
     *
     * @param  bool $forSmtp
     * @return array
     */
    private function buildHeaderLines(bool $forSmtp): array
    {
        $custom = array_map(
            fn(string $header) => strtolower((string) strstr($header, ':', true)),
            $this->headers
        );

        $lines = [];

        if (!in_array('date', $custom, true)) {
            $lines[] = "Date: " . date('r');
        }

        $lines[] = "Message-ID: " . $this->getMessageId();

        if ($this->sender !== null) {
            $lines[] = "From: " . $this->formatAddress($this->sender);
        }

        if ($forSmtp && count($this->to) > 0) {
            $lines[] = "To: " . $this->formatAddressList($this->to);
        }

        if (count($this->cc) > 0) {
            $lines[] = "Cc: " . $this->formatAddressList($this->cc);
        }

        if (!$forSmtp && count($this->bcc) > 0) {
            $lines[] = "Bcc: " . $this->formatAddressList($this->bcc);
        }

        if ($forSmtp && $this->subject !== null && $this->subject !== '') {
            $lines[] = "Subject: " . $this->encodeHeaderText($this->subject);
        }

        if (count($this->replyTo) > 0) {
            $lines[] = "Reply-To: " . $this->formatAddressList($this->replyTo);
        }

        if (!$forSmtp && $this->returnPath !== null) {
            $lines[] = "Return-Path: <" . $this->returnPath[1] . ">";
        }

        if ($this->priority !== null) {
            $lines[] = "X-Priority: " . $this->priority;
        }

        foreach ($this->headers as $header) {
            [$key, $value] = explode(':', $header, 2);

            // withHeader() routes these names to their setter; they can only
            // come from an envelope serialized by an older version (queue)
            if (in_array(strtolower($key), self::ROUTED_HEADERS, true)) {
                continue;
            }

            $lines[] = $key . ': ' . $this->encodeHeaderText(ltrim($value));
        }

        if (!in_array('mime-version', $custom, true)) {
            $lines[] = "MIME-Version: 1.0";
        }

        if (!in_array('x-mailer', $custom, true)) {
            $lines[] = "X-Mailer: Bow Framework";
        }

        return $lines;
    }

    /**
     * Build the content headers and the body of the message
     *
     * @return array [array $headers, string $body]
     */
    private function buildMimeContent(): array
    {
        [$headers, $body] = $this->buildTextContent();

        if (count($this->attachment) === 0) {
            return [$headers, $body];
        }

        $boundary = $this->getBoundary();

        $content = "This is a multi-part message in MIME format." . self::END . self::END;
        $content .= "--{$boundary}" . self::END;
        $content .= implode(self::END, $headers) . self::END . self::END;
        $content .= $body . self::END;

        foreach ($this->attachment as $file) {
            $filename = $this->encodeFilename(basename($file));
            $mime = function_exists('mime_content_type') ? (mime_content_type($file) ?: null) : null;
            $mime = $mime ?? 'application/octet-stream';

            $content .= "--{$boundary}" . self::END;
            $content .= "Content-Type: {$mime}; name=\"{$filename}\"" . self::END;
            $content .= "Content-Transfer-Encoding: base64" . self::END;
            $content .= "Content-Disposition: attachment; filename=\"{$filename}\"" . self::END . self::END;
            $content .= chunk_split(base64_encode((string) file_get_contents($file)), 76, self::END);
        }

        $content .= "--{$boundary}--" . self::END;

        return [["Content-Type: multipart/mixed;" . self::END . " boundary=\"{$boundary}\""], $content];
    }

    /**
     * Build the text part of the message: a multipart/alternative with a
     * plain text version for HTML, a single part otherwise.
     *
     * @return array [array $headers, string $body]
     */
    private function buildTextContent(): array
    {
        $message = $this->message ?? '';

        if ($this->type !== 'text/html') {
            return [
                [
                    "Content-Type: {$this->type}; charset={$this->charset}",
                    "Content-Transfer-Encoding: quoted-printable",
                ],
                $this->encodeQuotedPrintable($message),
            ];
        }

        $boundary = $this->getBoundary() . '_alt';

        $body = "--{$boundary}" . self::END;
        $body .= "Content-Type: text/plain; charset={$this->charset}" . self::END;
        $body .= "Content-Transfer-Encoding: quoted-printable" . self::END . self::END;
        $body .= $this->encodeQuotedPrintable((string) $this->getText()) . self::END;
        $body .= "--{$boundary}" . self::END;
        $body .= "Content-Type: text/html; charset={$this->charset}" . self::END;
        $body .= "Content-Transfer-Encoding: quoted-printable" . self::END . self::END;
        $body .= $this->encodeQuotedPrintable($message) . self::END;
        $body .= "--{$boundary}--" . self::END;

        return [["Content-Type: multipart/alternative;" . self::END . " boundary=\"{$boundary}\""], $body];
    }

    /**
     * Encode a body part in quoted-printable, with CRLF line endings
     *
     * @param  string $text
     * @return string
     */
    private function encodeQuotedPrintable(string $text): string
    {
        $text = (string) preg_replace("/\r\n|\r|\n/", self::END, $text);

        return quoted_printable_encode($text);
    }

    /**
     * Encode an unstructured header value (RFC 2047) when it is not plain
     * ASCII, and fold it when it is long.
     *
     * @param  string $value
     * @return string
     */
    private function encodeHeaderText(string $value): string
    {
        if (!$this->isAscii($value)) {
            return $this->encodeWords($value);
        }

        return strlen($value) > 76 ? wordwrap($value, 76, self::END . ' ') : $value;
    }

    /**
     * Encode a value as RFC 2047 encoded-words, split on character
     * boundaries so that each header line stays under 78 characters.
     *
     * @param  string $value
     * @return string
     */
    private function encodeWords(string $value): string
    {
        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            $characters = str_split($value);
        }

        $chunks = [];
        $chunk = '';

        foreach ($characters as $character) {
            if ($chunk !== '' && strlen($chunk . $character) > 39) {
                $chunks[] = $chunk;
                $chunk = '';
            }

            $chunk .= $character;
        }

        if ($chunk !== '') {
            $chunks[] = $chunk;
        }

        $charset = strtoupper($this->charset);

        return implode(
            self::END . ' ',
            array_map(fn(string $chunk) => "=?{$charset}?B?" . base64_encode($chunk) . '?=', $chunks)
        );
    }

    /**
     * Encode an attachment file name for the Content-Type and
     * Content-Disposition headers
     *
     * @param  string $filename
     * @return string
     */
    private function encodeFilename(string $filename): string
    {
        $filename = str_replace(['"', '\\'], '', $this->sanitizeHeaderValue($filename));

        return $this->isAscii($filename) ? $filename : $this->encodeWords($filename);
    }

    /**
     * Check whether a value only holds printable ASCII characters
     *
     * @param  string $value
     * @return bool
     */
    private function isAscii(string $value): bool
    {
        return !preg_match('/[^\x20-\x7E\t]/', $value);
    }

    /**
     * Parse an address given as "email", "Name <email>" or with a separate name
     *
     * @param  string  $mail
     * @param  ?string $name
     * @return array [?string $name, string $email]
     */
    private function parseAddress(string $mail, ?string $name = null): array
    {
        $mail = trim($this->sanitizeHeaderValue($mail));

        if ($name !== null) {
            $name = trim($this->sanitizeHeaderValue($name));

            return [$name === '' ? null : ucwords($name), $mail];
        }

        if (preg_match('/^(.*?)\s*<([^>]*)>$/', $mail, $matches)) {
            $name = trim($matches[1], " \"");

            return [$name === '' ? null : $name, trim($matches[2])];
        }

        return [null, $mail];
    }

    /**
     * Split a comma separated list of addresses, ignoring commas in quotes
     *
     * @param  string $value
     * @return array
     */
    private function splitAddressList(string $value): array
    {
        $addresses = preg_split('/,(?=(?:[^"]*"[^"]*")*[^"]*$)/', $value) ?: [$value];

        return array_values(array_filter(array_map('trim', $addresses), fn($address) => $address !== ''));
    }

    /**
     * Format an address for a header, encoding the display name if needed
     *
     * @param  array $address [?string $name, string $email]
     * @return string
     */
    private function formatAddress(array $address): string
    {
        [$name, $email] = $address;

        if ($name === null || $name === '') {
            return $email;
        }

        if (!$this->isAscii($name)) {
            $name = $this->encodeWords($name);
        } elseif (preg_match('/[()<>\[\]:;@\\\\,."]/', $name)) {
            $name = '"' . addcslashes($name, '"\\') . '"';
        }

        return $name . ' <' . $email . '>';
    }

    /**
     * Format a list of addresses for a header, folded when it is long
     *
     * @param  array $addresses
     * @return string
     */
    private function formatAddressList(array $addresses): string
    {
        $formatted = array_map(fn(array $address) => $this->formatAddress($address), $addresses);

        $line = implode(', ', $formatted);

        return strlen($line) > 76 ? implode(',' . self::END . ' ', $formatted) : $line;
    }

    /**
     * Format an address the way getFrom() has always returned it
     *
     * @param  array $address
     * @return string
     */
    private function displayAddress(array $address): string
    {
        [$name, $email] = $address;

        return $name !== null ? "{$name} <{$email}>" : $email;
    }

    /**
     * Generate a boundary. "=_" cannot appear in quoted-printable or base64
     * content, so the boundary never collides with the body.
     *
     * @return string
     */
    private function generateBoundary(): string
    {
        return "=_Bow_" . bin2hex(random_bytes(16));
    }

    /**
     * Get the MIME boundary
     *
     * @return string
     */
    private function getBoundary(): string
    {
        if ($this->boundary === null) {
            $this->boundary = $this->generateBoundary();
        }

        return $this->boundary;
    }

    /**
     * Get the Message-ID, generated once on the sender's domain
     *
     * @return string
     */
    public function getMessageId(): string
    {
        if ($this->messageId === null) {
            $this->messageId = '<' . bin2hex(random_bytes(16)) . '@' . $this->getMessageIdDomain() . '>';
        }

        return $this->messageId;
    }

    /**
     * Get the domain used in the Message-ID: the sender's, else the host's
     *
     * @return string
     */
    private function getMessageIdDomain(): string
    {
        $email = $this->sender[1] ?? '';
        $domain = substr((string) strrchr($email, '@'), 1);

        if ($domain !== '' && preg_match('/^[A-Za-z0-9.-]+$/', $domain)) {
            return $domain;
        }

        $hostname = gethostname();

        if ($hostname && preg_match('/^[A-Za-z0-9.-]+$/', $hostname)) {
            return $hostname;
        }

        return 'localhost';
    }

    /**
     * Define the subject of the mail
     *
     * @param  string $subject
     * @return Envelop
     */
    public function subject(string $subject): Envelop
    {
        $this->subject = $this->sanitizeHeaderValue($subject);

        return $this;
    }

    /**
     * Get the subject encoded for a header (RFC 2047)
     *
     * @return string
     */
    public function getEncodedSubject(): string
    {
        return $this->encodeHeaderText((string) $this->subject);
    }

    /**
     * Define the sender of the mail
     *
     * @param  string  $from
     * @param  ?string $name
     * @return Envelop
     */
    public function from(string $from, ?string $name = null): Envelop
    {
        $this->sender = $this->parseAddress($from, $name);
        $this->from = $this->displayAddress($this->sender);
        $this->fromDefined = true;

        return $this;
    }

    /**
     * Define the type of content in text/html
     *
     * @param  string $html
     * @return Envelop
     */
    public function html(string $html): Envelop
    {
        return $this->type($html, "text/html");
    }

    /**
     * Add message body and set message type
     *
     * When an HTML body replaces a plain text one, the text is kept as the
     * plain text version of the message.
     *
     * @param  string $message
     * @param  string $type
     * @return Envelop
     */
    private function type(string $message, string $type): Envelop
    {
        if (
            $type === 'text/html'
            && $this->type === 'text/plain'
            && $this->message !== null
            && $this->alternativeText === null
        ) {
            $this->alternativeText = $this->message;
        }

        $this->type = $type;

        $this->message = $message;

        return $this;
    }

    /**
     * Add the plain text body
     *
     * On an HTML message, the text becomes its plain text version, otherwise
     * it is the message body.
     *
     * @param  string $text
     * @return Envelop
     */
    public function text(string $text): Envelop
    {
        if ($this->type === 'text/html' && $this->message !== null) {
            $this->alternativeText = $text;

            return $this;
        }

        return $this->type($text, "text/plain");
    }

    /**
     * Adds blind carbon copy
     *
     * @param string  $mail
     * @param ?string $name
     *
     * @return Envelop
     */
    public function addBcc(string $mail, ?string $name = null): Envelop
    {
        $this->bcc[] = $this->parseAddress($mail, $name);

        return $this;
    }

    /**
     * Adds blind carbon copy
     *
     * @param string  $mail
     * @param ?string $name
     *
     * @return Envelop
     */
    public function bcc(string $mail, ?string $name = null): Envelop
    {
        return $this->addBcc($mail, $name);
    }

    /**
     * Add carbon copy
     *
     * @param string  $mail
     * @param ?string $name
     *
     * @return Envelop
     */
    public function addCc(string $mail, ?string $name = null): Envelop
    {
        $this->cc[] = $this->parseAddress($mail, $name);

        return $this;
    }

    /**
     * Add carbon copy
     *
     * @param string  $mail
     * @param ?string $name
     *
     * @return Envelop
     */
    public function cc(string $mail, ?string $name = null): Envelop
    {
        return $this->addCc($mail, $name);
    }

    /**
     * Add Reply-To
     *
     * @param  string  $mail
     * @param  ?string $name
     * @return Envelop
     */
    public function addReplyTo(string $mail, ?string $name = null): Envelop
    {
        $this->replyTo[] = $this->parseAddress($mail, $name);

        return $this;
    }

    /**
     * Add Reply-To
     *
     * @param  string  $mail
     * @param  ?string $name
     * @return Envelop
     */
    public function replyTo(string $mail, ?string $name = null): Envelop
    {
        return $this->addReplyTo($mail, $name);
    }

    /**
     * Add Return-Path
     *
     * Over SMTP, this address is used as the envelope sender (MAIL FROM),
     * where bounces are returned.
     *
     * @param string  $mail
     * @param ?string $name = null
     *
     * @return Envelop
     */
    public function addReturnPath(string $mail, ?string $name = null): Envelop
    {
        $this->returnPath = $this->parseAddress($mail, $name);

        return $this;
    }

    /**
     * Add Return-Path
     *
     * @param string  $mail
     * @param ?string $name = null
     *
     * @return Envelop
     */
    public function returnPath(string $mail, ?string $name = null): Envelop
    {
        return $this->addReturnPath($mail, $name);
    }

    /**
     * Set email priority.
     *
     * @param int $priority
     *
     * @return Envelop
     */
    public function addPriority(int $priority): Envelop
    {
        $this->priority = $priority;

        return $this;
    }

    /**
     * Set email priority.
     *
     * @param int $priority
     *
     * @return Envelop
     */
    public function setPriority(int $priority): Envelop
    {
        return $this->addPriority($priority);
    }

    /**
     * Get the custom headers
     *
     * @return array
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Get the subject of the email
     *
     * @return ?string
     */
    public function getSubject(): ?string
    {
        return $this->subject;
    }

    /**
     * Get the sender
     *
     * @return ?string
     */
    public function getFrom(): ?string
    {
        return $this->from;
    }

    /**
     * Get the sender email address, without the name
     *
     * @return ?string
     */
    public function getFromAddress(): ?string
    {
        return $this->sender[1] ?? null;
    }

    /**
     * Get the email message
     *
     * @return ?string
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * Get the HTML body, if the message is HTML
     *
     * @return ?string
     */
    public function getHtml(): ?string
    {
        return $this->type === 'text/html' ? $this->message : null;
    }

    /**
     * Get the plain text version: the text that was given, or one made from
     * the HTML body.
     *
     * @return ?string
     */
    public function getText(): ?string
    {
        if ($this->alternativeText !== null) {
            return $this->alternativeText;
        }

        if ($this->message === null) {
            return null;
        }

        return $this->type === 'text/html' ? $this->htmlToText($this->message) : $this->message;
    }

    /**
     * Edit the mail message
     *
     * @param string $message
     * @param string $type
     */
    public function setMessage(string $message, string $type = 'text/html'): void
    {
        $this->type($message, $type);
    }

    /**
     * Get the email encoding
     *
     * @return ?string
     */
    public function getCharset(): ?string
    {
        return $this->charset;
    }

    /**
     * Get Content-Type
     *
     * @return ?string
     */
    public function getType(): ?string
    {
        return $this->type ?? 'text/html';
    }

    /**
     * Get the value of a variable that verifies that a sender is registered
     *
     * @return bool
     */
    public function fromIsDefined(): bool
    {
        return $this->fromDefined;
    }

    /**
     * Set the view build
     *
     * @param  string $view
     * @param  array  $data
     * @return $this
     */
    public function view(string $view, array $data = []): Envelop
    {
        $this->message(View::parse($view, $data)->getContent());

        return $this;
    }

    /**
     * Alias of setMessage
     *
     * @param string $message
     * @param string $type
     * @see   setEnvelop
     * @return Envelop
     */
    public function message(string $message, string $type = 'text/html'): Envelop
    {
        $this->setMessage($message, $type);

        return $this;
    }

    /**
     * Get the list of receivers
     *
     * @return array
     */
    public function getTo(): array
    {
        return $this->to;
    }

    /**
     * Get the carbon copy recipients, as [name, email]
     *
     * @return array
     */
    public function getCc(): array
    {
        return $this->cc;
    }

    /**
     * Get the blind carbon copy recipients, as [name, email]
     *
     * @return array
     */
    public function getBcc(): array
    {
        return $this->bcc;
    }

    /**
     * Get the Reply-To addresses, as [name, email]
     *
     * @return array
     */
    public function getReplyTo(): array
    {
        return $this->replyTo;
    }

    /**
     * Get the Return-Path email address
     *
     * @return ?string
     */
    public function getReturnPath(): ?string
    {
        return $this->returnPath[1] ?? null;
    }

    /**
     * Make a plain text version of an HTML body
     *
     * @param  string $html
     * @return string
     */
    private function htmlToText(string $html): string
    {
        $text = preg_replace('#<(head|style|script|title)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? $html;

        $text = preg_replace_callback(
            '#<a\b[^>]*?href\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a\s*>#is',
            function (array $matches): string {
                $url = trim(html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $label = trim(strip_tags($matches[3]));

                if ($url === '' || str_starts_with($url, '#') || $label === $url) {
                    return $label !== '' ? $label : $url;
                }

                return $label === '' ? $url : "{$label} ({$url})";
            },
            $text
        ) ?? $text;

        $text = preg_replace('#<br\s*/?>#i', "\n", $text) ?? $text;
        $text = preg_replace('#<li\b[^>]*>#i', "\n- ", $text) ?? $text;
        $text = preg_replace(
            '#</(p|div|h[1-6]|tr|table|ul|ol|blockquote|section|article|header|footer)\s*>#i',
            "\n\n",
            $text
        ) ?? $text;
        $text = preg_replace('#</(td|th)\s*>#i', ' ', $text) ?? $text;

        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/ *\n */", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
