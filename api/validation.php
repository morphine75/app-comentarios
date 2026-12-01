<?php
function normalizeText($text) {
    $value = is_scalar($text) ? (string) $text : '';
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $trimmed = preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $value);
    return $trimmed === null ? $value : $trimmed;
}

function validateAuthor($author) {
    $length = mb_strlen($author, 'UTF-8');

    if ($length < 2 || $length > 50) {
        return 'El nombre del autor debe tener entre 2 y 50 caracteres';
    }

    return null;
}

function validateContent($content, $emptyMessage, $minMessage, $maxMessage) {
    $length = mb_strlen($content, 'UTF-8');

    if ($length === 0) {
        return $emptyMessage;
    }

    if ($length < 3) {
        return $minMessage;
    }

    if ($length > 500) {
        return $maxMessage;
    }

    return null;
}
