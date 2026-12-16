<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

test('the visitor address is taken only from Cloudflare', function (string $connection, string $seen) {
    Route::get('/whoami', fn (Request $request) => $request->ip());

    $this->withServerVariables(['REMOTE_ADDR' => $connection])
        ->get('/whoami', ['X-Forwarded-For' => '203.0.113.7'])
        ->assertSeeText($seen);
})->with([
    'through Cloudflare' => ['172.64.0.10', '203.0.113.7'],
    'pretending' => ['198.51.100.9', '198.51.100.9'],
]);

test('sample data cannot reach the live shop', function () {
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => app(DatabaseSeeder::class)->run())->toThrow(RuntimeException::class);
});
