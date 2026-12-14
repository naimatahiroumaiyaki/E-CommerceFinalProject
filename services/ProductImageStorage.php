/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Assistance with secure image upload validation.
 * - Guidance on MIME type, file size, and dimension restrictions.
 * - Debugging file storage, deletion, and error handling.
 * - Assistance with generating secure random filenames.
 *
 * Independently developed:
 * - Product image upload requirements.
 * - Integration with the product management system.
 * - Configuration of supported image formats.
 */
<?php

class ProductImageStorage
{
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;
    private const MAX_IMAGE_DIMENSION = 6000;
    private const MAX_IMAGE_PIXELS = 24000000;
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    public function store(?array $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $uploadError = $file['error'] ?? null;
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK) {
            throw new DomainException($this->uploadErrorMessage($uploadError));
        }

        $temporaryPath = $file['tmp_name'] ?? null;
        $fileSize = $file['size'] ?? null;
        if (
            !is_string($temporaryPath) ||
            !is_int($fileSize) ||
            !is_uploaded_file($temporaryPath)
        ) {
            throw new DomainException('Choose a valid product image to upload.');
        }
        if ($fileSize < 1 || $fileSize > self::MAX_FILE_SIZE) {
            throw new DomainException('Product images must be no larger than 5 MB.');
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($fileInfo === false) {
            throw new RuntimeException('Image file validation is unavailable.');
        }
        $mimeType = finfo_file($fileInfo, $temporaryPath);
        finfo_close($fileInfo);

        $extension = self::MIME_EXTENSIONS[$mimeType] ?? null;
        if ($extension === null) {
            throw new DomainException('Upload a JPEG, PNG, or WebP image.');
        }

        $imageInfo = getimagesize($temporaryPath);
        if (
            $imageInfo === false ||
            ($imageInfo['mime'] ?? '') !== $mimeType ||
            $imageInfo[0] > self::MAX_IMAGE_DIMENSION ||
            $imageInfo[1] > self::MAX_IMAGE_DIMENSION ||
            $imageInfo[0] * $imageInfo[1] > self::MAX_IMAGE_PIXELS
        ) {
            throw new DomainException(
                'The image is invalid or its dimensions are too large.'
            );
        }

        $uploadDirectory = dirname(__DIR__) . '/uploads/products';
        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            throw new RuntimeException('The product image directory is unavailable.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $uploadDirectory . '/' . $fileName;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException('The product image could not be saved.');
        }

        return 'uploads/products/' . $fileName;
    }

    public function deleteManaged(?string $imagePath): bool
    {
        $prefix = 'uploads/products/';
        if (
            $imagePath === null ||
            strpos($imagePath, $prefix) !== 0
        ) {
            return true;
        }

        $fileName = substr($imagePath, strlen($prefix));
        if (!preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $fileName)) {
            return true;
        }

        $filePath = dirname(__DIR__) . '/uploads/products/' . $fileName;
        if (!is_file($filePath)) {
            return true;
        }

        if (!unlink($filePath)) {
            error_log('Unable to remove a replaced product image.');
            return false;
        }

        return true;
    }

    private function uploadErrorMessage($error): string
    {
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'Product images must be no larger than 5 MB.';
        }
        if ($error === UPLOAD_ERR_NO_TMP_DIR || $error === UPLOAD_ERR_CANT_WRITE) {
            return 'The server could not receive the product image. Please try again.';
        }
        if ($error === UPLOAD_ERR_PARTIAL) {
            return 'The product image upload was incomplete. Please try again.';
        }

        return 'Choose a valid product image to upload.';
    }
}
