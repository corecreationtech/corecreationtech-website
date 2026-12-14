<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Config, Crypto, Settings};

/** Sends HTML+text email (with optional inline CID images) through SMTP or PHP mail().
 *  Defaults & secrets come from .env / config.php; Admin → Email Settings overrides when set. */
final class Mailer
{
    /** @param array<string, string> $inlineImages map of contentId => absolute file path */
    public static function send(string $to, string $subject, string $html, string $text, ?string $replyTo = null, array $inlineImages = []): bool
    {
        $c = self::config();
        $hasAuth = trim((string)($c['smtp_user'] ?? '')) !== '' && (string)($c['smtp_pass'] ?? '') !== '';
        $localRelay = in_array(strtolower(trim((string)($c['smtp_host'] ?? ''))), ['localhost', '127.0.0.1'], true);
        $smtp = !empty($c['smtp_host']) && ($hasAuth || $localRelay);
        $from = $smtp && filter_var($c['smtp_user'] ?? '', FILTER_VALIDATE_EMAIL)
            ? $c['smtp_user']
            : (filter_var($c['from_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: 'noreply@localhost');
        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $altB = 'cct_alt_' . bin2hex(random_bytes(10));
        $altBody = "--$altB\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
                 . "--$altB\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$altB--\r\n";

        $inline = [];
        foreach ($inlineImages as $cid => $path) {
            if (!is_string($path) || !is_file($path)) continue;
            $raw = @file_get_contents($path);
            if ($raw === false || $raw === '') continue;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'webp' => 'image/webp',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                default => 'image/png',
            };
            $inline[$cid] = ['mime' => $mime, 'name' => basename($path), 'data' => $raw];
        }

        if ($inline) {
            $relB = 'cct_rel_' . bin2hex(random_bytes(10));
            $contentType = 'multipart/related; boundary="' . $relB . '"';
            $body = "--$relB\r\nContent-Type: multipart/alternative; boundary=\"$altB\"\r\n\r\n" . $altBody;
            foreach ($inline as $cid => $img) {
                $body .= "--$relB\r\nContent-Type: {$img['mime']}; name=\"{$img['name']}\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <$cid>\r\nContent-Disposition: inline; filename=\"{$img['name']}\"\r\n\r\n"
                       . chunk_split(base64_encode($img['data']));
            }
            $body .= "--$relB--\r\n";
        } else {
            $contentType = 'multipart/alternative; boundary="' . $altB . '"';
            $body = $altBody;
        }

        $headers = [
            'From: ' . $enc((string)($c['from_name'] ?? 'CoreCreationTech')) . ' <' . $from . '>',
            'MIME-Version: 1.0',
            'Content-Type: ' . $contentType,
            'X-Mailer: CoreCreationTech',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: <' . $replyTo . '>';
        if (!$smtp) {
            if (PHP_OS_FAMILY === 'Windows' && !ini_get('sendmail_path')) {
                $probe = @fsockopen((string)(ini_get('SMTP') ?: '127.0.0.1'), (int)(ini_get('smtp_port') ?: 25), $en, $es, 0.25);
                if (!$probe) return false;
                fclose($probe);
            }
            return @mail($to, $enc($subject), $body, implode("\r\n", $headers), '-f' . $from);
        }
        return self::smtp($c, $from, $to, $enc($subject), $headers, $body);
    }

    public static function config(): array
    {
        $c = (array)Config::get('mail', []);
        try {
            // install key was changed: re-encrypt the saved SMTP password with the new key (one time, silent)
            if (($re = Crypto::rekey((string)Settings::get('mail.smtp_pass_enc'))) !== null) Settings::set('mail.smtp_pass_enc', $re);
            if ($h = Settings::get('mail.smtp_host')) $c['smtp_host'] = $h;
            if ($p = Settings::get('mail.smtp_port')) $c['smtp_port'] = (int)$p;
            if ($sec = Settings::get('mail.smtp_secure')) $c['smtp_secure'] = $sec;
            if ($u = Settings::get('mail.smtp_user')) $c['smtp_user'] = $u;
            if ($encPass = (string)Settings::get('mail.smtp_pass_enc')) {
                $dec = Crypto::decrypt($encPass);
                if ($dec !== null && $dec !== '') $c['smtp_pass'] = $dec;
            } elseif (!empty($c['info_user']) && strcasecmp((string)($c['smtp_user'] ?? ''), (string)$c['info_user']) === 0 && !empty($c['info_pass'])) {
                $c['smtp_pass'] = $c['info_pass'];
            }
            if (Settings::get('mail.from_email')) $c['from_email'] = Settings::get('mail.from_email');
            if (Settings::get('mail.from_name')) $c['from_name'] = Settings::get('mail.from_name');
        } catch (\Throwable $e) { /* DB not ready → .env / config.php */ }
        return $c;
    }

    private static function smtp(array $c, string $from, string $to, string $subject, array $headers, string $body): bool
    {
        $secure = strtolower((string)($c['smtp_secure'] ?? 'ssl'));
        $host = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $c['smtp_host'] . ':' . (int)($c['smtp_port'] ?? 465);
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = @stream_socket_client($host, $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) { error_log("CCT mail: connect failed $errstr"); return false; }
        stream_set_timeout($fp, 8);
        $read = function () use ($fp): string { $o = ''; while (($l = fgets($fp, 515)) !== false) { $o .= $l; if (isset($l[3]) && $l[3] === ' ') break; } return $o; };
        $cmd = function (string $line, array $ok, string $tag = '') use ($fp, $read): bool {
            if ($line !== '') fwrite($fp, $line . "\r\n");
            $r = $read();
            if (!in_array((int)substr($r, 0, 3), $ok, true)) { error_log('CCT mail: ' . ($tag ?: strtok($line, ' ') ?: 'GREETING') . ' -> ' . trim($r)); return false; }
            return true;
        };
        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        if (!$cmd('', [220], 'GREETING') || !$cmd($ehlo, [250])) { fclose($fp); return false; }
        if ($secure === 'tls' && (!$cmd('STARTTLS', [220]) || !stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) || !$cmd($ehlo, [250]))) { fclose($fp); return false; }
        $ok = $cmd('AUTH LOGIN', [334]) && $cmd(base64_encode((string)$c['smtp_user']), [334], 'AUTH USER') && $cmd(base64_encode((string)$c['smtp_pass']), [235], 'AUTH PASS')
           && $cmd('MAIL FROM:<' . $from . '>', [250]) && $cmd('RCPT TO:<' . $to . '>', [250, 251]) && $cmd('DATA', [354]);
        if ($ok) {
            $msg = implode("\r\n", array_merge(['To: <' . $to . '>', 'Subject: ' . $subject, 'Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>'], $headers)) . "\r\n\r\n" . $body;
            $ok = $cmd(preg_replace('/^\./m', '..', $msg) . "\r\n.", [250]);
        }
        @fwrite($fp, "QUIT\r\n"); fclose($fp);
        return $ok;
    }
}
