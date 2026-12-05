<?php

declare(strict_types=1);

namespace CloudEvents\Serializers;

use CloudEvents\CloudEventInterface;
use CloudEvents\Exceptions\InvalidAttributeException;
use CloudEvents\Exceptions\InvalidPayloadSyntaxException;
use CloudEvents\Exceptions\UnsupportedSpecVersionException;
use CloudEvents\Exceptions\MissingAttributeException;
use CloudEvents\Serializers\Normalizers\V1\Denormalizer;
use CloudEvents\Serializers\Normalizers\V1\DenormalizerInterface;
use JsonException;

final class JsonDeserializer implements DeserializerInterface
{
    private DenormalizerInterface $denormalizer;

    public function __construct(DenormalizerInterface $denormalizer)
    {
        $this->denormalizer = $denormalizer;
    }

    public static function create(): self
    {
        return new self(
            new Denormalizer()
        );
    }

    /**
     * @throws InvalidPayloadSyntaxException
     * @throws UnsupportedSpecVersionException
     * @throws MissingAttributeException
     */
    public function deserializeStructured(string $payload): CloudEventInterface
    {
        try {
            /** @var mixed */
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidPayloadSyntaxException(null, 0, $e);
        }

        if (!is_array($decoded)) {
            throw new InvalidPayloadSyntaxException();
        }

        return $this->denormalizer->denormalize($decoded);
    }

    /**
     * @throws InvalidPayloadSyntaxException
     * @throws UnsupportedSpecVersionException
     * @throws MissingAttributeException
     *
     * @return list<CloudEventInterface>
     */
    public function deserializeBatch(string $payload): array
    {
        try {
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidPayloadSyntaxException(null, 0, $e);
        }

        if (!is_array($decoded)) {
            throw new InvalidPayloadSyntaxException();
        }

        $cloudEvents = [];

        foreach ($decoded as $value) {
            if (!is_array($value)) {
                throw new InvalidPayloadSyntaxException();
            }

            $cloudEvents[] = $this->denormalizer->denormalize($value);
        }

        return $cloudEvents;
    }

    /**
     * @param array<string, string> $attributes
     *
     * @throws InvalidPayloadSyntaxException
     * @throws UnsupportedSpecVersionException
     * @throws MissingAttributeException
     * @throws InvalidAttributeException
     */
    public function deserializeBinary(string $data, string $contentType, array $attributes): CloudEventInterface
    {
        try {
            /** @var mixed */
            $decoded = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidPayloadSyntaxException(null, 0, $e);
        }

        $decodedAttributes = [];
        foreach ($attributes as $name => $value) {
            $decodedAttributes[$name] = self::decodeAttributeValue($name, $value);
        }

        return $this->denormalizer->denormalize(
            array_merge(
                $decodedAttributes,
                ['data' => $decoded, 'datacontenttype' => $contentType]
            )
        );
    }

    /**
     * Decodes an HTTP header value as described in section 3.1.3.2 of the HTTP protocol binding.
     * Leading and trailing spaces and tabs are removed, double quotes are removed after the
     * backslash escapes within them are resolved and then percent-encoded bytes are decoded.
     *
     * @param array-key $name
     *
     * @throws InvalidAttributeException
     */
    private static function decodeAttributeValue($name, string $value): string
    {
        $value = trim($value, " \t");

        if (strpos($value, '"') !== false) {
            $unquoted = '';
            $inQuote = false;
            $length = strlen($value);
            for ($i = 0; $i < $length; $i++) {
                $char = $value[$i];
                if ($char === '"') {
                    $inQuote = !$inQuote;
                } elseif ($char === '\\' && $inQuote && $i + 1 < $length) {
                    $unquoted .= $value[++$i];
                } else {
                    $unquoted .= $char;
                }
            }
            $value = $unquoted;
        }

        $decoded = rawurldecode($value);

        if (preg_match('//u', $decoded) !== 1) {
            throw new InvalidAttributeException(sprintf('The value of the %s attribute is not valid UTF-8.', $name));
        }

        return $decoded;
    }
}
