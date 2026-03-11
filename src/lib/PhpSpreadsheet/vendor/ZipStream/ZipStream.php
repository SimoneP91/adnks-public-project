<?php

declare(strict_types=1);

namespace ZipStream;

use ZipArchive;
use ZipStream\Exception\OverflowException;
use ZipStream\Option\Archive as ArchiveOptions;

/**
 * Minimal ZipStream shim backed by ZipArchive for PhpSpreadsheet exports.
 */
final class ZipStream
{
    private ZipArchive $zip;

    /**
     * @var resource
     */
    private $outputStream;

    private string $tempFile;

    private bool $finished = false;

    private bool $enableZip64 = true;

    /**
     * @param resource|null $outputStream
     */
    public function __construct(
        ?string $name = null,
        ?ArchiveOptions $options = null,
        bool $sendHttpHeaders = true,
        $outputStream = null,
        bool $defaultEnableZeroHeader = true,
        bool $enableZip64 = true
    ) {
        $this->zip = new ZipArchive();

        $tempFile = tempnam(sys_get_temp_dir(), 'zipstream_');
        if ($tempFile === false) {
            throw new OverflowException('Unable to create temporary file for ZipStream.');
        }
        $this->tempFile = $tempFile;

        $opened = $this->zip->open($this->tempFile, ZipArchive::OVERWRITE);
        if ($opened !== true) {
            $opened = $this->zip->open($this->tempFile, ZipArchive::CREATE);
        }
        if ($opened !== true) {
            throw new OverflowException('Unable to initialise ZipArchive backend.');
        }

        $stream = $outputStream;
        if ($options !== null) {
            $stream = $options->getOutputStream() ?? $stream;
            $this->enableZip64 = $options->isZip64Enabled();
            $options->setSendHttpHeaders(false);
            $options->setDefaultEnableZeroHeader(true);
        }

        if ($enableZip64 === false) {
            $this->enableZip64 = false;
        }

        if (!is_resource($stream)) {
            $stream = fopen('php://temp', 'w+b');
        }

        if (!is_resource($stream)) {
            throw new OverflowException('No valid output stream available for ZipStream.');
        }

        $this->outputStream = $stream;
    }

    public function __destruct()
    {
        if (!$this->finished) {
            try {
                $this->finish();
            } catch (\Throwable $exception) {
                // Swallow destructor errors.
            }
        }
    }

    public function addFile(string $path, string $contents): void
    {
        $result = $this->zip->addFromString($path, $contents);
        if ($result === false) {
            throw new OverflowException(sprintf('Unable to add "%s" to archive.', $path));
        }
    }

    public function finish(): void
    {
        if ($this->finished) {
            return;
        }

        if ($this->zip->close() !== true) {
            throw new OverflowException('Unable to finalise zip archive.');
        }

        $data = file_get_contents($this->tempFile);
        if ($data === false) {
            throw new OverflowException('Unable to read generated zip archive.');
        }

        $bytesWritten = fwrite($this->outputStream, $data);
        if ($bytesWritten === false || $bytesWritten < strlen($data)) {
            throw new OverflowException('Could not write archive to output stream.');
        }

        if (function_exists('fflush')) {
            @fflush($this->outputStream);
        }

        $this->finished = true;
        @unlink($this->tempFile);
    }
}
