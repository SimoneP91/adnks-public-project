<?php

declare(strict_types=1);

namespace ZipStream\Option;

/**
 * Minimal archive options implementation for the embedded ZipStream shim.
 */
final class Archive
{
    private bool $enableZip64 = true;

    /**
     * @var resource|null
     */
    private $outputStream;

    private bool $sendHttpHeaders = true;

    private bool $defaultEnableZeroHeader = true;

    public function setEnableZip64(bool $enable): void
    {
        $this->enableZip64 = $enable;
    }

    public function isZip64Enabled(): bool
    {
        return $this->enableZip64;
    }

    /**
     * @param resource|null $stream
     */
    public function setOutputStream($stream): void
    {
        $this->outputStream = $stream;
    }

    /**
     * @return resource|null
     */
    public function getOutputStream()
    {
        return $this->outputStream;
    }

    public function setSendHttpHeaders(bool $send): void
    {
        $this->sendHttpHeaders = $send;
    }

    public function shouldSendHttpHeaders(): bool
    {
        return $this->sendHttpHeaders;
    }

    public function setDefaultEnableZeroHeader(bool $enable): void
    {
        $this->defaultEnableZeroHeader = $enable;
    }

    public function isDefaultEnableZeroHeader(): bool
    {
        return $this->defaultEnableZeroHeader;
    }
}
