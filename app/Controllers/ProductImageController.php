<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use RuntimeException;

class ProductImageController extends Controller
{
    public function show(string $filename)
    {
        if (! preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $filename)) {
            return $this->notFound();
        }

        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $filename;
        if (! is_file($path)) {
            return $this->notFound();
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! \in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $this->notFound();
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read the product image.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody($contents);
    }

    private function notFound()
    {
        return $this->response
            ->setStatusCode(404)
            ->setContentType('text/plain')
            ->setBody('Not Found');
    }
}
