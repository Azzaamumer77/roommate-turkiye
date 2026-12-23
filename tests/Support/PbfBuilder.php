<?php

namespace Tests\Support;

/**
 * Writes a tiny OpenStreetMap .osm.pbf file for tests, so the reader and the
 * extractor are checked against the real file format, not against mocks.
 */
final class PbfBuilder
{
    /** @var list<string> */
    private array $blocks = [];

    public function __construct(int $timestamp = 1797465600)
    {
        $this->blocks[] = $this->wrap('OSMHeader', $this->field(32, $timestamp));
    }

    /**
     * @param  list<array{int, float, float, array<string, string>}>  $nodes  id, lat, lon, tags
     */
    public function nodes(array $nodes): self
    {
        [$strings, $index] = $this->strings(array_map(fn ($n) => $n[3], $nodes));
        $ids = $lats = $lons = $pairs = [];
        [$lastId, $lastLat, $lastLon] = [0, 0, 0];

        foreach ($nodes as [$id, $lat, $lon, $tags]) {
            $ids[] = $id - $lastId;
            $lats[] = (int) round($lat * 1e7) - $lastLat;
            $lons[] = (int) round($lon * 1e7) - $lastLon;
            [$lastId, $lastLat, $lastLon] = [$id, (int) round($lat * 1e7), (int) round($lon * 1e7)];

            foreach ($tags as $key => $value) {
                array_push($pairs, $index[$key], $index[$value]);
            }

            $pairs[] = 0;
        }

        $dense = $this->field(1, $this->packed($ids, true)).$this->field(8, $this->packed($lats, true)).$this->field(9, $this->packed($lons, true)).$this->field(10, $this->packed($pairs, false));
        $this->blocks[] = $this->wrap('OSMData', $strings.$this->field(2, $this->field(2, $dense)));

        return $this;
    }

    /**
     * @param  list<array{int, array<string, string>, list<int>}>  $ways  id, tags, node ids
     */
    public function ways(array $ways): self
    {
        [$strings, $index] = $this->strings(array_map(fn ($w) => $w[1], $ways));
        $group = '';

        foreach ($ways as [$id, $tags, $refs]) {
            $deltas = [];
            $last = 0;

            foreach ($refs as $ref) {
                $deltas[] = $ref - $last;
                $last = $ref;
            }

            $group .= $this->field(3, $this->field(1, $id)
                .$this->field(2, $this->packed(array_map(fn ($k) => $index[$k], array_keys($tags)), false))
                .$this->field(3, $this->packed(array_map(fn ($v) => $index[$v], array_values($tags)), false))
                .$this->field(8, $this->packed($deltas, true)));
        }

        $this->blocks[] = $this->wrap('OSMData', $strings.$this->field(2, $group));

        return $this;
    }

    /**
     * @param  list<array{int, array<string, string>, list<array{int, int, string}>}>  $relations  id, tags, members [type, id, role]
     */
    public function relations(array $relations): self
    {
        $all = array_map(fn ($r) => $r[1], $relations);

        foreach ($relations as $relation) {
            $all[] = array_combine(array_map(fn ($m) => $m[2], $relation[2]), array_map(fn ($m) => $m[2], $relation[2]));
        }

        [$strings, $index] = $this->strings($all);
        $group = '';

        foreach ($relations as [$id, $tags, $members]) {
            $deltas = [];
            $last = 0;

            foreach ($members as $member) {
                $deltas[] = $member[1] - $last;
                $last = $member[1];
            }

            $group .= $this->field(4, $this->field(1, $id)
                .$this->field(2, $this->packed(array_map(fn ($k) => $index[$k], array_keys($tags)), false))
                .$this->field(3, $this->packed(array_map(fn ($v) => $index[$v], array_values($tags)), false))
                .$this->field(8, $this->packed(array_map(fn ($m) => $index[$m[2]], $members), false))
                .$this->field(9, $this->packed($deltas, true))
                .$this->field(10, $this->packed(array_map(fn ($m) => $m[0], $members), false)));
        }

        $this->blocks[] = $this->wrap('OSMData', $strings.$this->field(2, $group));

        return $this;
    }

    public function write(string $path): string
    {
        file_put_contents($path, implode('', $this->blocks));

        return $path;
    }

    /**
     * @param  list<array<string, string>>  $tagSets
     * @return array{string, array<string, int>}
     */
    private function strings(array $tagSets): array
    {
        $index = ['' => 0];

        foreach ($tagSets as $tags) {
            foreach ($tags as $key => $value) {
                $index[$key] ??= count($index);
                $index[$value] ??= count($index);
            }
        }

        $table = '';

        foreach (array_keys($index) as $string) {
            $table .= $this->field(1, (string) $string);
        }

        return [$this->field(1, $table), $index];
    }

    private function wrap(string $type, string $data): string
    {
        $blob = $this->field(2, strlen($data)).$this->field(3, gzcompress($data));
        $header = $this->field(1, $type).$this->field(3, strlen($blob));

        return pack('N', strlen($header)).$header.$blob;
    }

    private function field(int $number, int|string $value): string
    {
        return is_int($value)
            ? $this->varint($number << 3).$this->varint($value)
            : $this->varint(($number << 3) | 2).$this->varint(strlen($value)).$value;
    }

    /** @param  list<int>  $values */
    private function packed(array $values, bool $signed): string
    {
        return implode('', array_map(fn (int $v) => $this->varint($signed ? (($v << 1) ^ ($v >> 63)) : $v), $values));
    }

    private function varint(int $value): string
    {
        $out = '';

        while ($value > 0x7F) {
            $out .= chr(($value & 0x7F) | 0x80);
            $value >>= 7;
        }

        return $out.chr($value);
    }
}
