<?php

declare(strict_types=1);

namespace Tests\Unit\Contexts;

use App\Contexts\Facades\Settings;
use Illuminate\Support\Facades\DB;

describe('get', function () {
    it('returns the value from the database if the key exists in the database', function () {
        DB::connection('local')->table('tabLMS API Settings')->insert([
            'key'   => 'some-key',
            'value' => 'some-value',
        ]);

        assertLocalDatabaseCount('tabLMS API Settings', 1);

        expect(Settings::get('some-key'))->toBe('some-value');
    });

    it("returns the default value when the key doesn't exist in the database", function () {
        assertLocalDatabaseCount('tabLMS API Settings', 0);

        expect(Settings::get('some-key'))->toBeNull();
    });

    it("returns the selected value when the key doesn't exist in the database", function () {
        assertLocalDatabaseCount('tabLMS API Settings', 0);

        expect(Settings::get('some-key', 'some default'))->toBe('some default');
    });
});

describe('set', function () {
    it('adds the value to the database', function () {
        assertLocalDatabaseCount('tabLMS API Settings', 0);

        Settings::set('some-key', 'some-value');

        assertLocalDatabaseCount('tabLMS API Settings', 1);
    });

    it("sets the value in the database when the value doesn't exist in the datatbase", function () {
        DB::connection('local')->table('tabLMS API Settings')->insert([
            'key'   => 'some-key',
            'value' => 'some-old-value',
        ]);

        assertLocalDatabaseCount('tabLMS API Settings', 1);

        Settings::set('some-key', 'some-new-value');

        assertLocalDatabaseCount('tabLMS API Settings', 1);

        expect(
            DB::connection('local')
                ->table('tabLMS API Settings')
                ->where('key', 'some-key')
                ->value('value')
        )->toBe('some-new-value');
    });
});
