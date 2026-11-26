<?php

namespace Tests\Feature\Admin;

use App\Http\Requests\Admin\TrailRequest;
use App\Services\Administration\TrailAdministration;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TrailTimeTest extends TestCase
{
    public function test_local_midnight_maps_to_previous_utc_day_and_round_trips(): void
    {
        $utc = TrailAdministration::utc('2090-01-01T00:15');
        $this->assertSame('2089-12-31 16:15:00', $utc->format('Y-m-d H:i:s'));
        $this->assertSame('2090-01-01T00:15', TrailAdministration::local($utc));
    }

    public function test_filter_dates_are_calendar_dates_and_invalid_ranges_fail(): void
    {
        $rules = TrailRequest::filters();
        $this->assertTrue(Validator::make(['date_from' => '2090-01-02', 'date_to' => '2090-01-01'], $rules)->fails());
    }

    public function test_translation_catalogs_have_matching_keys(): void
    {
        $en = require lang_path('en/trails.php');
        $id = require lang_path('id/trails.php');
        $this->assertSame(array_keys($en), array_keys($id));
    }

    public function test_numeric_and_datetime_rules_match_database_bounds(): void
    {
        foreach (['trails' => ['distance_km' => ['0', '99999.999']], 'trail_quotas' => ['capacity' => [0, 4294967295]]] as $resource => $fields) {
            $request = TrailRequest::create('/admin/'.$resource, 'POST');
            $route = new Route('POST', '/admin/'.$resource, fn () => null);
            $route->defaults('resource', $resource)->bind($request);
            $request->setRouteResolver(fn () => $route);
            $rules = $request->rules();
            foreach ($fields as $field => $valid) {
                foreach ($valid as $value) {
                    $this->assertFalse(Validator::make([$field => $value], [$field => $rules[$field]])->fails());
                }
                foreach ([-1, $field === 'capacity' ? 4294967296 : '100000', $field === 'capacity' ? 0.5 : '0.0001'] as $value) {
                    $this->assertTrue(Validator::make([$field => $value], [$field => $rules[$field]])->fails());
                }
            }
        }
        $request = TrailRequest::create('/admin/trail_closures', 'POST');
        $route = new Route('POST', '/admin/trail_closures', fn () => null);
        $route->defaults('resource', 'trail_closures')->bind($request);
        $request->setRouteResolver(fn () => $route);
        $rules = array_intersect_key($request->rules(), array_flip(['starts_at', 'ends_at', 'reason', 'created_by']));
        $valid = ['starts_at' => '2090-01-01T08:00', 'ends_at' => '2090-01-01T09:00', 'reason' => 'Maintenance'];
        $this->assertFalse(Validator::make($valid, $rules)->fails());
        foreach ([['ends_at' => '2090-01-01T08:00'], ['reason' => ''], ['created_by' => 1], ['starts_at' => '2090-01-01T08:00Z']] as $extra) {
            $this->assertTrue(Validator::make(array_replace($valid, $extra), $rules)->fails());
        }
    }
}
