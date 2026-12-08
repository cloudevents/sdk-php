<?php

declare(strict_types=1);

namespace CloudEvents\Serializers;

use CloudEvents\CloudEventInterface;
use CloudEvents\Exceptions\InvalidAttributeException;
use CloudEvents\Exceptions\InvalidPayloadSyntaxException;
use CloudEvents\Exceptions\UnsupportedSpecVersionException;
use CloudEvents\Exceptions\MissingAttributeException;

interface DeserializerInterface
{
    /**
     * @throws InvalidPayloadSyntaxException
     * @throws UnsupportedSpecVersionException
     * @throws MissingAttributeException
     * @throws InvalidAttributeException
     */
    public function deserializeStructured(string $payload): CloudEventInterface;

    /**
     * @throws InvalidPayloadSyntaxException
     * @throws UnsupportedSpecVersionException
     * @throws MissingAttributeException
     * @throws InvalidAttributeException
     *
     * @return list<CloudEventInterface>
     */
    public function deserializeBatch(string $payload): array;

    /**
     * @param array<string, string> $attributes
     *
     * @throws InvalidPayloadSyntaxException
     * @throws UnsupportedSpecVersionException
     * @throws MissingAttributeException
     * @throws InvalidAttributeException
     */
    public function deserializeBinary(string $data, string $contentType, array $attributes): CloudEventInterface;
}
