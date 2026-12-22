<?php

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

class QRCode
{
    public static function generate(string $data, array $options = []): string
    {
        if ($data === '') {
            throw new InvalidArgumentException('QR data cannot be empty.');
        }

        $options = array_replace_recursive([
            'size' => 300,
            'margin' => 10,
            'format' => 'png',
            'foreground' => ['red' => 0, 'green' => 0, 'blue' => 0],
            'background' => ['red' => 255, 'green' => 255, 'blue' => 255],
            'encoding' => 'UTF-8',
            'error_correction' => 'high',
            'round_block_size' => true,
        ], $options);

        $writer = match (strtolower($options['format'])) {
            'svg' => new SvgWriter(),
            default => new PngWriter(),
        };

        $errorCorrection = match (strtolower($options['error_correction'])) {
            'low' => ErrorCorrectionLevel::Low,
            'medium' => ErrorCorrectionLevel::Medium,
            'quartile' => ErrorCorrectionLevel::Quartile,
            'high' => ErrorCorrectionLevel::High,
            default => throw new InvalidArgumentException('Invalid error_correction level.'),
        };

        $result = (new Builder(
            writer: $writer,
            writerOptions: [],
            validateResult: false,
            data: $data,
            encoding: new Encoding($options['encoding']),
            errorCorrectionLevel: $errorCorrection,
            size: (int) $options['size'],
            margin: (int) $options['margin'],
            roundBlockSizeMode: $options['round_block_size']
                ? RoundBlockSizeMode::Margin
                : RoundBlockSizeMode::None,
            foregroundColor: new Color(
                $options['foreground']['red'],
                $options['foreground']['green'],
                $options['foreground']['blue']
            ),
            backgroundColor: new Color(
                $options['background']['red'],
                $options['background']['green'],
                $options['background']['blue']
            ),
        ))->build();

        return $result->getDataUri();
    }
}