<?php

use App\Support\Mgt2;

describe('nextImperialDate', function () {
    it('increments the day', function () {
        expect(Mgt2::nextImperialDate('1105-001'))->toBe('1105-002');
    });

    it('rolls over into the next year after day 365', function () {
        expect(Mgt2::nextImperialDate('1105-365'))->toBe('1106-001');
    });

    it('defaults to 1105-001 when given null', function () {
        expect(Mgt2::nextImperialDate(null))->toBe('1105-001');
    });

    it('defaults to 1105-001 when given an unparseable date', function () {
        expect(Mgt2::nextImperialDate('not a date'))->toBe('1105-001');
    });
});
