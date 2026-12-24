<?php
/**
 * Проверки без установленного MODX: php dev/tests/run.php
 */
define('MODX_CORE_PATH', dirname(__DIR__, 2) . '/core/');
$_SESSION = [];
class modX
{
    public array $placeholders = [];
    public $event;
    public function __construct() { $this->event = new stdClass(); $this->event->returnedValues = null; }
    public function getOption($key, $options = null, $default = null) { return $options[$key] ?? $default; }
    public function invokeEvent($name, $params = []) { return []; }
    public function setPlaceholder($key, $value) { $this->placeholders[$key] = $value; }
}
require MODX_CORE_PATH . 'components/flatfilters/handlers/filtering/filteringresources.class.php';

/** Отбор без базы: 60 результатов, вместо id страницы — LIMIT и OFFSET. */
class TestFiltering extends FilteringResources
{
    protected function initialize(): void
    {
        $this->filters = $this->configData['filters'];
        $this->properties = $this->configData['scriptProperties'] + ['upd' => null, 'pagination' => 'filters'];
        $this->excludeFilters = $this->defaultFilters = [];
        $this->tablePrefix = 'modx_';
        $this->limit = 12;
        $this->totalVar = 'total';
        $this->logger = new class { public function write(...$args) {} };
        $this->prepareFilters();
    }
    protected function filter(): string { $_SESSION['flatfilters'][1]['total'] = $this->configData['total'] ?? 60; return '1,2'; }
    protected function getOutputIds(string $rids): string { return "$this->limit/$this->offset"; }
    protected function allowedSort(array $sort): array { return $sort; }
    protected function getAllowedSortKeys(): array { return ['id']; }
    public function values(): array { return $this->values; }
}

$failed = 0;
function same($expected, $actual, string $name): void
{
    global $failed;
    $ok = $expected === $actual;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . ($ok ? '' : ' ожидалось ' . json_encode($expected) . ', получено ' . json_encode($actual)) . "\n";
}
function handler(array $request, array $config = []): TestFiltering
{
    $_REQUEST = $request;
    return new TestFiltering(new modX(), $config + ['id' => 1, 'scriptProperties' => [], 'filters' => [
        'color' => ['filter_type' => 'multiple'], 'price' => ['filter_type' => 'numrange'], 'brand' => ['filter_type' => 'default'],
    ]]);
}
function page(array $request, ?callable $rule = null, array $config = []): array
{
    $handler = handler($request, $config);
    $handler->setPageRule($rule);
    $result = $handler->run();
    return [$_SESSION['flatfilters'][1]['currentPage'], $result['ids']];
}

same([], handler(['color' => ['']])->values(), 'пустой вариант списка не выбран');
same([], handler(['color' => ['', ' ']])->values(), 'несколько пустых вариантов не выбраны');
same(['color' => ['red']], handler(['color' => ['', 'red']])->values(), 'пустой вариант рядом с выбранным отброшен');
same(['price' => [-PHP_INT_MAX, 900]], handler(['price' => ['', '900']])->values(), 'диапазон с одной границей');
same([], handler(['price' => ['', '']])->values(), 'диапазон без границ не выбран');
same([], handler(['brand' => ['']])->values(), 'пустой выбор в одиночном фильтре');

$_SESSION = [];
same([5, '12/48'], page(['filterspage' => 5]), 'первый показ: страница из запроса');
same([3, '12/24'], page(['filterspage' => 3]), 'листание');
same([1, '12/0'], page(['filterspage' => 3, 'brand' => 'x']), 'смена фильтра: первая страница');
same([2, '12/12'], page(['filterspage' => 2, 'brand' => 'x']), 'листание с фильтром');
$_SESSION = [];
same([5, '12/48'], page(['filterspage' => 900]), 'номер больше последней: последняя страница');
$_SESSION = [];
same([1, '12/0'], page(['filterspage' => 5], null, ['total' => 0]), 'пустая выдача: номер 1');
$_SESSION = [];
same([1, '12/0'], page(['filterspage' => -3]), 'отрицательный номер');
same([1, '12/0'], page(['filterspage' => 4], function () { return false; }), 'правило SendIt: сброс');
same([4, '12/36'], page(['filterspage' => 4, 'brand' => 'y'], function () { return true; }), 'правило SendIt: страница остаётся');

$params = ['resources' => '1,2', 'limit' => 12, 'pagination' => 'filters', 'hashParams' => 'filtersHash,sortby', 'sortby' => [], 'filtersHash' => 'a'];
$hash = md5(json_encode(['limit' => 12, 'pagination' => 'filters', 'sortby' => [], 'filtersHash' => 'a']));
same(true, ffPageNumber::isKept($params, ''), 'показа ещё не было');
$shown = ['presets' => ['flatfilters' => ['configId' => 1], 'news' => []], 'hash' => ['flatfilters' => 'a', 'news' => 'b']];
same(['news' => 'b'], ffPageNumber::forgetShown($shown, 'flatfilters', [])['hash'], 'открытие по адресу: прошлый показ забыт');
same($shown, ffPageNumber::forgetShown($shown, 'flatfilters', ['HTTP_X_SIPRESET' => 'flatfilters']), 'запрос скрипта: показ помним');
same($shown, ffPageNumber::forgetShown($shown, 'news', []), 'чужая пагинация не затрагивается');
same(true, ffPageNumber::isKept($params, $hash), 'параметры показа те же');
same(true, ffPageNumber::isKept(['resources' => '3,4'] + $params, $hash), 'id страницы в хэш не входят');
same(false, ffPageNumber::isKept(['limit' => 24] + $params, $hash), 'другой limit: сброс');
same(1, ffPageNumber::last(0, 12), 'последняя страница пустой выдачи');
same(6, ffPageNumber::last(61, 12), 'последняя страница неполная');

echo $failed ? "Ошибок: $failed\n" : "Всё прошло\n";
exit($failed ? 1 : 0);
