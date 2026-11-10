<?php

use App\Services\PatientNameSearchService;

test('patient names produce full pinyin and initials including surname pronunciations', function (string $name, string $pinyin, string $initials) {
    expect(PatientNameSearchService::keys($name))->toBe([
        'name_pinyin' => $pinyin,
        'name_initials' => $initials,
    ]);
})->with([
    ['张三', 'zhangsan', 'zs'],
    ['单明', 'shanming', 'sm'],
    ['模拟景明', 'monijingming', 'mnjm'],
    ['吕小布', 'lvxiaobu', 'lxb'],
]);

test('pinyin search accepts upper case spaces hyphens and apostrophes', function () {
    expect(PatientNameSearchService::normalize(" ZHANG San "))->toBe('zhangsan')
        ->and(PatientNameSearchService::normalize("xi'an"))->toBe('xian')
        ->and(PatientNameSearchService::normalize('zhang-san'))->toBe('zhangsan');
});
