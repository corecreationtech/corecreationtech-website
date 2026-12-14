<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Settings;

/** Contact form: validate → save (enquiries + enquiry_services) → notify admin + confirm user. */
final class EnquiryService
{
    /** returns ['ok'=>true] or ['ok'=>false,'field'=>…,'error'=>…,'status'=>int] */
    public static function submit(array $in, ?callable $onSaved = null): array
    {
        if (trim((string)($in['website'] ?? '')) !== '') return ['ok' => true];           // honeypot: bots get a fake success
        $clean = fn($s) => str_replace(['<', '>'], '', clean_line($s, 200));
        $name = $clean($in['name'] ?? ''); $business = $clean($in['business'] ?? '');
        $phone = preg_replace('/\D/', '', (string)($in['phone'] ?? '')) ?? '';
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) $phone = substr($phone, 2);
        if (strlen($phone) === 11 && str_starts_with($phone, '0')) $phone = substr($phone, 1);
        $services = array_values(array_filter(array_map($clean, (array)($in['services'] ?? []))));
        $svcCustom = $clean($in['serviceCustom'] ?? ''); $budget = $clean($in['budget'] ?? ''); $budCustom = $clean($in['budgetCustom'] ?? '');
        $brief = str_replace(['<', '>'], '', clean_text($in['brief'] ?? '', 1100));
        $email = clean_line($in['email'] ?? '', 190);

        $fail = fn(string $f, string $m) => ['ok' => false, 'field' => $f, 'error' => $m, 'status' => 422];
        if (str_len($name) < 2 || str_len($name) > 60 || !preg_match("/^[\p{L}\p{M} .'-]+$/u", $name) || !preg_match('/\p{L}.*\p{L}/u', $name)) return $fail('name', 'Please enter a valid full name.');
        if ($business !== '' && (str_len($business) < 2 || str_len($business) > 80 || !preg_match('/[\p{L}\p{N}]/u', $business))) return $fail('business', 'Please enter a valid brand name.');
        if (!preg_match('/^[6-9]\d{9}$/', $phone) || preg_match('/^(\d)\1{9}$/', $phone)) return $fail('phone', 'Please enter a valid 10-digit Indian mobile number.');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return $fail('email', 'Please enter a valid email address.');
        if (!$services || count($services) > 12) return $fail('services', 'Pick at least one service.');
        $custom = in_array('Custom', $services, true);
        if ($custom && (str_len($svcCustom) < 3 || str_len($svcCustom) > 80)) return $fail('serviceCustom', 'Tell us what you need.');
        if ($budget === '' || str_len($budget) > 40) return $fail('budget', 'Choose a budget range.');
        if ($budget === 'Custom' && ($budCustom === '' || !preg_match('/\d/', $budCustom) || str_len($budCustom) > 40)) return $fail('budgetCustom', 'Include an amount, e.g. ₹1.5 lakh.');
        if ($brief !== '' && (str_len($brief) < 10 || str_len($brief) > 1000)) return $fail('brief', 'Project brief should be 10–1000 characters.');

        $labels = array_values(array_filter($services, fn($s) => $s !== 'Custom'));
        if ($custom) $labels[] = 'Custom: ' . $svcCustom;
        $budgetText = $budget === 'Custom' ? 'Custom: ' . $budCustom : $budget;
        $ip = ip_hash();
        $track = ['source_page' => clean_line($in['source_page'] ?? '', 255) ?: null, 'referrer' => clean_line($in['referrer'] ?? '', 300) ?: null];
        if ($track['referrer'] && !preg_match('~^https?://~i', $track['referrer'])) $track['referrer'] = null;
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $k) $track[$k] = clean_line($in[$k] ?? '', 120) ?: null;

        // anti-spam: one enquiry per visitor every 30 s
        $saved = false; $enqId = null; $publicId = 'q' . bin2hex(random_bytes(6));
        try {
            if (Database::value('SELECT 1 FROM `enquiries` WHERE `ip_hash` = ? AND `created_at` > ? LIMIT 1', [$ip, date('Y-m-d H:i:s', time() - 30)]))
                return ['ok' => false, 'error' => 'You just sent an enquiry. Please wait a few seconds and try again.', 'status' => 429];
            $enqId = Database::transaction(function () use ($publicId, $name, $business, $phone, $email, $budgetText, $brief, $ip, $labels, $track) {
                $id = Database::insert('enquiries', ['public_id' => $publicId, 'name' => $name, 'business' => $business ?: null, 'phone' => $phone,
                    'email' => null, 'budget' => $budgetText, 'brief' => $brief ?: null, 'status' => 'new', 'source' => 'website', 'ip_hash' => $ip, 'user_agent' => user_agent(),
                    'created_at' => now(), 'updated_at' => now()] + $track);
                foreach ($labels as $l) {
                    $sid = Database::value('SELECT `id` FROM `services` WHERE `title` = ? AND `deleted_at` IS NULL LIMIT 1', [$l]);
                    Database::insert('enquiry_services', ['enquiry_id' => $id, 'service_id' => $sid ? (int)$sid : null, 'label' => str_cut($l, 160)]);
                }
                return $id;
            });
            if ($email !== '') Database::update('enquiries', ['email' => $email], '`id` = ?', [$enqId]);
            $saved = true;
        } catch (\Throwable $e) { error_log('CCT enquiry save failed: ' . $e->getMessage()); }

        $flushed = false;
        if ($saved && $onSaved && function_exists('fastcgi_finish_request')) {
            $onSaved();
            $flushed = true;
        }
        $payload = compact('publicId', 'name', 'business', 'phone', 'email', 'brief') + ['services' => $labels, 'budget' => $budgetText];
        $sent = self::email($payload);
        if ($email !== '') {
            self::sendConfirmation($payload);
        }
        if ($saved && $sent) Database::update('enquiries', ['mailed' => 1], '`id` = ?', [$enqId]);
        if (!$saved && !$sent) return ['ok' => false, 'error' => "Sorry, we couldn't send your enquiry right now. Please try again, or message us on WhatsApp.", 'status' => 500];
        return ['ok' => true, 'flushed' => $flushed];
    }

    private static function notifyAddress(): string
    {
        try {
            $to = (string)(Settings::get('mail.notify_to') ?: Config::get('mail.notify_to') ?: Config::get('mail.to'));
        } catch (\Throwable $e) {
            $to = (string)(Config::get('mail.notify_to') ?: Config::get('mail.to'));
        }
        return filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : '';
    }

    private static function logoEmbeds(): array
    {
        $p = CCT_ROOT . '/assets/logo-sm.png';
        if (!is_file($p)) $p = CCT_ROOT . '/assets/logo.png';
        return is_file($p) ? ['cct-logo' => $p] : [];
    }

    private static function email(array $q): bool
    {
        $to = self::notifyAddress();
        if ($to === '') return false;
        $embeds = self::logoEmbeds();
        $when = date('d M Y, h:i A') . ' IST';
        $phoneFmt = '+91 ' . substr($q['phone'], 0, 5) . ' ' . substr($q['phone'], 5);
        $rows = ['Reference ID' => $q['publicId'], 'Name' => $q['name'], 'Business / Brand' => $q['business'] ?: '—', 'Phone / WhatsApp' => $phoneFmt]
              + ($q['email'] ? ['Email' => $q['email']] : [])
              + ['Services' => implode(', ', $q['services']), 'Budget' => $q['budget']];

        $text = "New Project Enquiry — CoreCreationTech\n\n";
        foreach ($rows as $k => $v) $text .= "$k: $v\n";
        $text .= "\nProject Brief:\n" . ($q['brief'] ?: '—') . "\n\nReceived: $when\n";

        $logoHtml = $embeds
            ? '<img src="cid:cct-logo" alt="CoreCreationTech" width="168" style="display:block;height:auto;max-width:168px;border:0">'
            : '<span style="font-size:20px;font-weight:800;color:#ffffff;letter-spacing:-0.02em">CoreCreationTech</span>';

        $html = '<!doctype html><html lang="en"><body style="margin:0;padding:0;background:#f4f2ec;font-family:\'Plus Jakarta Sans\',Arial,Helvetica,sans-serif;color:#0b0b0c">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:28px 12px;background:#f4f2ec"><tr><td align="center">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e4e1d8;border-radius:18px;overflow:hidden">'
              . '<tr><td style="background:#0b0b0c;padding:24px 30px;border-bottom:3px solid #16b8c0">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
              . '<td align="left" valign="middle">' . $logoHtml . '</td>'
              . '<td align="right" valign="middle"><span style="display:inline-block;padding:5px 11px;border-radius:999px;background:rgba(22,184,192,0.16);border:1px solid rgba(22,184,192,0.45);color:#7ce7ec;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase">New Lead</span></td>'
              . '</tr></table>'
              . '<div style="color:#ffffff;font-size:20px;font-weight:700;margin-top:18px">New Project Enquiry</div>'
              . '<div style="color:#9ca3af;font-size:12.5px;margin-top:4px">Received on ' . e($when) . '</div>'
              . '</td></tr>'
              . '<tr><td style="padding:12px 30px 4px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
        foreach ($rows as $k => $v) {
            $html .= '<tr><td style="padding:12px 0;border-bottom:1px solid #efede7;color:#6b7280;font-size:13px;width:36%;vertical-align:top">' . e($k) . '</td>'
                   . '<td style="padding:12px 0;border-bottom:1px solid #efede7;color:#0b0b0c;font-size:14.5px;font-weight:600">' . e($v) . '</td></tr>';
        }
        $html .= '</table></td></tr>'
               . '<tr><td style="padding:18px 30px 6px;color:#6b7280;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase">Project Brief</td></tr>'
               . '<tr><td style="padding:0 30px 24px;color:#1f2937;font-size:14.5px;line-height:1.65">' . ($q['brief'] ? nl2br(e($q['brief'])) : '—') . '</td></tr>'
               . '<tr><td style="padding:0 30px 28px"><a href="https://wa.me/91' . e($q['phone']) . '" style="display:inline-block;background:#0b0b0c;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;font-size:13.5px">Reply on WhatsApp →</a>'
               . ' &nbsp; <a href="tel:+91' . e($q['phone']) . '" style="display:inline-block;color:#0b0b0c;text-decoration:none;border:1px solid #d1d5db;padding:11px 18px;border-radius:999px;font-weight:600;font-size:13.5px">Call ' . e($phoneFmt) . '</a></td></tr>'
               . '</table></td></tr></table></body></html>';

        $subject = 'New enquiry: ' . $q['name'] . ($q['business'] ? ' (' . $q['business'] . ')' : '') . ' — CoreCreationTech';
        return Mailer::send($to, $subject, $html, $text, $q['email'] ?: null, $embeds);
    }

    private static function sendConfirmation(array $q): bool
    {
        if (!filter_var($q['email'], FILTER_VALIDATE_EMAIL)) return false;
        $embeds = self::logoEmbeds();
        $replyTo = self::notifyAddress() ?: 'info@corecreationtech.com';
        $wa = 'https://wa.me/' . (preg_replace('/\D/', '', (string)Settings::get('contact.whatsapp', '919301601414')) ?: '919301601414');
        $phone = (string)Settings::get('contact.phone', '+91 93016 01414');
        $address = (string)Settings::get('contact.address', '105, P. No. 32-33, Awantika Homes - Phase 1, Danish Kunj, Kolar Road, Bhopal, Madhya Pradesh 462047');
        $siteUrl = Site::abs('/');
        $servicesList = implode(', ', $q['services']);
        $when = date('d M Y, h:i A') . ' IST';

        $text = "Hi {$q['name']},\n\n"
              . "Your project requirement has been successfully submitted to CoreCreationTech.\n"
              . "Our engineering team is reviewing your details and will contact you within 24 hours.\n\n"
              . "Reference ID: {$q['publicId']}\n"
              . ($q['business'] ? "Business / Brand: {$q['business']}\n" : '')
              . "Services: $servicesList\n"
              . "Estimated Budget: {$q['budget']}\n"
              . ($q['brief'] ? "Project Brief: {$q['brief']}\n" : '')
              . "Submitted: $when\n\n"
              . "Need an urgent update? Reply to $replyTo, call $phone, or WhatsApp us at $wa\n\n"
              . "— CoreCreationTech\n$address\n$siteUrl\n";

        $logoHtml = $embeds
            ? '<img src="cid:cct-logo" alt="CoreCreationTech — Smart Tech. Bold Growth." width="184" style="display:block;height:auto;max-width:184px;border:0">'
            : '<span style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:-0.02em">CoreCreationTech</span>';

        $rows = [
            'Reference ID'     => $q['publicId'],
            'Services'         => $servicesList,
            'Estimated Budget' => $q['budget'],
        ] + ($q['business'] ? ['Business / Brand' => $q['business']] : [])
          + ['Submitted On' => $when];

        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
              . '<body style="margin:0;padding:0;background:#f4f2ec;font-family:\'Plus Jakarta Sans\',\'Inter\',Arial,Helvetica,sans-serif;color:#0b0b0c">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 14px;background:#f4f2ec"><tr><td align="center">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e4e1d8;border-radius:20px;overflow:hidden">'
              . '<tr><td style="background:#0b0b0c;padding:28px 32px;border-bottom:3px solid #16b8c0">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
              . '<td align="left" valign="middle"><a href="' . e($siteUrl) . '" style="text-decoration:none">' . $logoHtml . '</a></td>'
              . '<td align="right" valign="middle"><span style="display:inline-block;padding:6px 12px;border-radius:999px;background:rgba(22,184,192,0.16);border:1px solid rgba(22,184,192,0.45);color:#7ce7ec;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase">Requirement Submitted</span></td>'
              . '</tr></table>'
              . '<h1 style="margin:22px 0 6px;font-size:24px;line-height:1.25;font-weight:800;color:#ffffff;letter-spacing:-0.02em">Your requirement has been received.</h1>'
              . '<p style="margin:0;font-size:14.5px;line-height:1.6;color:#cbd5e1">Engineer-led custom websites, apps, software &amp; growth marketing.</p>'
              . '</td></tr>'
              . '<tr><td style="padding:28px 32px 10px">'
              . '<p style="margin:0 0 14px;font-size:16px;font-weight:600;color:#0b0b0c">Hi ' . e($q['name']) . ',</p>'
              . '<p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#374151">Thank you for contacting <strong>CoreCreationTech</strong>. Your project requirement has been <strong>successfully submitted</strong> and assigned directly to our engineering team.</p>'
              . '<p style="margin:0 0 22px;font-size:15px;line-height:1.7;color:#374151">We will review your scope and get back to you within <strong style="color:#0e9ca4">24 hours</strong> with a clear execution plan and estimate.</p>'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8f6f1;border:1px solid #e7e3d8;border-radius:14px">'
              . '<tr><td style="padding:16px 20px 6px;font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#6b7280">Submission Summary</td></tr>'
              . '<tr><td style="padding:4px 20px 14px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
        foreach ($rows as $k => $v) {
            $html .= '<tr><td style="padding:9px 0;border-bottom:1px solid #e9e5da;color:#6b7280;font-size:13px;width:36%;vertical-align:top">' . e($k) . '</td>'
                   . '<td style="padding:9px 0;border-bottom:1px solid #e9e5da;color:#0b0b0c;font-size:14px;font-weight:600">' . e($v) . '</td></tr>';
        }
        if ($q['brief'] !== '') {
            $html .= '<tr><td style="padding:10px 0 2px;color:#6b7280;font-size:13px;vertical-align:top">Project Brief</td>'
                   . '<td style="padding:10px 0 2px;color:#1f2937;font-size:13.5px;line-height:1.6">' . nl2br(e($q['brief'])) . '</td></tr>';
        }
        $html .= '</table></td></tr></table>'
               . '</td></tr>'
               . '<tr><td style="padding:16px 32px 26px">'
               . '<a href="' . e($wa) . '" style="display:inline-block;background:#0b0b0c;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;font-weight:700;font-size:13.5px">Chat on WhatsApp →</a>'
               . ' &nbsp; <a href="mailto:' . e($replyTo) . '" style="display:inline-block;color:#0b0b0c;text-decoration:none;border:1px solid #d4d1c7;padding:11px 18px;border-radius:999px;font-weight:600;font-size:13.5px">Email ' . e($replyTo) . '</a>'
               . '</td></tr>'
               . '<tr><td style="background:#f8f6f1;padding:18px 32px;border-top:1px solid #e4e1d8">'
               . '<div style="font-size:13px;font-weight:700;color:#0b0b0c;margin-bottom:4px">CoreCreationTech</div>'
               . '<div style="font-size:12px;line-height:1.6;color:#6b7280">' . e($address) . '<br>Phone: ' . e($phone) . ' · Email: <a href="mailto:' . e($replyTo) . '" style="color:#0e9ca4;text-decoration:none">' . e($replyTo) . '</a></div>'
               . '<div style="font-size:11px;color:#9ca3af;margin-top:10px">This automated confirmation was sent from noreply@corecreationtech.com. You can reply directly to ' . e($replyTo) . '.</div>'
               . '</td></tr>'
               . '</table></td></tr></table></body></html>';

        $subject = 'Your project requirement is confirmed (' . $q['publicId'] . ') — CoreCreationTech';
        return Mailer::send($q['email'], $subject, $html, $text, $replyTo, $embeds);
    }
}
