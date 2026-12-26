<?php

namespace Vereinshafen\Example\Finance;

use DateTimeImmutable;
use Vereinshafen\Finance\Account\AccountKinds;
use Vereinshafen\Finance\Import\FileFormatInterface;
use Vereinshafen\Finance\Import\ParsedStatement;
use Vereinshafen\Finance\Import\UnreadableEntry;
use Vereinshafen\Finance\Import\UnreadableFileException;
use Vereinshafen\Finance\Intake\IncomingBooking;

/**
 * Lines of `<id>;<YYYY-MM-DD>;<cents>;<counterparty>;<purpose>` after a head line.
 */
final class LinesFormat implements FileFormatInterface
{
    public const string HEAD = 'VEREINSHAFEN-EXAMPLE-LINES';

    public function key(): string
    {
        return 'example_lines';
    }

    public function label(): string
    {
        return 'lines.label';
    }

    public function recognises(string $fileName, string $head): bool
    {
        return self::firstLine($head) === self::HEAD;
    }

    public function fits(string $kind): bool
    {
        return $kind === AccountKinds::BANK || $kind === ExampleAccountKind::KEY;
    }

    public function parse(string $path): ParsedStatement
    {
        $content = (string) file_get_contents($path);
        if (!mb_check_encoding($content, 'UTF-8')) {
            throw new UnreadableFileException('lines.encoding');
        }

        $bookings = [];
        $unreadable = [];
        foreach (explode("\n", self::withoutBom($content)) as $index => $line) {
            $number = $index + 1;
            $line = rtrim($line, "\r");
            if ($number === 1 || $line === '') {
                continue;
            }
            $fields = explode(';', $line);
            if (count($fields) !== 5) {
                $unreadable[] = new UnreadableEntry($number, 'lines.fields');
                continue;
            }
            [$id, $date, $cents, $counterparty, $purpose] = $fields;
            if ($id === '' || mb_strlen($id) > 100) {
                $unreadable[] = new UnreadableEntry($number, 'lines.id');
                continue;
            }
            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($day === false || $day->format('Y-m-d') !== $date) {
                $unreadable[] = new UnreadableEntry($number, 'lines.date');
                continue;
            }
            if (preg_match('/^[+-]?\d{1,12}$/', $cents) !== 1) {
                $unreadable[] = new UnreadableEntry($number, 'lines.amount');
                continue;
            }
            $bookings[] = new IncomingBooking($id, $day, null, (int) $cents, $counterparty, '', $purpose);
        }

        return new ParsedStatement(null, $bookings, $unreadable, null);
    }

    private static function firstLine(string $text): string
    {
        return rtrim(explode("\n", self::withoutBom($text), 2)[0], "\r");
    }

    private static function withoutBom(string $text): string
    {
        return str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
    }
}
