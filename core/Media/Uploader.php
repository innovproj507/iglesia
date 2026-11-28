<?php

namespace Cms\Media;

use RuntimeException;

class Uploader
{
    /**
     * Tipos permitidos (detectados por el contenido, no por el nombre) y la extensión
     * con la que se guardan. La extensión NUNCA se toma del nombre que envía el usuario:
     * un archivo "foto.php" con cabecera GIF se guardaría como .php y el servidor lo ejecutaría.
     * SVG no se admite porque puede contener JavaScript.
     */
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/ogg' => 'ogg',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'application/pdf' => 'pdf',
    ];

    private const MAX_SIZE = 20 * 1024 * 1024; // 20MB

    public function __construct(private string $uploadsPath)
    {
    }

    public function store(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir el archivo.');
        }

        if ($file['size'] > self::MAX_SIZE) {
            throw new RuntimeException('El archivo excede el tamaño máximo permitido (20MB).');
        }

        $mimeType = mime_content_type($file['tmp_name']) ?: 'application/octet-stream';

        if (!is_uploaded_file($file['tmp_name'] ?? '') || !isset(self::ALLOWED_MIME[$mimeType])) {
            throw new RuntimeException('Tipo de archivo no permitido.');
        }

        $safeName = bin2hex(random_bytes(8)) . '.' . self::ALLOWED_MIME[$mimeType];
        $subDir = date('Y/m');
        $destinationDir = $this->uploadsPath . '/' . $subDir;

        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        $destination = $destinationDir . '/' . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        return [
            'file_name' => mb_substr(basename((string) $file['name']), 0, 190),
            'file_path' => 'uploads/' . $subDir . '/' . $safeName,
            'mime_type' => $mimeType,
            'size' => $file['size'],
        ];
    }
}
