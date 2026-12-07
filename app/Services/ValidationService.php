<?php

class ValidationService
{
    public static function required(array $fields, array $data): array
    {
        $errors = [];

        foreach ($fields as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                $errors[$field] = 'Este campo es obligatorio.';
            }
        }

        return $errors;
    }

    public static function email(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function curp(string $value, ?string $fechaNacimiento = null): bool
    {
        $curp = strtoupper(trim($value));
        $pattern = '/\A[A-Z][AEIOUX][A-Z]{2}[0-9]{6}[HM](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9][0-9]\z/';
        if (!preg_match($pattern, $curp)) {
            return false;
        }

        if ($fechaNacimiento !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaNacimiento);
            if (!$date || $date->format('ymd') !== substr($curp, 4, 6)) {
                return false;
            }
        }

        return true;
    }

    public static function integerLike($value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    public static function sanitize(string $value): string
    {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
}
