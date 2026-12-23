<?php

namespace App\Domains\Places\Osm;

use App\Domains\Places\PlaceCategories;
use Generator;
use RuntimeException;

/**
 * A small streaming reader for OpenStreetMap .osm.pbf files (the format Geofabrik
 * publishes). It reads one compressed block at a time, so memory use does not
 * depend on the size of the file, and it needs no external program.
 *
 * Only the parts needed for places are decoded: names, the tags that decide a
 * category, node coordinates, way node lists and relation members.
 */
final class PbfReader
{
    /** @var array<string, true> */
    private array $keep;

    /** @param  list<string>|null  $keys  the tags to keep from each object (default: the ones place categories need) */
    public function __construct(private readonly string $path, ?array $keys = null)
    {
        if (! is_file($path)) {
            throw new RuntimeException("File not found: {$path}");
        }

        $this->keep = array_fill_keys($keys ?? PlaceCategories::KEEP_KEYS, true);
    }

    /**
     * Every block of the file from a byte offset: [offset, type, decompressed data].
     *
     * @return Generator<int, array{int, string, string}>
     */
    public function blocks(int $from = 0): Generator
    {
        $file = fopen($this->path, 'rb');

        if ($file === false) {
            throw new RuntimeException("Cannot open {$this->path}");
        }

        try {
            fseek($file, $from);

            while (true) {
                $offset = ftell($file);
                $length = fread($file, 4);

                if ($offset === false || $length === false || strlen($length) < 4) {
                    return;
                }

                $unpacked = unpack('N', $length);
                $header = $unpacked === false ? false : fread($file, max(1, $unpacked[1]));

                if ($header === false) {
                    return;
                }

                $type = '';
                $dataSize = 0;

                foreach (self::fields($header) as [$field, $int, $bytes]) {
                    if ($field === 1) {
                        $type = $bytes;
                    } elseif ($field === 3) {
                        $dataSize = $int;
                    }
                }

                $blob = $dataSize > 0 ? (string) fread($file, $dataSize) : '';
                $data = '';

                foreach (self::fields($blob) as [$field, , $bytes]) {
                    if ($field === 1) {
                        $data = $bytes;
                    } elseif ($field === 3) {
                        $inflated = gzuncompress($bytes);

                        if ($inflated === false) {
                            throw new RuntimeException("Corrupt block at byte {$offset}");
                        }

                        $data = $inflated;
                    }
                }

                yield [$offset, $type, $data];
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * The file header: when the OpenStreetMap data it holds was current.
     *
     * @return array{timestamp: int|null, program: string|null}
     */
    public function header(): array
    {
        foreach ($this->blocks() as [, $type, $data]) {
            if ($type !== 'OSMHeader') {
                break;
            }

            $timestamp = null;
            $program = null;

            foreach (self::fields($data) as [$field, $int, $bytes]) {
                if ($field === 32) {
                    $timestamp = $int;
                } elseif ($field === 16) {
                    $program = $bytes;
                }
            }

            return ['timestamp' => $timestamp, 'program' => $program];
        }

        return ['timestamp' => null, 'program' => null];
    }

    /**
     * Splits a data block into what it holds.
     *
     * @return array{strings: list<string>, granularity: int, lat: int, lon: int, dense: list<string>, nodes: list<string>, ways: list<string>, relations: list<string>}
     */
    public function block(string $data): array
    {
        $block = ['strings' => [], 'granularity' => 100, 'lat' => 0, 'lon' => 0, 'dense' => [], 'nodes' => [], 'ways' => [], 'relations' => []];

        foreach (self::fields($data) as [$field, $int, $bytes]) {
            if ($field === 1) {
                foreach (self::fields($bytes) as [$inner, , $string]) {
                    if ($inner === 1) {
                        $block['strings'][] = $string;
                    }
                }
            } elseif ($field === 2) {
                foreach (self::fields($bytes) as [$inner, , $message]) {
                    match ($inner) {
                        1 => $block['nodes'][] = $message,
                        2 => $block['dense'][] = $message,
                        3 => $block['ways'][] = $message,
                        4 => $block['relations'][] = $message,
                        default => null,
                    };
                }
            } elseif ($field === 17) {
                $block['granularity'] = $int;
            } elseif ($field === 19) {
                $block['lat'] = $int;
            } elseif ($field === 20) {
                $block['lon'] = $int;
            }
        }

        return $block;
    }

    /**
     * Nodes of a block: [id, latitude, longitude, tags]. With $wanted only those
     * ids are returned; without it only nodes that carry tags are.
     *
     * @param  array{strings: list<string>, granularity: int, lat: int, lon: int, dense: list<string>, nodes: list<string>}  $block
     * @param  array<int, mixed>|null  $wanted
     * @return Generator<int, array{int, float, float, array<string, string>}>
     */
    public function nodes(array $block, ?array $wanted = null): Generator
    {
        $strings = $block['strings'];
        $scale = 1e-9 * $block['granularity'];
        $latBase = 1e-9 * $block['lat'];
        $lonBase = 1e-9 * $block['lon'];

        foreach ($block['dense'] as $dense) {
            $ids = $lats = $lons = $pairs = [];

            foreach (self::fields($dense) as [$field, , $bytes]) {
                match ($field) {
                    1 => $ids = self::packed($bytes, true),
                    8 => $lats = self::packed($bytes, true),
                    9 => $lons = self::packed($bytes, true),
                    10 => $pairs = self::packed($bytes, false),
                    default => null,
                };
            }

            $id = $lat = $lon = $at = 0;

            foreach ($ids as $i => $delta) {
                $id += $delta;
                $lat += $lats[$i];
                $lon += $lons[$i];
                $tags = null;

                // Tags of this node: key and value pairs up to a zero.
                if ($pairs !== []) {
                    while (($key = $pairs[$at] ?? 0) !== 0) {
                        $tags ??= [];
                        $name = $strings[$key] ?? '';

                        if (isset($this->keep[$name])) {
                            $tags[$name] = $strings[$pairs[$at + 1] ?? 0] ?? '';
                        }

                        $at += 2;
                    }

                    $at++;
                }

                if ($wanted === null ? $tags : isset($wanted[$id])) {
                    yield [$id, $latBase + $scale * $lat, $lonBase + $scale * $lon, $tags ?? []];
                }
            }
        }

        // Plain (not dense) nodes are rare; they are read for completeness.
        foreach ($block['nodes'] as $message) {
            $id = $lat = $lon = 0;
            $keys = $vals = [];

            foreach (self::fields($message) as [$field, $int, $bytes]) {
                match ($field) {
                    1 => $id = self::zigzag($int),
                    2 => $keys = self::packed($bytes, false),
                    3 => $vals = self::packed($bytes, false),
                    8 => $lat = self::zigzag($int),
                    9 => $lon = self::zigzag($int),
                    default => null,
                };
            }

            if ($wanted !== null && ! isset($wanted[$id])) {
                continue;
            }

            $tags = $this->tags($keys, $vals, $strings);

            if ($wanted === null && $tags === []) {
                continue;
            }

            yield [$id, $latBase + $scale * $lat, $lonBase + $scale * $lon, $tags];
        }
    }

    /**
     * Ways of a block: [id, tags, node ids]. With $wanted only those way ids.
     *
     * @param  array{strings: list<string>, ways: list<string>}  $block
     * @param  array<int, mixed>|null  $wanted
     * @return Generator<int, array{int, array<string, string>, list<int>}>
     */
    public function ways(array $block, ?array $wanted = null): Generator
    {
        foreach ($block['ways'] as $message) {
            $id = 0;
            $keys = $vals = $refs = [];

            foreach (self::fields($message) as [$field, $int, $bytes]) {
                match ($field) {
                    1 => $id = $int,
                    2 => $keys = self::packed($bytes, false),
                    3 => $vals = self::packed($bytes, false),
                    8 => $refs = self::packed($bytes, true),
                    default => null,
                };
            }

            if ($wanted !== null && ! isset($wanted[$id])) {
                continue;
            }

            $nodes = [];
            $at = 0;

            foreach ($refs as $delta) {
                $at += $delta;
                $nodes[] = $at;
            }

            yield [$id, $this->tags($keys, $vals, $block['strings']), $nodes];
        }
    }

    /**
     * Relations of a block: [id, tags, members as [type 0|1|2, id, role]].
     *
     * @param  array{strings: list<string>, relations: list<string>}  $block
     * @return Generator<int, array{int, array<string, string>, list<array{int, int, string}>}>
     */
    public function relations(array $block): Generator
    {
        foreach ($block['relations'] as $message) {
            $id = 0;
            $keys = $vals = $roles = $members = $types = [];

            foreach (self::fields($message) as [$field, $int, $bytes]) {
                match ($field) {
                    1 => $id = $int,
                    2 => $keys = self::packed($bytes, false),
                    3 => $vals = self::packed($bytes, false),
                    8 => $roles = self::packed($bytes, false),
                    9 => $members = self::packed($bytes, true),
                    10 => $types = self::packed($bytes, false),
                    default => null,
                };
            }

            $list = [];
            $at = 0;

            foreach ($members as $i => $delta) {
                $at += $delta;
                $list[] = [$types[$i] ?? 0, $at, $block['strings'][$roles[$i] ?? 0] ?? ''];
            }

            yield [$id, $this->tags($keys, $vals, $block['strings']), $list];
        }
    }

    /**
     * @param  list<int>  $keys
     * @param  list<int>  $vals
     * @param  list<string>  $strings
     * @return array<string, string>
     */
    private function tags(array $keys, array $vals, array $strings): array
    {
        $tags = [];

        foreach ($keys as $i => $key) {
            $name = $strings[$key] ?? '';

            if (isset($this->keep[$name])) {
                $tags[$name] = $strings[$vals[$i] ?? 0] ?? '';
            }
        }

        return $tags;
    }

    /**
     * The fields of one protobuf message: [field number, integer value, raw bytes].
     * A number field has empty bytes; a length-delimited field has a zero integer.
     *
     * @return Generator<int, array{int, int, string}>
     */
    private static function fields(string $buffer): Generator
    {
        $at = 0;
        $end = strlen($buffer);

        while ($at < $end) {
            $key = ord($buffer[$at++]);

            if ($key & 0x80) {
                $shift = 7;
                $key &= 0x7F;

                do {
                    $byte = ord($buffer[$at++]);
                    $key |= ($byte & 0x7F) << $shift;
                    $shift += 7;
                } while ($byte & 0x80);
            }

            $wire = $key & 7;
            $field = $key >> 3;

            if ($wire === 0) {
                $value = 0;
                $shift = 0;

                do {
                    $byte = ord($buffer[$at++]);
                    $value |= ($byte & 0x7F) << $shift;
                    $shift += 7;
                } while ($byte & 0x80);

                yield [$field, $value, ''];
            } elseif ($wire === 2) {
                $length = 0;
                $shift = 0;

                do {
                    $byte = ord($buffer[$at++]);
                    $length |= ($byte & 0x7F) << $shift;
                    $shift += 7;
                } while ($byte & 0x80);

                yield [$field, 0, substr($buffer, $at, $length)];
                $at += $length;
            } elseif ($wire === 1) {
                $at += 8;
            } elseif ($wire === 5) {
                $at += 4;
            } else {
                throw new RuntimeException('Unsupported protobuf field in the file.');
            }
        }
    }

    /**
     * A packed list of integers, optionally zigzag decoded (the file's signed
     * format). Deltas are returned as they are; callers add them up.
     *
     * @return list<int>
     */
    private static function packed(string $buffer, bool $signed): array
    {
        $out = [];
        $at = 0;
        $end = strlen($buffer);

        while ($at < $end) {
            $byte = ord($buffer[$at++]);
            $value = $byte & 0x7F;

            if ($byte & 0x80) {
                $shift = 7;

                do {
                    $byte = ord($buffer[$at++]);
                    $value |= ($byte & 0x7F) << $shift;
                    $shift += 7;
                } while ($byte & 0x80);
            }

            $out[] = $signed ? (($value >> 1) & PHP_INT_MAX) ^ -($value & 1) : $value;
        }

        return $out;
    }

    private static function zigzag(int $value): int
    {
        return (($value >> 1) & PHP_INT_MAX) ^ -($value & 1);
    }
}
