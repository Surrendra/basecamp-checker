<?php

return [
    'timezone' => 'Asia/Makassar',
    // Server-owned providers; Satellite 3D also loads elevation tiles.
    'maps' => [
        'terrain' => [
            'url' => 'https://elevation-tiles-prod.s3.amazonaws.com/terrarium/{z}/{x}/{y}.png',
            'max_zoom' => 15,
            'attribution' => 'Terrain: <a href="https://registry.opendata.aws/terrain-tiles/">Mapzen Terrain Tiles</a> | <a href="https://github.com/tilezen/joerd/blob/master/docs/attribution.md">Elevation data sources</a>',
        ],
        'topo' => [
            'url' => 'https://tile.opentopomap.org/{z}/{x}/{y}.png',
            'max_zoom' => 17,
            'attribution' => 'Map data: &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors | Elevation: <a href="https://top-o-map.com/data-sources.html">Copernicus, Sonny</a> | Style: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (<a href="https://creativecommons.org/licenses/by-sa/3.0/">CC-BY-SA</a>) | Provided by <a href="https://top-o-map.com">Top-O-Map</a> | <a href="https://top-o-map.com/terms">Terms of Use</a> | <a href="https://top-o-map.com/privacy">Privacy</a>',
            'logo_url' => 'https://top-o-map.com/top-o-map.png',
            'logo_link' => 'https://top-o-map.com',
        ],
        'satellite' => [
            'url' => 'https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            'max_zoom' => 19,
            'attribution' => 'Source: <a href="https://goto.arcgisonline.com/maps/World_Imagery">Esri, Vantor, Earthstar Geographics, and the GIS User Community</a>',
        ],
    ],
];
