<?php

namespace Tests\Feature\Admin;

use App\Rules\GpxFile;
use App\Services\Administration\TrailGpx;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TrailGpxTest extends TestCase
{
    private function xml(string $points = '<trkpt lat="-8.1" lon="115.1"/><trkpt lat="-8.2" lon="115.2"/>'): string
    {
        return '<gpx xmlns="http://www.topografix.com/GPX/1/1" version="1.1"><trk><trkseg>'.$points.'</trkseg></trk></gpx>';
    }

    public function test_private_upload_and_preview_preserve_separate_segments(): void
    {
        Storage::fake('local');
        $service = app(TrailGpx::class);
        $xml = str_replace('</trk>', '<trkseg><trkpt lat="-8.3" lon="115.3"/></trkseg></trk>', $this->xml());
        $path = $service->upload(UploadedFile::fake()->createWithContent('route.gpx', $xml));
        $this->assertStringStartsWith('trail-gpx/', $path);
        $this->assertSame($xml, $service->content($path));
        $preview = $service->preview($xml);
        $this->assertSame(3, $preview['count']);
        $this->assertCount(2, $preview['lines']);
        foreach ($preview['lines'] as $line) {
            $this->assertMatchesRegularExpression('/^[0-9., ]+$/', $line);
        }
    }

    public function test_routes_and_legacy_namespace_are_supported(): void
    {
        $s = app(TrailGpx::class);
        foreach (['', ' xmlns="http://www.topografix.com/GPX/1/0"'] as $ns) {
            $this->assertSame(1, $s->parse('<gpx'.$ns.'><rte><rtept lat="0" lon="0"/></rte></gpx>')['count']);
        }
    }

    public function test_invalid_xml_entities_coordinates_and_empty_routes_are_rejected(): void
    {
        $s = app(TrailGpx::class);
        foreach (['', '<html/>', '<gpx>', '<gpx/>', '<!DOCTYPE gpx [<!ENTITY x SYSTEM "file:///etc/passwd">]><gpx>&x;</gpx>', $this->xml('<trkpt lat="91" lon="0"/>'), $this->xml('<trkpt lat="0" lon="181"/>'), $this->xml('<trkpt lat="NaN" lon="0"/>'), $this->xml('<trkpt lat="0"/>')] as $xml) {
            try {
                $s->parse($xml);
                $this->fail('Invalid GPX accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('gpx_file', $e->errors());
            }
        }
    }

    public function test_upload_validation_rejects_fake_extension_oversize_and_excess_points(): void
    {
        foreach ([UploadedFile::fake()->createWithContent('route.xml', $this->xml()), UploadedFile::fake()->createWithContent('route.gpx', '<html/>'), UploadedFile::fake()->createWithContent('route.gpx', str_repeat('x', TrailGpx::MAX_BYTES + 1)), UploadedFile::fake()->createWithContent('route.gpx', $this->xml(str_repeat('<trkpt lat="0" lon="0"/>', TrailGpx::MAX_POINTS + 1)))] as $file) {
            $this->assertTrue(Validator::make(['gpx_file' => $file], ['gpx_file' => ['file', new GpxFile]])->fails());
        }
    }

    public function test_private_path_traversal_is_not_readable(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('secret.gpx', $this->xml());
        $this->expectException(HttpException::class);
        app(TrailGpx::class)->content('../secret.gpx');
    }

    public function test_elevation_gain_loss_profile_and_zero_values(): void
    {
        $xml = $this->xml('<trkpt lat="0" lon="0"><ele>0</ele></trkpt><trkpt lat="0" lon="0.001"><ele>120.5</ele></trkpt><trkpt lat="0" lon="0.002"><ele>90</ele></trkpt><trkpt lat="0" lon="0.003"><ele>150</ele></trkpt>');
        $preview = app(TrailGpx::class)->preview($xml);
        $elevation = $preview['elevation'];
        $this->assertSame(180.5, $elevation['gain']);
        $this->assertSame(30.5, $elevation['loss']);
        $this->assertSame(0.0, $elevation['minimum']);
        $this->assertSame(150.0, $elevation['maximum']);
        $this->assertFalse($elevation['partial']);
        $this->assertEqualsWithDelta(0.33, $elevation['distance_km'], 0.01);
        $this->assertCount(1, $elevation['profiles']);
        $this->assertCount(1, $preview['scene']['routes']);
        $lastPoint = $preview['scene']['routes'][0][3];
        $this->assertSame([0.0, 0.003], array_slice($lastPoint, 4));
        $this->assertSame($lastPoint[3], $preview['scene']['distance']);
    }

    public function test_elevation_does_not_bridge_missing_readings_or_separate_segments(): void
    {
        $xml = $this->xml('<trkpt lat="0" lon="0"><ele>100</ele></trkpt><trkpt lat="0" lon="0.001"/><trkpt lat="0" lon="0.002"><ele>1000</ele></trkpt><trkpt lat="0" lon="0.003"><ele>1010</ele></trkpt>');
        $xml = str_replace('</trk>', '<trkseg><trkpt lat="20" lon="20"><ele>5000</ele></trkpt><trkpt lat="20" lon="20.001"><ele>4995</ele></trkpt></trkseg></trk>', $xml);
        $preview = app(TrailGpx::class)->preview($xml);
        $this->assertSame(10.0, $preview['elevation']['gain']);
        $this->assertSame(5.0, $preview['elevation']['loss']);
        $this->assertTrue($preview['elevation']['partial']);
        $this->assertCount(3, $preview['scene']['routes']);
        $this->assertCount(3, $preview['elevation']['profiles']);
        $this->assertLessThan(1, $preview['elevation']['distance_km']);
    }

    public function test_absent_invalid_and_isolated_elevations_are_unavailable_not_zero_gain(): void
    {
        foreach (['', '<ele>NaN</ele>', '<ele>1e999</ele>', '<ele>broken</ele>', '<ele>100001</ele>', '<ele>-12001</ele>', '<ele xmlns="https://example.test">100</ele>'] as $value) {
            $preview = app(TrailGpx::class)->preview($this->xml('<trkpt lat="0" lon="0">'.$value.'</trkpt>'));
            $this->assertNull($preview['elevation']['gain']);
            $this->assertNull($preview['elevation']['minimum']);
            $this->assertSame([], $preview['scene']['routes']);
        }
        $preview = app(TrailGpx::class)->preview($this->xml('<trkpt lat="0" lon="0"><ele>-10</ele></trkpt>'));
        $this->assertSame(-10.0, $preview['elevation']['minimum']);
        $this->assertNull($preview['elevation']['gain']);
    }

    public function test_flat_elevation_has_zero_gain_loss_and_finite_profile(): void
    {
        $preview = app(TrailGpx::class)->preview($this->xml('<trkpt lat="0" lon="0"><ele>0</ele></trkpt><trkpt lat="0" lon="0"><ele>0</ele></trkpt>'));
        $this->assertSame(0.0, $preview['elevation']['gain']);
        $this->assertSame(0.0, $preview['elevation']['loss']);
        $this->assertSame('480,95 480,95', $preview['elevation']['profiles'][0]);
    }

    public function test_preview_sampling_does_not_change_full_elevation_totals(): void
    {
        $points = '';
        for ($i = 0; $i < 5000; $i++) {
            $points .= '<trkpt lat="0" lon="0"><ele>'.($i % 2).'</ele></trkpt>';
        }
        $preview = app(TrailGpx::class)->preview($this->xml($points));
        $this->assertSame(2500.0, $preview['elevation']['gain']);
        $this->assertSame(2499.0, $preview['elevation']['loss']);
        $this->assertLessThanOrEqual(4000, count($preview['scene']['routes'][0]));
        $this->assertSame(5000, $preview['elevation']['readings']);
    }

    public function test_map_geometry_keeps_original_coordinates_and_segment_boundaries_without_elevation(): void
    {
        $xml = str_replace('</trk>', '<trkseg><trkpt lat="-8.3" lon="115.3"/></trkseg></trk>', $this->xml());
        $preview = app(TrailGpx::class)->preview($xml);
        $this->assertSame([[[-8.1, 115.1], [-8.2, 115.2]], [[-8.3, 115.3]]], $preview['scene']['geo']);
        $this->assertNull($preview['scene']['minimum']);
        $this->assertArrayHasKey('topo', config('trails.maps'));
        $this->assertArrayHasKey('satellite', config('trails.maps'));
    }
}
