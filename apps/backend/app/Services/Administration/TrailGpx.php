<?php

namespace App\Services\Administration;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TrailGpx
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public const MAX_POINTS = 50000;

    public function upload(UploadedFile $file): string
    {
        if (! $file->isValid() || strtolower($file->getClientOriginalExtension()) !== 'gpx' || $file->getSize() > self::MAX_BYTES) {
            $this->invalid();
        }
        $content = file_get_contents($file->getRealPath());
        $this->parse($content);
        $path = 'trail-gpx/'.(string) Str::uuid().'.gpx';
        if (! Storage::disk('local')->put($path, $content)) {
            throw new \RuntimeException('GPX storage failed.');
        }

        return $path;
    }

    public function content(?string $path): string
    {
        abort_unless(is_string($path) && preg_match('/\Atrail-gpx\/[0-9a-f-]{36}\.gpx\z/D', $path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->get($path);
    }

    public function parse(string $xml): array
    {
        if (trim($xml) === '' || strlen($xml) > self::MAX_BYTES || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $xml)) {
            $this->invalid();
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new DOMDocument;
            $loaded = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $loaded || ! $doc->documentElement || $doc->documentElement->localName !== 'gpx' || $doc->doctype) {
            $this->invalid();
        }
        $namespace = $doc->documentElement->namespaceURI;
        if (! in_array($namespace, [null, '', 'http://www.topografix.com/GPX/1/1', 'http://www.topografix.com/GPX/1/0'], true)) {
            $this->invalid();
        }
        $xpath = new DOMXPath($doc);
        if ($namespace) {
            $xpath->registerNamespace('g', $namespace);
        }
        $p = $namespace ? 'g:' : '';
        $groups = $xpath->query('/'.$p.'gpx/'.$p.'trk/'.$p.'trkseg | /'.$p.'gpx/'.$p.'rte');
        $segments = [];
        $count = 0;
        foreach ($groups as $group) {
            $points = [];
            $type = $group->localName === 'rte' ? 'rtept' : 'trkpt';
            foreach ($group->childNodes as $node) {
                if ($node->nodeType !== XML_ELEMENT_NODE || $node->localName !== $type || $node->namespaceURI !== $namespace) {
                    continue;
                }
                $lat = $node->getAttribute('lat');
                $lon = $node->getAttribute('lon');
                if (! is_numeric($lat) || ! is_numeric($lon) || ! is_finite((float) $lat) || ! is_finite((float) $lon) || abs((float) $lat) > 90 || abs((float) $lon) > 180 || ++$count > self::MAX_POINTS) {
                    $this->invalid();
                }
                $elevation = null;
                foreach ($node->childNodes as $child) {
                    if ($child->nodeType === XML_ELEMENT_NODE && $child->localName === 'ele' && $child->namespaceURI === $namespace) {
                        $value = trim($child->textContent);
                        // Ignore corrupt/implausible readings, while keeping the geographic route.
                        if (is_numeric($value) && is_finite((float) $value) && (float) $value >= -12000 && (float) $value <= 100000) {
                            $elevation = (float) $value;
                        }
                        break;
                    }
                }
                $points[] = [(float) $lat, (float) $lon, $elevation];
            }
            if ($points) {
                $segments[] = $points;
            }
        }
        if (! $count) {
            $this->invalid();
        }

        return ['segments' => $segments, 'count' => $count];
    }

    public function preview(string $xml): array
    {
        $data = $this->parse($xml);
        $projected = [];
        $xs = [];
        $ys = [];
        foreach ($data['segments'] as $segment) {
            $points = [];
            foreach ($segment as [$lat, $lon]) {
                $lat = max(-85.05112878, min(85.05112878, $lat));
                $x = deg2rad($lon);
                $y = -log(tan(pi() / 4 + deg2rad($lat) / 2));
                $xs[] = $x;
                $ys[] = $y;
                $points[] = [$x, $y];
            }
            $projected[] = $points;
        }
        $minX = min($xs);
        $minY = min($ys);
        $width = max($xs) - $minX;
        $height = max($ys) - $minY;
        $scale = min(900 / max($width, 0.000001), 500 / max($height, 0.000001));
        $offsetX = (960 - $width * $scale) / 2;
        $offsetY = (560 - $height * $scale) / 2;
        $lines = [];
        foreach ($projected as $segment) {
            $lines[] = implode(' ', array_map(fn ($point) => round(($point[0] - $minX) * $scale + $offsetX, 2).','.round(($point[1] - $minY) * $scale + $offsetY, 2), $segment));
        }

        return ['lines' => $lines, 'count' => $data['count']] + $this->elevation($data);
    }

    private function elevation(array $data): array
    {
        $gain = 0.0;
        $loss = 0.0;
        $pairs = 0;
        $readings = [];
        $runs = [];
        $distance = 0.0;
        $ground = [];
        $origin = $data['segments'][0][0];
        $cosLatitude = cos(deg2rad($origin[0]));
        foreach ($data['segments'] as $segment) {
            $previous = null;
            $run = [];
            $footprint = [];
            foreach ($segment as $point) {
                [$lat, $lon, $altitude] = $point;
                if ($previous !== null) {
                    $a = sin(deg2rad($lat - $previous[0]) / 2) ** 2
                        + cos(deg2rad($previous[0])) * cos(deg2rad($lat)) * sin(deg2rad($lon - $previous[1]) / 2) ** 2;
                    $distance += 6371000 * 2 * asin(sqrt(min(1, max(0, $a))));
                }
                $deltaLongitude = fmod($lon - $origin[1] + 540, 360) - 180;
                $x = 6371000 * deg2rad($deltaLongitude) * $cosLatitude;
                $y = 6371000 * deg2rad($lat - $origin[0]);
                $footprint[] = [$x, $y, 0];
                if ($altitude !== null) {
                    $readings[] = $altitude;
                    $run[] = [$x, $y, $altitude, $distance, $lat, $lon];
                    if ($previous !== null && $previous[2] !== null) {
                        $delta = $altitude - $previous[2];
                        $gain += max(0, $delta);
                        $loss += max(0, -$delta);
                        $pairs++;
                    }
                } elseif ($run) {
                    $runs[] = $run;
                    $run = [];
                }
                $previous = $point;
            }
            if ($run) {
                $runs[] = $run;
            }
            $ground[] = $footprint;
        }
        $minimum = $readings ? min($readings) : null;
        $maximum = $readings ? max($readings) : null;
        // Display sampling only: all source readings contribute to statistics above.
        $sample = function (array $curves): array {
            // Sample across the whole route rather than truncating its final sections.
            $curveStride = max(1, (int) ceil(count($curves) / 1000));
            $selected = [];
            foreach ($curves as $index => $curve) {
                if ($index % $curveStride === 0 || $index === count($curves) - 1) {
                    $selected[] = $curve;
                }
            }
            $quota = max(2, (int) floor(4000 / max(1, count($selected))));
            $result = [];
            foreach ($selected as $curve) {
                if (count($curve) <= $quota) {
                    $result[] = $curve;

                    continue;
                }
                $points = [];
                for ($i = 0; $i < $quota; $i++) {
                    $points[] = $curve[(int) round($i * (count($curve) - 1) / ($quota - 1))];
                }
                $result[] = $points;
            }

            return $result;
        };
        $sampledRuns = $sample($runs);
        $profiles = [];
        foreach ($sampledRuns as $run) {
            $profiles[] = implode(' ', array_map(fn ($point) => round(45 + ($distance > 0 ? $point[3] / $distance : 0.5) * 870, 2).','.round(155 - ($maximum > $minimum ? ($point[2] - $minimum) / ($maximum - $minimum) : 0.5) * 120, 2), $run));
        }

        return [
            'elevation' => [
                'gain' => $pairs ? round($gain, 1) : null,
                'loss' => $pairs ? round($loss, 1) : null,
                'minimum' => $minimum,
                'maximum' => $maximum,
                'readings' => count($readings),
                'partial' => count($readings) > 0 && count($readings) < $data['count'],
                'distance_km' => round($distance / 1000, 2),
                'profiles' => $profiles,
            ],
            'scene' => ['distance' => $distance, 'geo' => array_map(fn ($segment) => array_map(fn ($point) => [$point[0], $point[1]], $segment), $data['segments']), 'ground' => $sample($ground), 'routes' => $sampledRuns, 'minimum' => $minimum, 'maximum' => $maximum],
        ];
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['gpx_file' => __('trails.gpx_invalid')]);
    }
}
