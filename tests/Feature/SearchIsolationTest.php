<?php

test('tests never write to the real search index', function () {
    expect(config('scout.driver'))->toBeNull();
});
