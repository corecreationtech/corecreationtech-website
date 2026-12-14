<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Server-side validation + cleaning.
 *   [$clean, $errors] = Validator::run($_POST, ['title' => 'required|max:160', 'status' => 'in:draft,published']);
 * Rules: required, nullable, max:N, min:N, int, bool, email, url, slug, date, in:a,b, text (multi-line), json, html (sanitized rich text)
 */
final class Validator
{
    public static function run(array $input, array $rules): array
    {
        $out = []; $err = [];
        foreach ($rules as $field => $ruleStr) {
            $rules_ = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            $has = array_key_exists($field, $input);
            $raw = $input[$field] ?? null;
            $max = 255; $isText = in_array('text', $rules_, true) || in_array('json', $rules_, true);
            foreach ($rules_ as $r) if (str_starts_with($r, 'max:')) $max = (int)substr($r, 4);
            if (in_array('bool', $rules_, true)) { if ($has || in_array('required', $rules_, true)) $out[$field] = !empty($raw) && $raw !== '0' && $raw !== 'false' ? 1 : 0; continue; }
            if (in_array('html', $rules_, true)) {
                $v = Html::clean(is_scalar($raw) ? (string)$raw : '');
                if ($v === '' && in_array('required', $rules_, true)) { $err[$field] = 'This field is required.'; continue; }
                if (strlen($v) > $max) { $err[$field] = 'Content is too long.'; continue; }
                if ($has) $out[$field] = $v === '' ? null : $v;
                continue;
            }
            if (is_array($raw)) $raw = in_array('json', $rules_, true) ? json_encode($raw, JSON_UNESCAPED_UNICODE) : '';
            $v = $isText ? clean_text(is_scalar($raw) ? (string)$raw : '', $max + 1) : clean_line($raw, $max + 1);
            if ($v === '') {
                if (in_array('required', $rules_, true)) { $err[$field] = 'This field is required.'; continue; }
                if ($has) $out[$field] = in_array('nullable', $rules_, true) ? null : '';
                continue;
            }
            foreach ($rules_ as $r) {
                [$name, $arg] = array_pad(explode(':', $r, 2), 2, null);
                $bad = match ($name) {
                    'max'   => str_len($v) > (int)$arg ? "Maximum $arg characters." : null,
                    'min'   => str_len($v) < (int)$arg ? "Minimum $arg characters." : null,
                    'int'   => filter_var($v, FILTER_VALIDATE_INT) === false ? 'Must be a whole number.' : null,
                    'email' => !filter_var($v, FILTER_VALIDATE_EMAIL) ? 'Enter a valid email address.' : null,
                    'url'   => (!preg_match('~^(https?://|/|#|mailto:|tel:|[a-z0-9-]+\.html)~i', $v) || preg_match('~^\s*javascript:~i', $v)) ? 'Enter a valid link (https://…).' : null,
                    'slug'  => !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $v) ? 'Use lowercase letters, numbers and dashes.' : null,
                    'date'  => !preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $v) ? 'Use the format YYYY-MM-DD.' : null,
                    'in'    => !in_array($v, explode(',', (string)$arg), true) ? 'Choose a valid option.' : null,
                    'json'  => json_decode($v) === null && $v !== 'null' ? 'Invalid JSON.' : null,
                    default => null,
                };
                if ($bad) { $err[$field] = $bad; break; }
            }
            if (!isset($err[$field])) $out[$field] = in_array('int', $rules_, true) ? (int)$v : $v;
        }
        return [$out, $err];
    }
}
